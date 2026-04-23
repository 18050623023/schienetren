<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return dd('Hello World');
});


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
