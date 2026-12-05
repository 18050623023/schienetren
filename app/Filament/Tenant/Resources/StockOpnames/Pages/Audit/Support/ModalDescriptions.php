<?php

namespace App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Support;

use Illuminate\Support\HtmlString;

class ModalDescriptions
{
    public static function initialStockSubmit(): HtmlString
    {
        return new HtmlString(
            __('Initial stock can only be performed once per branch and only when stock at that branch is still 0. <br>To ensure accurate stock calculations, saved data CANNOT BE MODIFIED afterward. <br>Please make sure all entries are correct.<br>To add more stock later, please proceed to the purchasing menu.')
        );
    }

    public static function initialStockCancel(): HtmlString
    {
        return new HtmlString(
            __('Initial Stock will be deleted and<br><b>data will be reset.</b><br>')
        );
    }

    public static function stockAuditCancel(): HtmlString
    {
        return new HtmlString(
            __('Stock Audit will be canceled.<br><b>Are you sure you want to proceed?</b><br>')
        );
    }

    public static function stockAuditPost(): HtmlString
    {
        return new HtmlString(
            __('Are you sure you want to post to the Stock table?<br>Stock cannot be modified after posting. Please make sure all entries are correct.')
        );
    }

    public static function mulaiAudit(): HtmlString
    {
        return new HtmlString(
            __('Starting stock opname. Please pause transactions temporarily.<br>To ensure accurate stock calculations, saved data CANNOT BE MODIFIED afterward.<br>Please make sure all entries are correct.<br>To add more stock later, please proceed to the purchasing menu.')
        );
    }

    public static function selesaiAudit(): HtmlString
    {
        return new HtmlString(
            __('Stock opname will be finalized and data will be locked.<br>Please make sure all entries are correct.<br>Saved data CANNOT BE MODIFIED afterward.<br>')
        );
    }
}
