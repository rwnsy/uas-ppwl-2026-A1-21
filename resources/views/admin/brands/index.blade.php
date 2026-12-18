@extends('layouts.app')

@section('title', 'Merek Mobil')

@section('content')
@include('partials.flash')

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Merek Mobil</h3>
    <a href="{{ route('admin.brands.create') }}" class="btn btn-primary"><i class="bi bi-plus"></i> Tambah Merek</a>
</div>

<div class="card shadow-sm border-0">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>#</th><th>Merek</th><th>Slug</th><th>Jumlah mobil</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
            @forelse ($brands as $brand)
                <tr>
                    <td>{{ $brands->firstItem() + $loop->index }}</td>
                    <td>{{ $brand->name }}</td>
                    <td><code>{{ $brand->slug }}</code></td>
                    <td>{{ $brand->cars_count }}</td>
                    <td class="text-end">
                        <a href="{{ route('admin.brands.edit', $brand) }}" class="btn btn-sm btn-outline-warning">Edit</a>
                        <form action="{{ route('admin.brands.destroy', $brand) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Hapus merek {{ $brand->name }}?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada merek.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $brands->links() }}</div>
@endsection
