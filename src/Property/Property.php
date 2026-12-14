<?php

declare(strict_types=1);

namespace Pest\Property;

use Closure;
use Pest\Exceptions\InvalidArgumentException;
use Pest\Exceptions\PropertyFalsified;
use Pest\Exceptions\PropertyUnsatisfiable;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\IncompleteTest;
use PHPUnit\Framework\SkippedTest;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;
use Throwable;

final class Property
{
    private const int REJECTIONS_PER_RUN = 10;

    private int $runs = 100;

    private ?int $seed = null;

    /**
     * @param  list<Arbitrary<mixed>>  $arbitraries
     */
    public function __construct(private readonly array $arbitraries) {}

    public function runs(int $runs): self
    {
        if ($runs < 1) {
            throw new InvalidArgumentException(sprintf('The number of runs [%d] is less than 1.', $runs));
        }

        $this->runs = $runs;

        return $this;
    }

    public function seed(int $seed): self
    {
        $this->seed = $seed;

        return $this;
    }

    public function check(Closure $property): void
    {
        $seed = $this->seed ?? random_int(0, PHP_INT_MAX);
        $randomizer = new Randomizer(new Xoshiro256StarStar($seed));
        $passed = 0;
        $rejected = 0;

        while ($passed < $this->runs) {
            $result = $this->attempt(Choices::random($randomizer), $property);

            if ($result instanceof Counterexample) {
                $shrinker = new Shrinker(fn (Choices $choices): Verdict|Counterexample => $this->attempt($choices, $property), $result);

                throw new PropertyFalsified($shrinker->shrink(), $property, $passed, $shrinker->improvements(), $seed);
            }

            if ($result === Verdict::Passed) {
                $passed++;
            } elseif (++$rejected > $this->runs * self::REJECTIONS_PER_RUN) {
                throw new PropertyUnsatisfiable($passed, $rejected, $seed);
            }
        }
    }

    private function attempt(Choices $choices, Closure $property): Verdict|Counterexample
    {
        try {
            $values = array_map(fn (Arbitrary $arbitrary): mixed => $arbitrary->generate($choices), $this->arbitraries);
        } catch (Rejection) {
            return Verdict::Rejected;
        }

        try {
            $result = $property(...$values);

            if (is_bool($result)) {
                Assert::assertTrue($result, 'The property returned false.');
            }
        } catch (SkippedTest|IncompleteTest $signal) {
            throw $signal;
        } catch (Throwable $failure) {
            return new Counterexample($choices->recorded(), $values, $failure);
        }

        return Verdict::Passed;
    }
}
