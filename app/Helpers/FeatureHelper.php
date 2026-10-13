<?php

namespace App\Helpers;

use App\Models\Tenant\FeatureLimit;
use App\Models\Tenant\FeatureToggle;

class FeatureHelper
{
    /**
     * Mengecek apakah fitur Finance Advance (Double-Entry) diaktifkan.
     */
    public static function isFinanceAdvanceEnabled(): bool
    {
        // 1. Cek hak akses/limit dari database (apakah expired/tidak berhak)
        $limit = FeatureLimit::where('feature_code', 'finance_advance')->first();
        if (!$limit || $limit->is_expired) {
            return false;
        }

        // 2. Cek sakelar dari sisi tenant (ON/OFF)
        $toggle = FeatureToggle::where('feature_code', 'finance_advance')->first();

        return $toggle ? (bool) $toggle->is_enabled : false;
    }
}
