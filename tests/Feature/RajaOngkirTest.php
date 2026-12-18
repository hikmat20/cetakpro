<?php

namespace Tests\Feature;

use App\Models\Order;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RajaOngkirTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
        Mail::fake();
        Cache::flush();
        config([
            'shop.shipping' => 'rajaongkir',
            'shop.rajaongkir.key' => 'kunci-uji',
            'shop.rajaongkir.origin' => '1000',
            'shop.rajaongkir.couriers' => 'jne,jnt',
        ]);
    }

    private function fakeApi(): void
    {
        Http::fake([
            '*/destination/domestic-destination*' => Http::response(['data' => [[
                'id' => 3, 'label' => 'DAGO, COBLONG, BANDUNG, JAWA BARAT, 40132', 'province_name' => 'JAWA BARAT',
                'city_name' => 'BANDUNG', 'district_name' => 'COBLONG', 'subdistrict_name' => 'DAGO', 'zip_code' => '40132',
            ]]]),
            '*/calculate/domestic-cost' => fn (Request $r) => $r['courier'] === 'jne'
                ? Http::response(['data' => [
                    ['name' => 'JNE', 'code' => 'jne', 'service' => 'REG', 'description' => 'Layanan Reguler', 'cost' => 21000, 'etd' => '2-3 day'],
                    ['name' => 'JNE', 'code' => 'jne', 'service' => 'YES', 'description' => 'Yakin Esok Sampai', 'cost' => 38000, 'etd' => '1 day'],
                ]])
                : Http::response(['meta' => ['message' => 'rate not found', 'code' => 400, 'status' => 'error'], 'data' => null], 400),
        ]);
    }

    private function addToCart(): void
    {
        $this->post('/keranjang', ['product' => 'kartu-nama', 'material' => 0, 'finish' => 0, 'quantity' => 0, 'action' => 'add']);
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'penerima' => 'Budi', 'hp' => '081234567890', 'dest' => '3', 'prov' => 'JAWA BARAT', 'kota' => 'BANDUNG',
            'kec' => 'COBLONG', 'pos' => '40132', 'almt' => 'Jl. Dago 1', 'kurir' => 'jne-REG', 'bayar' => 'va', 'agree' => '1',
            'nama' => 'Budi', 'email' => 'budi@example.com', 'wa' => '081234567890', 'sandi' => 'rahasia123',
        ], $override);
    }

    public function test_pencarian_lokasi(): void
    {
        $this->fakeApi();

        $this->getJson('/checkout/lokasi?q=coblong')->assertOk()
            ->assertJsonPath('data.0.id', '3')
            ->assertJsonPath('data.0.city', 'BANDUNG')
            ->assertJsonPath('data.0.zip', '40132');

        Http::assertSent(fn (Request $r) => $r->hasHeader('key', 'kunci-uji') && str_contains($r->url(), 'search=coblong'));
        $this->getJson('/checkout/lokasi?q=co')->assertOk()->assertJsonPath('data', []);
    }

    public function test_opsi_kurir_diurutkan_dan_kurir_tanpa_tarif_dilewati(): void
    {
        $this->fakeApi();
        $this->addToCart();

        $this->getJson('/checkout/ongkir?dest=3')->assertOk()
            ->assertJsonPath('weight', 500)
            ->assertJsonPath('data.0.code', 'jne-REG')
            ->assertJsonPath('data.0.price', 21000)
            ->assertJsonPath('data.1.code', 'jne-YES')
            ->assertJsonCount(2, 'data');

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'calculate/domestic-cost')
            && (string) $r['origin'] === '1000' && (string) $r['destination'] === '3' && (string) $r['weight'] === '500');
    }

    public function test_api_ongkir_mati_menghasilkan_pesan_bukan_error(): void
    {
        Http::fake(['*' => Http::response('', 500)]);
        $this->addToCart();

        $this->getJson('/checkout/ongkir?dest=3')->assertStatus(503)->assertJsonStructure(['message']);
    }

    public function test_checkout_memakai_harga_dari_api_bukan_dari_browser(): void
    {
        $this->fakeApi();
        $this->addToCart();

        $this->post('/checkout', $this->payload(['kurir_price' => 1]))->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame(21000, $order->shipping_cost);
        $this->assertSame('JNE REG', $order->courier_label);
        $this->assertSame('3', $order->destination_id);
        $this->assertSame(500, $order->weight);
        $this->assertSame(45000 + 21000 + 2500, $order->total);
    }

    public function test_kurir_yang_tidak_ada_atau_tujuan_kosong_ditolak(): void
    {
        $this->fakeApi();
        $this->addToCart();

        $this->post('/checkout', $this->payload(['kurir' => 'jne-OKE']))->assertSessionHasErrors('kurir');
        $this->post('/checkout', $this->payload(['dest' => '']))->assertSessionHasErrors('dest');
        $this->assertSame(0, Order::count());
    }

    public function test_checkout_saat_api_ongkir_mati_tidak_membuat_pesanan(): void
    {
        Http::fake(['*' => Http::response('', 500)]);
        $this->addToCart();

        $this->post('/checkout', $this->payload())->assertSessionHasErrors('kurir');
        $this->assertSame(0, Order::count());
    }

    public function test_halaman_checkout_menampilkan_pencarian_lokasi(): void
    {
        $this->addToCart();

        $this->get('/checkout')->assertOk()->assertSee('Cari kecamatan, kota, atau kode pos')->assertSee('Pilih lokasi tujuan');
    }
}
