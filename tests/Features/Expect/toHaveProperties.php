<?php

use PHPUnit\Framework\ExpectationFailedException;

test('pass', function (): void {
    $object = new stdClass;
    $object->name = 'John';
    $object->age = 21;

    expect($object)
        ->toHaveProperties(['name', 'age'])
        ->toHaveProperties([
            'name' => 'John',
            'age' => 21,
        ]);
});

test('failures', function (): void {
    $object = new stdClass;
    $object->name = 'John';

    expect($object)
        ->toHaveProperties(['name', 'age'])
        ->toHaveProperties([
            'name' => 'John',
            'age' => 21,
        ]);
})->throws(ExpectationFailedException::class);

test('failures with custom message', function (): void {
    $object = new stdClass;
    $object->name = 'John';

    expect($object)
        ->toHaveProperties(['name', 'age'], 'oh no!')
        ->toHaveProperties([
            'name' => 'John',
            'age' => 21,
        ], 'oh no!');
})->throws(ExpectationFailedException::class, 'oh no!');

test('not failures', function (): void {
    $object = new stdClass;
    $object->name = 'John';
    $object->age = 21;

    expect($object)->not->toHaveProperties(['name', 'age'])
        ->not->toHaveProperties([
            'name' => 'John',
            'age' => 21,
        ]);
})->throws(ExpectationFailedException::class);

test('not passes', function (): void {
    $object = new stdClass;
    $object->name = 'John';

    expect($object)
        ->not->toHaveProperties(['age', 'email'])
        ->not->toHaveProperties(['name' => 'Jane', 'age' => 21]);
});

test('not failures when one property is present', function (array $names): void {
    $object = new stdClass;
    $object->name = 'John';

    expect($object)->not->toHaveProperties($names);
})->with([
    'present first' => [['name', 'age']],
    'present last' => [['age', 'name']],
])->throws(ExpectationFailedException::class, "not to have property 'name'");

test('not failures when one property has the given value', function (): void {
    $object = new stdClass;
    $object->name = 'John';
    $object->age = 21;

    expect($object)->not->toHaveProperties(['name' => 'Jane', 'age' => 21]);
})->throws(ExpectationFailedException::class, "not to have property 'age' 21");

test('not failures with custom message', function (): void {
    $object = new stdClass;
    $object->name = 'John';

    expect($object)->not->toHaveProperties(['age', 'name'], message: 'oh no!');
})->throws(ExpectationFailedException::class, 'oh no!');

test('not failures without properties', function (): void {
    expect(new stdClass)->not->toHaveProperties([]);
})->throws(ExpectationFailedException::class, 'not to have properties');
