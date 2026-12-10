<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Console\Prompter\Tests;

use ReflectionClass;
use ReflectionMethod;
use ReflectionFunction;
use ReflectionParameter;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Simtabi\Laranail\Console\Prompter\Prompter;
use Simtabi\Laranail\Console\Prompter\Facades\PrompterFacade;

/**
 * The `@method` lines on Prompter and its facade restate laravel/prompts' helper signatures by hand,
 * and static analysis in every consumer trusts them. They drifted: 17 of 30 lacked parameters added
 * upstream (`transform`, `info`), `number` listed `min`/`max`/`step` in the wrong positions and
 * `autocomplete` a `scroll` that does not exist, so a positional call written from the docblock
 * passed the wrong arguments. This holds each line to the installed function.
 *
 * The documented list must start with the installed function's parameters, in order. It may run
 * longer only on an older laravel/prompts (the prefer-lowest leg), where later parameters do not
 * exist yet; on the newest release the two lists are equal, and a parameter added upstream fails here.
 */
final class PrompterDocblockTest extends TestCase
{
    /** @return iterable<string, array{class-string}> */
    public static function documentedClasses(): iterable
    {
        yield 'Prompter' => [Prompter::class];
        yield 'PrompterFacade' => [PrompterFacade::class];
    }

    #[DataProvider('documentedClasses')]
    public function test_every_documented_method_matches_what_it_forwards_to(string $class): void
    {
        $docComment = (string) new ReflectionClass($class)->getDocComment();
        preg_match_all('/@method\s+(?:static\s+)?\S+\s+(\w+)\(([^)]*)\)/', $docComment, $lines, PREG_SET_ORDER);

        // Non-vacuity: a pattern that stopped matching would check nothing and pass.
        self::assertGreaterThanOrEqual(30, count($lines), "{$class}: too few @method lines matched");

        $promptHelpers = 0;
        foreach ($lines as [, $name, $params]) {
            $function = 'Laravel\\Prompts\\' . $name;

            if (! function_exists($function)) {
                self::assertTrue(
                    method_exists(Prompter::class, $name) && new ReflectionMethod(Prompter::class, $name)->isPublic(),
                    "{$class}: @method {$name} is neither a laravel/prompts helper nor a public Prompter method",
                );

                continue;
            }

            $promptHelpers++;
            preg_match_all('/\$(\w+)/', $params, $documented);
            $installed = array_map(
                static fn (ReflectionParameter $parameter): string => $parameter->getName(),
                new ReflectionFunction($function)->getParameters(),
            );

            self::assertSame(
                $installed,
                array_slice($documented[1], 0, count($installed)),
                "{$class}: @method {$name} does not match {$function}()",
            );
        }

        self::assertGreaterThanOrEqual(29, $promptHelpers, "{$class}: too few laravel/prompts helpers checked");
    }
}
