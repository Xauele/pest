<?php

declare(strict_types=1);

use Symfony\Component\Process\Process;

test('a test that ends the process is named in the output', function (array $arguments, int $exitCode): void {
    $process = new Process(
        ['php', 'bin/pest', 'tests/Fixtures/Suites/PrematureExit.php', '--colors=never', ...$arguments],
        dirname(__DIR__, 2),
        ['COLLISION_PRINTER' => 'DefaultPrinter', 'COLLISION_IGNORE_DURATION' => 'true', 'PAO_DISABLE' => '1', 'COLUMNS' => '200'],
    );

    $process->run();

    expect($process->getExitCode())->toBe($exitCode)
        ->and($process->getOutput().$process->getErrorOutput())
        ->toContain('Premature end of PHP process when running')
        ->toContain('__pest_evaluable_it_stops_the_process');
})->with([
    'serial' => [[], 2],
    'parallel' => [['--parallel', '--processes=2'], 1],
])->skipOnWindows();
