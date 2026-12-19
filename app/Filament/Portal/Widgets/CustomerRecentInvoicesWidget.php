<?php

namespace App\Filament\Portal\Widgets;

use App\Filament\Portal\Pages\Billing;
use App\Models\Invoice;
use Filament\Actions\Action;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\Auth;

class CustomerRecentInvoicesWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Invoice::query()
                    ->where('user_id', Auth::id())
                    ->latest()
                    ->limit(5)
            )
            ->heading(__('Recent Invoices'))
            ->columns([
                Tables\Columns\TextColumn::make('invoice_number')
                    ->label('Invoice No.'),
                Tables\Columns\TextColumn::make('description')
                    ->label('Description')
                    ->getStateUsing(function (Invoice $record) {
                        $item = $record->items->first();
                        if (! $item) {
                            return '-';
                        }
                        if ($item->item_type === 'plan') {
                            return __('Subscription: :name', ['name' => $item->item->name ?? __('Plan')]);
                        } elseif ($item->item_type === 'addon') {
                            return __('Addon: :name', ['name' => $item->item->name ?? __('Addon')]);
                        } elseif ($item->item_type === 'topup') {
                            return __('Balance Top-Up');
                        }

                        return __(ucwords(str_replace('_', ' ', $item->item_type)));
                    }),
                Tables\Columns\TextColumn::make('total_amount')
                    ->label('Amount')
                    ->money('IDR', locale: 'id', decimalPlaces: 0),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __(ucwords(str_replace('_', ' ', $state))))
                    ->color(fn (string $state): string => match ($state) {
                        'unpaid' => 'danger',
                        'waiting_approval' => 'warning',
                        'paid' => 'success',
                        'rejected' => 'danger',
                        'cancelled' => 'gray',
                        'expired' => 'gray',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime(),
            ])
            ->headerActions([
                Action::make('view_all')
                    ->label(__('All Invoices'))
                    ->url(fn () => Billing::getUrl())
                    ->button(),
            ])
            ->paginated(false);
    }
}
