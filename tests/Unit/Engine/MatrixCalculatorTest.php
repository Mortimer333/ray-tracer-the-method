<?php

declare(strict_types=1);

namespace Tests\Unit\Engine;

use App\Engine\MatrixCalculatorEngine;
use App\Engine\PlainCalculatorEngine;
use App\Util\Contract\PlainDescriptorAbstract;
use App\Util\ValueObject\Matrix;
use App\Util\ValueObject\MatrixScaling;
use App\Util\ValueObject\MatrixShear;
use App\Util\ValueObject\MatrixTranslation;
use App\Util\ValueObject\Point;
use App\Util\ValueObject\MatrixRotation;
use App\Util\ValueObject\Vector;
use Codeception\Attribute\Depends;
use Codeception\Attribute\Examples;
use Tests\Support\UnitTester;

class MatrixCalculatorTest extends \Codeception\Test\Unit
{
    protected UnitTester $tester;

    protected function setUp(): void {
        $this->calc = new PlainCalculatorEngine();
        $this->engine = new MatrixCalculatorEngine($this->calc);
    }

    #[Examples([[1, 1], [2, 2]], true, "Happy path")]
    #[Examples([[1], [1, 2]], false, "Different row count")]
    #[Examples([[], []], false, "Empty rows")]
    #[Examples([], false, "No rows")]
    #[Examples([[1, 2, 3], [1, 2, 3]], false, "Asymmetrical")]
    public function testMatrixValidationWorksAsExpected(array $matrix, bool $success): void
    {
        if (!$success) {
            $this->expectException(\InvalidArgumentException::class);
        }
        $matrix = new Matrix($matrix);
        $this->assertInstanceOf(Matrix::class, $matrix);
    }

    #[Examples([
        [1, 2, 3],
        [1, 2, 3],
        [1, 2, 3],
    ], [
        [1, 2, 3],
        [1, 2, 3],
        [1, 2, 3],
    ], true, "Happy path")]
    #[Examples([
        [1, 2, 3],
        [1, 2, 3],
        [1, 2, 3],
    ], [
        [1, 2, 3],
        [1, 2, 3],
        [1, 2, 4],
    ], false, "Not the same")]
    #[Examples([
        [1, 2, 3],
        [1, 2, 3],
        [1, 2, 3],
    ], [
        [1, 2],
        [1, 2],
    ], false, "Different sizes")]
    public function testMatrixComparingWorksAsExpected(array $a, array $b, bool $success, $desc): void
    {
        $a = new Matrix($a);
        $b = new Matrix($b);
        $this->assertEquals($success, $this->engine->equal($a, $b), $desc);
        $this->assertEquals($success, $this->engine->equal($b, $a), $desc);
    }

    #[Examples([
        [1, 2, 3, 4],
        [5, 6, 7, 8],
        [9, 8, 7, 6],
        [5, 4, 3, 2],
    ], [
        [-2, 1, 2, 3],
        [3, 2, 1, -1],
        [4, 3, 6, 5],
        [1, 2, 7, 8],
    ], [
        [20, 22, 50, 48],
        [44, 54, 114, 108],
        [40, 58, 110, 102],
        [16, 26, 46, 42],
    ], false, "Happy path")]
    #[Examples([
        [1],
    ], [
        [-2],
    ], [
        [-2],
    ], false, "Smaller")]
    #[Examples([
        [1],
    ], [
        [-2, 2],
        [-2, 2],
    ], [
        [20],
    ], true, "Invalid")]
    #[Examples([
        [0, 1,  2,  4],
        [1, 2,  4,  8],
        [2, 4,  8, 16],
        [4, 8, 16, 32],
    ], MatrixCalculatorEngine::IDENTITY_MATRIX, [
        [0, 1,  2,  4],
        [1, 2,  4,  8],
        [2, 4,  8, 16],
        [4, 8, 16, 32],
    ], false, "Identity matrix")]
    public function testMultiplicationWorksAsExpected(
        array $a,
        array $b,
        array $expected,
        bool $error,
        string $desc,
    ): void {
        if ($error) {
            $this->expectException(\InvalidArgumentException::class);
        }
        $result = $this->engine->multiply(new Matrix($a), new Matrix($b));
        $this->assertInstanceOf(Matrix::class, $result);
        foreach ($expected as $i => $row) {
            foreach ($row as $j => $cell) {
                $this->assertEquals(
                    $cell,
                    $result->grid[$i][$j],
                    $desc . " [$i][$j]\n" . json_encode($result->grid, JSON_PRETTY_PRINT),
                );
            }
        }
    }

    #[Examples(new Point(1, 2, 3), new Matrix([
        [1, 2, 3, 4],
        [2, 4, 4, 2],
        [8, 6, 4, 1],
        [0, 0, 0, 1],
    ]), Point::class, 18, 24, 33)]
    #[Examples(new Point(1, 2, 3), new Matrix(MatrixCalculatorEngine::IDENTITY_MATRIX), Point::class, 1, 2, 3)]
    public function testPlainDescriptorsAreProperlyMultiplied(
        PlainDescriptorAbstract $descriptor,
        Matrix $matrix,
        string $expected,
        float $expX,
        float $expY,
        float $expZ,
    ): void {
        $newDesc = $this->engine->multiplyDescriptor($matrix, $descriptor);
        $this->assertInstanceOf($expected, $newDesc);
        $this->assertEquals($newDesc->x, $expX);
        $this->assertEquals($newDesc->y, $expY);
        $this->assertEquals($newDesc->z, $expZ);
    }

    #[Depends('testMatrixComparingWorksAsExpected')]
    #[Examples(new Matrix([
        [1, 2, 3, 4],
        [2, 4, 4, 2],
        [8, 6, 4, 1],
        [0, 0, 0, 1],
    ]), new Matrix([
        [1, 2, 8, 0],
        [2, 4, 6, 0],
        [3, 4, 4, 0],
        [4, 2, 1, 1],
    ]))]
    #[Examples(new Matrix([
        [1, 2, 3, 4],
        [1, 2, 3, 4],
        [1, 2, 3, 4],
        [1, 2, 3, 4],
    ]), new Matrix([
        [1, 1, 1, 1],
        [2, 2, 2, 2],
        [3, 3, 3, 3],
        [4, 4, 4, 4],
    ]))]
    public function testMatrixTranspositionIsDoneCorrectly(
        Matrix $object,
        Matrix $expected,
    ): void {
        $this->assertTrue($this->engine->equal($expected, $this->engine->transpose($object)));
    }

    #[Depends('testMatrixComparingWorksAsExpected')]
    public function testTransposedIdentityMatrixBecomesIdentityMatrix(): void
    {
        $identity = new Matrix(MatrixCalculatorEngine::IDENTITY_MATRIX);
        $this->assertTrue($this->engine->equal($identity, $this->engine->transpose($identity)));
    }

    #[Examples(new Matrix([
        [ 1, 5],
        [-3, 2],
    ]), 17)]
    #[Examples(new Matrix([
        [1, 1],
        [1, 1],
    ]), 0)]
    public function testEngineIsProperlyCalculatingDeterminant(
        Matrix $subject,
        float $expected,
    ): void {
        $this->assertEquals($expected, $this->engine->findDeterminant($subject));
    }

    #[Examples(new Matrix([
        [1, 1],
        [1, 2],
    ]), 0, 0, new Matrix([
        [2],
    ]))]
    #[Examples(new Matrix([
        [1, 1, 1],
        [1, 2, 2],
        [1, 2, 2],
    ]), 0, 0, new Matrix([
        [2, 2],
        [2, 2],
    ]))]
    #[Examples(new Matrix([
        [2, 1, 2],
        [2, 1, 2],
        [1, 1, 1],
    ]), 2, 1, new Matrix([
        [2, 2],
        [2, 2],
    ]))]
    #[Examples(new Matrix([
        [2, 2, 1, 2],
        [1, 1, 1, 1],
        [2, 2, 1, 2],
        [2, 2, 1, 2],
    ]), 1, 2, new Matrix([
        [2, 2, 2],
        [2, 2, 2],
        [2, 2, 2],
    ]))]
    #[Examples(new Matrix([
        [1, 5, 0],
        [-3, 2, 7],
        [0, 6, -3],
    ]), 0, 2, new Matrix([
        [-3, 2],
        [0, 6],
    ]))]
    #[Examples(new Matrix([
        [-6, 1, 1, 6],
        [-8, 5, 8, 6],
        [-1, 0, 8, 2],
        [-7, 1, -1, 1],
    ]), 2, 1, new Matrix([
        [-6, 1, 6],
        [-8, 8, 6],
        [-7, -1, 1],
    ]))]
    public function testSubmatrixesAreRetrievedProperly(
        Matrix $subject,
        int $row,
        int $col,
        Matrix $expected,
    ): void {
        $this->assertEquals($expected, $this->engine->findSubmatrix($subject, $row, $col));
    }

    public function testMatrixOfSizeOneDoesntHaveSubmatrix(): void {
        $this->expectException(\InvalidArgumentException::class);
        $this->engine->findSubmatrix(new Matrix([
            [1],
        ]), 0, 0);
    }

    #[Depends('testEngineIsProperlyCalculatingDeterminant', 'testSubmatrixesAreRetrievedProperly')]
    #[Examples(new Matrix([
        [3, 5, 0],
        [2, -1, -7],
        [6, -1, 5],
    ]), 1, 0, 25)]
    #[Examples(new Matrix([
        [2, 3, 4],
        [1, 2, 3],
        [0, 1, 2],
    ]), 1, 0, 2)]
    public function testMinorAndDeterminantAreProperlyCalculated(
        Matrix $subject,
        int $row,
        int $col,
        float $expected,
    ): void {
        $submatrix = $this->engine->findSubmatrix($subject, $row, $col);
        $this->assertEquals($expected, $this->engine->findDeterminant($submatrix));
        $this->assertEquals($expected, $this->engine->findMinor($subject, $row, $col));
    }

    #[Depends('testMinorAndDeterminantAreProperlyCalculated')]
    #[Examples(new Matrix([
        [3, 5, 0],
        [2, -1, -7],
        [6, -1, 5],
    ]), 0, 0, -12, -12)]
    #[Examples(new Matrix([
        [3, 5, 0],
        [2, -1, -7],
        [6, -1, 5],
    ]), 1, 0, 25, -25)]
    public function testCofactorsAndMinorsAreProperlyCalculated(
        Matrix $subject,
        int $row,
        int $col,
        float $expectedMinor,
        float $expectedCofactor,
    ): void {
        $this->assertEquals($expectedMinor, $this->engine->findMinor($subject, $row, $col));
        $this->assertEquals($expectedCofactor, $this->engine->findCofactor($subject, $row, $col));
    }

    public function testCalculateDeterminantOf3x3MatrixProperly(): void
    {
        $matrix = new Matrix([
           [1, 2, 6],
           [-5, 8, -4],
           [2, 6, 4],
        ]);
        $this->assertEquals(56, $this->engine->findCofactor($matrix, 0, 0));
        $this->assertEquals(12, $this->engine->findCofactor($matrix, 0, 1));
        $this->assertEquals(-46, $this->engine->findCofactor($matrix, 0, 2));
        $this->assertEquals(-196, $this->engine->findDeterminant($matrix));
    }

    public function testCalculateDeterminantOf4x4MatrixProperly(): void
    {
        $matrix = new Matrix([
            [-2, -8, 3, 5],
            [-3, 1, 7, 3],
            [1, 2, -9, 6],
            [-6, 7, 7, -9],
        ]);
        $this->assertEquals(690, $this->engine->findCofactor($matrix, 0, 0));
        $this->assertEquals(447, $this->engine->findCofactor($matrix, 0, 1));
        $this->assertEquals(210, $this->engine->findCofactor($matrix, 0, 2));
        $this->assertEquals(51, $this->engine->findCofactor($matrix, 0, 3));
        $this->assertEquals(-4071, $this->engine->findDeterminant($matrix));
    }

    #[Examples(new Matrix([
        [6, 4, 4, 4],
        [5, 5, 7, 6],
        [4, -9, 3, -7],
        [9, 1, 7, -6],
    ]), true)]
    #[Examples(new Matrix([
        [-4, 2, -2, -3],
        [9, 6, 2, 6],
        [0, -5, 1, -5],
        [0, 0, 0, 0],
    ]), false)]
    public function testEngineIsAbleToDetectNoninvertibleMatrix(
        Matrix $matrix,
        bool $expected,
    ): void {
        $this->assertEquals($expected, $this->engine->isInvertible($matrix));
    }


    #[Examples(new Matrix([
        [-5, 2, 6, -8],
        [1, -5, 1, 8],
        [7, 7, -6, -7],
        [1, -3, 7, 4],
    ]), new Matrix([
        [
            0.21804511278195488,
            0.45112781954887216,
            0.24060150375939848,
            -0.045112781954887216
        ],
        [
            -0.8082706766917294,
            -1.4567669172932332,
            -0.44360902255639095,
            0.5206766917293233
        ],
        [
            -0.07894736842105263,
            -0.2236842105263158,
            -0.05263157894736842,
            0.19736842105263158
        ],
        [
            -0.5225563909774437,
            -0.8139097744360902,
            -0.3007518796992481,
            0.30639097744360905
        ],
    ]))]
    #[Examples(new Matrix([
        [8, -5, 9, 2],
        [7, 5, 6, 1],
        [-6, 0, 9, 6],
        [-3, 0, -9, -4],
    ]), new Matrix([
        [
            -0.15384615384615385,
            -0.15384615384615385,
            -0.28205128205128205,
            -0.5384615384615384
        ],
        [
            -0.07692307692307693,
            0.12307692307692308,
            0.02564102564102564,
            0.03076923076923077
        ],
        [
            0.358974358974359,
            0.358974358974359,
            0.4358974358974359,
            0.9230769230769231
        ],
        [
            -0.6923076923076923,
            -0.6923076923076923,
            -0.7692307692307693,
            -1.9230769230769231
        ]
    ]))]
    #[Examples(new Matrix([
        [9, 3, 0, 9],
        [-5, -2, -6, -3],
        [-4, 9, 6, 4],
        [-7, 6, 6, 2],
    ]), new Matrix([
        [
            -0.040740740740740744,
            -0.07777777777777778,
            0.14444444444444443,
            -0.2222222222222222
        ],
        [
            -0.07777777777777778,
            0.03333333333333333,
            0.36666666666666664,
            -0.3333333333333333
        ],
        [
            -0.029012345679012345,
            -0.14629629629629629,
            -0.10925925925925926,
            0.12962962962962962
        ],
        [
            0.17777777777777778,
            0.06666666666666667,
            -0.26666666666666666,
            0.3333333333333333
        ]
    ]))]
    #[Depends('testMatrixComparingWorksAsExpected')]
    public function testInverseMatrixWorksProperly(
        Matrix $subject,
        Matrix $expected,
    ): void
    {
        $this->assertTrue($this->engine->equal($expected, $this->engine->inverse($subject)));
    }

    #[Depends('testMatrixComparingWorksAsExpected')]
    public function testMultipliedMatrixCanBeReversedUsingItsInverse(): void
    {
        $a = new Matrix([
            [3, -9, 7, 3],
            [3, -8, 2, -9],
            [-4, 4, 4, 1],
            [-6, 5, -1, 1],
        ]);
        $b = new Matrix([
            [8, 2, 2, 2],
            [3, -1, 7, 0],
            [7, 0, 5, 4],
            [6, -2, 0, 5],
        ]);

        $c = $this->engine->multiply($a, $b);
        $inverseB = $this->engine->inverse($b);
        $revertedA = $this->engine->multiply($c, $inverseB);
        $this->assertTrue($this->engine->equal($a, $revertedA));
    }

    public function testMultiplyingPointByMatrixTranslationWorksProperly(): void
    {
        $translation = new MatrixTranslation(5, -3, 2);
        $point = new Point(-3, 4, 5);
        $result = $this->engine->multiplyDescriptor($translation, $point);
        $this->assertTrue($this->calc->equal(
            new Point(2, 1, 7),
            $result,
        ));
    }

    public function testMultiplyingPointByInverseOfMatrixTranslationWorksProperly(): void
    {
        $translation = $this->engine->inverse(new MatrixTranslation(5, -3, 2));
        $point = new Point(-3, 4, 5);
        $this->assertTrue($this->calc->equal(
            new Point(-8, 7, 3),
            $this->engine->multiplyDescriptor($translation, $point),
        ));
    }

    public function testMultiplyingVectorByMatrixTranslationDoesntChangeTheVector(): void
    {
        $translation = $this->engine->inverse(new MatrixTranslation(5, -3, 2));
        $vector = new Vector(-3, 4, 5);
        $this->assertTrue($this->calc->equal(
            $vector,
            $this->engine->multiplyDescriptor($translation, $vector),
        ));
    }

    #[Examples(
        new MatrixScaling(2, 3, 4),
        new Point(-4, 6, 8),
        new Point(-8, 18, 32),
    )]
    #[Examples(
        new MatrixScaling(2, 3, 4),
        new Vector(-4, 6, 8),
        new Vector(-8, 18, 32),
    )]
    #[Examples(
        new MatrixScaling(-1, 1, 1),
        new Point(2, 3, 4),
        new Point(-2, 3, 4),
    )]
    #[Examples(
        new MatrixScaling(2, 3, 4),
        new Point(-4, 6, 8),
        new Point(-2, 2, 2),
        true,
    )]
    #[Examples(
        new MatrixScaling(2, 3, 4),
        new Vector(-4, 6, 8),
        new Vector(-2, 2, 2),
        true,
    )]
    public function testScalingWorksProperly(
        MatrixScaling $scaling,
        PlainDescriptorAbstract $descriptor,
        PlainDescriptorAbstract $expected,
        bool $inverse = false,
    ): void {
        if ($inverse) {
            $scaling = $this->engine->inverse($scaling);
        }
        $result = $this->engine->multiplyDescriptor($scaling, $descriptor);
        $this->assertTrue($this->calc->equal(
            $expected,
            $result,
        ));
    }

    public const SQRT_TWO = 1.4142135623731;

    #[Examples(
        new MatrixRotation(1/4, MatrixRotation::BY_X_AXIS),
        new Point(0, 1, 0),
        new Point(0, self::SQRT_TWO/2, self::SQRT_TWO/2),
    )]
    #[Examples(
        new MatrixRotation(1/2, MatrixRotation::BY_X_AXIS),
        new Point(0, 1, 0),
        new Point(0, 0, 1),
    )]
    #[Examples(
        new MatrixRotation(1/4, MatrixRotation::BY_X_AXIS),
        new Point(0, 1, 0),
        new Point(0, self::SQRT_TWO/2, -self::SQRT_TWO/2),
        true,
    )]
    #[Examples(
        new MatrixRotation(1/4, MatrixRotation::BY_Y_AXIS),
        new Point(0, 0, 1),
        new Point(self::SQRT_TWO/2, 0, self::SQRT_TWO/2),
    )]
    #[Examples(
        new MatrixRotation(1/2, MatrixRotation::BY_Y_AXIS),
        new Point(0, 0, 1),
        new Point(1, 0, 0),
    )]
    #[Examples(
        new MatrixRotation(1/4, MatrixRotation::BY_Z_AXIS),
        new Point(0, 1, 0),
        new Point(-self::SQRT_TWO/2, self::SQRT_TWO/2, 0),
    )]
    #[Examples(
        new MatrixRotation(1/2, MatrixRotation::BY_Z_AXIS),
        new Point(0, 1, 0),
        new Point(-1, 0, 0),
    )]
    public function testRotationWorksAsExpected(
        MatrixRotation $rotation,
        Point          $point,
        Point          $expected,
        bool           $inverse = false,
    ): void {
        if ($inverse) {
            $rotation = $this->engine->inverse($rotation);
        }
        $result = $this->engine->multiplyDescriptor($rotation, $point);
        $this->assertTrue($this->calc->equal(
            $expected,
            $result,
        ));
    }

    #[Examples(
        new MatrixShear(1),
        new Point(2, 3, 4),
        new Point(5, 3, 4),
    )]
    #[Examples(
        new MatrixShear(0, 1),
        new Point(2, 3, 4),
        new Point(6, 3, 4),
    )]
    #[Examples(
        new MatrixShear(0, 0, 1),
        new Point(2, 3, 4),
        new Point(2, 5, 4),
    )]
    #[Examples(
        new MatrixShear(0, 0, 0, 1),
        new Point(2, 3, 4),
        new Point(2, 7, 4),
    )]
    #[Examples(
        new MatrixShear(0, 0, 0, 0, 1),
        new Point(2, 3, 4),
        new Point(2, 3, 6),
    )]
    #[Examples(
        new MatrixShear(0, 0, 0, 0, 0, 1),
        new Point(2, 3, 4),
        new Point(2, 3, 7),
    )]
    public function testShearingWorksAsExpected(
        MatrixShear $shear,
        Point $point,
        Point $expected,
    ): void {
        $this->assertTrue($this->calc->equal(
            $expected,
            $this->engine->multiplyDescriptor($shear, $point),
        ));
    }

    public function testIndividualTransformationWorkInNormalOrder(): void
    {
        $point = new Point(1, 0, 1);
        $rotation = new MatrixRotation(1/2, MatrixRotation::BY_X_AXIS);
        $scaling = new MatrixScaling(5, 5, 5);
        $translation = new MatrixTranslation(10, 5, 7);

        $point2 = $this->engine->multiplyDescriptor($rotation, $point);
        $this->assertTrue($this->calc->equal(
            new Point(1, -1, 0),
            $point2,
        ));

        $point3 = $this->engine->multiplyDescriptor($scaling, $point2);
        $this->assertTrue($this->calc->equal(
            new Point(5, -5, 0),
            $point3,
        ));

        $point4 = $this->engine->multiplyDescriptor($translation, $point3);
        $this->assertTrue($this->calc->equal(
            new Point(15, 0, 7),
            $point4,
        ));
    }

    public function testChainTransformationWorkInReverseOrder(): void
    {
        $point = new Point(1, 0, 1);
        $rotation = new MatrixRotation(1/2, MatrixRotation::BY_X_AXIS);
        $scaling = new MatrixScaling(5, 5, 5);
        $translation = new MatrixTranslation(10, 5, 7);

        $result = $this->engine->multiply(
            $this->engine->multiply($translation, $scaling),
            $rotation,
        );

        $this->assertTrue($this->calc->equal(
            new Point(15, 0, 7),
            $this->engine->multiplyDescriptor($result, $point),
        ));
    }

}
