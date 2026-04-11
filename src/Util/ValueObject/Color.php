<?php

declare(strict_types=1);

namespace App\Util\ValueObject;

use App\Util\Contract\PlainDescriptorAbstract;
use App\Util\Enum\DescriptorTypeEnum;

final class Color extends PlainDescriptorAbstract
{
    public function __construct(float $r, float $g, float $b)
    {
        parent::__construct($r, $g, $b, DescriptorTypeEnum::Color->value);
    }

    public function getR(): float
    {
        return $this->x;
    }

    public function getG(): float
    {
        return $this->y;
    }

    public function getB(): float
    {
        return $this->z;
    }
}
