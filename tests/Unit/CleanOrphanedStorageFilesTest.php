<?php

namespace Tests\Unit;

use App\Console\Commands\CleanOrphanedStorageFiles;
use App\Models\Tenant\AttendanceLog;
use App\Models\Tenant\LeaveAttachment;
use App\Models\Tenant\Product;
use App\Models\Tenant\RepairPhoto;
use Tests\TestCase;

class CleanOrphanedStorageFilesTest extends TestCase
{
    public function test_partitions_tenant_and_central_models(): void
    {
        $command = new CleanOrphanedStorageFiles();
        $models = $command->getModelsWithHasDeletableFilesTrait();
        [$central, $tenant] = $command->partitionModels($models);

        $this->assertContains(AttendanceLog::class, $tenant);
        $this->assertContains(Product::class, $tenant);
        $this->assertContains(LeaveAttachment::class, $tenant);
        $this->assertContains(RepairPhoto::class, $tenant);

        $this->assertNotContains(AttendanceLog::class, $central);
        $this->assertNotContains(Product::class, $central);
        $this->assertNotContains(LeaveAttachment::class, $central);
        $this->assertNotContains(RepairPhoto::class, $central);
    }

    public function test_extract_file_paths_handles_strings_and_repair_photo_arrays(): void
    {
        $command = new CleanOrphanedStorageFiles();

        $this->assertSame(['images/product/a.jpg'], $command->extractFilePaths('/images/product/a.jpg'));
        $this->assertSame(
            ['images/repair_photos/REP-1/1.jpg', 'images/repair_photos/REP-1/2.jpg'],
            $command->extractFilePaths(['images/repair_photos/REP-1/1.jpg', '/images/repair_photos/REP-1/2.jpg', '', null])
        );
        $this->assertSame([], $command->extractFilePaths(null));
    }
}
