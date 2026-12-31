<?php

use Picqer\Barcode\Exceptions\InvalidCharacterException;
use Picqer\Barcode\Types\TypeInterface;
use Picqer\Barcode\Types\TypeKix;
use Picqer\Barcode\Types\TypePlanet;
use Picqer\Barcode\Types\TypePostnet;
use Picqer\Barcode\Types\TypeRms4cc;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class InvalidInputTest extends TestCase
{
    /** @return array<string, array{TypeInterface, string}> */
    public static function invalidCharacters(): array
    {
        return [
            'POSTNET letter' => [new TypePostnet(), '1234A'],
            'PLANET letter' => [new TypePlanet(), '1234A'],
            'RMS4CC space' => [new TypeRms4cc(), 'SN3 1SD'],
            'KIX dash' => [new TypeKix(), '2500GG-30'],
        ];
    }

    #[DataProvider('invalidCharacters')]
    public function test_invalid_character_throws_exception(TypeInterface $type, string $code)
    {
        $this->expectException(InvalidCharacterException::class);

        $type->getBarcode($code);
    }
}
