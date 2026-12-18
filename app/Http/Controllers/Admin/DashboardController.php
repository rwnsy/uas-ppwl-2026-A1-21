<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $statistik = [
            'mobil'          => Car::count(),
            'tersedia'       => Car::where('status', 'tersedia')->count(),
            'pesanan_baru'   => Order::where('status', 'Pending')->count(),
            'buyer'          => User::where('role', 'buyer')->count(),
            'nilai_tersedia' => Car::where('status', 'tersedia')->sum('price'),
        ];

        $pesananTerbaru = Order::with('user', 'car.brand')->latest()->take(5)->get();
        $notifikasi = $request->user()->notifications()->latest()->take(8)->get();

        return view('admin.dashboard', compact('statistik', 'pesananTerbaru', 'notifikasi'));
    }
}
