<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\OrderService;
use App\Services\Payment\PaymentGateway;
use App\Services\Payment\PaymentGatewayException;
use App\Services\Shipping\ShippingProvider;
use App\Services\Shipping\ShippingUnavailable;
use App\Support\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    private const PHONE = '/^[0-9+\s-]{9,16}$/';

    public function show(Cart $cart, ShippingProvider $shipping, PaymentGateway $gateway)
    {
        $items = $cart->selected();

        if ($items->isEmpty()) {
            return view('checkout.empty', ['hasCart' => $cart->count() > 0]);
        }

        // Mode statis menampilkan semua kurir sejak awal; mode live menunggu alamat dipilih.
        $couriers = $shipping->isLive() ? [] : config('shop.couriers');

        return view('checkout.show', [
            'items' => $items,
            'others' => $cart->count() - $items->count(),
            'couriers' => $couriers,
            'live' => $shipping->isLive(),
            'hosted' => $gateway->isHosted(),
            'methods' => config('shop.payment_methods'),
            'regions' => config('shop.regions'),
            'fee' => (int) config('shop.service_fee'),
            'quote' => OrderService::quote($items, (int) ($couriers[0]['price'] ?? 0)),
        ]);
    }

    public function store(Request $request, Cart $cart, OrderService $orders, ShippingProvider $shipping, PaymentGateway $gateway)
    {
        $items = $cart->selected();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index');
        }

        $data = $request->validate($this->rules($shipping, $gateway), $this->messages(), $this->attributes());

        if (filled($data['promo'] ?? null) && OrderService::promoPercent($data['promo'], (int) $items->sum('price')) === null) {
            throw ValidationException::withMessages(['promo' => 'Kode promo tidak valid atau belum memenuhi minimal belanja.']);
        }

        $weight = $this->weight($items);
        $data['weight'] = $weight;
        $data['destination'] = $data['dest'] ?? null;
        $data['shipping'] = $this->chooseRate($shipping, $data, $weight);

        try {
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
        } catch (PaymentGatewayException $e) {
            Log::error('Gateway pembayaran gagal: '.$e->getMessage());

            throw ValidationException::withMessages(['bayar' => 'Pembayaran belum bisa disiapkan. Coba lagi sebentar lagi.']);
        }

        if (! Auth::check()) {
            Auth::login($order->user);
            $request->session()->regenerate();
        }

        return redirect()->route('payments.show', $order);
    }

    /** Cek kode promo untuk tampilan ringkasan biaya (JSON). */
    public function promo(Request $request, Cart $cart)
    {
        $percent = OrderService::promoPercent($request->input('code'), (int) $cart->selected()->sum('price'));

        return response()->json($percent === null
            ? ['valid' => false, 'message' => 'Kode tidak valid atau belum memenuhi minimal belanja']
            : ['valid' => true, 'percent' => $percent, 'message' => 'Kode dipakai: diskon '.$percent.'%']);
    }

    /** Pencarian kecamatan/kota/kode pos (mode live). */
    public function locations(Request $request, ShippingProvider $shipping)
    {
        try {
            return response()->json(['data' => $shipping->searchDestinations((string) $request->query('q'))]);
        } catch (ShippingUnavailable $e) {
            Log::warning('Pencarian lokasi gagal: '.$e->getMessage());

            return response()->json(['message' => 'Pencarian lokasi sedang tidak tersedia.'], 503);
        }
    }

    /** Opsi kurir untuk lokasi tujuan dan berat produk terpilih (mode live). */
    public function rates(Request $request, Cart $cart, ShippingProvider $shipping)
    {
        $request->validate(['dest' => ['required', 'string', 'max:20']]);
        $weight = $this->weight($cart->selected());

        try {
            return response()->json(['data' => $shipping->rates(['destination' => $request->query('dest')], $weight), 'weight' => $weight]);
        } catch (ShippingUnavailable $e) {
            Log::warning('Ongkir gagal: '.$e->getMessage());

            return response()->json(['message' => 'Ongkir belum bisa dihitung. Coba lagi sebentar lagi.'], 503);
        }
    }

    /** Berat total (gram): berat per kategori bila diatur, selain itu berat bawaan. */
    private function weight(Collection $items): int
    {
        return (int) $items->sum(fn ($row) => (int) data_get($row['product']->category?->options, 'weight', config('shop.default_weight')));
    }

    /** Harga ongkir selalu diambil ulang dari provider, bukan dari kiriman browser. */
    private function chooseRate(ShippingProvider $shipping, array $data, int $weight): array
    {
        try {
            $rates = $shipping->rates(['destination' => $data['dest'] ?? null, 'city' => $data['kota']], $weight);
        } catch (ShippingUnavailable $e) {
            Log::warning('Ongkir gagal saat checkout: '.$e->getMessage());

            throw ValidationException::withMessages(['kurir' => 'Ongkir belum bisa dihitung. Coba lagi sebentar lagi.']);
        }

        $rate = collect($rates)->firstWhere('code', $data['kurir']);

        if (! $rate) {
            throw ValidationException::withMessages(['kurir' => 'Metode pengiriman ini tidak tersedia untuk alamat Anda.']);
        }

        return $rate;
    }

    private function rules(ShippingProvider $shipping, PaymentGateway $gateway): array
    {
        $rules = [
            'penerima' => ['required', 'string', 'max:100'],
            'hp' => ['required', 'regex:'.self::PHONE],
            'prov' => ['required', 'string', 'max:100'],
            'kota' => ['required', 'string', 'max:100'],
            'kec' => ['required', 'string', 'max:100'],
            'pos' => ['required', 'digits:5'],
            'almt' => ['required', 'string', 'max:500'],
            'kurir' => ['required', 'string', 'max:60'],
            'bayar' => $gateway->isHosted() ? ['nullable'] : ['required', Rule::in(array_keys(config('shop.payment_methods')))],
            'promo' => ['nullable', 'string', 'max:30'],
            'agree' => ['accepted'],
        ];

        if ($shipping->isLive()) {
            $rules['dest'] = ['required', 'string', 'max:20'];
        } else {
            $rules['prov'] = ['required', Rule::in(array_keys(config('shop.regions')))];
            $rules['kota'] = ['required', 'string', 'max:100', function ($attribute, $value, $fail) {
                if (! in_array($value, config('shop.regions.'.request('prov'), []), true)) {
                    $fail('Pilih kota yang sesuai dengan provinsi.');
                }
            }];
        }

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
            'dest.required' => 'Cari dan pilih kecamatan tujuan dari daftar.',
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
}
