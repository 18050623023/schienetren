<?php

use App\Models\Tenant;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('tenants:audit-duplicates {table : Tenant table name} {columns* : One or more columns to check for duplicates}', function (string $table, array $columns): int {
    $columns = array_values(array_unique(array_map('trim', $columns)));
    $duplicates = [];
    $checked = 0;
    $schemaErrors = 0;

    foreach (Tenant::query()->cursor() as $tenant) {
        try {
            tenancy()->initialize($tenant);

            if (! Schema::hasTable($table)) {
                $this->warn("Tenant {$tenant->getTenantKey()}: table [{$table}] does not exist.");
                $schemaErrors++;

                continue;
            }

            $missing = array_values(array_filter($columns, fn (string $col): bool => ! Schema::hasColumn($table, $col)));
            if ($missing !== []) {
                $this->warn("Tenant {$tenant->getTenantKey()}: missing column(s) [".implode(', ', $missing)."] on [{$table}].");
                $schemaErrors++;

                continue;
            }

            $checked++;
            $hasId = Schema::hasColumn($table, 'id');
            $hasDeletedAt = Schema::hasColumn($table, 'deleted_at');

            $query = DB::table($table)->select($columns)->selectRaw('COUNT(*) as duplicate_count');
            foreach ($columns as $col) {
                $query->whereNotNull($col);
            }

            foreach ($query->groupBy($columns)->havingRaw('COUNT(*) > 1')->get() as $group) {
                $matchQuery = DB::table($table);
                $labelParts = [];
                foreach ($columns as $col) {
                    $matchQuery->where($col, $group->{$col});
                    $labelParts[] = "{$col}={$group->{$col}}";
                }

                $selectCols = array_values(array_filter([$hasId ? 'id' : null, $hasDeletedAt ? 'deleted_at' : null]));
                $matches = $selectCols !== [] ? $matchQuery->get($selectCols) : collect();

                $ids = $hasId ? $matches->pluck('id')->implode(', ') : '-';
                $status = '-';
                if ($hasDeletedAt) {
                    $trashed = $matches->whereNotNull('deleted_at')->count();
                    $active = $matches->count() - $trashed;
                    $status = "{$active} active, {$trashed} soft-deleted";
                }

                $duplicates[] = [
                    'tenant' => (string) $tenant->getTenantKey(),
                    'values' => implode(', ', $labelParts),
                    'count' => (int) $group->duplicate_count,
                    'ids' => $ids,
                    'status' => $status,
                ];
            }
        } catch (Throwable $e) {
            $this->warn("Tenant {$tenant->getTenantKey()}: skipped ({$e->getMessage()}).");
        } finally {
            tenancy()->end();
        }
    }

    if ($duplicates !== []) {
        $this->table(['Tenant', 'Values', 'Count', 'IDs', 'Status'], $duplicates);
        $this->error('Found '.count($duplicates)." duplicate group(s) in [{$table}].");

        return 1;
    }

    if ($checked === 0 && $schemaErrors > 0) {
        $this->error("Table [{$table}] or requested column(s) were not found in any tenant.");

        return 1;
    }

    $this->info("No duplicates found in [{$table}] (".implode(', ', $columns).") across {$checked} tenant(s).");

    return 0;
})->purpose('Read-only audit for duplicate values in a tenant table before adding unique constraints');

Schedule::command('storage:clean-orphans')->dailyAt('02:00');
Schedule::command('subscriptions:auto-renew')->dailyAt('00:05');
Schedule::command('payroll:auto-generate')->monthlyOn(28, '23:00');
