<?php

$file = 'c:\laragon\www\schienetren\app\Filament\Tenant\Resources\Repairs\Schemas\RepairFormDevice.php';
$content = file_get_contents($file);

// Add use Group;
if (strpos($content, 'use Filament\Forms\Components\Group;') === false) {
    $content = str_replace('use Filament\Forms\Components\Hidden;', "use Filament\Forms\Components\Hidden;\nuse Filament\Forms\Components\Group;", $content);
}

// Find lines 105 to 227 (the block to extract)
// The block starts with "Select::make('device_type_id')"
// and ends with "TextInput::make('imei')\n                                        ->numeric(),"
$startStr = "Select::make('device_type_id')";
$endStr = "TextInput::make('imei')\n                                        ->numeric(),";

$posStart = strpos($content, $startStr);
$posEnd = strpos($content, $endStr, $posStart);

if ($posStart === false || $posEnd === false) {
    echo "Could not find block to extract\n";
    exit(1);
}

$endPos = $posEnd + strlen($endStr);
$extractedBlock = substr($content, $posStart, $endPos - $posStart);

// Create the new method
$newMethod = "public static function getDeviceBaseFields(): array\n    {\n        return [\n            " . str_replace("\n                                    ", "\n            ", $extractedBlock) . "\n        ];\n    }\n\n    ";

// Insert the new method before deviceForm
$content = str_replace("public static function deviceForm", $newMethod . "public static function deviceForm", $content);

// Replace the block in deviceForm
$content = substr_replace($content, "...self::getDeviceBaseFields(),", $posStart, $endPos - $posStart);

// Now for info_tambahan block.
// It starts with "Select::make('device_type_id')" inside info_tambahan
// and ends with "TextInput::make('imei')\n                                                            ->numeric(),"
$startStrInfo = "Select::make('device_type_id')";
$endStrInfo = "TextInput::make('imei')\n                                                            ->numeric(),";

$posStartInfo = strpos($content, "Action::make('info_tambahan')");
if ($posStartInfo === false) {
    echo "Could not find info_tambahan\n";
    exit(1);
}

$posStartBlock = strpos($content, $startStrInfo, $posStartInfo);
$posEndBlock = strpos($content, $endStrInfo, $posStartBlock);

if ($posStartBlock === false || $posEndBlock === false) {
    echo "Could not find block inside info_tambahan\n";
    exit(1);
}

$endPosBlock = $posEndBlock + strlen($endStrInfo);

// Replace it with Group::make
$replacement = "Group::make(self::getDeviceBaseFields())->disabled(),";
$content = substr_replace($content, $replacement, $posStartBlock, $endPosBlock - $posStartBlock);

file_put_contents($file, $content);
echo "Refactor completed successfully!\n";
