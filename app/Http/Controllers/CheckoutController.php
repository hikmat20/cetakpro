<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\OrderService;
use App\Support\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    private const PHONE = '/^[0-9+\s-]{9,16}$/';

    public function show(Cart $cart)
    {
        $items = $cart->selected();

        if ($items->isEmpty()) {
            return view('checkout.empty', ['hasCart' => $cart->count() > 0]);
        }

        return view('checkout.show', [
            'items' => $items,
            'others' => $cart->count() - $items->count(),
            'couriers' => config('shop.couriers'),
            'methods' => config('shop.payment_methods'),
            'regions' => config('shop.regions'),
            'fee' => (int) config('shop.service_fee'),
            'quote' => OrderService::quote($items, config('shop.couriers.0.code')),
        ]);
    }

    public function store(Request $request, Cart $cart, OrderService $orders)
    {
        $items = $cart->selected();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index');
        }

        $data = $request->validate($this->rules(), $this->messages(), $this->attributes());

        $this->checkRegion($data);

        if (filled($data['promo'] ?? null) && OrderService::promoPercent($data['promo']) === null) {
            throw ValidationException::withMessages(['promo' => 'Kode promo tidak valid.']);
        }

        $order = DB::transaction(function () use ($data, $items, $orders, $cart) {
            $user = Auth::user() ?? User::create([
                'name' => $data['nama'],
                'email' => $data['email'],
                'phone' => $data['wa'],
                'password' => $data['sandi'],
            ]);

            $order = $orders->place($user, $items, $data);
            $cart->removeSelected();

            return $order;
        });

        if (! Auth::check()) {
            Auth::login($order->user);
            $request->session()->regenerate();
        }

        return redirect()->route('payments.show', $order);
    }

    /** Cek kode promo untuk tampilan ringkasan biaya (JSON). */
    public function promo(Request $request)
    {
        $percent = OrderService::promoPercent($request->input('code'));

        return response()->json($percent === null
            ? ['valid' => false, 'message' => 'Kode tidak valid']
            : ['valid' => true, 'percent' => $percent, 'message' => 'Kode dipakai: diskon '.$percent.'%']);
    }

    private function rules(): array
    {
        $rules = [
            'penerima' => ['required', 'string', 'max:100'],
            'hp' => ['required', 'regex:'.self::PHONE],
            'prov' => ['required', Rule::in(array_keys(config('shop.regions')))],
            'kota' => ['required', 'string', 'max:100'],
            'kec' => ['required', 'string', 'max:100'],
            'pos' => ['required', 'digits:5'],
            'almt' => ['required', 'string', 'max:500'],
            'kurir' => ['required', Rule::in(array_column(config('shop.couriers'), 'code'))],
            'bayar' => ['required', Rule::in(array_keys(config('shop.payment_methods')))],
            'promo' => ['nullable', 'string', 'max:30'],
            'agree' => ['accepted'],
        ];

        if (! Auth::check()) {
            $rules += [
                'nama' => ['required', 'string', 'max:100'],
                'email' => ['required', 'email', 'max:150', 'unique:users,email'],
                'wa' => ['required', 'regex:'.self::PHONE],
                'sandi' => ['required', 'string', 'min:8', 'max:100'],
            ];
        }

        return $rules;
    }

    private function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'email' => 'Masukkan email yang valid.',
            'email.unique' => 'Email ini sudah terdaftar. Masuk dulu untuk melanjutkan.',
            'regex' => 'Masukkan nomor yang valid.',
            'digits' => ':attribute harus 5 digit.',
            'sandi.min' => 'Kata sandi minimal 8 karakter.',
            'in' => ':attribute tidak valid.',
            'max' => ':attribute terlalu panjang.',
            'agree.accepted' => 'Anda perlu menyetujui syarat & ketentuan.',
        ];
    }

    private function attributes(): array
    {
        return [
            'penerima' => 'Nama penerima', 'hp' => 'No. HP penerima', 'prov' => 'Provinsi',
            'kota' => 'Kota / kabupaten', 'kec' => 'Kecamatan', 'pos' => 'Kode pos',
            'almt' => 'Alamat lengkap', 'kurir' => 'Metode pengiriman', 'bayar' => 'Metode pembayaran',
            'nama' => 'Nama', 'email' => 'Email', 'wa' => 'No. WhatsApp', 'sandi' => 'Kata sandi',
        ];
    }

    /** Kota harus bagian dari provinsi yang dipilih, dan kurir same day hanya untuk kota tertentu. */
    private function checkRegion(array $data): void
    {
        if (! in_array($data['kota'], config('shop.regions.'.$data['prov'], []), true)) {
            throw ValidationException::withMessages(['kota' => 'Pilih kota yang sesuai dengan provinsi.']);
        }

        $courier = OrderService::courier($data['kurir']);

        if (isset($courier['cities']) && ! in_array($data['kota'], $courier['cities'], true)) {
            throw ValidationException::withMessages(['kurir' => $courier['label'].' hanya tersedia untuk '.implode(', ', $courier['cities']).'.']);
        }
    }
}
