<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// BAB 5 (CRUD) + BAB 6 (flash message, validasi, pagination)
class BrandController extends Controller
{
    public function index()
    {
        $brands = Brand::withCount('cars')->orderBy('name')->paginate(10);

        return view('admin.brands.index', compact('brands'));
    }

    public function create()
    {
        return view('admin.brands.form', ['brand' => new Brand]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:50|unique:brands,name']);
        Brand::create($data);

        return redirect()->route('admin.brands.index')
            ->with('success', 'Merek berhasil ditambahkan.');
    }

    public function edit(Brand $brand)
    {
        return view('admin.brands.form', compact('brand'));
    }

    public function update(Request $request, Brand $brand)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('brands', 'name')->ignore($brand->id)],
        ]);
        $brand->update($data);

        return redirect()->route('admin.brands.index')
            ->with('success', 'Merek berhasil diperbarui.');
    }

    public function destroy(Brand $brand)
    {
        if ($brand->cars()->exists()) {
            return back()->with('error', 'Merek masih dipakai oleh data mobil, tidak bisa dihapus.');
        }

        $brand->delete();

        return back()->with('success', 'Merek berhasil dihapus.');
    }
}
