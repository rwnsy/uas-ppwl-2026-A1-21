<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Car;
use App\Models\CarPhoto;
use Illuminate\Http\Request;

// Sisi GUEST (tanpa login): daftar mobil, detail mobil, dan galeri.
class HomeController extends Controller
{
    // BAB 5 (Read) + BAB 6 (pencarian & pagination)
    public function index(Request $request)
    {
        $cars = Car::with('brand')
            ->cari($request->q)
            ->when($request->merek, fn ($q, $slug) => $q->whereHas('brand', fn ($b) => $b->where('slug', $slug)))
            ->when($request->transmisi, fn ($q, $t) => $q->where('transmission', $t))
            ->orderByRaw("CASE WHEN status = 'tersedia' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(6)
            ->withQueryString();

        $brands = Brand::orderBy('name')->get();

        return view('home.index', compact('cars', 'brands'));
    }

    // BAB 12: URL SEO, misalnya /mobil/toyota-avanza-g-2021
    public function show(Car $car)
    {
        $car->load('brand', 'photos');

        $sudahPesan = auth()->check()
            && $car->orders()->where('user_id', auth()->id())->exists();

        return view('home.show', compact('car', 'sudahPesan'));
    }

    // BAB 12: halaman galeri semua foto mobil (dengan lightbox)
    public function galeri(Request $request)
    {
        $photos = CarPhoto::with('car.brand')
            ->when($request->merek, fn ($q, $slug) => $q->whereHas('car.brand', fn ($b) => $b->where('slug', $slug)))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $brands = Brand::orderBy('name')->get();

        return view('home.galeri', compact('photos', 'brands'));
    }
}
