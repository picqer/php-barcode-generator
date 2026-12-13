<?php

namespace Picqer\Barcode\Renderers;

use Picqer\Barcode\Barcode;
use Picqer\Barcode\BarcodeBar;
use Picqer\Barcode\Exceptions\InvalidOptionException;

class SvgRenderer implements RendererInterface
{
    use HasMargins;

    /** @var array{int, int, int} */
    protected array $foregroundColor = [0, 0, 0];
    /** @var array{int, int, int}|null */
    protected ?array $backgroundColor = null;
    protected string $svgType = self::TYPE_SVG_STANDALONE;

    public const TYPE_SVG_STANDALONE = 'standalone';
    public const TYPE_SVG_INLINE = 'inline';

    public function render(Barcode $barcode, float $width = 200, float $height = 30): string
    {
        $canvasWidth = $width + 2 * $this->horizontalMargin;
        $canvasHeight = $height + 2 * $this->verticalMargin;
        $widthFactor = $width / $barcode->getWidth();

        $svg = '';
        if ($this->svgType === self::TYPE_SVG_STANDALONE) {
            $svg .= '<?xml version="1.0" standalone="no" ?>' . PHP_EOL;
            $svg .= '<!DOCTYPE svg PUBLIC "-//W3C//DTD SVG 1.1//EN" "http://www.w3.org/Graphics/SVG/1.1/DTD/svg11.dtd">' . PHP_EOL;
        }
        $svg .= '<svg width="' . $canvasWidth . '" height="' . $canvasHeight . '" viewBox="0 0 ' . $canvasWidth . ' ' . $canvasHeight . '" version="1.1" xmlns="http://www.w3.org/2000/svg">' . PHP_EOL;
        $svg .= "\t" . '<desc>' . htmlspecialchars($barcode->getBarcode()) . '</desc>' . PHP_EOL;

        // Add background rectangle if backgroundColor is set
        if ($this->backgroundColor !== null) {
            $svg .= "\t" . '<rect id="background" width="100%" height="100%" fill="rgb(' . implode(',', $this->backgroundColor) . ')"/>' . PHP_EOL;
        }

        $svg .= "\t" . '<g id="bars" fill="rgb(' . implode(',', $this->foregroundColor) . ')" stroke="none">' . PHP_EOL;

        // print bars
        $positionHorizontal = $this->horizontalMargin;
        /** @var BarcodeBar $bar */
        foreach ($barcode->getBars() as $bar) {
            $barWidth = round(($bar->getWidth() * $widthFactor), 3);
            $barHeight = round(($bar->getHeight() * $height / $barcode->getHeight()), 3);

            if ($bar->isBar() && $barWidth > 0) {
                $positionVertical = $this->verticalMargin + round(($bar->getPositionVertical() * $height / $barcode->getHeight()), 3);
                // draw a vertical bar
                $svg .= "\t\t" . '<rect x="' . $positionHorizontal . '" y="' . $positionVertical . '" width="' . $barWidth . '" height="' . $barHeight . '" />' . PHP_EOL;
            }

            $positionHorizontal += $barWidth;
        }

        $svg .= "\t</g>" . PHP_EOL;
        $svg .= '</svg>' . PHP_EOL;

        return $svg;
    }

    /** @param array{int, int, int} $color */
    public function setForegroundColor(array $color): self
    {
        $this->foregroundColor = $color;
        return $this;
    }

    /** @param array{int, int, int}|null $color */
    public function setBackgroundColor(?array $color): self
    {
        $this->backgroundColor = $color;
        return $this;
    }

    public function setSvgType(string $svgType): self
    {
        if (! in_array($svgType, [self::TYPE_SVG_INLINE, self::TYPE_SVG_STANDALONE])) {
            throw new InvalidOptionException();
        }

        $this->svgType = $svgType;
        return $this;
    }
}
