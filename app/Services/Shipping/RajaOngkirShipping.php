<?php

namespace App\Services\Shipping;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * RajaOngkir (Komerce): https://rajaongkir.komerce.id/api/v1
 * Header "key". Pencarian: GET destination/domestic-destination?search=.
 * Tarif: POST calculate/domestic-cost (origin, destination, weight gram, courier), form-urlencoded.
 * Satu permintaan per kurir agar tidak bergantung pada format multi-kurir.
 */
class RajaOngkirShipping implements ShippingProvider
{
    public function isLive(): bool
    {
        return true;
    }

    public function searchDestinations(string $query): array
    {
        $query = trim($query);

        if (mb_strlen($query) < 3) {
            return [];
        }

        return Cache::remember('ro:dest:'.md5(mb_strtolower($query)), now()->addDay(), function () use ($query) {
            $response = $this->client()->get('destination/domestic-destination', ['search' => $query, 'limit' => 10, 'offset' => 0]);

            if ($response->failed()) {
                throw new ShippingUnavailable('Pencarian lokasi gagal ('.$response->status().').');
            }

            return collect($response->json('data', []))->map(fn ($d) => [
                'id' => (string) $d['id'],
                'label' => (string) ($d['label'] ?? ''),
                'province' => (string) ($d['province_name'] ?? ''),
                'city' => (string) ($d['city_name'] ?? ''),
                'district' => (string) ($d['district_name'] ?? ''),
                'zip' => (string) ($d['zip_code'] ?? ''),
            ])->values()->all();
        });
    }

    public function rates(array $address, int $weightGrams): array
    {
        $destination = $address['destination'] ?? null;
        $origin = config('shop.rajaongkir.origin');

        if (! $destination || ! $origin) {
            throw new ShippingUnavailable('Lokasi tujuan atau asal belum diatur.');
        }

        $weight = max(1, $weightGrams);
        $couriers = array_values(array_filter(array_map('trim', explode(',', (string) config('shop.rajaongkir.couriers')))));

        return Cache::remember("ro:rates:$origin:$destination:$weight:".implode('-', $couriers), now()->addMinutes(10), function () use ($couriers, $origin, $destination, $weight) {
            try {
                $responses = Http::pool(fn (Pool $pool) => array_map(
                    fn ($c) => $pool->as($c)->withHeaders(['key' => (string) config('shop.rajaongkir.key')])
                        ->timeout(10)->asForm()
                        ->post(rtrim(config('shop.rajaongkir.base_url'), '/').'/calculate/domestic-cost', [
                            'origin' => $origin, 'destination' => $destination, 'weight' => $weight, 'courier' => $c,
                        ]),
                    $couriers
                ));
            } catch (ConnectionException $e) {
                throw new ShippingUnavailable('Layanan ongkir tidak terjangkau.', 0, $e);
            }

            $options = [];
            $reached = false;

            foreach ($responses as $response) {
                if (! $response instanceof \Illuminate\Http\Client\Response) {
                    continue;
                }
                // 400 "rate not found" dan 422 kurir tidak valid: lewati kurir itu saja.
                if ($response->successful() || in_array($response->status(), [400, 422], true)) {
                    $reached = true;
                }
                foreach ($response->successful() ? $response->json('data', []) : [] as $row) {
                    if (! isset($row['cost'])) {
                        continue;
                    }
                    $code = strtolower($row['code'] ?? '').'-'.($row['service'] ?? '');
                    $etd = trim((string) ($row['etd'] ?? ''));
                    $options[$code] = [
                        'code' => $code,
                        'label' => strtoupper($row['code'] ?? '').' '.($row['service'] ?? ''),
                        'description' => trim(($row['description'] ?? '').($etd !== '' ? ' · estimasi '.$etd : '')),
                        'price' => (int) $row['cost'],
                    ];
                }
            }

            if (! $reached) {
                throw new ShippingUnavailable('Layanan ongkir tidak merespons.');
            }

            return collect($options)->sortBy('price')->values()->all();
        });
    }

    private function client(): PendingRequest
    {
        return Http::withHeaders(['key' => (string) config('shop.rajaongkir.key')])
            ->baseUrl(rtrim(config('shop.rajaongkir.base_url'), '/'))
            ->timeout(10);
    }
}
