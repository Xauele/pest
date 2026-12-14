<?php

declare(strict_types=1);

use Pest\Exceptions\InvalidExpectationValue;
use PHPUnit\Framework\ExpectationFailedException;

test('equal decimals pass', function (int|string|Stringable $actual, int|string|Stringable $expected): void {
    expect($actual)->toEqualDecimal($expected);
})->with([
    'same text' => ['19.99', '19.99'],
    'trailing zeros' => ['19.90', '19.9'],
    'leading zeros' => ['0019.90', '19.9'],
    'integer and string' => [20, '20.00'],
    'negative' => ['-0.50', '-0.5'],
    'positive sign' => ['+1.00', '1'],
    'negative zero' => ['-0.00', '0'],
    'no integer digit' => ['.5', '0.5'],
    'no fraction digit' => ['1.', '1'],
    'stringable' => [new class implements Stringable
    {
        public function __toString(): string
        {
            return '123.4500';
        }
    }, '123.45'],
]);

test('different decimals fail with a comparison of the normalized decimals', function (): void {
    try {
        expect('19.990')->toEqualDecimal('19.98');
    } catch (ExpectationFailedException $exception) {
        expect($exception->getComparisonFailure()?->getExpected())->toBe('19.98')
            ->and($exception->getComparisonFailure()?->getActual())->toBe('19.99');

        return;
    }

    $this->fail('The decimals were equal.');
});

test('a difference far after the point fails', function (): void {
    expect('0.30000000000000004')->toEqualDecimal('0.3');
})->throws(ExpectationFailedException::class);

test('failures with custom message', function (): void {
    expect('1.00')->toEqualDecimal('1.01', 'the invoice total is wrong');
})->throws(ExpectationFailedException::class, 'the invoice total is wrong');

test('not passes for different decimals', function (): void {
    expect('19.99')->not->toEqualDecimal('19.98');
});

test('not fails for equal decimals', function (): void {
    expect('19.90')->not->toEqualDecimal('19.9');
})->throws(ExpectationFailedException::class);

test('a value that is not a decimal is refused', function (mixed $actual): void {
    expect($actual)->toEqualDecimal('0.3');
})->with([
    'float' => [0.3],
    'exponent' => ['3e-1'],
    'text' => ['zero point three'],
    'lone point' => ['.'],
    'lone sign' => ['-'],
    'two points' => ['0.3.0'],
    'null' => [null],
    'array' => [['0.3']],
])->throws(InvalidExpectationValue::class, 'This expectation may only be used on a value of type [int|numeric-string|Stringable without an exponent, not float].');

test('not refuses a float too', function (): void {
    expect(0.1 + 0.2)->not->toEqualDecimal('0.4');
})->throws(InvalidExpectationValue::class);

test('an expected value that is not a decimal is refused', function (): void {
    expect('1.00')->toEqualDecimal('1,00');
})->throws(InvalidArgumentException::class, 'The expected value [1,00] is not a decimal number, such as "-12.50".');
