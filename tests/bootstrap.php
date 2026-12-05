<?php

declare(strict_types=1);

use App\Kernel;
use App\Tests\TestingDatabaseCaching;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\ConsoleOutput;
use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

(new Dotenv())->bootEnv(dirname(__DIR__).'/.env');

if ($_SERVER['APP_DEBUG'] ?? false) {
    umask(0000);
}

// The test database is rebuilt from the migrations (they also seed the team catalog and the active edition),
// but only when a migration changed since the last run.
$cacheFile = __DIR__.'/../var/test-database.hash';
$migrationsHash = TestingDatabaseCaching::hashDirectory(__DIR__.'/../src/Migrations');

if (!TestingDatabaseCaching::isUpToDate($cacheFile, $migrationsHash)) {
    $kernel = new Kernel('test', false);
    $kernel->boot();
    $application = new Application($kernel);
    $application->setAutoExit(false);
    $output = new ConsoleOutput();

    foreach ([
        ['command' => 'doctrine:database:drop', '--if-exists' => true, '--force' => true],
        ['command' => 'doctrine:database:create'],
        ['command' => 'doctrine:migrations:migrate', '--no-interaction' => true],
    ] as $command) {
        if (0 !== $application->run(new ArrayInput($command), $output)) {
            throw new RuntimeException(sprintf('Test database setup failed at "%s".', $command['command']));
        }
    }

    $kernel->shutdown();
    file_put_contents($cacheFile, $migrationsHash);
}
