<?php

declare(strict_types=1);

namespace App\Util\Entity;

use App\Util\ValueObject\Identity;

class Canvas {
    private Identity $id;
    /** @var array<array<Pixel>>  */
    public array $grid = [];

    public function __construct(
        public int $width,
        public int $height,
    ) {
        $this->id = new Identity();
    }
}
