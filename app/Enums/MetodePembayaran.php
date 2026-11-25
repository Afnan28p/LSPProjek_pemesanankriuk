<?php

namespace App\Enums;

enum MetodePembayaran: string
{
    case TransferBank = 'transfer_bank';
    case Qris = 'qris';
    case EWallet = 'e_wallet';

    public function label(): string
    {
        return match ($this) {
            self::TransferBank => 'Transfer bank',
            self::Qris => 'QRIS',
            self::EWallet => 'E-wallet',
        };
    }

    public function tone(): string
    {
        return 'neutral';
    }
}
