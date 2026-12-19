<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Picqer\Barcode\BarcodeBar;
use Picqer\Barcode\Types\TypeCodabar;
use Picqer\Barcode\Types\TypeCode11;
use Picqer\Barcode\Types\TypeCode128;
use Picqer\Barcode\Types\TypeInterface;
use Picqer\Barcode\Types\TypeTelepenNumeric;
use Picqer\Barcode\Types\TypeUpcExtension5;

class EncodingTest extends TestCase
{
    #[DataProvider('codes')]
    public function test_bar_and_space_widths(TypeInterface $type, string $code, string $widths)
    {
        $bars = array_filter($type->getBarcode($code)->getBars(), fn (BarcodeBar $bar) => $bar->getWidth() > 0);

        $this->assertSame($widths, implode('', array_map(fn (BarcodeBar $bar) => $bar->getWidth(), $bars)));
    }

    public static function codes(): array
    {
        return [
            'EAN-5 check digit 4' => [new TypeUpcExtension5(), '51864', '1121231111222113121111114111132'],
            'Codabar plus sign' => [new TypeCodabar(), '+', '112212111121212111221211'],
            'Code 128 with two control characters' => [new TypeCode128(), "a\x01\x02b", '2112141211243111411211241214214113111214211412212331112'],
            'Code 11 with check digit K 10' => [new TypeCode11(), '1234567894', '112211211121121121221111112121212111122111111221211211211111112121212111112111112211'],
            'Telepen with check digit 0' => [new TypeTelepenNumeric(), '1360', '1111111111333133113111111133111131313131331111111111'],
        ];
    }
}
