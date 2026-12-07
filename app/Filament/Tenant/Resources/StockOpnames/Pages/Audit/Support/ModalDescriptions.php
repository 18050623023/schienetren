<?php

namespace App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Support;

use Illuminate\Support\HtmlString;

class ModalDescriptions
{
    public static function initialStockPost(?int $itemCount = null, ?int $totalQty = null): HtmlString
    {
        $summary = ($itemCount !== null && $totalQty !== null)
            ? __('<b>Summary:</b> :items product item(s), total quantity :qty.<br><br>', ['items' => $itemCount, 'qty' => $totalQty])
            : '';

        return new HtmlString(
            $summary.__('Are you sure you want to post this Initial Stock to the branch balance?<br><b>Data and opening balance CANNOT be modified after posting.</b><br>To add more stock later, please use Purchasing or Stock Adjustment.')
        );
    }

    public static function initialStockCancel(): HtmlString
    {
        return new HtmlString(
            __('Draft Initial Stock will be permanently deleted.<br><b>Branch stock balance will not be affected.</b><br>')
        );
    }

    public static function stockAuditCancel(): HtmlString
    {
        return new HtmlString(
            __('Stock Audit will be canceled.<br><b>Branch stock balance will not be affected.</b><br>')
        );
    }

    public static function stockAuditPost(?int $itemCount = null, ?int $discrepancyCount = null): HtmlString
    {
        $summary = ($itemCount !== null && $discrepancyCount !== null)
            ? __('<b>Summary:</b> :items item(s) counted, :diff with discrepancy.<br><br>', ['items' => $itemCount, 'diff' => $discrepancyCount])
            : '';

        return new HtmlString(
            $summary.__('Are you sure you want to post this Stock Audit to the branch balance?<br><b>Stock adjustments CANNOT be modified after posting.</b> Please review all discrepancies first.')
        );
    }

    public static function mulaiAudit(): HtmlString
    {
        return new HtmlString(
            __('Starting a Stock Opname session. Please pause transactions in this branch temporarily while counting physical stock.<br>You can still review, edit, or cancel this audit before posting.')
        );
    }

    public static function selesaiAudit(): HtmlString
    {
        return new HtmlString(
            __('Physical counting will be closed and saved as a <b>Draft</b>.<br>Branch stock balance will <b>NOT</b> change yet until you review discrepancies and click <b>Post Audit</b>.')
        );
    }
}
