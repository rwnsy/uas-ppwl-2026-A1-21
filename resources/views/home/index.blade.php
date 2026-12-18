@extends('layouts.app')

@section('title', 'Katalog Mobil')

@section('content')
@include('partials.flash')

<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
    <div>
        <h3 class="mb-0">Katalog Mobil</h3>
        <p class="text-muted mb-0">Pilih mobil impian Anda. Login untuk memesan.</p>
    </div>

    {{-- BAB 6: fitur pencarian & filter --}}
    <form method="GET" action="{{ route('home') }}" class="d-flex flex-wrap gap-2">
        <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari mobil / merek...">
        <select name="merek" class="form-select w-auto">
            <option value="">Semua merek</option>
            @foreach ($brands as $brand)
                <option value="{{ $brand->slug }}" @selected(request('merek') === $brand->slug)>{{ $brand->name }}</option>
            @endforeach
        </select>
        <select name="transmisi" class="form-select w-auto">
            <option value="">Semua transmisi</option>
            @foreach (\App\Models\Car::TRANSMISI as $t)
                <option @selected(request('transmisi') === $t)>{{ $t }}</option>
            @endforeach
        </select>
        <button class="btn btn-primary"><i class="bi bi-search"></i> Cari</button>
        @if (request()->hasAny(['q', 'merek', 'transmisi']))
            <a href="{{ route('home') }}" class="btn btn-outline-secondary">Reset</a>
        @endif
    </form>
</div>

<div class="row g-4">
    @forelse ($cars as $car)
        <div class="col-sm-6 col-lg-4">
            <div class="card h-100 shadow-sm border-0">
                <a href="{{ route('cars.show', $car) }}">
                    <img src="{{ $car->photo_url }}" class="card-img-top" alt="{{ $car->nama_lengkap }}" loading="lazy">
                </a>
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <h5 class="card-title mb-1">{{ $car->nama_lengkap }}</h5>
                        @include('partials.status-mobil', ['status' => $car->status])
                    </div>
                    <p class="text-muted small mb-2">
                        {{ $car->year }} &middot; {{ number_format($car->mileage, 0, ',', '.') }} km &middot; {{ $car->transmission }} &middot; {{ $car->fuel }}
                    </p>
                    {{-- BAB 6: format rupiah memakai helper rupiah() --}}
                    <h5 class="text-primary mb-0">{{ rupiah($car->price) }}</h5>
                </div>
                <div class="card-footer bg-white border-0 pb-3">
                    <a href="{{ route('cars.show', $car) }}" class="btn btn-outline-primary w-100">Lihat Detail</a>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="alert alert-info">Mobil yang Anda cari tidak ditemukan.</div>
        </div>
    @endforelse
</div>

<div class="mt-4">{{ $cars->links() }}</div>
@endsection
