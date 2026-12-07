<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\Product;
use App\Policies\OrderPolicy;
use App\Policies\ProductPolicy;
use App\Services\Cart\CartService;
use App\Services\Contracts\PaymentGatewayInterface;
use App\Services\Contracts\PricingCalculatorInterface;
use App\Services\Contracts\ProductFilterServiceInterface;
use App\Services\Contracts\StockServiceInterface;
use App\Services\Inventory\StockLockService;
use App\Services\Order\CheckoutService;
use App\Services\Order\OrderService;
use App\Services\Order\PricingCalculator;
use App\Services\Payment\StripePaymentGateway;
use App\Services\Product\ProductFilterService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\HtmlString;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->loadTranslationsFrom(
            __DIR__.'/../../vendor/filament/forms/resources/lang',
            'filament-forms'
        );

        $this->app->bind(StockServiceInterface::class, StockLockService::class);
        $this->app->bind(PricingCalculatorInterface::class, PricingCalculator::class);
        $this->app->bind(ProductFilterServiceInterface::class, ProductFilterService::class);
        $this->app->bind(PaymentGatewayInterface::class, StripePaymentGateway::class);
        $this->app->singleton(CartService::class);
        $this->app->singleton(OrderService::class);
        $this->app->singleton(CheckoutService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(Product::class, ProductPolicy::class);

        // Card-testing and enumeration guard for every payment endpoint.
        RateLimiter::for('payments', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));

        // Per-account guards. The storefront calls the API from its own server, so the client IP is the same for every
        // visitor: the account (email) has to be part of the key or one attacker would share a bucket with everyone.
        // shortcut: not keyed by the real client IP until the storefront forwards it and the API trusts that proxy.
        $account = fn (Request $request) => strtolower(is_string($request->input('email')) ? $request->input('email') : '').'|'.$request->ip();
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)->by($account($request)));
        RateLimiter::for('password-reset', fn (Request $request) => Limit::perHour(5)->by($account($request)));

        // Branded, translated emails in the request's language (see SetLocale).
        // Secured encoding keeps user-controlled values such as the name from being parsed as Markdown.
        Markdown::withSecuredEncoding();

        VerifyEmail::toMailUsing(fn ($user, string $url) => (new MailMessage)
            ->subject(__('mail.verify_subject'))
            ->greeting(__('mail.hello', ['name' => $user->name]))
            ->line(__('mail.verify_intro', ['app' => config('app.name')]))
            ->action(__('mail.verify_action'), $url)
            ->line(__('mail.expire', ['count' => config('auth.verification.expire', 60)]))
            ->salutation(new HtmlString(__('mail.bye').'<br>'.e(config('app.name')))));

        ResetPassword::toMailUsing(fn ($user, string $token) => (new MailMessage)
            ->subject(__('mail.reset_subject'))
            ->greeting(__('mail.hello', ['name' => $user->name]))
            ->line(__('mail.reset_intro', ['app' => config('app.name')]))
            ->action(__('mail.reset_action'), config('app.frontend_url').'/reset-password?token='.$token.'&email='.urlencode($user->getEmailForPasswordReset()))
            ->line(__('mail.reset_expire', ['count' => config('auth.passwords.'.config('auth.defaults.passwords').'.expire')]))
            ->salutation(new HtmlString(__('mail.bye').'<br>'.e(config('app.name')))));
    }
}
