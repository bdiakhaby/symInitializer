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
        return 'Tables app_user et api_token (authentification).';
    }

    public function up(Schema $schema): void
    {
        $user = $schema->createTable('app_user');
        $user->addColumn('id', Types::STRING, ['length' => 36]);
        $user->addColumn('email', Types::STRING, ['length' => 180]);
        $user->addColumn('password_hash', Types::STRING, ['length' => 255]);
        $user->setPrimaryKey(['id']);
        $user->addUniqueIndex(['email'], 'uniq_app_user_email');

        $token = $schema->createTable('api_token');
        $token->addColumn('id', Types::STRING, ['length' => 36]);
        $token->addColumn('user_id', Types::STRING, ['length' => 36]);
        $token->addColumn('token_hash', Types::STRING, ['length' => 64]);
        $token->addColumn('created_at', Types::DATETIME_IMMUTABLE);
        $token->addColumn('expires_at', Types::DATETIME_IMMUTABLE);
        $token->setPrimaryKey(['id']);
        $token->addUniqueIndex(['token_hash'], 'uniq_api_token_hash');
        $token->addIndex(['user_id'], 'idx_api_token_user');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('api_token');
        $schema->dropTable('app_user');
    }
}
