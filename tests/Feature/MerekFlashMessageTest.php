<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Car;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Soal 5: flash message setelah menambah dan mengedit merek (BAB 6)
class MerekFlashMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_tambah_merek_menampilkan_flash_message_sekali_saja(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->post(route('admin.brands.store'), [
            'name' => 'Wuling',
        ]);

        $response->assertRedirect(route('admin.brands.index'))
            ->assertSessionHas('success', 'Merek berhasil ditambahkan.');
        $this->assertDatabaseHas('brands', ['name' => 'Wuling', 'slug' => 'wuling']);

        // Pesan hijau tampil setelah redirect
        $this->actingAs($admin)->get(route('admin.brands.index'))
            ->assertOk()
            ->assertSee('alert-success', false)
            ->assertSee('Merek berhasil ditambahkan.');

        // Refresh halaman -> flash message sudah tidak muncul
        $this->actingAs($admin)->get(route('admin.brands.index'))
            ->assertOk()
            ->assertDontSee('Merek berhasil ditambahkan.');
    }

    public function test_edit_merek_menampilkan_flash_message_sekali_saja(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $brand = Brand::create(['name' => 'Mazda']);

        $response = $this->actingAs($admin)->put(route('admin.brands.update', $brand), [
            'name' => 'Mazda Indonesia',
        ]);

        $response->assertRedirect(route('admin.brands.index'))
            ->assertSessionHas('success', 'Merek berhasil diperbarui.');
        $this->assertDatabaseHas('brands', ['id' => $brand->id, 'name' => 'Mazda Indonesia']);

        // Pesan hijau tampil setelah redirect
        $this->actingAs($admin)->get(route('admin.brands.index'))
            ->assertOk()
            ->assertSee('alert-success', false)
            ->assertSee('Merek berhasil diperbarui.');

        // Refresh halaman -> flash message sudah tidak muncul
        $this->actingAs($admin)->get(route('admin.brands.index'))
            ->assertOk()
            ->assertDontSee('Merek berhasil diperbarui.');
    }

    public function test_validasi_gagal_tidak_menghasilkan_flash_success(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $toyota = Brand::create(['name' => 'Toyota']);
        $honda = Brand::create(['name' => 'Honda']);

        // Tambah dengan nama kosong
        $this->actingAs($admin)->from(route('admin.brands.create'))
            ->post(route('admin.brands.store'), ['name' => ''])
            ->assertRedirect(route('admin.brands.create'))
            ->assertSessionHasErrors('name')
            ->assertSessionMissing('success');

        // Edit dengan nama duplikat
        $this->actingAs($admin)->from(route('admin.brands.edit', $honda))
            ->put(route('admin.brands.update', $honda), ['name' => $toyota->name])
            ->assertRedirect(route('admin.brands.edit', $honda))
            ->assertSessionHasErrors('name')
            ->assertSessionMissing('success');
    }

    public function test_flash_message_data_mobil_tetap_berfungsi(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $brand = Brand::create(['name' => 'Toyota']);
        $car = Car::create([
            'brand_id' => $brand->id,
            'name' => 'Avanza G',
            'year' => 2021,
            'price' => 200_000_000,
            'mileage' => 10_000,
            'transmission' => 'Manual',
            'fuel' => 'Bensin',
            'status' => 'tersedia',
        ]);

        $this->actingAs($admin)->put(route('admin.cars.update', $car), [
            'brand_id' => $brand->id,
            'name' => 'Avanza 1.5 G',
            'year' => 2021,
            'price' => 205_000_000,
            'mileage' => 10_000,
            'transmission' => 'Manual',
            'fuel' => 'Bensin',
            'status' => 'tersedia',
        ])->assertRedirect(route('admin.cars.index'))
            ->assertSessionHas('success', 'Data mobil berhasil diperbarui.');

        $this->actingAs($admin)->get(route('admin.cars.index'))
            ->assertOk()
            ->assertSee('Data mobil berhasil diperbarui.');
    }
}
