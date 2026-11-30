<?php

namespace Database\Seeders;

use App\Enums\TenantFeature;
use App\Models\Feature;
use Illuminate\Database\Seeder;

class FeatureSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $created = 0;
        $updated = 0;
        foreach (TenantFeature::cases() as $case) {
            $feature = Feature::firstOrCreate(
                ['code' => $case->value],
                [
                    'name' => $case->defaultLabel(),
                    'type' => $case->getType(),
                    'description' => $case->getDescription(),
                ]
            );

            if ($feature->wasRecentlyCreated) {
                $created++;
                $this->command->info("Created feature: {$case->value} ({$case->defaultLabel()})");
            } else {
                $updates = [];
                if (empty($feature->description)) {
                    $updates['description'] = $case->getDescription();
                }
                if ($case === TenantFeature::PURCHASE_ORDER && $feature->name === 'Purchase Order & Pengadaan') {
                    $updates['name'] = $case->defaultLabel();
                    $updates['description'] = $case->getDescription();
                }
                if (! empty($updates)) {
                    $feature->update($updates);
                    $updated++;
                }
            }
        }

        $this->command->info("Total new features created: {$created}, descriptions backfilled: {$updated}");
    }
}
