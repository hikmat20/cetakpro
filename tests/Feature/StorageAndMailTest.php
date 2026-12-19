<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Support\ProductImage;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorageAndMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_product_image_is_stored_on_public_disk(): void
    {
        Storage::fake('public');
        $this->seed(CatalogSeeder::class);
        $owner = User::factory()->create(['role' => 'owner']);

        $this->actingAs($owner)->post('/admin/produk', [
            'name' => 'Stiker Bulat Uji', 'category_id' => Category::first()->id, 'price' => 15000,
            'spec' => 'Vinyl · 50 pcs', 'image' => UploadedFile::fake()->image('stiker.png', 600, 600),
            'is_active' => 1,
        ])->assertRedirect();

        $product = Product::where('name', 'Stiker Bulat Uji')->firstOrFail();
        Storage::disk('public')->assertExists('produk/'.$product->image);
        $this->assertFileDoesNotExist(public_path('images/produk/'.$product->image));
        $this->assertStringContainsString('/storage/produk/'.$product->image, $product->imageUrl());
    }

    public function test_bundled_sample_images_still_resolve_from_public_folder(): void
    {
        Storage::fake('public');

        $this->assertStringEndsWith('/images/produk/p-banner.svg', ProductImage::url('p-banner.svg'));
        $this->assertTrue(ProductImage::exists('p-banner.svg'));
        $this->assertFalse(ProductImage::exists('tidak-ada.png'));
    }

    public function test_too_large_upload_returns_to_form_with_message(): void
    {
        $this->seed(CatalogSeeder::class);
        $back = url('/produk/'.Product::first()->slug);

        // Melebihi post_max_size: PHP membuang isian, Laravel melempar PostTooLargeException.
        $response = $this->call('POST', '/keranjang', [], [], [], ['CONTENT_LENGTH' => 60 * 1024 * 1024, 'HTTP_REFERER' => $back]);

        $response->assertRedirect($back);
        $this->assertSame(['File terlalu besar. Maksimal 50 MB per unggahan.'], session('errors')->get('design'));
    }

    public function test_mail_test_command_sends_message(): void
    {
        config(['mail.default' => 'array', 'mail.from.address' => 'halo@cetakpro.test']);

        $this->artisan('mail:test', ['to' => 'pemilik@example.com'])
            ->expectsOutputToContain('Email uji dikirim ke pemilik@example.com')
            ->assertSuccessful();

        $messages = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $this->assertSame('pemilik@example.com', $messages->first()->getEnvelope()->getRecipients()[0]->getAddress());
    }

    public function test_monitoring_flags_log_mailer_in_production(): void
    {
        config(['mail.default' => 'log']);
        $this->app['env'] = 'production';
        $owner = User::factory()->create(['role' => 'owner']);

        $this->actingAs($owner)->get('/admin/monitoring?tab=internal')
            ->assertOk()
            ->assertSee('Email hanya ditulis ke log');
    }
}
