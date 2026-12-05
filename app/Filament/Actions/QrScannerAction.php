<?php

namespace App\Filament\Actions;

use Closure;
use Filament\Actions\Action;
use Illuminate\Support\Js;

class QrScannerAction extends Action
{
    protected bool|Closure $isContinuous = false;

    protected string|Closure|null $scanTitle = null;

    public static function getDefaultName(): ?string
    {
        return 'scan_qr';
    }

    public function continuous(bool|Closure $condition = true): static
    {
        $this->isContinuous = $condition;

        return $this;
    }

    public function isContinuous(): bool
    {
        return (bool) $this->evaluate($this->isContinuous);
    }

    public function scanTitle(string|Closure|null $title): static
    {
        $this->scanTitle = $title;

        return $this;
    }

    public function getScanTitle(): ?string
    {
        return $this->evaluate($this->scanTitle);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->icon('heroicon-o-qr-code')
            ->tooltip(fn (): string => __('Scan QR / Barcode'))
            ->color('gray')
            ->hidden(fn ($component): bool => $component && method_exists($component, 'isDisabled') && $component->isDisabled())
            ->alpineClickHandler(function ($component): string {
                $statePath = $component && method_exists($component, 'getStatePath')
                    ? $component->getStatePath()
                    : null;

                $inputId = $component && method_exists($component, 'getId')
                    ? $component->getId()
                    : null;

                $isLive = $component && method_exists($component, 'isLive')
                    ? (bool) $component->isLive()
                    : false;

                $mode = $this->isContinuous() ? 'continuous' : 'single';
                $title = $this->getScanTitle()
                    ?? ($component && method_exists($component, 'getLabel') && filled($component->getLabel())
                        ? __('Scan :label', ['label' => $component->getLabel()])
                        : __('Scan QR / Barcode'));

                return sprintf(
                    "\$dispatch('open-qr-scanner', { wireId: \$wire.\$id, statePath: %s, inputId: %s, mode: %s, live: %s, title: %s })",
                    Js::from($statePath),
                    Js::from($inputId),
                    Js::from($mode),
                    Js::from($isLive),
                    Js::from($title),
                );
            });
    }
}
