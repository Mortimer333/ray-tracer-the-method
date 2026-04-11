<?php

declare(strict_types=1);

namespace App\Util\ValueObject;

use App\Util\Contract\PlainDescriptorAbstract;
use App\Util\Enum\DescriptorTypeEnum;

final class Vector extends PlainDescriptorAbstract
{
    public function __construct(float $x, float $y, float $z)
    {
        parent::__construct($x, $y, $z, DescriptorTypeEnum::Vector->value);
    }
}
