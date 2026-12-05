<?php

namespace Tests\Unit;

use App\Filament\Search\ConfigurationSearchIndex;
use App\Filament\Tenant\Pages\Settings\SettingsPage;
use Filament\Schemas\Schema;
use Tests\TestCase;

class ConfigurationSearchIndexTest extends TestCase
{
    public function test_it_indexes_visible_fields_with_their_tab_and_section(): void
    {
        $page = new SettingsPage;
        $schema = $page->form(Schema::make($page));

        $entries = (new ConfigurationSearchIndex)->entriesForSchema($schema, 'General Settings', '/admin/settings');

        $brand = collect($entries)->firstWhere('label', 'Brand Name');

        $this->assertNotNull($brand);
        $this->assertSame('General Settings · General · Brand Identity & Appearance', $brand['description']);
        $this->assertStringContainsString('tab=', $brand['url']);
        $this->assertStringContainsString('brand name', $brand['keywords']);
    }
}
