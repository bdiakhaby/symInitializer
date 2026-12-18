<?php

declare(strict_types=1);

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

(new Dotenv())->bootEnv(dirname(__DIR__).'/.env');

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}

// Base de test recréée à chaque exécution depuis les migrations (vérifie aussi les migrations).
// Désactivable avec SKIP_DB_RESET=1 (ex. tests unitaires seuls, sans base disponible).
if (!($_SERVER['SKIP_DB_RESET'] ?? $_ENV['SKIP_DB_RESET'] ?? false)) {
    $console = escapeshellarg(PHP_BINARY).' '.escapeshellarg(dirname(__DIR__).'/bin/console');
    // SQLite ne gère pas drop/create de base : on repart d'un schéma vide puis on rejoue les migrations.
    $isSqlite = str_starts_with((string) ($_SERVER['DATABASE_URL'] ?? $_ENV['DATABASE_URL'] ?? ''), 'sqlite');
    $commands = $isSqlite
        ? ['doctrine:schema:drop --full-database --force', 'doctrine:migrations:migrate --no-interaction']
        : ['doctrine:database:drop --force --if-exists', 'doctrine:database:create', 'doctrine:migrations:migrate --no-interaction'];
    foreach ($commands as $command) {
        passthru($console.' '.$command.' --env=test --quiet', $exitCode);
        if (0 !== $exitCode) {
            throw new RuntimeException('Préparation de la base de test impossible ('.$command.'). Vérifiez DATABASE_URL et que la base est démarrée.');
        }
    }
}
