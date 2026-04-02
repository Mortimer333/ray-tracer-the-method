<?php

declare(strict_types=1);

namespace App\Util\Enum;

enum DescriptorTypeEnum: int
{
    case Vector = 0;
    case Point = 1;
    case Color = 2;
}
