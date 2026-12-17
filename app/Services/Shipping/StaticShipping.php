<?php

namespace App\Services\Shipping;

/** Tarif tetap dari config/shop.php. Untuk pengembangan dan uji coba. */
class StaticShipping implements ShippingProvider
{
    public function isLive(): bool
    {
        return false;
    }

    public function searchDestinations(string $query): array
    {
        return [];
    }

    public function rates(array $address, int $weightGrams): array
    {
        $city = $address['city'] ?? null;

        return collect(config('shop.couriers'))
            ->filter(fn ($c) => ! isset($c['cities']) || ($city !== null && in_array($city, $c['cities'], true)))
            ->map(fn ($c) => [
                'code' => $c['code'],
                'label' => $c['label'],
                'description' => $c['description'],
                'price' => (int) $c['price'],
            ])
            ->values()
            ->all();
    }
}
