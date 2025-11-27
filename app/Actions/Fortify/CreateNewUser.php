<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use App\Models\Tenant;
use Illuminate\Support\Facades\Artisan;


class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],

            'business_name' => ['required', 'string'],
        ])->validate();

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'phone' => $input['phone'],
            'password' => Hash::make('password'),
        ]);

        // 2. Buat tenant
        $tenant = Tenant::create([
            'id' => $input['business_name'],
            'business_name' => $input['business_name'],
            'user_id' => $user->id,
            'is_active' => false,
        ]);

        $inputDomain = $this->input['domain'] ?? null;
        if (!empty($inputDomain)) {
            // Jika user isi domain di form → gunakan itu
            $domain = $inputDomain;
        } else {
            // Jika kosong → gunakan id tenant sebagai subdomain
            $domain = "{$tenant->id}.".env('TENANCY_CENTRAL_DOMAIN');
        }

        $tenant->domains()->create([
            'domain' => $domain,
        ]);

        // 🔥 Aktifkan tenant
        tenancy()->initialize($tenant);

        // 🔥 Jalankan migrasi
        $exitCode = Artisan::call('tenants:migrate', [
            '--tenants' => [$tenant->id],
        ]);

        // 🔥 Nonaktifkan tenant
        tenancy()->end();

        // 4. Assign user jadi owner tenant
        $user->assignRole('business_owner');

        // 5. Redirect ke tenant domain
        session(['tenant_domain' => $domain]);

        return $user;



    }
}
