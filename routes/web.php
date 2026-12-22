<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

foreach (config('tenancy.central_domains', []) as $domain) {
    Route::domain($domain)->group(function () {
        Route::get('/', function () {
            $rawPlans = \App\Models\Plan::with('planFeatures.feature')
                ->withCount([
                    'subscriptions' => fn($query) => $query->whereNotIn('status', ['pending', 'cancelled']),
                ])
                ->where('is_active', true)
                ->get();
            $plans = \App\Services\BillingService::formatPlansForCards($rawPlans, false);

            $popularPlanId = $rawPlans
                ->filter(fn($plan) => $plan->subscriptions_count > 0)
                ->sortByDesc(fn($plan) => [$plan->subscriptions_count, (float) $plan->price])
                ->first()
                ?->id;

            $portalPrimary = filament()->getPanel('portal')?->getColors()['primary']
                ?? \Filament\Support\Colors\Color::Purple;

            $primaryPalette = is_string($portalPrimary)
                ? \Filament\Support\Colors\Color::generatePalette($portalPrimary)
                : array_map(
                    fn($shade) => is_string($shade) ? \Filament\Support\Colors\Color::convertToOklch($shade) : $shade,
                    $portalPrimary
                );

            $rawBrand = (string) settingCentral('brand_name', config('app.name', 'Schienetren'));
            $brandName = trim(preg_replace('/\s+Central$/i', '', $rawBrand)) ?: 'Schienetren';

            return view('welcome', compact('plans', 'popularPlanId', 'primaryPalette', 'brandName'));
        });
    });
}

// Route::redirect('/login', '/portal/login')->name('login');

Route::get('/login', function (Request $request) {
    $isCentral = in_array($request->getHost(), config('tenancy.central_domains', []), true);

    if ($isCentral) {
        $intended = (string) session('url.intended', '');
        $path = ltrim((string) parse_url($intended, PHP_URL_PATH), '/');

        if ($path === 'admin' || str_starts_with($path, 'admin/')) {
            return redirect('/admin/login');
        }

        return redirect('/portal/login');
    }

    // Subdomain tenant
    return redirect('/admin/login');
})->name('login');


Route::redirect('/register', '/portal/register')->name('register');
Route::get('/portal/logout', fn() => redirect('/portal/login'));
Route::get('/admin/logout', fn() => redirect('/admin/login'));


if (app()->isLocal()) {
    Route::get('/debug-db', function () {
        $subdomain = request()->getHost();

        // Coba manual init tenancy
        // if (str_contains($subdomain, 'tenant')) { // Sesuaikan logika subdomain Anda
        //      // Ambil tenant sembarang untuk test
        //      $tenant = \App\Models\Tenant::first();
        //      tenancy()->initialize($tenant);
        // }

        $default = config('database.default');
        $userConnection = (new \App\Models\Tenant\User())->getConnection()->getName();
        $con = \Illuminate\Support\Facades\DB::connection()->getName();

        // Coba Query
        try {
            // $count = \App\Models\User::count();
            $dbName = Illuminate\Support\Facades\DB::connection()->getDatabaseName();
        } catch (\Exception $e) {
            $dbName = $e->getMessage();
        }

        dd([
            'Subdomain' => $subdomain,
            'Tenancy Initialized?' => tenancy()->initialized,
            'Laravel Config Default' => $default,
            'User Model Connection' => $con,
            'Actual DB Connected' => $dbName,
        ]);
    });
}
