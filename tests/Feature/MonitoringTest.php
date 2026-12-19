<?php

namespace Tests\Feature;

use App\Models\PageView;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MonitoringTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
        config(['shop.traffic.enabled' => true]);
    }

    public function test_storefront_visit_is_recorded_anonymously(): void
    {
        $this->withHeaders(['User-Agent' => self::BROWSER, 'Referer' => 'https://www.google.com/search?q=cetak', 'CF-IPCountry' => 'ID', 'CF-Connecting-IP' => '203.0.113.9'])
            ->get('/produk?utm_source=instagram')->assertOk();

        $view = PageView::sole();
        $this->assertSame('/produk', $view->path);
        $this->assertSame(200, $view->status);
        $this->assertSame('google.com', $view->referrer);
        $this->assertSame('instagram', $view->utm_source);
        $this->assertSame('mobile', $view->device);
        $this->assertSame('ID', $view->country);
        $this->assertSame(16, strlen($view->visitor));
        $this->assertNotNull($view->response_ms);
        // Tidak ada IP mentah yang tersimpan.
        $this->assertStringNotContainsString('203.0.113.9', json_encode($view->getAttributes()));
    }

    public function test_same_visitor_same_day_counts_once(): void
    {
        $headers = ['User-Agent' => self::BROWSER];
        $this->withHeaders($headers)->get('/')->assertOk();
        $this->withHeaders($headers)->get('/produk')->assertOk();

        $this->assertSame(2, PageView::count());
        $this->assertSame(1, PageView::distinct()->count('visitor'));
    }

    public function test_not_found_pages_are_recorded(): void
    {
        $this->withHeaders(['User-Agent' => self::BROWSER])->get('/tidak-ada-halaman-ini')->assertNotFound();

        $this->assertSame(404, PageView::sole()->status);
    }

    public function test_bots_admins_ajax_and_internal_routes_are_skipped(): void
    {
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1)'])->get('/')->assertOk();
        $this->withHeaders(['User-Agent' => self::BROWSER, 'X-Requested-With' => 'XMLHttpRequest'])->get('/');
        $this->withHeaders(['User-Agent' => self::BROWSER, 'Sec-Purpose' => 'prefetch'])->get('/');
        $this->withHeaders(['User-Agent' => self::BROWSER])->get('/sitemap.xml');

        $owner = User::factory()->create(['role' => 'owner']);
        $this->actingAs($owner)->withHeaders(['User-Agent' => self::BROWSER])->get('/')->assertOk();
        $this->get('/admin')->assertOk();

        $this->assertSame(0, PageView::count());
    }

    public function test_tracking_can_be_disabled(): void
    {
        config(['shop.traffic.enabled' => false]);
        $this->withHeaders(['User-Agent' => self::BROWSER])->get('/')->assertOk();

        $this->assertSame(0, PageView::count());
    }

    public function test_prune_removes_old_records(): void
    {
        config(['shop.traffic.retention_days' => 30]);
        $row = ['path' => '/', 'status' => 200, 'device' => 'desktop', 'visitor' => str_repeat('a', 16)];
        PageView::create($row + ['day' => now()->subDays(40)->toDateString(), 'viewed_at' => now()->subDays(40)]);
        PageView::create($row + ['day' => now()->toDateString(), 'viewed_at' => now()]);

        $this->artisan('traffic:prune')->assertSuccessful();

        $this->assertSame(1, PageView::count());
    }

    public function test_monitoring_page_is_owner_only(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $this->actingAs($operator)->get('/admin/monitoring')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/admin/monitoring')->assertForbidden();
    }

    public function test_internal_tab_shows_recorded_traffic_and_server_checks(): void
    {
        $this->withHeaders(['User-Agent' => self::BROWSER])->get('/produk')->assertOk();
        $this->withHeaders(['User-Agent' => self::BROWSER])->get('/salah-alamat')->assertNotFound();
        Cache::forever('monitor:scheduler', now()->toIso8601String());

        $owner = User::factory()->create(['role' => 'owner']);
        $this->actingAs($owner)->get('/admin/monitoring?tab=internal&rentang=30')
            ->assertOk()
            ->assertSee('Catatan sendiri')
            ->assertSee('/produk')
            ->assertSee('/salah-alamat')
            ->assertSee('Kondisi server')
            ->assertSee('Database')
            ->assertSee('Scheduler')
            ->assertSee('Ponsel');
    }

    public function test_cloudflare_tab_explains_setup_when_not_configured(): void
    {
        config(['shop.cloudflare.api_token' => null, 'shop.cloudflare.zone_id' => null]);
        $owner = User::factory()->create(['role' => 'owner']);

        $this->actingAs($owner)->get('/admin/monitoring')
            ->assertOk()
            ->assertSee('Hubungkan Cloudflare')
            ->assertSee('CLOUDFLARE_API_TOKEN');
        Http::assertNothingSent();
    }

    public function test_cloudflare_tab_shows_analytics_and_tunnel_status(): void
    {
        // Seperti cache database di produksi: data disimpan terserialisasi.
        config(['cache.stores.array.serialize' => true, 'cache.serializable_classes' => false]);
        Cache::forgetDriver('array');
        config(['shop.cloudflare' => [
            'api_token' => 'tok', 'zone_id' => 'zone1', 'account_id' => 'acc1', 'tunnel_id' => 'tun1',
            'hostname' => 'cetakpro.example.com', 'base_url' => 'https://api.cloudflare.test/client/v4',
        ]]);
        Http::fake([
            'api.cloudflare.test/client/v4/graphql' => Http::response(['data' => ['viewer' => ['zones' => [[
                'series' => [
                    ['count' => 120, 'dimensions' => ['date' => now()->subDay()->toDateString()], 'sum' => ['edgeResponseBytes' => 2048000, 'visits' => 30]],
                    ['count' => 80, 'dimensions' => ['date' => now()->toDateString()], 'sum' => ['edgeResponseBytes' => 1024000, 'visits' => 20]],
                ],
                'countries' => [['count' => 150, 'dimensions' => ['clientCountryName' => 'ID']], ['count' => 50, 'dimensions' => ['clientCountryName' => 'SG']]],
                'statuses' => [['count' => 190, 'dimensions' => ['edgeResponseStatus' => 200]], ['count' => 7, 'dimensions' => ['edgeResponseStatus' => 404]], ['count' => 3, 'dimensions' => ['edgeResponseStatus' => 502]]],
                'cache' => [['count' => 100, 'dimensions' => ['cacheStatus' => 'hit']], ['count' => 100, 'dimensions' => ['cacheStatus' => 'dynamic']]],
                'paths' => [['count' => 90, 'dimensions' => ['clientRequestPath' => '/produk/kartu-nama']]],
            ]]]], 'errors' => null]),
            'api.cloudflare.test/client/v4/accounts/acc1/cfd_tunnel/tun1' => Http::response(['success' => true, 'result' => [
                'name' => 'cetakpro-tunnel', 'status' => 'healthy',
                'connections' => [['colo_name' => 'sin07', 'client_version' => '2026.12.0', 'opened_at' => now()->subHour()->toIso8601String(), 'is_pending_reconnect' => false]],
            ]]),
        ]);
        $owner = User::factory()->create(['role' => 'owner']);

        $this->actingAs($owner)->get('/admin/monitoring?tab=cloudflare&rentang=7')
            ->assertOk()
            ->assertSee('200') // total request
            ->assertSee('50')  // kunjungan
            ->assertSee('50,0% dilayani dari cache')
            ->assertSee('/produk/kartu-nama')
            ->assertSee('cetakpro-tunnel')
            ->assertSee('Sehat')
            ->assertSee('SIN07');

        Http::assertSent(function ($request) {
            if (! str_ends_with($request->url(), '/graphql')) {
                return true;
            }

            return $request->hasHeader('Authorization', 'Bearer tok')
                && $request['variables']['zone'] === 'zone1'
                && $request['variables']['host'] === 'cetakpro.example.com'
                && str_contains($request['query'], 'clientRequestHTTPHost: $host');
        });

        // Hasil di-cache: kunjungan kedua tidak memanggil API lagi, dan data cache tetap terbaca.
        $this->get('/admin/monitoring?tab=cloudflare&rentang=7')->assertOk()->assertSee('SIN07')->assertSee('Sehat');
        Http::assertSentCount(2);
    }

    public function test_cloudflare_errors_are_shown_without_crashing(): void
    {
        config(['shop.cloudflare' => ['api_token' => 'bad', 'zone_id' => 'zone1', 'account_id' => null, 'tunnel_id' => null, 'hostname' => 'x.test', 'base_url' => 'https://api.cloudflare.test/client/v4']]);
        Http::fake(['*' => Http::response(['data' => null, 'errors' => [['message' => 'not authorized for that account']]], 200)]);
        $owner = User::factory()->create(['role' => 'owner']);

        $this->actingAs($owner)->get('/admin/monitoring')
            ->assertOk()
            ->assertSee('Data Cloudflare belum bisa diambil')
            ->assertSee('not authorized for that account');
    }

    public function test_refresh_clears_cached_cloudflare_data(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        Cache::put('monitor:uploads-size', 123, 900);

        $this->actingAs($owner)->post('/admin/monitoring/muat-ulang', ['tab' => 'internal'])
            ->assertRedirect();
        $this->assertNull(Cache::get('monitor:uploads-size'));
    }
}
