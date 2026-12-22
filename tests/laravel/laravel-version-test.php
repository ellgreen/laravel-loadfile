<?php

const TEST_PATH = '/tmp/laravel/app/';

/** @var array $composerConfig */
$composerConfig = json_decode(file_get_contents('/app/composer.json'), $assoc = true);

$laravelVersions = array_map(function ($version) {
    return (int) ltrim($version, '^');
}, explode('|', $composerConfig['require']['illuminate/database']));

passthru('rsync --delete -a --exclude=vendor/ --exclude=composer.lock --exclude=.*/ /app '.dirname(TEST_PATH), $resultCode);

if ($resultCode !== 0) {
    exit(1);
}

chdir(TEST_PATH);

foreach ($laravelVersions as $laravelVersion) {
    echo "Testing for Laravel {$laravelVersion}\n";

    $composerConfig['require']['illuminate/database'] = "^{$laravelVersion}.0";
    $testBench = $laravelVersion - 2;
    $composerConfig['require-dev']['orchestra/testbench'] = "^{$testBench}.0";

    file_put_contents(TEST_PATH.'composer.json', json_encode($composerConfig, JSON_PRETTY_PRINT));

    passthru('composer update --no-interaction --no-progress', $resultCode);

    if ($resultCode !== 0) {
        echo "\n\nCould not install dependencies for Laravel {$laravelVersion}\n";
        exit(1);
    }

    passthru('php ./vendor/bin/pest --coverage --min=100', $resultCode);

    if ($resultCode !== 0) {
        echo "\n\nTests failed for Laravel {$laravelVersion}\n";
        exit(1);
    }
}
