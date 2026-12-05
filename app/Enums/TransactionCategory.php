<?php

namespace App\Enums;

enum TransactionCategory: string
{
    case TOPUP = 'topup';
    case SUBSCRIPTION_PURCHASE = 'subscription_purchase';
    case ADDON_PURCHASE = 'addon_purchase';
    case PAYMENT = 'payment';
    case REFUND = 'refund';
    case WITHDRAWAL = 'withdrawal';
    case PROMO_BONUS = 'promo_bonus';
    case ADMIN_ADJUSTMENT = 'admin_adjustment';

    public function getLabel(): string
    {
        return match ($this) {
            self::TOPUP => __('Top Up'),
            self::SUBSCRIPTION_PURCHASE => __('Subscription Purchase'),
            self::ADDON_PURCHASE => __('Addon Purchase'),
            self::PAYMENT => __('Invoice Payment'),
            self::REFUND => __('Refund'),
            self::WITHDRAWAL => __('Withdrawal'),
            self::PROMO_BONUS => __('Promo Bonus'),
            self::ADMIN_ADJUSTMENT => __('Admin Adjustment'),
        };
    }
}
