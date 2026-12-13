<?php

namespace Picqer\Barcode\Renderers;

use Picqer\Barcode\Barcode;
use Picqer\Barcode\BarcodeBar;

class HtmlRenderer implements RendererInterface
{
    use HasMargins;

    /** @var array{int, int, int} */
    protected array $foregroundColor = [0, 0, 0];
    /** @var array{int, int, int}|null */
    protected ?array $backgroundColor = null;

    public function render(Barcode $barcode, float $width = 200, float $height = 30): string
    {
        $widthFactor = $width / $barcode->getWidth();

        $canvasWidth = $width + 2 * $this->horizontalMargin;
        $canvasHeight = $height + 2 * $this->verticalMargin;

        $html = '<div style="font-size:0;position:relative;width:' . $canvasWidth . 'px;height:' . $canvasHeight . 'px;' . ($this->backgroundColor ? 'background-color:rgb(' . implode(',', $this->backgroundColor) . ');' : '') . '">' . PHP_EOL;

        $positionHorizontal = $this->horizontalMargin;
        /** @var BarcodeBar $bar */
        foreach ($barcode->getBars() as $bar) {
            $barWidth = round(($bar->getWidth() * $widthFactor), 3);
            $barHeight = round(($bar->getHeight() * $height / $barcode->getHeight()), 3);

            if ($bar->isBar() && $barWidth > 0) {
                $positionVertical = $this->verticalMargin + round(($bar->getPositionVertical() * $height / $barcode->getHeight()), 3);

                // draw a vertical bar
                $html .= '<div style="background-color:rgb(' . implode(',', $this->foregroundColor) . ');width:' . $barWidth . 'px;height:' . $barHeight . 'px;position:absolute;left:' . $positionHorizontal . 'px;top:' . $positionVertical . (($positionVertical > 0) ? 'px' : '') . '">&nbsp;</div>' . PHP_EOL;
            }

            $positionHorizontal += $barWidth;
        }

        $html .= '</div>' . PHP_EOL;

        return $html;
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
}
