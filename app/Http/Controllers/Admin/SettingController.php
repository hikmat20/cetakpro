<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public const COURIERS = ['jne' => 'JNE', 'sicepat' => 'SiCepat', 'jnt' => 'J&T', 'tiki' => 'TIKI', 'anteraja' => 'AnterAja', 'pos' => 'POS Indonesia', 'ninja' => 'Ninja Xpress', 'lion' => 'Lion Parcel'];

    public function edit()
    {
        return view('admin.settings.edit', [
            'couriers' => self::COURIERS,
            'active' => array_map('trim', explode(',', (string) config('shop.rajaongkir.couriers'))),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'shop_name' => ['required', 'string', 'max:60'],
            'whatsapp' => ['nullable', 'string', 'max:20'],
            'service_fee' => ['required', 'integer', 'min:0', 'max:100000'],
            'payment_expiry_hours' => ['required', 'integer', 'min:1', 'max:168'],
            'rajaongkir_origin' => ['nullable', 'string', 'max:20'],
            'rajaongkir_origin_label' => ['nullable', 'string', 'max:120'],
            'couriers' => ['nullable', 'array'],
            'couriers.*' => ['in:'.implode(',', array_keys(self::COURIERS))],
        ], ['required' => ':attribute wajib diisi.'], ['shop_name' => 'Nama toko', 'service_fee' => 'Biaya layanan', 'payment_expiry_hours' => 'Batas bayar']);

        $data['rajaongkir_couriers'] = implode(',', $data['couriers'] ?? []);
        unset($data['couriers']);
        Setting::put($data);

        return back()->with('toast', 'Pengaturan tersimpan.');
    }
}
