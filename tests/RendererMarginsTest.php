<?php

use PHPUnit\Framework\TestCase;
use Picqer\Barcode\Exceptions\InvalidOptionException;
use Picqer\Barcode\Renderers\DynamicHtmlRenderer;
use Picqer\Barcode\Renderers\HtmlRenderer;
use Picqer\Barcode\Renderers\JpgRenderer;
use Picqer\Barcode\Renderers\PngRenderer;
use Picqer\Barcode\Renderers\SvgRenderer;
use Picqer\Barcode\Types\TypeCode128;
use Picqer\Barcode\Types\TypeEan13;

class RendererMarginsTest extends TestCase
{
    public function test_svg_margins_preserve_bar_size_and_can_be_reset(): void
    {
        $barcode = (new TypeCode128())->getBarcode('12345678');
        $renderer = new SvgRenderer();
        $original = $renderer->render($barcode, $barcode->getWidth(), 30);
        $svg = $renderer->setMargins(10, 4)->render($barcode, $barcode->getWidth(), 30);

        $this->assertStringContainsString('width="99" height="38" viewBox="0 0 99 38"', $svg);
        $this->assertStringContainsString('<rect x="10" y="4" width="2" height="30"', $svg);
        $this->assertSame($original, $renderer->setMargins(0)->render($barcode, $barcode->getWidth(), 30));
    }

    public function test_svg_margins_match_verified_example(): void
    {
        $barcode = (new TypeEan13())->getBarcode('081231723897');
        $renderer = (new SvgRenderer())->setBackgroundColor([230, 230, 230])->setMargins(20, 10);

        $this->assertStringEqualsFile('tests/verified-files/081231723897-ean13-margins.svg', $renderer->render($barcode, $barcode->getWidth() * 2));
    }

    public function test_png_margins_use_the_background_color(): void
    {
        $barcode = (new TypeCode128())->getBarcode('12345678');
        $renderer = new PngRenderer();
        $renderer->setBackgroundColor([255, 255, 255])->setMargins(5, 2);
        $image = imagecreatefromstring($renderer->render($barcode, 79, 30));

        $this->assertSame(89, imagesx($image));
        $this->assertSame(34, imagesy($image));
        foreach ([[4, 2], [5, 1], [84, 31], [5, 32]] as [$x, $y]) {
            $this->assertSame(255, imagecolorsforindex($image, imagecolorat($image, $x, $y))['red']);
        }
        foreach ([[5, 2], [83, 31]] as [$x, $y]) {
            $this->assertSame(0, imagecolorsforindex($image, imagecolorat($image, $x, $y))['red']);
        }
    }

    public function test_jpg_single_margin_applies_to_all_sides(): void
    {
        $barcode = (new TypeCode128())->getBarcode('12345678');
        $jpg = (new JpgRenderer())->setMargins(10)->render($barcode, 158, 30);
        [$width, $height] = getimagesizefromstring($jpg);
        $this->assertSame([178, 50], [$width, $height]);
    }

    public function test_html_margins_grow_the_container_and_offset_the_bars(): void
    {
        $barcode = (new TypeCode128())->getBarcode('12345678');
        $renderer = new HtmlRenderer();
        $original = $renderer->render($barcode, $barcode->getWidth(), 30);
        $html = $renderer->setMargins(10, 4)->render($barcode, $barcode->getWidth(), 30);

        $this->assertStringContainsString('width:99px;height:38px;', $html);
        $this->assertStringContainsString('width:2px;height:30px;position:absolute;left:10px;top:4px', $html);
        $this->assertSame($original, $renderer->setMargins(0)->render($barcode, $barcode->getWidth(), 30));
    }

    public function test_dynamic_html_margins_pad_the_container(): void
    {
        $barcode = (new TypeCode128())->getBarcode('12345678');
        $renderer = new DynamicHtmlRenderer();
        $original = $renderer->render($barcode);
        $html = $renderer->setMargins(10, 4)->render($barcode);

        $this->assertStringContainsString('width:100%;height:100%;box-sizing:border-box;padding:4px 10px">', $html);
        $this->assertSame(2, substr_count($html, 'position:relative;width:100%;height:100%'));
        $this->assertSame(substr_count($html, '<div'), substr_count($html, '</div>'));
        $this->assertStringContainsString('left:0%;top:0', $html);
        $this->assertSame($original, $renderer->setMargins(0)->render($barcode));
    }

    public function test_negative_margins_are_rejected(): void
    {
        $this->expectException(InvalidOptionException::class);
        (new SvgRenderer())->setMargins(5, -1);
    }
}
