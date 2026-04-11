<?php

declare(strict_types=1);

namespace App\Util\Contract;

class PlainDescriptorAbstract implements Arrayable
{
    public function __construct(
        public readonly float $x,
        public readonly float $y,
        public readonly float $z,
        public readonly float $w,
    ) {
    }

    public function toArray(): array
    {
        return [$this->x, $this->y, $this->z, $this->w];
    }
}
