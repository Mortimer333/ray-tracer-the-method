<?php

declare(strict_types=1);

namespace App\Util\ValueObject;

use App\Engine\MatrixCalculatorEngine;

final readonly class MatrixTranslation extends Matrix
{
    public function __construct(float $x, float $y, float $z) {
        $grid = MatrixCalculatorEngine::IDENTITY_MATRIX;
        $grid[0][3] = $x;
        $grid[1][3] = $y;
        $grid[2][3] = $z;
        parent::__construct($grid);
    }
}
