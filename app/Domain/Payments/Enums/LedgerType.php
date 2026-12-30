<?php

namespace App\Domain\Payments\Enums;

enum LedgerType: string
{
    case Charge = 'charge';
    case Refund = 'refund';
    case Transfer = 'transfer';
    case TransferReversal = 'transfer_reversal';
}
