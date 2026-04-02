<?php

declare(strict_types=1);

namespace App\Util\ValueObject;

use App\Util\ValueObject\Point;
use App\Util\ValueObject\Vector;

final readonly class Projectile
{
    public function __construct(
        public Point  $position,
        public Vector $velocity,
    ) {
    }
}
