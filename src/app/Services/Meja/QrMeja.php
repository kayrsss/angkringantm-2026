<?php

namespace App\Services\Meja;

use App\Models\Meja;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;

class QrMeja
{
    public function renderSvg(Meja $meja): string
    {
        $qrCode = new QrCode(
            data: $meja->urlMenu(),
            size: 300,
            margin: 15
        );

        $writer = new SvgWriter();

        return $writer->write($qrCode)->getString();
    }
}
