<?php

namespace App\Filament\Tenant\Widgets\Retail;

use App\Enums\TenantFeature;
use App\Filament\Tenant\Resources\Sales\SaleResource;
use App\Models\Tenant\Sale;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\Auth;

class RetailRecentSalesWidget extends BaseWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Transaksi Penjualan Terbaru';

    public static function getSort(): int
    {
        return tenant_is_retail() ? 4 : 11;
    }

    public static function canView(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        if (tenant_is_retail()) {
            return true;
        }

        if (! (tenant()?->hasFeatureCode(TenantFeature::POS) ?? false)) {
            return false;
        }

        $allowedRoles = array_merge(
            (array) settingTenant('tenant_bypass_roles', ['super_admin', 'owner', 'admin']),
            ['manager', 'finance', 'head_finance']
        );

        return $user->hasRole($allowedRoles);
    }

    public function table(Table $table): Table
    {
        $branchId = session('current_branch_id');

        return $table
            ->query(
                Sale::query()
                    ->with(['client', 'cashier', 'paymentMethod'])
                    ->forBranch($branchId)
                    ->latest('date')
                    ->limit(5)
            )
            ->paginated(false)
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('No. Faktur')
                    ->weight('bold')
                    ->color('primary'),

                TextColumn::make('client.name')
                    ->label('Pelanggan')
                    ->default(fn (): string => trim((string) settingTenant('default_client_name', 'Pelanggan Umum')) ?: 'Pelanggan Umum'),

                TextColumn::make('cashier.name')
                    ->label('Kasir')
                    ->default('-'),

                TextColumn::make('paymentMethod.name')
                    ->label('Metode Bayar')
                    ->badge()
                    ->default('Tunai'),

                TextColumn::make('grand_total')
                    ->label('Total')
                    ->money('IDR', locale: 'id')
                    ->weight('bold'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'completed' => 'success',
                        'refunded' => 'warning',
                        'void' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'completed' => 'Selesai',
                        'refunded' => 'Refund',
                        'void' => 'Void',
                        default => ucfirst($state),
                    }),

                TextColumn::make('date')
                    ->label('Waktu')
                    ->since()
                    ->tooltip(fn (Sale $record): string => $record->date?->format('d M Y H:i') ?? '-'),
            ])
            ->headerActions([
                Action::make('viewAllSales')
                    ->label('Lihat Semua Penjualan')
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->visible(fn (): bool => (bool) tenant()?->hasFeatureCode(TenantFeature::POS))
                    ->url(fn (): string => SaleResource::getUrl('index')),
            ]);
    }
}
