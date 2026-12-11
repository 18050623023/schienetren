<?php

namespace App\Filament\Actions;

use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class GenerateCodeAction extends Action
{
    private const ALPHANUMERIC_CHARS = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    private const NUMERIC_CHARS = '0123456789';

    private const MAX_ATTEMPTS = 100;

    protected string|Closure $prefix = '';

    protected int|Closure $length = 8;

    protected bool|Closure $isNumeric = false;

    protected string|Closure|null $uniqueTable = null;

    protected string|Closure|null $uniqueColumn = null;

    public static function getDefaultName(): ?string
    {
        return 'generate_code';
    }

    public function prefix(string|Closure $prefix): static
    {
        $this->prefix = $prefix;

        return $this;
    }

    public function getPrefix(): string
    {
        return (string) ($this->evaluate($this->prefix) ?? '');
    }

    public function length(int|Closure $length): static
    {
        $this->length = $length;

        return $this;
    }

    public function getLength(): int
    {
        return max(1, (int) $this->evaluate($this->length));
    }

    public function numeric(bool|Closure $condition = true): static
    {
        $this->isNumeric = $condition;

        return $this;
    }

    public function isNumeric(): bool
    {
        return (bool) $this->evaluate($this->isNumeric);
    }

    public function uniqueTable(string|Closure|null $table): static
    {
        $this->uniqueTable = $table;

        return $this;
    }

    public function getUniqueTable(): ?string
    {
        $table = $this->evaluate($this->uniqueTable);

        return is_string($table) && $table !== '' ? $table : null;
    }

    public function uniqueColumn(string|Closure|null $column): static
    {
        $this->uniqueColumn = $column;

        return $this;
    }

    public function getUniqueColumn(): ?string
    {
        $column = $this->evaluate($this->uniqueColumn);

        return is_string($column) && $column !== '' ? $column : null;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->icon('heroicon-o-sparkles')
            ->tooltip(fn (): string => __('Generate Code'))
            ->color('gray')
            ->hidden(fn ($component): bool => $component && method_exists($component, 'isDisabled') && $component->isDisabled())
            ->action(function ($component): void {
                if (! $component || ! method_exists($component, 'state')) {
                    return;
                }

                $code = $this->generateUniqueCode($component);

                if ($code === null) {
                    Notification::make()
                        ->title(__('Unable to generate a unique code. Please try again.'))
                        ->danger()
                        ->send();

                    return;
                }

                $component->state($code);

                if (method_exists($component, 'callAfterStateUpdated')) {
                    $component->callAfterStateUpdated();
                }
            });
    }

    protected function generateUniqueCode(object $component): ?string
    {
        $prefix = $this->getPrefix();
        $length = $this->getLength();
        $alphabet = $this->isNumeric() ? self::NUMERIC_CHARS : self::ALPHANUMERIC_CHARS;

        [$connection, $table] = $this->resolveDatabaseTarget($component);
        $column = $this->getUniqueColumn()
            ?? (method_exists($component, 'getName') ? $component->getName() : null);

        $excluded = $this->collectExcludedValues($component);

        // ponytail: caps uniqueness retries at 100 attempts; upgrade to sequential/pool allocation if dense short numeric spaces are ever needed.
        for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            $candidate = $prefix.$this->randomString($alphabet, $length);

            if (isset($excluded[strtoupper($candidate)])) {
                continue;
            }

            if ($table !== null && $column !== null) {
                $exists = DB::connection($connection)
                    ->table($table)
                    ->where($column, $candidate)
                    ->exists();

                if ($exists) {
                    continue;
                }
            }

            return $candidate;
        }

        return null;
    }

    protected function randomString(string $alphabet, int $length): string
    {
        $maxIndex = strlen($alphabet) - 1;
        $result = '';

        for ($i = 0; $i < $length; $i++) {
            $result .= $alphabet[random_int(0, $maxIndex)];
        }

        return $result;
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    protected function resolveDatabaseTarget(object $component): array
    {
        $target = $this->getUniqueTable()
            ?? (method_exists($component, 'getModel') ? $component->getModel() : null);

        if (! is_string($target) || $target === '') {
            return [null, null];
        }

        if (is_subclass_of($target, Model::class)) {
            /** @var Model $model */
            $model = new $target;

            return [$model->getConnectionName(), $model->getTable()];
        }

        return [null, $target];
    }

    /**
     * @return array<string, true>
     */
    protected function collectExcludedValues(object $component): array
    {
        $excluded = [];

        if (method_exists($component, 'getRawState')) {
            $current = $component->getRawState();
            if (is_scalar($current) && trim((string) $current) !== '') {
                $excluded[strtoupper((string) $current)] = true;
            }
        }

        $repeater = method_exists($component, 'getParentRepeater')
            ? $component->getParentRepeater()
            : null;

        if (! $repeater || ! method_exists($component, 'getStatePath')) {
            return $excluded;
        }

        $repeaterStatePath = $repeater->getStatePath();
        $componentStatePath = $component->getStatePath();

        if (! str_starts_with($componentStatePath, "{$repeaterStatePath}.")) {
            return $excluded;
        }

        $relativePath = (string) str($componentStatePath)->after("{$repeaterStatePath}.");
        $componentItemStatePath = (string) str($relativePath)->after('.');
        $repeaterItemKey = (string) str($relativePath)->beforeLast(".{$componentItemStatePath}");

        $repeaterState = $repeater->getRawState();
        if (! is_array($repeaterState)) {
            return $excluded;
        }

        foreach (Arr::except($repeaterState, [$repeaterItemKey]) as $siblingItem) {
            $value = data_get($siblingItem, $componentItemStatePath);
            if (is_scalar($value) && trim((string) $value) !== '') {
                $excluded[strtoupper((string) $value)] = true;
            }
        }

        return $excluded;
    }
}
