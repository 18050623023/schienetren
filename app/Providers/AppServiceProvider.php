<?php

namespace App\Providers;

use App\Models\Addon;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionAddon;
use App\Models\Wallet;
use Filament\Forms\Components\Field;
use Filament\Infolists\Components\Entry;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Filament\Tables\Columns\Column;
use Filament\Tables\Filters\BaseFilter;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Field::configureUsing(fn (Field $field): Field => $field->translateLabel());
        Column::configureUsing(fn (Column $column): Column => $column->translateLabel());
        Entry::configureUsing(fn (Entry $entry): Entry => $entry->translateLabel());
        BaseFilter::configureUsing(fn (BaseFilter $filter): BaseFilter => $filter->translateLabel());
        NavigationItem::configureUsing(function (NavigationItem $item): void {
            $label = $item->getLabel();

            if (is_string($label) && $label !== '') {
                $item->label(fn (): string => __($label));
            }
        });
        NavigationGroup::configureUsing(function (NavigationGroup $group): void {
            $label = $group->getLabel();

            if (is_string($label) && $label !== '') {
                $group->label(fn (): string => __($label));
            }
        });

        FilamentColor::register([
            'danger' => Color::Red,
            'gray' => Color::Zinc,
            'info' => Color::Blue,
            'primary' => Color::Amber,
            'success' => Color::Green,
            'warning' => Color::Amber,
        ]);
        Relation::morphMap([
            'plan' => Plan::class,
            'addon' => Addon::class,
            'invoice' => Invoice::class,
            'subscription' => Subscription::class,
            'subscription_addon' => SubscriptionAddon::class,
            'topup' => Wallet::class,
        ]);

        Gate::before(function ($user, $ability) {
            return $user->hasRole('super_admin') ? true : null;
        });
        // Customize auth guard
        // \Illuminate\Support\Facades\Event::listen(\Filament\Events\ServingFilament::class, function ()
        // {
        //     if (\Filament\Facades\Filament::getCurrentPanel()?->getId() == 'tenant') {
        //         \Illuminate\Support\Facades\Auth::shouldUse('tenant');
        //     }
        //     // else {
        //     //     \Illuminate\Support\Facades\Auth::shouldUse('web');
        //     // }
        // });

        // Jika domain yang diakses adalah central domain, return null (bypass tenancy)
        InitializeTenancyByDomain::$onFail = function ($exception, $request, $next) {
            if (in_array($request->getHost(), config('tenancy.central_domains'))) {
                return $next($request);
            }
            throw $exception;
        };
    }
}
