<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Car;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

// Soal 2: routing admin, middleware, dan pembatasan export pesanan (BAB 2, 7, 8, 9)
class AksesAdminTest extends TestCase
{
    use RefreshDatabase;

    private function buatPesanan(): Order
    {
        $brand = Brand::create(['name' => 'Toyota']);
        $car = Car::create([
            'brand_id' => $brand->id, 'name' => 'Avanza G', 'year' => 2021, 'price' => 200000000,
            'mileage' => 10000, 'transmission' => 'Manual', 'fuel' => 'Bensin',
        ]);
        $buyer = User::factory()->create(['role' => 'buyer', 'name' => 'Budi Pembeli']);

        return $car->orders()->create(['user_id' => $buyer->id, 'phone' => '081234567890', 'document' => 'ktp/a.pdf']);
    }

    // ===== Bagian A =====

    public function test_route_admin_dashboard_terdaftar(): void
    {
        $this->assertTrue(Route::has('admin.dashboard'));
        $this->assertSame(url('/admin'), route('admin.dashboard'));
    }

    public function test_admin_login_diarahkan_ke_dashboard_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'password' => 'password']);

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Dashboard Admin');
    }

    public function test_semua_halaman_admin_bisa_dibuka_admin(): void
    {
        $order = $this->buatPesanan();
        $admin = User::factory()->create(['role' => 'admin']);

        $halaman = [
            route('admin.dashboard'),
            route('admin.cars.index'), route('admin.cars.create'), route('admin.cars.edit', $order->car),
            route('admin.brands.index'), route('admin.brands.create'), route('admin.brands.edit', $order->car->brand),
            route('admin.orders.index'),
            route('admin.users.index'), route('admin.users.create'), route('admin.users.edit', $order->user),
        ];

        foreach ($halaman as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_guest_tetap_bisa_membuka_katalog_dan_tidak_bisa_ke_admin(): void
    {
        $this->get(route('home'))->assertOk();
        $this->get(route('login'))->assertOk();
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_buyer_login_tidak_terganggu(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'password' => 'password']);

        $this->post('/login', ['email' => $buyer->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertRedirect(route('buyer.orders.index'));
        $this->get(route('buyer.orders.index'))->assertOk();
    }

    // ===== Bagian B =====

    public function test_route_export_hanya_terdaftar_sekali_dengan_middleware_admin(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => $r->uri() === 'admin/orders/export');

        $this->assertCount(1, $routes);
        $this->assertSame('admin.orders.export', $routes->first()->getName());
        $this->assertContains('auth', $routes->first()->gatherMiddleware());
        $this->assertContains('isAdmin', $routes->first()->gatherMiddleware());
    }

    public function test_guest_diarahkan_ke_login_saat_export(): void
    {
        $this->buatPesanan();

        $response = $this->get('/admin/orders/export');

        $response->assertRedirect(route('login'));
        $this->assertStringNotContainsString('attachment', (string) $response->headers->get('content-disposition'));
    }

    public function test_buyer_diarahkan_ke_beranda_dengan_pesan_saat_export(): void
    {
        $order = $this->buatPesanan();

        $response = $this->actingAs($order->user)->get('/admin/orders/export');

        $response->assertRedirect(route('home'))
            ->assertSessionHas('error', 'Halaman tersebut khusus admin.');
        $this->assertStringNotContainsString('attachment', (string) $response->headers->get('content-disposition'));

        $this->followingRedirects()->actingAs($order->user)->get('/admin/orders/export')
            ->assertSee('Halaman tersebut khusus admin.');
    }

    public function test_admin_bisa_mengunduh_excel_pesanan(): void
    {
        $this->buatPesanan();
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.orders.export'));

        $response->assertOk()->assertDownload();
        $this->assertStringContainsString('.xlsx', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('spreadsheetml', $response->headers->get('content-type'));

        // Isi file: judul kolom dan data pembeli sesuai OrdersExport
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($response->getFile()->getPathname()));
        $isi = $zip->getFromName('xl/sharedStrings.xml');
        $zip->close();
        $this->assertStringContainsString('Nama Pembeli', $isi);
        $this->assertStringContainsString('Budi Pembeli', $isi);
        $this->assertStringContainsString('081234567890', $isi);
    }
}
