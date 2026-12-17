<?php

namespace App\Services\Shipping;

/** Sumber tarif ongkir. Ganti lewat SHIPPING_PROVIDER di .env. */
interface ShippingProvider
{
    /** true bila alamat dipilih lewat pencarian destinasi (RajaOngkir), false bila memakai pilihan provinsi/kota tetap. */
    public function isLive(): bool;

    /**
     * Cari kecamatan/kota/kode pos.
     *
     * @return array<int, array{id:string,label:string,province:string,city:string,district:string,zip:string}>
     */
    public function searchDestinations(string $query): array;

    /**
     * Opsi pengiriman. "code" unik per layanan dan dipakai ulang saat checkout.
     *
     * @param  array{destination?:string|null, city?:string|null}  $address
     * @return array<int, array{code:string,label:string,description:string,price:int}>
     *
     * @throws ShippingUnavailable
     */
    public function rates(array $address, int $weightGrams): array;
}
