<?php

namespace Picqer\Barcode\Renderers;

use Imagick;
use ImagickDraw;
use ImagickPixel;
use Picqer\Barcode\Barcode;
use Picqer\Barcode\BarcodeBar;
use Picqer\Barcode\Exceptions\BarcodeException;

class PngRenderer implements RendererInterface
{
    use HasMargins;

    /** @var array{int<0, 255>, int<0, 255>, int<0, 255>} */
    protected array $foregroundColor = [0, 0, 0];
    /** @var array{int<0, 255>, int<0, 255>, int<0, 255>}|null */
    protected ?array $backgroundColor = null;

    protected bool $useImagick;

    /**
     * @throws BarcodeException
     */
    public function __construct()
    {
        // Auto switch between GD and Imagick based on what is installed
        if (extension_loaded('imagick')) {
            $this->useImagick = true;
        } elseif (function_exists('imagecreate')) {
            $this->useImagick = false;
        } else {
            throw new BarcodeException('Neither the GD library nor the Imagick extension is installed!');
        }
    }

    /**
     * Force the use of Imagick image extension
     */
    public function useImagick(): self
    {
        $this->useImagick = true;
        return $this;
    }

    /**
     * Force the use of the GD image library
     */
    public function useGd(): self
    {
        $this->useImagick = false;
        return $this;
    }

    // Floats in width and height will be rounded to integers
    // For best (and valid) result, use a width as a factor of the width of the Barcode object
    // Example: $width = $barcode->getWidth() * 3
    public function render(Barcode $barcode, float $width = 200, float $height = 30): string
    {
        $width = (int)round($width);
        $height = (int)round($height);

        $canvasWidth = $width + 2 * $this->horizontalMargin;
        $canvasHeight = $height + 2 * $this->verticalMargin;
        $widthFactor = $width / $barcode->getWidth();

        if ($this->useImagick) {
            $image = $this->createImagickImageObject($canvasWidth, $canvasHeight);
            $imagickBarsShape = new ImagickDraw();
            $imagickBarsShape->setFillColor(new ImagickPixel('rgb(' . implode(',', $this->foregroundColor) .')'));
        } else {
            $image = $this->createGdImageObject($canvasWidth, $canvasHeight);
            $gdForegroundColor = $this->allocateGdColor($image, $this->foregroundColor);
        }

        // print bars
        $positionHorizontal = $this->horizontalMargin;
        /** @var BarcodeBar $bar */
        foreach ($barcode->getBars() as $bar) {
            $barWidth = $bar->getWidth() * $widthFactor;

            if ($bar->isBar() && $barWidth > 0) {
                $y = $this->verticalMargin + (int)round(($bar->getPositionVertical() * $height / $barcode->getHeight()));
                $barHeight = (int)round(($bar->getHeight() * $height / $barcode->getHeight()));

                // Both backends include the end pixel. Keep the original clipping at the barcode edge.
                $bottom = min($y + $barHeight, $this->verticalMargin + $height - 1);
                if ($this->useImagick) {
                    $imagickBarsShape->rectangle((int)round($positionHorizontal), $y, (int)round($positionHorizontal + $barWidth - 1), $bottom);
                } else {
                    \imagefilledrectangle($image, (int)round($positionHorizontal), $y, (int)round($positionHorizontal + $barWidth - 1), $bottom, $gdForegroundColor);
                }
            }
            $positionHorizontal += $barWidth;
        }

        if ($this->useImagick) {
            $image->drawImage($imagickBarsShape);
            return $image->getImageBlob();
        } else {
            if (! ob_start()) {
                throw new BarcodeException('Could not start the image output buffer.');
            }

            $this->generateGdImage($image);
            $imageData = ob_get_clean();
            if ($imageData === false) {
                throw new BarcodeException('Could not read the generated image data.');
            }

            return $imageData;
        }
    }

    // Use RGB color definitions, like [0, 0, 0] or [255, 255, 255]
    /**
     * @param array{int, int, int} $color
     * @throws BarcodeException
     */
    public function setForegroundColor(array $color): self
    {
        self::assertValidColor($color);
        $this->foregroundColor = $color;
        return $this;
    }

    // Use RGB color definitions, like [0, 0, 0] or [255, 255, 255]
    // If no color is set, the background will be transparent
    /**
     * @param array{int, int, int}|null $color
     * @throws BarcodeException
     */
    public function setBackgroundColor(?array $color): self
    {
        if ($color !== null) {
            self::assertValidColor($color);
        }
        $this->backgroundColor = $color;
        return $this;
    }

    /**
     * @param array{int, int, int} $color
     * @phpstan-assert array{int<0, 255>, int<0, 255>, int<0, 255>} $color
     * @throws BarcodeException
     */
    private static function assertValidColor(array $color): void
    {
        foreach ($color as $value) {
            if ($value < 0 || $value > 255) {
                throw new BarcodeException('Color values must be between 0 and 255.');
            }
        }
    }

    /** @return \GdImage */
    protected function createGdImageObject(int $width, int $height)
    {
        if ($width < 1 || $height < 1) {
            throw new BarcodeException('Image width and height must be at least 1 pixel.');
        }

        $image = \imagecreate($width, $height);

        if ($image === false) {
            throw new BarcodeException('Could not create GD image.');
        }

        if ($this->backgroundColor !== null) {
            // Colored background
            $backgroundColor = $this->allocateGdColor($image, $this->backgroundColor);
            \imagefill($image, 0, 0, $backgroundColor);
        } else {
            // Use transparent background
            $backgroundColor = $this->allocateGdColor($image, [255, 255, 255]);
            \imagecolortransparent($image, $backgroundColor);
        }

        return $image;
    }

    /** @param array{int<0, 255>, int<0, 255>, int<0, 255>} $color */
    private function allocateGdColor(\GdImage $image, array $color): int
    {
        $allocatedColor = \imagecolorallocate($image, $color[0], $color[1], $color[2]);
        if ($allocatedColor === false) {
            throw new BarcodeException('Could not allocate GD image color.');
        }

        return $allocatedColor;
    }

    protected function createImagickImageObject(int $width, int $height): Imagick
    {
        $image = new Imagick();
        if ($this->backgroundColor !== null) {
            // Colored background
            $backgroundColor = new ImagickPixel('rgb(' . implode(',', $this->backgroundColor) . ')');
        } else {
            // Use transparent background
            $backgroundColor = new ImagickPixel('none');
        }
        $image->newImage($width, $height, $backgroundColor, 'PNG');

        return $image;
    }

    /** @param \GdImage $image */
    protected function generateGdImage($image): void
    {
        \imagepng($image);
    }
}
