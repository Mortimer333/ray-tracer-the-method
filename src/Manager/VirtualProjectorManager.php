<?php

declare(strict_types=1);

namespace App\Manager;

use App\Engine\CanvasEngine;
use App\Engine\PlainCalculatorEngine;
use App\Util\Entity\Canvas;
use App\Util\ValueObject\Color;
use App\Util\ValueObject\Point;
use App\Util\ValueObject\Vector;
use App\Util\ValueObject\Environment;
use App\Util\ValueObject\Projectile;

final class VirtualProjectorManager
{
    private CanvasEngine $canvasEngine;
    private PlainCalculatorEngine $calc;

    public function __construct(
    ) {
        $this->calc = new PlainCalculatorEngine();
        $this->canvasEngine = new CanvasEngine();
    }

    public function runSimpleSimulation(): void
    {
        $canvas = new Canvas(900, 550);
        $startingPoint = new Point(1, 1, 0);
        $projectile = new Projectile(
            $startingPoint,
            $this->calc->multiply($this->calc->normalize(new Vector(1, 1.8, 0)), 11.25),
        );
        $this->canvasEngine->setPoint($canvas, $startingPoint, new Color(.25, .5, .25));
        $environment = new Environment(
            new Vector(0, -.1, 0),
            new Vector(-.01, 0, 0),
        );
        $safeguard = 1000;
        $iterations = 0;
        $file = fopen('/app/test', 'w');
        while ($projectile->position->y > 0 && $safeguard > $iterations) {
            $projectile = $this->tick($canvas, $environment, $projectile);
            [$x, $y, $z] = $projectile->position->toArray();
            fwrite($file, "#" . $iterations . " Current position:");
            fwrite($file, json_encode([
                "x" => $x,
                "y" => $y,
                "z" => $z,
            ], JSON_PRETTY_PRINT));

            $iterations++;
        }
        fclose($file);
        $this->canvasEngine->saveToPPM($canvas, "/app", "projectile");
    }

    private function tick(Canvas $canvas, Environment $env, Projectile $projectile): Projectile
    {
        $point = new Point(
            $projectile->position->x + $projectile->velocity->x,
            $projectile->position->y + $projectile->velocity->y,
            $projectile->position->z + $projectile->velocity->z,
        );
        $this->canvasEngine->setPoint($canvas, $point, new Color(.25, .5, .25));

        return new Projectile(
            $point,
            new Vector(
                $projectile->velocity->x + $env->gravity->x + $env->wind->x,
                $projectile->velocity->y + $env->gravity->y + $env->wind->y,
                $projectile->velocity->z + $env->gravity->z + $env->wind->z,
            ),
        );
    }
}
