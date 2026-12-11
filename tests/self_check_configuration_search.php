<?php

declare(strict_types=1);

use App\Filament\Search\ConfigurationSearchIndex;
use App\Filament\Tenant\Pages\Settings\SettingsPage;
use App\Livewire\ConfigurationSearch;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

function checkAssert(bool $condition, string $message): void
{
    if (! $condition) {
        fwrite(STDERR, "FAIL: {$message}".PHP_EOL);
        exit(1);
    }

    echo "PASS: {$message}".PHP_EOL;
}

$page = new SettingsPage;
$schema = $page->form(Schema::make($page));

$entries = (new ConfigurationSearchIndex)->entriesForSchema($schema, 'General Settings', '/admin/settings');
$classFile = (new ReflectionClass(ConfigurationSearchIndex::class))->getFileName();
$viewFiles = iterator_to_array(new FilesystemIterator(resource_path('views/livewire')));

$brand = collect($entries)->firstWhere('label', 'Brand Name');

checkAssert($brand !== null, 'Settings schema fields are indexed');
checkAssert(str_contains($brand['url'], 'tab='), 'Indexed field URL carries the Filament tab key');
checkAssert(in_array('Brand Name', array_column(ConfigurationSearch::filter($entries, 'brand'), 'label'), true), 'Search matches an indexed field label');
checkAssert(basename($classFile) === 'ConfigurationSearchIndex.php', 'Index class filename uses exact Linux-safe case');
checkAssert(in_array('configuration-search.blade.php', array_map(fn (SplFileInfo $file): string => $file->getFilename(), $viewFiles), true), 'Livewire view filename uses exact Linux-safe case');

echo PHP_EOL.'ALL CONFIGURATION SEARCH SELF-CHECKS PASSED!'.PHP_EOL;
