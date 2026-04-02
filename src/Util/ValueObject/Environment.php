<?php

declare(strict_types=1);

namespace App\Util\ValueObject;

final readonly class Environment
{
    public function __construct(
        public Vector $gravity,
        public Vector $wind,
    ) {
    }
}
