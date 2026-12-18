<?php

namespace Tests\Feature;

use App\Jobs\KirimEmailPesanan;
use App\Models\Brand;
use App\Models\Car;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// Soal 1: buyer mengirim pesanan beserta file KTP (BAB 10-11)
class PesananUploadKtpTest extends TestCase
{
    use RefreshDatabase;

    private function buatMobil(string $status = 'tersedia'): Car
    {
        $brand = Brand::create(['name' => 'Toyota']);

        return Car::create([
            'brand_id' => $brand->id, 'name' => 'Avanza G', 'year' => 2021, 'price' => 200000000,
            'mileage' => 10000, 'transmission' => 'Manual', 'fuel' => 'Bensin', 'status' => $status,
        ]);
    }

    public function test_form_pesan_memakai_enctype_multipart(): void
    {
        $car = $this->buatMobil();
        $buyer = User::factory()->create(['role' => 'buyer']);

        $this->actingAs($buyer)->get(route('cars.show', $car))
            ->assertOk()
            ->assertSee('method="POST" enctype="multipart/form-data">', false);
    }

    public static function fileKtpValid(): array
    {
        return [
            'pdf' => [fn () => UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf')],
            'jpg' => [fn () => UploadedFile::fake()->image('ktp.jpg')],
            'png' => [fn () => UploadedFile::fake()->image('ktp.png')],
        ];
    }

    #[DataProvider('fileKtpValid')]
    public function test_buyer_bisa_mengirim_pesanan_dengan_file_ktp(\Closure $file): void
    {
        Storage::fake('local');
        Queue::fake();
        Notification::fake();
        $car = $this->buatMobil();
        $buyer = User::factory()->create(['role' => 'buyer']);
        $ktp = $file();

        $this->actingAs($buyer)
            ->post(route('buyer.orders.store', $car), ['phone' => '081234567890', 'document' => $ktp])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('buyer.orders.index'));

        $order = $buyer->orders()->first();
        $this->assertNotNull($order);
        $this->assertSame($car->id, $order->car_id);
        $this->assertSame('ktp/'.$ktp->hashName(), $order->document);
        Storage::disk('local')->assertExists($order->document);
        Queue::assertPushed(KirimEmailPesanan::class);

        $this->get(route('buyer.orders.index'))->assertOk()->assertSee('Avanza G');
    }

    public function test_file_ktp_wajib_diisi(): void
    {
        $car = $this->buatMobil();
        $buyer = User::factory()->create(['role' => 'buyer']);

        $this->actingAs($buyer)
            ->post(route('buyer.orders.store', $car), ['phone' => '081234567890'])
            ->assertSessionHasErrors('document');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_file_ktp_harus_pdf_jpg_atau_png_maksimal_2mb(): void
    {
        $car = $this->buatMobil();
        $buyer = User::factory()->create(['role' => 'buyer']);

        $this->actingAs($buyer)
            ->post(route('buyer.orders.store', $car), [
                'phone' => '081234567890',
                'document' => UploadedFile::fake()->create('ktp.txt', 10, 'text/plain'),
            ])->assertSessionHasErrors('document');

        $this->actingAs($buyer)
            ->post(route('buyer.orders.store', $car), [
                'phone' => '081234567890',
                'document' => UploadedFile::fake()->create('ktp.pdf', 3000, 'application/pdf'),
            ])->assertSessionHasErrors('document');

        $this->assertDatabaseCount('orders', 0);
    }
}
