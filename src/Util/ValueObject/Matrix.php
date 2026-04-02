<?php

declare(strict_types=1);

namespace App\Util\ValueObject;

final readonly class Matrix
{
    public function __construct(
        public array $grid,
    ) {
        if (count($this->grid) == 0) {
            throw new \InvalidArgumentException("Grid cannot be empty!");
        }

        $size = count($this->grid[0]);
        if ($size === 0) {
            throw new \InvalidArgumentException("Grid row cannot be empty!");
        }

        if ($size !== count($this->grid)) {
            throw new \InvalidArgumentException("Grid has to be symmetrical!");
        }

        foreach ($this->grid as $row) {
            if (count($row) != $size) {
                throw new \InvalidArgumentException("All grid rows must have equal size!");
            }
        }
    }
}
