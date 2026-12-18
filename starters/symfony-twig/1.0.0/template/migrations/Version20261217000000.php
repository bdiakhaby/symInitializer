<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

/**
 * Schéma initial, écrit avec l'API Schema de Doctrine : identique pour PostgreSQL et MySQL.
 */
final class Version20261217000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Table app_user (authentification).';
    }

    public function up(Schema $schema): void
    {
        $user = $schema->createTable('app_user');
        $user->addColumn('id', Types::STRING, ['length' => 36]);
        $user->addColumn('email', Types::STRING, ['length' => 180]);
        $user->addColumn('password_hash', Types::STRING, ['length' => 255]);
        $user->setPrimaryKey(['id']);
        $user->addUniqueIndex(['email'], 'uniq_app_user_email');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('app_user');
    }
}
