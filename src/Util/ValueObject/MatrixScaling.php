<?php

declare(strict_types=1);

namespace App\Util\ValueObject;

use App\Engine\MatrixCalculatorEngine;

final readonly class MatrixScaling extends Matrix
{
    public function __construct(float $x, float $y, float $z) {
        $grid = MatrixCalculatorEngine::IDENTITY_MATRIX;
        $grid[0][0] = $x;
        $grid[1][1] = $y;
        $grid[2][2] = $z;
        parent::__construct($grid);
    }
}
