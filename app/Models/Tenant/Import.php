<?php

namespace App\Models\Tenant;

use Filament\Actions\Imports\Models\Import as FilamentImport;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\TenantConnection;

class Import extends FilamentImport
{
    use TenantConnection;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
