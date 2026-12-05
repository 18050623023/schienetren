<?php

namespace Tests\Unit;

use App\Livewire\ConfigurationSearch;
use PHPUnit\Framework\TestCase;

class ConfigurationSearchTest extends TestCase
{
    public function test_it_matches_configuration_fields_but_never_returns_entries_for_an_empty_query(): void
    {
        $entries = [
            ['label' => 'Nama Brand', 'description' => 'Pengaturan · Umum', 'keywords' => 'brand name nama toko', 'url' => '/settings?tab=General'],
            ['label' => 'Prefix Invoice', 'description' => 'Pengaturan · Prefix Dokumen', 'keywords' => 'invoice inv', 'url' => '/settings?tab=Document+Prefixes'],
        ];

        $this->assertSame([], ConfigurationSearch::filter($entries, ''));
        $this->assertSame(['Prefix Invoice'], array_column(ConfigurationSearch::filter($entries, 'inv'), 'label'));
        $this->assertSame(['Nama Brand'], array_column(ConfigurationSearch::filter($entries, 'toko'), 'label'));
    }
}
