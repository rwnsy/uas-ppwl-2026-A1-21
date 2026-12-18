<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Car;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Soal 4: pagination 6 mobil per halaman, grid 3 kolom desktop, dan query string terbawa (BAB 6)
class KatalogPaginationGridTest extends TestCase
{
    use RefreshDatabase;

    private function buatMobilBanyak(int $jumlah, ?Brand $brand = null, string $prefix = 'Mobil', string $transmisi = 'Manual'): void
    {
        $brand ??= Brand::firstOrCreate(['name' => 'Toyota']);

        for ($i = 1; $i <= $jumlah; $i++) {
            Car::create([
                'brand_id' => $brand->id,
                'name' => "{$prefix} {$i}",
                'year' => 2022,
                'price' => 200_000_000 + ($i * 1_000_000),
                'mileage' => 10_000,
                'transmission' => $transmisi,
                'fuel' => 'Bensin',
                'status' => 'tersedia',
            ]);
        }
    }

    public function test_katalog_guest_menampilkan_6_mobil_dari_12_dan_grid_3_kolom_desktop(): void
    {
        $this->buatMobilBanyak(12);

        $halaman1 = $this->get(route('home'))->assertOk();
        $halaman1->assertViewHas('cars', fn ($cars) => $cars->count() === 6 && $cars->total() === 12 && $cars->lastPage() === 2);
        $halaman1->assertSee('col-sm-6 col-lg-4', false);
        $halaman1->assertSee('<ul class="pagination">', false);
        $halaman1->assertSee('page=2', false);

        $halaman2 = $this->get(route('home', ['page' => 2]))->assertOk();
        $halaman2->assertViewHas('cars', fn ($cars) => $cars->count() === 6 && $cars->currentPage() === 2);

        $idHal1 = $halaman1->viewData('cars')->pluck('id')->all();
        $idHal2 = $halaman2->viewData('cars')->pluck('id')->all();
        $this->assertEmpty(array_intersect($idHal1, $idHal2));
        $this->assertCount(12, array_unique(array_merge($idHal1, $idHal2)));
    }

    public function test_pencarian_tetap_diterapkan_dan_terbawa_di_url_pagination(): void
    {
        $toyota = Brand::create(['name' => 'Toyota']);
        $honda = Brand::create(['name' => 'Honda']);

        $this->buatMobilBanyak(8, $toyota, 'Avanza', 'Otomatis');
        $this->buatMobilBanyak(4, $honda, 'Brio', 'Manual');

        $halaman1 = $this->get(route('home', ['q' => 'Avanza', 'transmisi' => 'Otomatis']))->assertOk();
        $halaman1->assertViewHas('cars', fn ($cars) => $cars->count() === 6 && $cars->total() === 8 && $cars->lastPage() === 2);
        $halaman1->assertSee('q=Avanza', false);
        $halaman1->assertSee('transmisi=Otomatis', false);
        $halaman1->assertSee('page=2', false);

        $halaman2 = $this->get(route('home', ['q' => 'Avanza', 'transmisi' => 'Otomatis', 'page' => 2]))->assertOk();
        $halaman2->assertViewHas('cars', function ($cars) {
            return $cars->count() === 2
                && $cars->every(fn (Car $car) => str_contains($car->name, 'Avanza') && $car->transmission === 'Otomatis');
        });
        $halaman2->assertSee('value="Avanza"', false);
        $halaman2->assertDontSee('Brio');
    }

    public function test_pencarian_tanpa_hasil_menampilkan_kondisi_kosong_tanpa_error(): void
    {
        $this->buatMobilBanyak(3);

        $response = $this->get(route('home', ['q' => 'TidakAdaMobilIni']))->assertOk();
        $response->assertViewHas('cars', fn ($cars) => $cars->isEmpty());
        $response->assertSee('Mobil yang Anda cari tidak ditemukan.');
        $response->assertDontSee('<ul class="pagination">', false);
    }
}
