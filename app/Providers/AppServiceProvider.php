<?php

namespace App\Providers;

use App\Models\MenuItem;
use App\Services\Payment\PaymentGateway;
use App\Services\Payment\SimulatedGateway;
use App\Services\Payment\XenditGateway;
use App\Services\Shipping\RajaOngkirShipping;
use App\Services\Shipping\ShippingProvider;
use App\Services\Shipping\StaticShipping;
use App\Support\Cart;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, fn () => match (config('shop.gateway')) {
            'simulated' => new SimulatedGateway,
            'xendit' => new XenditGateway,
            default => throw new \InvalidArgumentException('PAYMENT_GATEWAY tidak dikenal: '.config('shop.gateway')),
        });

        $this->app->bind(ShippingProvider::class, fn () => match (config('shop.shipping')) {
            'static' => new StaticShipping,
            'rajaongkir' => new RajaOngkirShipping,
            default => throw new \InvalidArgumentException('SHIPPING_PROVIDER tidak dikenal: '.config('shop.shipping')),
        });

        $this->app->bind(Cart::class, fn ($app) => new Cart($app->make(Session::class)));
    }

    public function boot(): void
    {
        self::applySettings();

        \Illuminate\Auth\Notifications\ResetPassword::toMailUsing(fn ($user, string $token) => (new \Illuminate\Notifications\Messages\MailMessage)
            ->subject('Buat kata sandi baru — '.config('shop.name'))
            ->greeting('Halo, '.$user->name)
            ->line('Kami menerima permintaan untuk membuat kata sandi baru akun Anda.')
            ->action('Buat Kata Sandi Baru', route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->line('Tautan berlaku 60 menit. Abaikan email ini bila Anda tidak memintanya.')
            ->salutation('Salam, '.config('shop.name')));

        // @rupiah($angka) -> "Rp 45.000"
        Blade::directive('rupiah', fn (string $expression) => "<?php echo \\App\\Support\\Format::rupiah($expression); ?>");

        View::composer('layouts.app', function ($view) {
            $view->with([
                'menuItems' => MenuItem::at('header')->with('category')->get(),
                'cartCount' => app(Cart::class)->count(),
            ]);
        });
    }

    /** Nilai dari panel admin menimpa config/shop.php. Aman bila tabel belum dimigrasi. */
    public static function applySettings(): void
    {
        try {
            $values = \App\Models\Setting::all_();
        } catch (\Throwable) {
            return;
        }

        foreach (\App\Models\Setting::MAP as $key => $configKey) {
            if (isset($values[$key]) && $values[$key] !== '') {
                $value = $values[$key];
                config([$configKey => in_array($key, ['service_fee', 'payment_expiry_hours'], true) ? (int) $value : $value]);
            }
        }
    }
}
