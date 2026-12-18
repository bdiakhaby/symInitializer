<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

/**
 * Schéma initial de la plateforme, écrit avec l'API Schema de Doctrine pour rester
 * portable (PostgreSQL en production, SQLite pour les tests, MySQL possible).
 */
final class Version20261217000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Schéma initial : utilisateurs, audit, générations, synchronisations, connexions Git, file Messenger.';
    }

    public function up(Schema $schema): void
    {
        $user = $schema->createTable('app_user');
        $user->addColumn('id', Types::STRING, ['length' => 36]);
        $user->addColumn('email', Types::STRING, ['length' => 180]);
        $user->addColumn('password_hash', Types::STRING, ['length' => 255]);
        $user->addColumn('roles', Types::JSON);
        $user->addColumn('enabled', Types::BOOLEAN);
        $user->addColumn('registered_at', Types::DATETIME_IMMUTABLE);
        $user->setPrimaryKey(['id']);
        $user->addUniqueIndex(['email'], 'uniq_user_email');

        $audit = $schema->createTable('audit_entry');
        $audit->addColumn('id', Types::STRING, ['length' => 36]);
        $audit->addColumn('user_id', Types::STRING, ['length' => 36, 'notnull' => false]);
        $audit->addColumn('action', Types::STRING, ['length' => 100]);
        $audit->addColumn('context', Types::JSON);
        $audit->addColumn('occurred_at', Types::DATETIME_IMMUTABLE);
        $audit->setPrimaryKey(['id']);
        $audit->addIndex(['occurred_at'], 'idx_audit_occurred_at');

        $generation = $schema->createTable('generation');
        $generation->addColumn('id', Types::STRING, ['length' => 36]);
        $generation->addColumn('owner_id', Types::STRING, ['length' => 36]);
        $generation->addColumn('request', Types::JSON);
        $generation->addColumn('status', Types::STRING, ['length' => 20]);
        $generation->addColumn('steps', Types::JSON);
        $generation->addColumn('fingerprint', Types::STRING, ['length' => 64, 'notnull' => false]);
        $generation->addColumn('projects', Types::JSON);
        $generation->addColumn('error', Types::TEXT, ['notnull' => false]);
        $generation->addColumn('attempts', Types::INTEGER);
        $generation->addColumn('requested_at', Types::DATETIME_IMMUTABLE);
        $generation->addColumn('started_at', Types::DATETIME_IMMUTABLE, ['notnull' => false]);
        $generation->addColumn('finished_at', Types::DATETIME_IMMUTABLE, ['notnull' => false]);
        $generation->setPrimaryKey(['id']);
        $generation->addIndex(['owner_id', 'requested_at'], 'idx_generation_owner');

        $sync = $schema->createTable('sync_log_entry');
        $sync->addColumn('id', Types::STRING, ['length' => 36]);
        $sync->addColumn('generation_id', Types::STRING, ['length' => 36]);
        $sync->addColumn('owner_id', Types::STRING, ['length' => 36]);
        $sync->addColumn('repository', Types::STRING, ['length' => 255]);
        $sync->addColumn('ref', Types::STRING, ['length' => 100]);
        $sync->addColumn('outcome', Types::STRING, ['length' => 20]);
        $sync->addColumn('message', Types::TEXT);
        $sync->addColumn('occurred_at', Types::DATETIME_IMMUTABLE);
        $sync->setPrimaryKey(['id']);
        $sync->addIndex(['generation_id'], 'idx_sync_generation');
        $sync->addIndex(['owner_id', 'occurred_at'], 'idx_sync_owner');

        $connection = $schema->createTable('git_connection');
        $connection->addColumn('id', Types::STRING, ['length' => 36]);
        $connection->addColumn('user_id', Types::STRING, ['length' => 36]);
        $connection->addColumn('provider', Types::STRING, ['length' => 20]);
        $connection->addColumn('account_id', Types::STRING, ['length' => 64]);
        $connection->addColumn('account_login', Types::STRING, ['length' => 255]);
        $connection->addColumn('encrypted_access_token', Types::TEXT);
        $connection->addColumn('encrypted_refresh_token', Types::TEXT, ['notnull' => false]);
        $connection->addColumn('expires_at', Types::DATETIME_IMMUTABLE, ['notnull' => false]);
        $connection->addColumn('scopes', Types::STRING, ['length' => 255]);
        $connection->addColumn('connected_at', Types::DATETIME_IMMUTABLE);
        $connection->setPrimaryKey(['id']);
        $connection->addUniqueIndex(['user_id', 'provider'], 'uniq_git_connection_user_provider');

        // Table du transport Doctrine de Messenger (identique à celle créée par auto_setup).
        $messages = $schema->createTable('messenger_messages');
        $messages->addColumn('id', Types::BIGINT, ['autoincrement' => true]);
        $messages->addColumn('body', Types::TEXT);
        $messages->addColumn('headers', Types::TEXT);
        $messages->addColumn('queue_name', Types::STRING, ['length' => 190]);
        $messages->addColumn('created_at', Types::DATETIME_IMMUTABLE);
        $messages->addColumn('available_at', Types::DATETIME_IMMUTABLE);
        $messages->addColumn('delivered_at', Types::DATETIME_IMMUTABLE, ['notnull' => false]);
        $messages->setPrimaryKey(['id']);
        $messages->addIndex(['queue_name', 'available_at', 'delivered_at', 'id'], 'idx_messenger_queue');
    }

    public function down(Schema $schema): void
    {
        foreach (['messenger_messages', 'git_connection', 'sync_log_entry', 'generation', 'audit_entry', 'app_user'] as $table) {
            $schema->dropTable($table);
        }
    }
}
