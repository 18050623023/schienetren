<?php

namespace App\Livewire;

use App\Models\Promo;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Livewire\Component;

class PromoTableModal extends Component implements HasActions, HasForms, HasTable
{
    use InteractsWithActions;
    use InteractsWithForms;
    use InteractsWithTable;

    public float $subtotal = 0;

    public string $itemType = 'all'; // plan, addon, topup

    public function mount(float $subtotal, string $itemType)
    {
        $this->subtotal = $subtotal;
        $this->itemType = $itemType;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Promo::query()
                    ->where('is_active', true)
                    ->where(function ($query) {
                        $query->where('target', 'all')
                            ->orWhere('target', $this->itemType);
                    })
            )
            ->columns([
                TextColumn::make('code')
                    ->label('Promo Code')
                    ->searchable()
                    ->badge()
                    ->color('primary'),
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->description(fn (Promo $record) => $this->getPromoDescription($record)),
                TextColumn::make('value')
                    ->label('Discount')
                    ->formatStateUsing(function (string $state, Promo $record) {
                        if ($record->type === 'percentage') {
                            return (float) $state.'%';
                        }

                        return 'Rp '.number_format($state, 0, ',', '.');
                    })
                    ->badge()
                    ->color('success'),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('applyPromo')
                    ->label(__('Apply'))
                    ->button()
                    ->color(fn (Promo $record) => $record->isValidFor($this->subtotal, $this->itemType)[0] ? 'primary' : 'gray')
                    ->disabled(fn (Promo $record) => ! $record->isValidFor($this->subtotal, $this->itemType)[0])
                    ->tooltip(function (Promo $record) {
                        $validation = $record->isValidFor($this->subtotal, $this->itemType);
                        if (! $validation[0]) {
                            return $validation[1]; // Tampilkan alasan kenapa tidak valid
                        }

                        return __('Use this promo');
                    })
                    ->action(function (Promo $record) {
                        // Dispatch event to parent (Checkout Page)
                        $this->dispatch('promo-selected', promo_code: $record->code);

                    }),
            ])
            ->emptyStateHeading(__('No promos available'));
    }

    private function getPromoDescription(Promo $record): string
    {
        $desc = [];
        if ($record->min_spend > 0) {
            $desc[] = __('Min. Trx Rp :amount', ['amount' => number_format($record->min_spend, 0, ',', '.')]);
        }
        if ($record->type === 'percentage' && $record->max_discount > 0) {
            $desc[] = __('Max. Rp :amount', ['amount' => number_format($record->max_discount, 0, ',', '.')]);
        }
        if ($record->end_date) {
            $desc[] = __('Valid until :date', ['date' => $record->end_date->translatedFormat('d M Y')]);
        }

        return implode(' • ', $desc);
    }

    public function render()
    {
        // return view('livewire.promo-table-modal');
        return view('livewire.common.table-modal');
    }
}
