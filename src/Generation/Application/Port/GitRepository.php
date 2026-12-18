<?php

declare(strict_types=1);

namespace App\Generation\Application\Port;

use DateTimeImmutable;

interface GitRepository
{
    /**
     * Initialise le dépôt : commit initial sur master, branche develop au même commit,
     * hooks versionnés activés, aucune branche poussée implicitement.
     *
     * @return string hash du commit initial
     */
    public function initialize(string $directory, string $message, DateTimeImmutable $date): string;

    /**
     * Ajoute le remote « origin » restreint aux refspecs develop et master.
     */
    public function configureRemote(string $directory, string $url): void;

    /**
     * Pousse uniquement les branches données (déjà validées par BranchPublicationPolicy), sans forcer.
     *
     * @param list<string> $branches
     */
    public function push(string $directory, array $branches, ?GitCredentials $credentials): void;

    /**
     * @return list<string> branches locales
     */
    public function branches(string $directory): array;

    public function isClean(string $directory): bool;
}
