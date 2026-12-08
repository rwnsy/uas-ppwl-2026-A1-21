@extends('layouts.app')

{{-- BAB 12 (SEO): judul & deskripsi halaman diambil dari data mobil --}}
@section('title', $car->nama_lengkap.' '.$car->year)
@section('meta_description', 'Jual '.$car->nama_lengkap.' '.$car->year.' harga '.rupiah($car->price).'. '.str($car->description)->limit(120))

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/lightbox2@2.11.5/dist/css/lightbox.min.css" rel="stylesheet">
@endpush
@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/lightbox2@2.11.5/dist/js/lightbox-plus-jquery.min.js"></script>
@endpush

@section('content')
@include('partials.flash')

<nav class="mb-3 small">
    <a href="{{ route('home') }}">Katalog</a> / {{ $car->nama_lengkap }}
</nav>

<div class="row g-4">
    <div class="col-lg-7">
        {{-- BAB 12: lightbox, klik foto untuk memperbesar --}}
        <a href="{{ $car->photo_url }}" data-lightbox="mobil" data-title="{{ $car->nama_lengkap }}">
            <img src="{{ $car->photo_url }}" class="img-fluid rounded shadow-sm w-100 thumb" alt="{{ $car->nama_lengkap }}">
        </a>

        @if ($car->photos->count())
            <div class="row g-2 mt-1">
                @foreach ($car->photos as $photo)
                    <div class="col-3">
                        <a href="{{ $photo->url }}" data-lightbox="mobil" data-title="{{ $photo->caption }}">
                            <img src="{{ $photo->url }}" class="rounded thumb" alt="{{ $photo->caption }}" loading="lazy">
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <span class="text-muted">{{ $car->brand->name }}</span>
                    @include('partials.status-mobil', ['status' => $car->status])
                </div>
                <h3>{{ $car->name }}</h3>
                <h3 class="text-primary">{{ rupiah($car->price) }}</h3>

                <table class="table table-sm mt-3 mb-0">
                    <tr><th class="w-50">Tahun</th><td>{{ $car->year }}</td></tr>
                    <tr><th>Kilometer</th><td>{{ number_format($car->mileage, 0, ',', '.') }} km</td></tr>
                    <tr><th>Transmisi</th><td>{{ $car->transmission }}</td></tr>
                    <tr><th>Bahan bakar</th><td>{{ $car->fuel }}</td></tr>
                    <tr><th>Warna</th><td>{{ $car->color ?? '-' }}</td></tr>
                    {{-- BAB 6: format tanggal Indonesia --}}
                    <tr><th>Mulai dijual</th><td>{{ tanggal($car->listed_at) }}</td></tr>
                </table>
            </div>
        </div>

        {{-- Form pemesanan: tampil berbeda untuk guest, buyer, dan admin --}}
        <div class="card shadow-sm border-0 mt-3">
            <div class="card-body">
                @guest
                    <p class="mb-2">Tertarik dengan mobil ini?</p>
                    <a href="{{ route('login') }}" class="btn btn-primary w-100">Login untuk Memesan</a>
                @else
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.cars.edit', $car) }}" class="btn btn-warning w-100"><i class="bi bi-pencil"></i> Edit Mobil Ini</a>
                    @elseif ($sudahPesan)
                        <div class="alert alert-info mb-0">Anda sudah memesan mobil ini.
                            <a href="{{ route('buyer.orders.index') }}">Lihat status pesanan</a>.</div>
                    @elseif (! $car->isTersedia())
                        <div class="alert alert-secondary mb-0">Mobil ini sudah tidak tersedia.</div>
                    @else
                        <h5>Pesan Mobil Ini</h5>
                        @include('partials.errors')
                        <form action="{{ route('buyer.orders.store', $car) }}" method="POST" enctype="multipart/form-data"=>
                            @csrf
                            <div class="mb-2">
                                <label class="form-label">No. HP / WhatsApp</label>
                                <input type="text" name="phone" value="{{ old('phone', auth()->user()->phone) }}" class="form-control" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Foto/scan KTP <small class="text-muted">(pdf/jpg/png, maks 2 MB)</small></label>
                                <input type="file" name="document" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Catatan <small class="text-muted">(opsional)</small></label>
                                <textarea name="note" rows="2" class="form-control" placeholder="Misal: ingin survei hari Sabtu">{{ old('note') }}</textarea>
                            </div>
                            <button class="btn btn-primary w-100"><i class="bi bi-cart-check"></i> Kirim Pesanan</button>
                        </form>
                    @endif
                @endguest
            </div>
        </div>
    </div>
</div>

@if ($car->description)
    <div class="card shadow-sm border-0 mt-4">
        <div class="card-body">
            <h5>Deskripsi</h5>
            <p class="mb-0">{!! nl2br(e($car->description)) !!}</p>
        </div>
    </div>
@endif
@endsection
