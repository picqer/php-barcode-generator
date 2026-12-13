<?php

namespace Picqer\Barcode\Renderers;

use Picqer\Barcode\Exceptions\InvalidOptionException;

trait HasMargins
{
    private int $horizontalMargin = 0;
    private int $verticalMargin = 0;

    public function setMargins(int $horizontal, ?int $vertical = null): self
    {
        $vertical ??= $horizontal;
        if ($horizontal < 0 || $vertical < 0) {
            throw new InvalidOptionException('Margins cannot be negative.');
        }

        $this->horizontalMargin = $horizontal;
        $this->verticalMargin = $vertical;

        return $this;
    }
}
