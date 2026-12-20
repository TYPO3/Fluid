--TEST--
fluid analyze returns a failure status only for template errors
--FILE--
<?php declare(strict_types=1);
$binary = __DIR__ . '/../../../bin/fluid';
$fixtures = __DIR__ . '/../Fixtures/Validation/Cli/';
$cases = [
    'Valid template' => [['--stdin'], '<p>Valid</p>', []],
    'Template error in text' => [['--stdin'], '{_test}', ['[ERROR]']],
    'Template error in JSON' => [['--stdin', '--json'], '{_test}', ['"errors":[{']],
    'Deprecation only' => [['--template', $fixtures . 'DeprecatedViewHelper.fluid.html'], '', ['[DEPRECATION]']],
    'Error and deprecation across files' => [['--path', $fixtures], '', ['[ERROR]', '[DEPRECATION]']],
];

foreach ($cases as $description => [$arguments, $input, $expectedOutput]) {
    $process = proc_open(
        [PHP_BINARY, $binary, 'analyze', ...$arguments],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Could not start fluid analyze');
    }
    fwrite($pipes[0], $input);
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[2]);

    echo $description . ': ' . proc_close($process) . PHP_EOL;
    foreach ($expectedOutput as $fragment) {
        if (!str_contains($output, $fragment)) {
            echo 'Missing output: ' . $fragment . PHP_EOL;
        }
    }
    if ($expectedOutput === [] && trim($output) !== '') {
        echo $output;
    }
    echo $stderr;
}
--EXPECT--
Valid template: 0
Template error in text: 1
Template error in JSON: 1
Deprecation only: 0
Error and deprecation across files: 1
