<?php

declare(strict_types=1);

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

(new Dotenv())->bootEnv(dirname(__DIR__).'/.env');

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}

// Base de test SQLite recréée à chaque exécution à partir des migrations
// (ce qui vérifie aussi que les migrations s'appliquent).
$projectDir = dirname(__DIR__);
@unlink($projectDir.'/var/test.db');
(new Symfony\Component\Filesystem\Filesystem())->remove($projectDir.'/var/generation-test');
passthru(sprintf('%s %s doctrine:migrations:migrate --env=test --no-interaction --quiet', escapeshellarg(\PHP_BINARY), escapeshellarg($projectDir.'/bin/console')), $exitCode);
if (0 !== $exitCode) {
    throw new RuntimeException('Impossible de préparer la base de test.');
}
