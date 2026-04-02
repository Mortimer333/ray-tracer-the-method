<?php

declare(strict_types=1);

namespace App\Util\ValueObject;

final readonly class Pixel
{
    public function __construct(
        public int $x,
        public int $y,
        public Color $color,
    ) {
    }
}
