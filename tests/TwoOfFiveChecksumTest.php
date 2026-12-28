<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Picqer\Barcode\Types\TypeInterleaved25;
use Picqer\Barcode\Types\TypeInterleaved25Checksum;
use Picqer\Barcode\Types\TypeStandard2of5Checksum;

class TwoOfFiveChecksumTest extends TestCase
{
    /**
     * Mod 10 check digit with weight 3 on the rightmost data digit.
     */
    public static function evenLengthCodes(): array
    {
        return [
            ['1234', '12348'],
            ['12', '123'],
            ['0012345678', '00123456784'],
        ];
    }

    #[DataProvider('evenLengthCodes')]
    public function test_standard_2_of_5_check_digit_for_even_length_codes(string $code, string $expected)
    {
        $this->assertSame($expected, (new TypeStandard2of5Checksum())->getBarcode($code)->getBarcode());
    }

    #[DataProvider('evenLengthCodes')]
    public function test_interleaved_2_of_5_check_digit_for_even_length_codes(string $code, string $expected)
    {
        $this->assertEquals(
            (new TypeInterleaved25())->getBarcode($expected)->getBars(),
            (new TypeInterleaved25Checksum())->getBarcode($code)->getBars()
        );
    }

    public function test_leading_zero_does_not_change_the_check_digit()
    {
        $this->assertSame('12348', (new TypeStandard2of5Checksum())->getBarcode('1234')->getBarcode());
        $this->assertSame('012348', (new TypeStandard2of5Checksum())->getBarcode('01234')->getBarcode());
    }
}
