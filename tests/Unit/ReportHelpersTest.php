<?php

namespace Tests\Unit;

use App\Filament\Tenant\Pages\Reports\ServiceReportPage;
use App\Models\Tenant\User;
use App\Services\Reports\ReportCsvExporter;
use Tests\TestCase;

class ReportHelpersTest extends TestCase
{
    public function test_csv_exporter_streams_utf8_bom_headers_and_rows(): void
    {
        $response = ReportCsvExporter::fromRows(
            'sample.csv',
            ['No', 'Name'],
            [[1, 'Cabang Utama']],
        );

        $this->assertSame('text/csv; charset=UTF-8', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('sample.csv', (string) $response->headers->get('Content-Disposition'));

        ob_start();
        $response->sendContent();
        $content = ob_get_clean();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString("No,Name\n", $content);
        $this->assertStringContainsString("1,\"Cabang Utama\"\n", $content);
    }

    public function test_branch_and_role_locks_follow_bypass_cs_and_technician_rules(): void
    {
        session(['current_branch_id' => 5]);

        $owner = $this->fakeTenantUser(['owner']);
        $cs = $this->fakeTenantUser(['customer_service']);
        $technician = $this->fakeTenantUser(['teknisi']);
        $headTechnician = $this->fakeTenantUser(['head_technician', 'teknisi']);

        $this->assertTrue(ServiceReportPage::userCanSwitchBranch($owner));
        $this->assertSame(9, ServiceReportPage::resolveBranchId($owner, 9));

        $this->assertFalse(ServiceReportPage::userCanSwitchBranch($cs));
        $this->assertSame(5, ServiceReportPage::resolveBranchId($cs, 9));
        $this->assertTrue(ServiceReportPage::isLockedToOwnReceiver($cs));
        $this->assertFalse(ServiceReportPage::isLockedToOwnTechnician($cs));

        $this->assertFalse(ServiceReportPage::userCanSwitchBranch($technician));
        $this->assertSame(5, ServiceReportPage::resolveBranchId($technician, 9));
        $this->assertTrue(ServiceReportPage::isLockedToOwnTechnician($technician));
        $this->assertFalse(ServiceReportPage::isLockedToOwnReceiver($technician));

        $this->assertFalse(ServiceReportPage::isLockedToOwnTechnician($headTechnician));
        $this->assertFalse(ServiceReportPage::isLockedToOwnReceiver($owner));
        $this->assertFalse(ServiceReportPage::isLockedToOwnTechnician($owner));
    }

    /** @param list<string> $roles */
    private function fakeTenantUser(array $roles): User
    {
        return new class($roles) extends User
        {
            /** @param list<string> $assignedRoles */
            public function __construct(private readonly array $assignedRoles = [])
            {
                parent::__construct();
            }

            public function hasRole($roles, ?string $guard = null): bool
            {
                $expected = is_array($roles) ? $roles : [$roles];

                return array_intersect($this->assignedRoles, $expected) !== [];
            }
        };
    }
}
