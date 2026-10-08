<?php
$repairFormPath = 'c:\laragon\www\schienetren\app\Filament\Tenant\Resources\Repairs\Schemas\RepairFormDevice.php';
$techBoardPath = 'c:\laragon\www\schienetren\app\Filament\Tenant\Pages\TechnicianBoard.php';

$repairFormContent = file_get_contents($repairFormPath);
$startPos = strpos($repairFormContent, '    public static function technicianBoardForm(');
$endPos = strrpos(substr($repairFormContent, 0, strrpos($repairFormContent, '}')), '}');

$techBoardFormBody = substr($repairFormContent, $startPos, $endPos - $startPos + 1);

$newRepairFormContent = substr($repairFormContent, 0, $startPos) . "}\n";
file_put_contents($repairFormPath, $newRepairFormContent);

$techBoardFormBody = str_replace(
    'public static function technicianBoardForm(?Get $parentGet = null): array',
    'protected function getEditFormSchema(): array',
    $techBoardFormBody
);

$techBoardFormBody = str_replace(
    'Group::make(self::getDeviceBaseFields())',
    'Group::make(RepairFormDevice::getDeviceBaseFields())',
    $techBoardFormBody
);

$techBoardFormBody = str_replace(
    'RepairFormItem::schema($parentGet, $checkAddItems)',
    'RepairFormItem::schema(null, $checkAddItems)',
    $techBoardFormBody
);

$techBoardFormBody = str_replace('Column::make(', 'ModalColumn::make(', $techBoardFormBody);

$techBoardContent = file_get_contents($techBoardPath);

$imports = <<<PHP
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Actions\Action;
use Filament\Forms\Components\Group;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\ToggleButtons;
use YousefAman\ModalRepeater\Column as ModalColumn;
use YousefAman\ModalRepeater\ModalRepeater;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use App\Models\Tenant\ChecklistTemplate;
use Illuminate\Database\Eloquent\Model;
use App\Services\DatabaseService;
use App\Enums\Color;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use App\Filament\Tenant\Resources\Repairs\Schemas\RepairFormItem;
PHP;

$techBoardContent = str_replace('use UnitEnum;', "use UnitEnum;\n" . $imports, $techBoardContent);

$closingBracePos = strrpos($techBoardContent, '}');
$newTechBoardContent = substr($techBoardContent, 0, $closingBracePos) . "\n" . $techBoardFormBody . "\n}\n";

$newTechBoardContent = str_replace(
    '->form(RepairFormDevice::technicianBoardForm())',
    '->form($this->getEditFormSchema())',
    $newTechBoardContent
);

file_put_contents($techBoardPath, $newTechBoardContent);
