<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Car;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Soal 3: card Total Nilai Mobil Tersedia di dashboard admin (BAB 4-6)
class DashboardNilaiMobilTest extends TestCase
{
    use RefreshDatabase;

    private function buatMobil(Brand $brand, string $nama, int $harga, string $status): Car
    {
        return Car::create([
            'brand_id' => $brand->id,
            'name' => $nama,
            'year' => 2022,
            'price' => $harga,
            'mileage' => 10000,
            'transmission' => 'Manual',
            'fuel' => 'Bensin',
            'status' => $status,
        ]);
    }

    public function test_dashboard_menampilkan_total_nilai_hanya_mobil_tersedia_dalam_rupiah(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $brand = Brand::create(['name' => 'Toyota']);

        $this->buatMobil($brand, 'Avanza G', 200_000_000, 'tersedia');
        $this->buatMobil($brand, 'Fortuner VRZ', 450_000_000, 'tersedia');
        $this->buatMobil($brand, 'Innova Zenix', 350_000_000, 'terjual');
        $this->buatMobil($brand, 'Raize GR', 250_000_000, 'dipesan');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Total Nilai Mobil Tersedia')
            ->assertSee('Rp 650.000.000')
            ->assertDontSee('Rp 1.250.000.000');
    }

    public function test_nilai_total_berubah_saat_status_atau_harga_mobil_berubah(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $brand = Brand::create(['name' => 'Honda']);

        $brio = $this->buatMobil($brand, 'Brio Satya', 150_000_000, 'tersedia');
        $hrv = $this->buatMobil($brand, 'HR-V SE', 300_000_000, 'tersedia');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Rp 450.000.000');

        // Ubah status Brio menjadi terjual -> total berkurang Rp 150.000.000
        $brio->update(['status' => 'terjual']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Rp 300.000.000')
            ->assertDontSee('Rp 450.000.000');

        // Ubah harga HR-V -> total mengikuti harga terbaru
        $hrv->update(['price' => 325_000_000]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Rp 325.000.000');
    }

    public function test_nilai_nol_rupiah_jika_tidak_ada_mobil_tersedia(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $brand = Brand::create(['name' => 'Suzuki']);

        $this->buatMobil($brand, 'Ertiga GX', 200_000_000, 'terjual');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Total Nilai Mobil Tersedia')
            ->assertSee('Rp 0');
    }
}
