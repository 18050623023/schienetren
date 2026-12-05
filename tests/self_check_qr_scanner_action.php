<?php

declare(strict_types=1);

use App\Filament\Actions\QrScannerAction;
use Filament\Actions\Action;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Blade;
use Livewire\Component as LivewireComponent;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$dummyLivewire = new class extends LivewireComponent implements HasSchemas
{
    use InteractsWithSchemas;

    public array $data = [];
};

$schema = Schema::make($dummyLivewire)
    ->statePath('data')
    ->components([
        TextInput::make('code')
            ->label('Product Code')
            ->suffixAction(QrScannerAction::make()),

        TagsInput::make('new_serials')
            ->label('Nomor Seri Baru')
            ->live()
            ->suffixAction(
                QrScannerAction::make()
                    ->continuous()
                    ->scanTitle('Scan SN Voucher')
            ),

        TextInput::make('disabled_sku')
            ->label('Disabled SKU')
            ->disabled()
            ->suffixAction(QrScannerAction::make()),
    ]);

$components = $schema->getFlatComponents(withHidden: true);

// 1. Default Action configuration on TextInput
$codeField = $components['code'];
$action = $codeField->getSuffixActions()['scan_qr'] ?? null;

assert($action instanceof Action, 'QrScannerAction must extend Filament\Actions\Action');
assert($action->getName() === 'scan_qr', 'Default action name should be scan_qr');
assert($action->isLivewireClickHandlerEnabled() === false, 'Livewire click handler must be disabled');
assert($action->isHidden() === false, 'Action must be visible on enabled field');

$handler = $action->getAlpineClickHandler();
assert(is_string($handler) && str_contains($handler, "\$dispatch('open-qr-scanner'"), 'Alpine click handler must dispatch open-qr-scanner');
assert(str_contains($handler, 'data.code'), 'Handler must include component statePath');
assert(str_contains($handler, 'single'), 'Default mode must be single');
assert(str_contains($handler, 'Scan Product Code'), 'Default title must derive from field label');

// 2. Continuous mode on live TagsInput
$serialsField = $components['new_serials'];
$continuousAction = $serialsField->getSuffixActions()['scan_qr'] ?? null;

assert($continuousAction instanceof Action, 'Suffix action must be registered on TagsInput');
$continuousHandler = $continuousAction->getAlpineClickHandler();
assert(is_string($continuousHandler) && str_contains($continuousHandler, 'continuous'), 'Continuous mode flag must be serialized');
assert(str_contains($continuousHandler, 'Scan SN Voucher'), 'Custom scanTitle must override default');
assert(str_contains($continuousHandler, 'live: true'), 'Live flag must reflect live() component');

// 3. Hidden when parent field is disabled
$disabledField = $components['disabled_sku'];
$disabledAction = $disabledField->getSuffixActions()['scan_qr'] ?? null;
assert($disabledAction instanceof Action, 'Suffix action must exist on disabled field');
assert($disabledAction->isHidden() === true, 'Action must hide when parent field is disabled');

// 4. Blade modal component renders cleanly
$modalHtml = Blade::render('<x-qr-scanner-modal />');
assert(str_contains($modalHtml, 'qrScannerModal()'), 'Modal Blade must initialize qrScannerModal Alpine component');
assert(str_contains($modalHtml, 'id="qr-scanner-reader"'), 'Modal Blade must contain qr-scanner-reader container');

// 5. Published JS assets exist in public/js/app
assert(file_exists(public_path('js/app/html5-qrcode.js')), 'Published html5-qrcode.js asset must exist');
assert(file_exists(public_path('js/app/qr-scanner.js')), 'Published qr-scanner.js asset must exist');

echo "ALL CHECKS PASSED: QrScannerAction, Blade modal, and published assets verified.\n";
