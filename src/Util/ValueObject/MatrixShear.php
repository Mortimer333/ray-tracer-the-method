<?php

declare(strict_types=1);

namespace App\Util\ValueObject;

use App\Engine\MatrixCalculatorEngine;

final readonly class MatrixShear extends Matrix
{
    public function __construct(
        float $xy = 0, float $xz = 0, float $yx = 0, float $yz = 0, float $zx = 0, float $zy = 0,
    ) {
        $grid = MatrixCalculatorEngine::IDENTITY_MATRIX;
        $grid[0][1] = $xy;
        $grid[0][2] = $xz;
        $grid[1][0] = $yx;
        $grid[1][2] = $yz;
        $grid[2][0] = $zx;
        $grid[2][1] = $zy;
        parent::__construct($grid);
    }
}
