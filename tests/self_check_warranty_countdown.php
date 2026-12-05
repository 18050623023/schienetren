<?php

declare(strict_types=1);

use App\Enums\RepairStatus;
use App\Http\Middleware\SetLocale;
use App\Livewire\ClientRepairStatus;
use App\Models\Tenant;
use App\Models\Tenant\Brand;
use App\Models\Tenant\Product;
use App\Models\Tenant\ProductVariant;
use App\Models\Tenant\Repair;
use App\Models\Tenant\RepairDevice;
use App\Models\Tenant\RepairItem;
use App\Models\Tenant\RepairItemWarranty;
use App\Models\Tenant\RepairWarrantyClaim;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Collection;

require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$check = static function (bool $condition, string $message): void {
    if (! $condition) {
        fwrite(STDERR, "[FAIL] {$message}\n");
        throw new RuntimeException("Warranty countdown self-check failed: {$message}");
    }
    echo "[PASS] {$message}\n";
};

echo "Running self-check for warranty countdown in /cek-status...\n";

// Helper to construct in-memory Repair with relations (zero DB mutation)
$makeRepair = static function (RepairStatus $status, array $deviceSpecs): Repair {
    $repair = new Repair(['code' => 'REP-TEST', 'status' => $status]);
    $devices = new Collection;

    foreach ($deviceSpecs as $spec) {
        $device = new RepairDevice(['model' => $spec['model'] ?? 'Pro 14']);
        $brand = new Brand(['name' => $spec['brand'] ?? 'Apple']);
        $device->setRelation('brand', $brand);

        $items = new Collection;
        foreach ($spec['items'] ?? [] as $itemSpec) {
            $product = new Product([
                'name' => $itemSpec['product'] ?? 'SSD NVMe',
                'warranty_value' => $itemSpec['product_warranty_value'] ?? 0,
                'warranty_unit' => $itemSpec['product_warranty_unit'] ?? 'month',
            ]);
            $variant = new ProductVariant(['name' => $itemSpec['variant'] ?? '256 GB']);
            $variant->setRelation('product', $product);

            $item = new RepairItem;
            $item->setRelation('productVariant', $variant);

            $warranties = new Collection;
            foreach ($itemSpec['warranties'] ?? [] as $wSpec) {
                $w = new RepairItemWarranty([
                    'duration_value' => $wSpec['duration_value'] ?? 3,
                    'duration_unit' => $wSpec['duration_unit'] ?? 'month',
                    'start_date' => $wSpec['start_date'] ?? now()->subDays(10)->toDateString(),
                    'end_date' => $wSpec['end_date'] ?? now()->addDays(60)->toDateString(),
                    'status' => $wSpec['status'] ?? 'active',
                ]);
                $claims = new Collection;
                foreach ($wSpec['claims'] ?? [] as $claimStatus) {
                    $claims->push(new RepairWarrantyClaim(['status' => $claimStatus]));
                }
                $w->setRelation('repairWarrantyClaims', $claims);
                $warranties->push($w);
            }
            $item->setRelation('repairItemWarranties', $warranties);
            $items->push($item);
        }

        $device->setRelation('repairItems', $items);
        $devices->push($device);
    }

    $repair->setRelation('repairDevices', $devices);

    return $repair;
};

// 1. Blade compile check
$compiled = app('blade.compiler')->compileString(
    (string) file_get_contents(resource_path('views/livewire/client-repair-status/partials/warranty-countdown.blade.php'))
);
$tmp = tempnam(sys_get_temp_dir(), 'blade_w_');
file_put_contents($tmp, $compiled);
$out = [];
$code = 0;
exec('php -l '.escapeshellarg($tmp).' 2>&1', $out, $code);
@unlink($tmp);
$check($code === 0, 'warranty-countdown.blade.php compiles cleanly with 0 syntax errors');

// 2. Active warranty (>7 days) + active claim badge in EN & ID
$activeRepair = $makeRepair(RepairStatus::Delivered, [[
    'items' => [[
        'product' => 'SSD SATA',
        'variant' => '256 GB',
        'warranties' => [[
            'duration_value' => 3,
            'duration_unit' => 'month',
            'start_date' => now()->subDays(15)->toDateString(),
            'end_date' => now()->addDays(75)->toDateString(),
            'status' => 'active',
            'claims' => ['pending'],
        ]],
    ]],
]]);
$check(ClientRepairStatus::hasDisplayableWarranty($activeRepair) === true, 'Active warranty is displayable');

SetLocale::apply('en');
$htmlEn = view('livewire.client-repair-status.partials.warranty-countdown', ['repair' => $activeRepair])->render();
$check(str_contains($htmlEn, 'x-data='), 'Active warranty includes Alpine live countdown');
$check(str_contains($htmlEn, 'Active') && str_contains($htmlEn, 'Claim in Progress'), 'Active warranty [en] renders Active + Claim in Progress badges');
$check(str_contains($htmlEn, 'Days') && str_contains($htmlEn, 'Seconds'), 'Active warranty [en] renders Days/Seconds labels');

SetLocale::apply('id');
$htmlId = view('livewire.client-repair-status.partials.warranty-countdown', ['repair' => $activeRepair])->render();
$check(str_contains($htmlId, 'Aktif') && str_contains($htmlId, 'Klaim Diproses'), 'Active warranty [id] renders Aktif + Klaim Diproses badges');
$check(str_contains($htmlId, 'Hari') && str_contains($htmlId, 'Detik'), 'Active warranty [id] renders Hari/Detik labels');

// 3. Expiring Soon (<= 7 days)
$soonRepair = $makeRepair(RepairStatus::Delivered, [[
    'items' => [[
        'product' => 'Battery Original',
        'warranties' => [[
            'duration_value' => 30,
            'duration_unit' => 'day',
            'start_date' => now()->subDays(26)->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
            'status' => 'active',
        ]],
    ]],
]]);
SetLocale::apply('en');
$check(str_contains(view('livewire.client-repair-status.partials.warranty-countdown', ['repair' => $soonRepair])->render(), 'Expiring Soon'), 'Expiring soon (<=7d) [en] renders Expiring Soon');
SetLocale::apply('id');
$check(str_contains(view('livewire.client-repair-status.partials.warranty-countdown', ['repair' => $soonRepair])->render(), 'Segera Berakhir'), 'Expiring soon (<=7d) [id] renders Segera Berakhir');

// 4. Expired even when DB status is still 'active' with past end_date
$expiredRepair = $makeRepair(RepairStatus::Delivered, [[
    'items' => [[
        'product' => 'Motherboard Service',
        'warranties' => [[
            'duration_value' => 1,
            'duration_unit' => 'month',
            'start_date' => now()->subDays(45)->toDateString(),
            'end_date' => now()->subDays(10)->toDateString(),
            'status' => 'active',
        ]],
    ]],
]]);
SetLocale::apply('en');
$expiredEn = view('livewire.client-repair-status.partials.warranty-countdown', ['repair' => $expiredRepair])->render();
$check(str_contains($expiredEn, 'Expired') && str_contains($expiredEn, 'Ended on') && ! str_contains($expiredEn, 'x-data='), 'Past end_date with DB status=active renders Expired without countdown [en]');
SetLocale::apply('id');
$expiredId = view('livewire.client-repair-status.partials.warranty-countdown', ['repair' => $expiredRepair])->render();
$check(str_contains($expiredId, 'Kedaluwarsa') && str_contains($expiredId, 'Berakhir pada'), 'Past end_date with DB status=active renders Kedaluwarsa [id]');

// 5. Void warranty
$voidRepair = $makeRepair(RepairStatus::Delivered, [[
    'items' => [[
        'product' => 'LCD Panel',
        'warranties' => [[
            'status' => 'void',
            'end_date' => now()->addDays(20)->toDateString(),
        ]],
    ]],
]]);
SetLocale::apply('en');
$voidEn = view('livewire.client-repair-status.partials.warranty-countdown', ['repair' => $voidRepair])->render();
$check(str_contains($voidEn, 'Void') && str_contains($voidEn, 'This item warranty has been voided.') && ! str_contains($voidEn, 'x-data='), 'Void warranty renders Void notice without countdown [en]');
SetLocale::apply('id');
$voidId = view('livewire.client-repair-status.partials.warranty-countdown', ['repair' => $voidRepair])->render();
$check(str_contains($voidId, 'Garansi item ini telah dibatalkan (void).'), 'Void warranty renders Indonesian notice [id]');

// 6. Pending delivery preview (item has product warranty_value > 0, no RepairItemWarranty yet)
$pendingRepair = $makeRepair(RepairStatus::InService, [[
    'items' => [[
        'product' => 'Keyboard Replace',
        'product_warranty_value' => 3,
        'product_warranty_unit' => 'month',
        'warranties' => [],
    ]],
]]);
$check(ClientRepairStatus::hasDisplayableWarranty($pendingRepair) === true, 'In-service repair with warranted product shows preview section');
SetLocale::apply('en');
$pendingEn = view('livewire.client-repair-status.partials.warranty-countdown', ['repair' => $pendingRepair])->render();
$check(str_contains($pendingEn, 'Starts on Pickup') && str_contains($pendingEn, '3 Month Warranty'), 'Pending delivery preview renders Starts on Pickup [en]');
SetLocale::apply('id');
$pendingId = view('livewire.client-repair-status.partials.warranty-countdown', ['repair' => $pendingRepair])->render();
$check(str_contains($pendingId, 'Mulai Saat Diambil') && str_contains($pendingId, 'Garansi 3 Bulan'), 'Pending delivery preview renders Mulai Saat Diambil [id]');

// 7. No warranty items & canceled repair without warranties -> hidden
$noWarrantyRepair = $makeRepair(RepairStatus::InService, [[
    'items' => [[
        'product' => 'Thermal Paste Cleaning',
        'product_warranty_value' => 0,
        'warranties' => [],
    ]],
]]);
$check(ClientRepairStatus::hasDisplayableWarranty($noWarrantyRepair) === false, 'Repair with no warranted items hides warranty section');

$canceledRepair = $makeRepair(RepairStatus::Cancel, [[
    'items' => [[
        'product' => 'SSD NVMe',
        'product_warranty_value' => 12,
        'warranties' => [],
    ]],
]]);
$check(ClientRepairStatus::hasDisplayableWarranty($canceledRepair) === false, 'Canceled repair without issued warranty hides warranty section');

// 8. Multi-device + multiple repair items per device grouping check
$multiDeviceRepair = $makeRepair(RepairStatus::Delivered, [
    [
        'brand' => 'Apple',
        'model' => 'MacBook Pro M2',
        'items' => [
            [
                'product' => 'SSD NVMe',
                'variant' => '512 GB',
                'warranties' => [[
                    'duration_value' => 6,
                    'duration_unit' => 'month',
                    'start_date' => now()->subDays(5)->toDateString(),
                    'end_date' => now()->addDays(175)->toDateString(),
                    'status' => 'active',
                ]],
            ],
            [
                'product' => 'Motherboard Repair',
                'variant' => 'IC Power',
                'warranties' => [[
                    'duration_value' => 1,
                    'duration_unit' => 'month',
                    'start_date' => now()->subDays(5)->toDateString(),
                    'end_date' => now()->addDays(25)->toDateString(),
                    'status' => 'active',
                ]],
            ],
        ],
    ],
    [
        'brand' => 'ASUS',
        'model' => 'ROG Strix G15',
        'items' => [
            [
                'product' => 'Battery Original',
                'variant' => '90Wh',
                'warranties' => [[
                    'duration_value' => 3,
                    'duration_unit' => 'month',
                    'start_date' => now()->subDays(5)->toDateString(),
                    'end_date' => now()->addDays(85)->toDateString(),
                    'status' => 'active',
                ]],
            ],
        ],
    ],
]);
SetLocale::apply('id');
$multiHtml = view('livewire.client-repair-status.partials.warranty-countdown', ['repair' => $multiDeviceRepair])->render();
$check(
    str_contains($multiHtml, 'Apple MacBook Pro M2')
        && str_contains($multiHtml, 'ASUS ROG Strix G15')
        && str_contains($multiHtml, 'SSD NVMe')
        && str_contains($multiHtml, 'Motherboard Repair')
        && str_contains($multiHtml, 'Battery Original')
        && str_contains($multiHtml, '2 Garansi')
        && str_contains($multiHtml, '1 Garansi'),
    'Multi-device + multi-item repair groups warranties cleanly by device with independent countdowns'
);

// 9. Real tenant DB warranty render check
$tenant = Tenant::find('schienetren') ?? Tenant::first();
if ($tenant) {
    tenancy()->initialize($tenant);
    try {
        $realWarranty = RepairItemWarranty::with('repairItem.repairDevice.repair')->first();
        if ($realWarranty && $realWarranty->repairItem?->repairDevice?->repair) {
            $realRepair = $realWarranty->repairItem->repairDevice->repair;
            $check(ClientRepairStatus::hasDisplayableWarranty($realRepair) === true, "Real tenant Repair #{$realRepair->id} has displayable warranty");
            SetLocale::apply('id');
            $realHtml = view('livewire.client-repair-status.partials.warranty-countdown', ['repair' => $realRepair])->render();
            $check(trim($realHtml) !== '', "Real tenant Repair #{$realRepair->id} renders warranty countdown view cleanly");
        }
    } finally {
        tenancy()->end();
    }
}

echo "ALL WARRANTY COUNTDOWN SELF-CHECKS PASSED!\n";
