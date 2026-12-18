<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Promo;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PromoController extends Controller
{
    public function index()
    {
        return view('admin.promos.index', ['promos' => Promo::latest()->get()]);
    }

    public function store(Request $request)
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        $data = $request->validate([
            'code' => ['required', 'alpha_num', 'max:30', Rule::unique('promos', 'code')],
            'percent' => ['required', 'integer', 'min:1', 'max:90'],
            'min_subtotal' => ['nullable', 'integer', 'min:0'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:today'],
        ], ['required' => ':attribute wajib diisi.', 'unique' => 'Kode ini sudah ada.', 'alpha_num' => 'Kode hanya huruf dan angka.'], ['code' => 'Kode', 'percent' => 'Diskon']);

        Promo::create($data + ['min_subtotal' => 0, 'is_active' => true]);

        return back()->with('toast', 'Kode promo dibuat.');
    }

    public function toggle(Promo $promo)
    {
        $promo->update(['is_active' => ! $promo->is_active]);

        return back()->with('toast', $promo->is_active ? 'Kode promo aktif.' : 'Kode promo dinonaktifkan.');
    }
}
