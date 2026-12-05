<?php

namespace App\Filament\Search;

use App\Filament\Search\Contracts\HasSearchableConfigurationSchema;
use Filament\Forms\Components\Field;
use Filament\Pages\Page;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Throwable;

class ConfigurationSearchIndex
{
    /**
     * @return array<int, array{label: string, description: string, keywords: string, url: string}>
     */
    public function entries(): array
    {
        $panel = filament()->getCurrentOrDefaultPanel();

        if ($panel === null) {
            return [];
        }

        return collect($panel->getPages())
            ->filter(fn (string $page): bool => is_subclass_of($page, HasSearchableConfigurationSchema::class))
            ->filter(fn (string $page): bool => $page::canAccess())
            ->flatMap(fn (string $page): array => $this->entriesForPage($page))
            ->values()
            ->all();
    }

    /**
     * @param  class-string<Page&HasSearchableConfigurationSchema>  $pageClass
     * @return array<int, array{label: string, description: string, keywords: string, url: string}>
     */
    private function entriesForPage(string $pageClass): array
    {
        /** @var Page&HasSearchableConfigurationSchema $page */
        $page = app($pageClass);

        return $this->entriesForSchema(
            $page->form(Schema::make($page)),
            $this->text($page->getTitle()),
            $pageClass::getUrl(),
        );
    }

    /**
     * @return array<int, array{label: string, description: string, keywords: string, url: string}>
     */
    public function entriesForSchema(Schema $schema, string $pageTitle, string $url): array
    {
        return $this->walk($schema, $pageTitle, $url);
    }

    /**
     * @param  array{tab?: string, tabKey?: string, tabQueryStringKey?: string, section?: string}  $context
     * @return array<int, array{label: string, description: string, keywords: string, url: string}>
     */
    private function walk(Schema $schema, string $pageTitle, string $url, array $context = []): array
    {
        $entries = [];

        foreach ($schema->getComponents(withActions: false) as $component) {
            if (! $component instanceof Component || ! $this->isVisible($component)) {
                continue;
            }

            $nextContext = $context;
            $label = $this->label($component);

            if ($component instanceof Tabs) {
                $nextContext['tabQueryStringKey'] = $component->getTabQueryStringKey() ?? 'tab';
            } elseif ($component instanceof Tab) {
                $nextContext['tab'] = $label;
                $nextContext['tabKey'] = $component->getKey(isAbsolute: false) ?? $label;
            } elseif ($component instanceof Section) {
                $nextContext['section'] = $this->text($component->getHeading()) ?? $label;
            }

            if ($component instanceof Field) {
                $fieldLabel = $label ?: Str::headline($component->getName());
                $entries[] = [
                    'label' => $fieldLabel,
                    'description' => $this->description($pageTitle, $nextContext),
                    'keywords' => $this->keywords($fieldLabel, $component->getName(), $nextContext),
                    'url' => $this->urlForContext($url, $nextContext),
                ];
            }

            foreach ($component->getChildSchemas() as $childSchema) {
                $entries = [...$entries, ...$this->walk($childSchema, $pageTitle, $url, $nextContext)];
            }
        }

        return $entries;
    }

    private function isVisible(Component $component): bool
    {
        try {
            return ! $component->isHidden();
        } catch (Throwable) {
            return false;
        }
    }

    private function label(Component $component): ?string
    {
        if (! method_exists($component, 'getLabel')) {
            return null;
        }

        try {
            return $this->text($component->getLabel());
        } catch (Throwable) {
            return null;
        }
    }

    private function text(string|Htmlable|null $value): ?string
    {
        $value = $value instanceof Htmlable ? $value->toHtml() : $value;
        $value = is_string($value) ? trim(strip_tags($value)) : null;

        return filled($value) ? $value : null;
    }

    /** @param array{tab?: string, tabKey?: string, tabQueryStringKey?: string, section?: string} $context */
    private function description(string $pageTitle, array $context): string
    {
        return implode(' · ', array_filter([$pageTitle, $context['tab'] ?? null, $context['section'] ?? null]));
    }

    /** @param array{tab?: string, tabKey?: string, tabQueryStringKey?: string, section?: string} $context */
    private function keywords(string $label, string $fieldName, array $context): string
    {
        return implode(' ', Arr::where([
            $label,
            Str::headline($fieldName),
            str_replace(['_', '.'], ' ', $fieldName),
            $context['tab'] ?? null,
            $context['section'] ?? null,
        ], filled(...)));
    }

    /** @param array{tab?: string, tabKey?: string, tabQueryStringKey?: string, section?: string} $context */
    private function urlForContext(string $url, array $context): string
    {
        if (blank($context['tabKey'] ?? null)) {
            return $url;
        }

        return $url.(str_contains($url, '?') ? '&' : '?').http_build_query([
            $context['tabQueryStringKey'] ?? 'tab' => $context['tabKey'],
        ]);
    }
}
