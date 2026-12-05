<?php

namespace Tests\Unit;

use App\Filament\Search\ConfigurationSearchIndex;
use App\Filament\Tenant\Pages\Settings\SettingsPage;
use App\Livewire\ConfigurationSearch;
use Filament\Panel;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Locked;
use ReflectionClass;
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

    public function test_component_locks_availability_removes_public_entries_and_loads_lazily(): void
    {
        $reflection = new ReflectionClass(ConfigurationSearch::class);

        $this->assertFalse($reflection->hasProperty('entries'));
        $this->assertNotEmpty($reflection->getProperty('isAvailable')->getAttributes(Locked::class));

        $entriesCalls = 0;
        $fakeIndex = new class($entriesCalls) extends ConfigurationSearchIndex
        {
            public function __construct(public int &$calls) {}

            public function hasAccessiblePages(?Panel $panel = null): bool
            {
                return true;
            }

            public function entries(): array
            {
                $this->calls++;

                return [
                    ['label' => 'Brand Name', 'description' => 'General Settings', 'keywords' => 'brand', 'url' => '/settings?tab=General'],
                ];
            }
        };

        $this->app->instance(ConfigurationSearchIndex::class, $fakeIndex);

        $component = new ConfigurationSearch;
        $component->mount($fakeIndex);

        $this->assertTrue($component->isAvailable);
        $this->assertSame(0, $entriesCalls, 'Mounting sidebar search must not build the schema index');
        $this->assertSame([], $component->results());
        $this->assertSame(0, $entriesCalls, 'Empty query must not build the schema index');

        $component->query = 'brand';
        $results = $component->results();

        $this->assertSame(1, $entriesCalls);
        $this->assertSame(['Brand Name'], array_column($results, 'label'));
    }

    public function test_cache_key_isolates_panel_locale_and_pages_with_tenant_safe_store(): void
    {
        $index = new ConfigurationSearchIndex;

        app()->setLocale('en');
        $enKey = $index->cacheKey('admin', [SettingsPage::class]);

        app()->setLocale('id');
        $idKey = $index->cacheKey('admin', [SettingsPage::class]);
        $tenantPanelKey = $index->cacheKey('tenant', [SettingsPage::class]);

        $this->assertNotSame($enKey, $idKey);
        $this->assertNotSame($idKey, $tenantPanelKey);

        Cache::store()->put($enKey, [['label' => 'Cached']], 60);
        $this->assertSame([['label' => 'Cached']], Cache::store()->get($enKey));
    }
}
