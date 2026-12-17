<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
    }

    private function add(string $slug, array $extra = [])
    {
        return $this->post('/keranjang', array_merge([
            'product' => $slug, 'material' => 0, 'finish' => 0, 'quantity' => 0, 'action' => 'add',
        ], $extra));
    }

    public function test_keranjang_kosong(): void
    {
        $this->get('/keranjang')->assertOk()->assertSee('Keranjang Anda masih kosong');
    }

    public function test_tambah_produk_menghitung_harga_di_server(): void
    {
        $this->from('/produk/kartu-nama')
            ->add('kartu-nama', ['material' => 1, 'finish' => 1, 'quantity' => 1])
            ->assertRedirect('/produk/kartu-nama')
            ->assertSessionHas('toast');

        $this->get('/keranjang')
            ->assertOk()
            ->assertSee('Kartu Nama Premium')
            ->assertSee('Ivory 310 gsm')
            ->assertSee('Rp 111.000');
    }

    public function test_pilihan_tidak_valid_ditolak(): void
    {
        $this->add('kartu-nama', ['material' => 9])->assertStatus(422);
        $this->add('produk-tidak-ada')->assertSessionHasErrors('product');
    }

    public function test_pilih_dan_hapus_produk(): void
    {
        $this->add('kartu-nama');
        $this->add('kaos-dtf');

        $ids = collect(session('cart.items'))->pluck('id');
        $this->assertCount(2, $ids);

        // Hanya baris pertama yang dicentang
        $this->post('/keranjang/pilih', ['selected' => [$ids[0]]])->assertRedirect('/keranjang');
        $this->get('/keranjang')->assertSee('1 dari 2');

        // Hapus yang dipilih menyisakan kaos
        $this->post('/keranjang/hapus-terpilih')->assertRedirect('/keranjang');
        $this->assertCount(1, session('cart.items'));

        $this->post('/keranjang/'.session('cart.items')[0]['id'].'/hapus');
        $this->get('/keranjang')->assertSee('Keranjang Anda masih kosong');
    }

    public function test_beli_sekarang_hanya_memilih_produk_itu(): void
    {
        $this->add('kartu-nama');
        $this->add('kaos-dtf', ['action' => 'buy'])->assertRedirect('/checkout');

        $selected = collect(session('cart.items'))->where('selected', true);
        $this->assertCount(1, $selected);
        $this->assertSame(Product::where('slug', 'kaos-dtf')->value('id'), $selected->first()['product_id']);
    }

    public function test_checkout_tanpa_produk_terpilih_menampilkan_pesan_kosong(): void
    {
        $this->get('/checkout')->assertOk()->assertSee('Keranjang Anda masih kosong');

        $this->add('kartu-nama');
        $this->get('/checkout')->assertOk()->assertSee('Checkout')->assertSee('Kartu Nama Premium');
    }

    public function test_upload_file_desain(): void
    {
        Storage::fake('local');

        $this->add('kartu-nama', ['design' => UploadedFile::fake()->create('desain.pdf', 200, 'application/pdf')])
            ->assertSessionHasNoErrors();

        $row = session('cart.items')[0];
        $this->assertSame('desain.pdf', $row['file_name']);
        Storage::disk('local')->assertExists($row['file_path']);

        $this->add('kartu-nama', ['design' => UploadedFile::fake()->create('virus.exe', 10)])
            ->assertSessionHasErrors('design');
    }
}
