<?php

namespace App\Filament\Admin\Resources\PaymentConfirmations;

use App\Filament\Admin\Resources\PaymentConfirmations\Pages\CreatePaymentConfirmation;
use App\Filament\Admin\Resources\PaymentConfirmations\Pages\ListPaymentConfirmations;
use App\Filament\Admin\Resources\PaymentConfirmations\Schemas\PaymentConfirmationForm;
use App\Filament\Admin\Resources\PaymentConfirmations\Tables\PaymentConfirmationsTable;
use App\Models\PaymentConfirmation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PaymentConfirmationResource extends Resource
{
    protected static ?string $model = PaymentConfirmation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    // protected static ?string $recordTitleAttribute = 'invoice.invoice_number';

    public static function getModelLabel(): string
    {
        return __('Payment Confirmation');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Payment Confirmations');
    }

    public static function form(Schema $schema): Schema
    {
        return PaymentConfirmationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PaymentConfirmationsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaymentConfirmations::route('/'),
            // 'create' => CreatePaymentConfirmation::route('/create'),
            // 'edit' => EditPaymentConfirmation::route('/{record}/edit'),
        ];
    }

    // Mengubah judul record di Header (Modal View, Edit, Delete, Breadcrumb)
    public static function getRecordTitle(?Model $record): string
    {
        return $record?->invoice?->invoice_number ?? __('Payment');
    }
}
