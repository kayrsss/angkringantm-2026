<?php

namespace App\Services\Pembayaran\Exceptions;

use UnexpectedValueException;

class NominalMidtransTidakSesuaiException extends UnexpectedValueException
{
    public function __construct(
        public readonly int $expectedAmount,
        public readonly mixed $reportedAmount,
        public readonly ?string $transactionId = null,
        string $message = 'Nominal pembayaran Midtrans tidak sesuai dengan transaksi.'
    ) {
        parent::__construct($message);
    }
}
