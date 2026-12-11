<?php

namespace App\Livewire;

use App\Filament\Search\ConfigurationSearchIndex;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ConfigurationSearch extends Component
{
    #[Locked]
    public bool $isAvailable = false;

    public string $query = '';

    public function mount(ConfigurationSearchIndex $index): void
    {
        $this->isAvailable = $index->hasAccessiblePages();
    }

    /** @return array<int, array{label: string, description: string, keywords: string, url: string}> */
    #[Computed]
    public function results(): array
    {
        if (! $this->isAvailable || trim($this->query) === '') {
            return [];
        }

        return self::filter(app(ConfigurationSearchIndex::class)->entries(), $this->query);
    }

    /**
     * @param  array<int, array{label: string, description: string, keywords: string, url: string}>  $entries
     * @return array<int, array{label: string, description: string, keywords: string, url: string}>
     */
    public static function filter(array $entries, string $query): array
    {
        $query = Str::lower(trim($query));

        if ($query === '') {
            return [];
        }

        return collect($entries)
            ->filter(fn (array $entry): bool => str_contains(Str::lower("{$entry['label']} {$entry['description']} {$entry['keywords']}"), $query))
            ->sortByDesc(fn (array $entry): int => match (true) {
                Str::startsWith(Str::lower($entry['label']), $query) => 3,
                str_contains(Str::lower($entry['label']), $query) => 2,
                default => 1,
            })
            ->take(8)
            ->values()
            ->all();
    }

    public function render()
    {
        return view('livewire.configuration-search');
    }
}
