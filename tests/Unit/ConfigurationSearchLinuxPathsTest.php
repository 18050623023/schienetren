<?php

namespace Tests\Unit;

use App\Filament\Actions\QrScannerAction;
use App\Filament\Search\ConfigurationSearchIndex;
use App\Filament\Search\Contracts\HasSearchableConfigurationSchema;
use App\Livewire\ClientRepairStatus;
use App\Livewire\ConfigurationSearch;
use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use SplFileInfo;

class ConfigurationSearchLinuxPathsTest extends TestCase
{
    public function test_paths_use_the_exact_case_required_by_linux(): void
    {
        $expectedRelativePaths = [
            'app/Filament/Actions/QrScannerAction.php',
            'app/Filament/Search/ConfigurationSearchIndex.php',
            'app/Filament/Search/Contracts/HasSearchableConfigurationSchema.php',
            'app/Livewire/ClientRepairStatus.php',
            'app/Livewire/ConfigurationSearch.php',
            'resources/views/components/qr-scanner-modal.blade.php',
            'resources/views/livewire/configuration-search.blade.php',
            'resources/views/livewire/client-repair-status/partials/warranty-countdown.blade.php',
            'resources/js/html5-qrcode.min.js',
            'resources/js/qr-scanner.js',
            'public/js/app/html5-qrcode.js',
            'public/js/app/qr-scanner.js',
        ];

        $root = dirname(__DIR__, 2);

        foreach ($expectedRelativePaths as $relativePath) {
            $this->assertExactCasePathExists($root, $relativePath);
        }

        foreach ([
            QrScannerAction::class => 'QrScannerAction.php',
            ConfigurationSearchIndex::class => 'ConfigurationSearchIndex.php',
            HasSearchableConfigurationSchema::class => 'HasSearchableConfigurationSchema.php',
            ClientRepairStatus::class => 'ClientRepairStatus.php',
            ConfigurationSearch::class => 'ConfigurationSearch.php',
        ] as $class => $expectedFilename) {
            $classFile = (new ReflectionClass($class))->getFileName();
            $this->assertSame($expectedFilename, basename((string) $classFile));
        }
    }

    private function assertExactCasePathExists(string $root, string $relativePath): void
    {
        $current = $root;

        foreach (explode('/', $relativePath) as $segment) {
            $entries = array_map(
                fn (SplFileInfo $file): string => $file->getFilename(),
                iterator_to_array(new FilesystemIterator($current))
            );

            $this->assertContains($segment, $entries, "Exact-case segment '{$segment}' missing in '{$current}' for '{$relativePath}'");
            $current .= DIRECTORY_SEPARATOR.$segment;
        }
    }
}
