<?php

declare(strict_types=1);

namespace App\Util\Contract;

interface Arrayable {
    public function toArray(): array;
}
