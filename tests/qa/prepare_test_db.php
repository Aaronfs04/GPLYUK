<?php

$basePath = dirname(__DIR__, 2);
$dbPath = $basePath . '/database/database.sqlite';

if (! file_exists($dbPath)) {
    touch($dbPath);
}

putenv('DB_CONNECTION=sqlite');
putenv('DB_DATABASE=' . $dbPath);
$_ENV['DB_CONNECTION'] = 'sqlite';
$_ENV['DB_DATABASE'] = $dbPath;

require $basePath . '/vendor/autoload.php';
$app = require_once $basePath . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

echo "Preparing isolated SQLite QA database...\n";
$exitCode = $kernel->call('migrate:fresh', [
    '--database' => 'sqlite',
    '--seed' => true,
    '--force' => true,
]);

echo $kernel->output();
if ($exitCode !== 0) {
    fwrite(STDERR, "Failed preparing SQLite DB (exit code {$exitCode}).\n");
    exit($exitCode);
}

echo "SQLite QA DB successfully prepared!\n";
