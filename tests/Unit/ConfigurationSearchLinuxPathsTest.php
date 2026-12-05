<?php

namespace Tests\Unit;

use App\Filament\Search\ConfigurationSearchIndex;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class ConfigurationSearchLinuxPathsTest extends TestCase
{
    public function test_paths_use_the_exact_case_required_by_linux(): void
    {
        $classFile = (new ReflectionClass(ConfigurationSearchIndex::class))->getFileName();
        $viewFiles = iterator_to_array(new \FilesystemIterator(resource_path('views/livewire')));

        $this->assertSame('ConfigurationSearchIndex.php', basename($classFile));
        $this->assertContains('configuration-search.blade.php', array_map(fn (\SplFileInfo $file): string => $file->getFilename(), $viewFiles));
    }
}
