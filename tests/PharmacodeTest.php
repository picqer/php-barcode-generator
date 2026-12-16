<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PharmacodeTest extends TestCase
{
    public function test_validation_triggerd_when_generating_zero_code()
    {
        $pharmacode = new Picqer\Barcode\Types\TypePharmacodeTwoCode();

        $this->expectException(Picqer\Barcode\Exceptions\InvalidLengthException::class);

        $pharmacode->getBarcode('0');
    }

    #[DataProvider('invalidPharmacodes')]
    public function test_validation_triggered_when_generating_pharmacode_below_one(string $code)
    {
        $pharmacode = new Picqer\Barcode\Types\TypePharmacode();

        $this->expectException(Picqer\Barcode\Exceptions\InvalidLengthException::class);

        $pharmacode->getBarcode($code);
    }

    public static function invalidPharmacodes(): array
    {
        return [
            'empty' => [''],
            'zero' => ['0'],
            'negative' => ['-4'],
            'not numeric' => ['abc'],
        ];
    }
}
