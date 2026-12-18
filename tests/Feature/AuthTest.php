<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\CatalogSeeder;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_masuk_dan_login(): void
    {
        $this->seed(CatalogSeeder::class);
        $user = User::factory()->create(['email' => 'a@example.com', 'password' => 'rahasia123']);

        $this->get('/masuk')->assertOk()->assertSee('Masuk ke akun');

        $this->post('/masuk', ['email' => 'a@example.com', 'password' => 'salah'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/masuk', ['email' => 'a@example.com', 'password' => 'rahasia123'])
            ->assertRedirect('/pesanan');
        $this->assertAuthenticatedAs($user);

        $this->get('/')->assertSee('Pesanan saya')->assertSee('Keluar');
    }

    public function test_keluar(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/keluar')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_tamu_diarahkan_ke_masuk_dari_halaman_pesanan(): void
    {
        $this->get('/pesanan')->assertRedirect('/masuk');
        $this->get('/lacak')->assertOk()->assertSee('Lacak pesanan');
    }
}
