<?php

declare(strict_types=1);

namespace App\Util\Contract;

use App\Util\Enum\DescriptorTypeEnum;

class PlainDescriptorAbstract implements Arrayable
{
    public function __construct(
        public readonly float $x,
        public readonly float $y,
        public readonly float $z,
        public readonly DescriptorTypeEnum $w,
    ) {
    }

    public function toArray(): array
    {
        return [$this->x, $this->y, $this->z, $this->w->value];
    }
}
