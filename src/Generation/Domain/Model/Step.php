<?php

declare(strict_types=1);

namespace App\Generation\Domain\Model;

/**
 * Les douze étapes du moteur (cahier des charges §7.1), dans l'ordre d'exécution.
 */
enum Step: string
{
    case ReceiveParameters = 'receive_parameters';
    case IdentifyStarter = 'identify_starter';
    case FetchTemplate = 'fetch_template';
    case ApplyConfiguration = 'apply_configuration';
    case BuildTree = 'build_tree';
    case RenderPlaceholders = 'render_placeholders';
    case RemoveUnusedFiles = 'remove_unused_files';
    case VerifyConsistency = 'verify_consistency';
    case InitializeGit = 'initialize_git';
    case RunChecks = 'run_checks';
    case PrepareRemote = 'prepare_remote';
    case Publish = 'publish';

    public function label(): string
    {
        return match ($this) {
            self::ReceiveParameters => 'Réception des paramètres',
            self::IdentifyStarter => 'Identification du starter',
            self::FetchTemplate => 'Récupération de la version du template',
            self::ApplyConfiguration => 'Application des configurations',
            self::BuildTree => 'Génération de l\'arborescence',
            self::RenderPlaceholders => 'Remplacement des variables',
            self::RemoveUnusedFiles => 'Suppression des fichiers inutiles',
            self::VerifyConsistency => 'Vérification de la cohérence',
            self::InitializeGit => 'Initialisation de Git (master, develop)',
            self::RunChecks => 'Contrôles de génération',
            self::PrepareRemote => 'Préparation du dépôt distant',
            self::Publish => 'Publication',
        };
    }
}
