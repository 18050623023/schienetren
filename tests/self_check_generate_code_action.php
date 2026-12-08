<?php

declare(strict_types=1);

use App\Filament\Actions\GenerateCodeAction;
use App\Filament\Tenant\Resources\Products\Schemas\ProductForm;
use App\Filament\Tenant\Resources\StockTransfers\Schemas\StockTransferForm;
use App\Models\Tenant\Product;
use App\Models\Tenant\StockTransfer;
use App\Services\DatabaseService;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema as DbSchema;
use Livewire\Component as LivewireComponent;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

// Isolate DB checks on an in-memory SQLite connection (never touches real tenant/central DBs).
Config::set('database.connections.sqlite_self_check', [
    'driver' => 'sqlite',
    'database' => ':memory:',
    'prefix' => '',
]);
Config::set('database.default', 'sqlite_self_check');
DB::purge('sqlite_self_check');
DB::setDefaultConnection('sqlite_self_check');

DbSchema::create('products', function (Blueprint $table): void {
    $table->id();
    $table->string('code')->unique();
    $table->softDeletes();
    $table->timestamps();
});

DbSchema::create('product_variants', function (Blueprint $table): void {
    $table->id();
    $table->unsignedBigInteger('product_id')->nullable();
    $table->string('sku')->nullable()->unique();
    $table->softDeletes();
    $table->timestamps();
});

DbSchema::create('stock_transfers', function (Blueprint $table): void {
    $table->id();
    $table->string('code')->unique();
    $table->string('status')->default('draft');
    $table->softDeletes();
    $table->timestamps();
});

$dummyLivewire = new class extends LivewireComponent implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public array $data = [
        'code' => null,
        'numeric_code' => null,
        'full_code' => 'KEEP-ME',
        'variants' => [
            'row_0' => ['sku' => 'SKU-0'],
            'row_1' => ['sku' => 'SKU-1'],
            'row_2' => ['sku' => 'SKU-2'],
            'row_3' => ['sku' => 'SKU-3'],
            'row_4' => ['sku' => 'SKU-4'],
            'row_5' => ['sku' => 'SKU-5'],
            'row_6' => ['sku' => 'SKU-6'],
            'row_7' => ['sku' => 'SKU-7'],
            'row_9' => ['sku' => null],
        ],
    ];
};

$afterStateUpdatedValue = null;

$schema = Schema::make($dummyLivewire)
    ->model(Product::class)
    ->statePath('data')
    ->components([
        TextInput::make('code')
            ->label('Product Code')
            ->afterStateUpdated(function ($state) use (&$afterStateUpdatedValue): void {
                $afterStateUpdatedValue = $state;
            })
            ->suffixAction(
                GenerateCodeAction::make()
                    ->prefix('PRD-')
                    ->length(8)
            ),

        TextInput::make('numeric_code')
            ->suffixAction(
                GenerateCodeAction::make()
                    ->uniqueTable('products')
                    ->uniqueColumn('code')
                    ->prefix('BC-')
                    ->length(1)
                    ->numeric()
            ),

        TextInput::make('full_code')
            ->suffixAction(
                GenerateCodeAction::make()
                    ->uniqueTable('products')
                    ->uniqueColumn('code')
                    ->prefix('FULL-')
                    ->length(1)
                    ->numeric()
            ),

        TextInput::make('disabled_code')
            ->disabled()
            ->suffixAction(GenerateCodeAction::make()),

        Repeater::make('variants')
            ->relationship()
            ->schema([
                TextInput::make('sku')
                    ->suffixAction(
                        GenerateCodeAction::make()
                            ->prefix('SKU-')
                            ->length(1)
                            ->numeric()
                    ),
            ]),
    ]);

$components = $schema->getFlatComponents(withHidden: true);

// 1. Default alphanumeric generation + afterStateUpdated hook
$codeField = $components['code'];
$codeAction = $codeField->getSuffixActions()['generate_code'] ?? null;

assert($codeAction instanceof Action, 'GenerateCodeAction must extend Filament\Actions\Action');
assert($codeAction->getName() === 'generate_code', 'Default action name should be generate_code');
assert($codeAction->isHidden() === false, 'Action must be visible on enabled field');

$codeAction->call();
$generatedCode = $dummyLivewire->data['code'];

assert(is_string($generatedCode) && preg_match('/^PRD-[0-9A-Z]{8}$/', $generatedCode) === 1, "Unexpected code format: {$generatedCode}");
assert($afterStateUpdatedValue === $generatedCode, 'afterStateUpdated hook must fire with generated code');

// Clicking again must generate a different value (excludes current state)
$codeAction->call();
assert($dummyLivewire->data['code'] !== $generatedCode, 'Regenerating should avoid repeating the current value');

// 2. DB uniqueness including soft-deleted rows (9 of 10 digits taken -> must pick BC-9)
for ($i = 0; $i <= 8; $i++) {
    DB::table('products')->insert([
        'code' => "BC-{$i}",
        'deleted_at' => $i === 8 ? now() : null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

$numericAction = $components['numeric_code']->getSuffixActions()['generate_code'];
$numericAction->call();

assert($dummyLivewire->data['numeric_code'] === 'BC-9', 'Must skip existing and soft-deleted DB rows and pick BC-9, got: '.var_export($dummyLivewire->data['numeric_code'], true));

// 3. Exhausted keyspace must NOT overwrite existing value with a duplicate
for ($i = 0; $i <= 9; $i++) {
    DB::table('products')->insert([
        'code' => "FULL-{$i}",
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

$fullAction = $components['full_code']->getSuffixActions()['generate_code'];
$fullAction->call();

assert($dummyLivewire->data['full_code'] === 'KEEP-ME', 'Exhausted keyspace must keep existing state intact');

// 4. Hidden when parent field is disabled
$disabledAction = $components['disabled_code']->getSuffixActions()['generate_code'];
assert($disabledAction->isHidden() === true, 'Action must hide when parent field is disabled');

// 5. Repeater sibling + auto-resolved product_variants DB uniqueness
// Unsaved rows hold SKU-0..SKU-7, soft-deleted DB row in product_variants holds SKU-8 -> row_9 must pick SKU-9
DB::table('product_variants')->insert([
    'sku' => 'SKU-8',
    'deleted_at' => now(),
    'created_at' => now(),
    'updated_at' => now(),
]);

$repeater = $components['variants'];
$row9Schema = $repeater->getChildSchemas()['row_9'] ?? null;
assert($row9Schema !== null, 'Repeater row_9 child schema must exist');

$row9SkuField = $row9Schema->getFlatComponents(withHidden: true)['sku'] ?? null;
assert($row9SkuField !== null, 'Repeater row_9 sku field must exist');

$skuAction = $row9SkuField->getSuffixActions()['generate_code'];
$skuAction->call();

assert($dummyLivewire->data['variants']['row_9']['sku'] === 'SKU-9', 'Repeater row must avoid unsaved sibling and product_variants DB values and pick SKU-9, got: '.var_export($dummyLivewire->data['variants']['row_9']['sku'], true));

// 6. ProductForm wires both generate_code and scan_qr on code and variants.*.sku
$app->instance(DatabaseService::class, new class extends DatabaseService
{
    public function getEnumValues(string $table, string $column): array
    {
        return [];
    }
});

$productFormLivewire = new class extends LivewireComponent implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public array $data = [
        'variants' => [
            'row_0' => ['sku' => null],
        ],
    ];
};

$productSchema = ProductForm::configure(
    Schema::make($productFormLivewire)
        ->model(Product::class)
        ->statePath('data')
);

$productComponents = $productSchema->getFlatComponents(withHidden: true);
$productCodeActions = $productComponents['code']->getSuffixActions();

assert(isset($productCodeActions['generate_code'], $productCodeActions['scan_qr']), 'Product code must have both generate_code and scan_qr actions');
assert($productCodeActions['generate_code']->getPrefix() === 'PRD-', 'Product code prefix must be PRD-');
assert($productCodeActions['generate_code']->getLength() === 8, 'Product code length must be 8');

$variantRowComponents = $productComponents['variants']->getChildSchemas()['row_0']->getFlatComponents(withHidden: true);
$variantSkuActions = $variantRowComponents['sku']->getSuffixActions();

assert(isset($variantSkuActions['generate_code'], $variantSkuActions['scan_qr']), 'Variant SKU must have both generate_code and scan_qr actions');
assert($variantSkuActions['generate_code']->getPrefix() === 'SKU-', 'Variant SKU prefix must be SKU-');
assert($variantSkuActions['generate_code']->getLength() === 8, 'Variant SKU length must be 8');

// 7. StockTransferForm wires generate_code on code with TRF-YYYYMM- prefix, length 4, and hides when non-draft
$transferLivewire = new class extends LivewireComponent implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public array $data = ['code' => null];
};

$transferSchema = StockTransferForm::configure(
    Schema::make($transferLivewire)
        ->model(StockTransfer::class)
        ->statePath('data')
);

$transferCodeField = $transferSchema->getFlatComponents(withHidden: true)['code'];
$transferCodeAction = $transferCodeField->getSuffixActions()['generate_code'] ?? null;
$expectedPrefix = 'TRF-'.date('Ym').'-';

assert($transferCodeAction instanceof Action, 'StockTransfer code must wire GenerateCodeAction');
assert($transferCodeAction->isHidden() === false, 'StockTransfer GenerateCodeAction must be visible on create');
assert($transferCodeAction->getPrefix() === $expectedPrefix, 'StockTransfer prefix must match TRF-YYYYMM-');
assert($transferCodeAction->getLength() === 4, 'StockTransfer random suffix length must be 4');

$transferCodeAction->call();
$firstTransferCode = $transferLivewire->data['code'];
assert(is_string($firstTransferCode) && preg_match('/^TRF-\d{6}-[0-9A-Z]{4}$/', $firstTransferCode) === 1, "Unexpected transfer number format: {$firstTransferCode}");

$transferCodeAction->call();
assert($transferLivewire->data['code'] !== $firstTransferCode, 'Regenerating transfer number must avoid repeating current value');

$inTransitRecord = new StockTransfer;
$inTransitRecord->status = 'in_transit';
$lockedTransferSchema = StockTransferForm::configure(
    Schema::make($transferLivewire)
        ->model($inTransitRecord)
        ->statePath('data')
);
$lockedCodeField = $lockedTransferSchema->getFlatComponents(withHidden: true)['code'];
assert($lockedCodeField->isDisabled() === true, 'Transfer number must be disabled when status is in_transit');
assert($lockedCodeField->getSuffixActions()['generate_code']->isHidden() === true, 'GenerateCodeAction must hide when transfer is in_transit');

// 8. lang/id.json remains valid JSON with new keys
$idTranslations = json_decode((string) file_get_contents(__DIR__.'/../lang/id.json'), true, 512, JSON_THROW_ON_ERROR);
assert(isset($idTranslations['Generate Code'], $idTranslations['Unable to generate a unique code. Please try again.']), 'Missing Indonesian translations in lang/id.json');

echo "ALL CHECKS PASSED: GenerateCodeAction, DB/soft-delete/repeater uniqueness, ProductForm & StockTransferForm wiring, and translations verified.\n";
