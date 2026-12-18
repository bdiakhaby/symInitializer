<?php

declare(strict_types=1);

namespace App\Generation\Presentation\Http\Controller;

use App\Catalog\Application\Query\GetStarterVersionHandler;
use App\Catalog\Domain\Exception\IncompatibleOptions;
use App\Catalog\Domain\Model\OptionDefinition;
use App\Catalog\Domain\Model\StarterVersion;
use App\Generation\Application\Command\RequestGeneration;
use App\Generation\Application\Command\RequestGenerationHandler;
use App\Generation\Domain\Model\BranchPublicationPolicy;
use App\Generation\Domain\Model\CommitMode;
use App\Generation\Domain\Model\ProjectSettings;
use App\Generation\Presentation\Wizard\WizardState;
use App\GitProvider\Application\Query\GitAccountQueries;
use App\GitProvider\Domain\Model\RepositoryRef;
use App\Identity\Presentation\Security\CurrentUser;
use App\Shared\Domain\Exception\DomainException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Assistant de configuration (cahier des charges §6.3, écrans 6 à 10). Réservé aux utilisateurs authentifiés.
 */
#[Route('/wizard/{starterId}', requirements: ['starterId' => '[a-z][a-z0-9-]{1,40}'])]
final class WizardController extends AbstractController
{
    public function __construct(
        private readonly GetStarterVersionHandler $starters,
        private readonly GitAccountQueries $gitAccounts,
        private readonly CurrentUser $currentUser,
    ) {
    }

    #[Route('', name: 'generation_wizard_start', methods: ['GET'])]
    public function start(string $starterId, Request $request): Response
    {
        $this->starters->card($starterId); // 404 métier si inconnu
        if ($request->query->getBoolean('reset')) {
            WizardState::load($request->getSession(), $starterId)->reset();
        }

        return $this->redirectToRoute('generation_wizard_project', ['starterId' => $starterId]);
    }

    #[Route('/project', name: 'generation_wizard_project', methods: ['GET', 'POST'])]
    public function project(string $starterId, Request $request): Response
    {
        $state = WizardState::load($request->getSession(), $starterId);
        $card = $this->starters->card($starterId);
        $draft = $state->draft();
        $slug = [new Assert\Regex(ProjectSettings::NAME_PATTERN, 'Minuscules, chiffres et tirets simples, en commençant par une lettre.')];

        $starter = $this->starterOf($state, $starterId);
        $builder = $this->createFormBuilder([
            'version' => $draft['version'] ?? $card->latestVersion,
            'name' => $draft['project']['name'] ?? '',
            'description' => $draft['project']['description'] ?? '',
            'vendor' => $draft['project']['vendor'] ?? '',
            'repository' => $draft['project']['repository'] ?? '',
        ])
            ->add('name', TextType::class, ['label' => 'Nom du projet', 'help' => 'Ex. : gestion-stock. Utilisé pour le package Composer et les dossiers.', 'constraints' => [new Assert\NotBlank(message: 'Le nom du projet est obligatoire.'), ...$slug, new Assert\Length(min: 2, max: 50)]])
            ->add('description', TextareaType::class, ['label' => 'Description', 'required' => false, 'constraints' => [new Assert\Length(max: 300)]])
            ->add('vendor', TextType::class, ['label' => 'Namespace / Vendor', 'help' => 'Préfixe Composer : <vendor>/<nom du projet>.', 'constraints' => [new Assert\NotBlank(message: 'Le namespace / vendor est obligatoire.'), ...$slug, new Assert\Length(min: 2, max: 39)]])
            ->add('repository', TextType::class, ['label' => 'Nom du dépôt', 'required' => false, 'help' => 'Par défaut : le nom du projet.', 'constraints' => [new Assert\Regex(ProjectSettings::NAME_PATTERN, 'Minuscules, chiffres et tirets simples.'), new Assert\Length(max: 80)]])
            ->add('version', ChoiceType::class, ['label' => 'Version du starter', 'choices' => array_combine(array_map(static fn (string $v): string => 'v'.$v, $card->versions), $card->versions)])
            ->add('stack', FormType::class, ['label' => false, 'data' => $draft['options'] + $starter->defaults()]);
        // Choix structurants (frontend, versions des frameworks) : toujours affichés à cette étape, jamais repliés.
        foreach ($this->essentialOptions($starter) as $key => $option) {
            $builder->get('stack')->add($key, ChoiceType::class, $this->choiceFieldOptions($option));
        }
        $form = $builder->getForm();

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            /** @var array{version: string, name: string, description: ?string, vendor: string, repository: ?string, stack: array<string, string>} $data */
            $data = $form->getData();
            $state->update('version', ['version' => $data['version']], 'project');
            $state->update('options', array_intersect_key(array_map(strval(...), $data['stack']), $this->essentialOptions($starter)), 'project');
            $state->update('project', [
                'name' => $data['name'],
                'description' => (string) $data['description'],
                'vendor' => $data['vendor'],
                'repository' => '' !== (string) $data['repository'] ? (string) $data['repository'] : $data['name'],
            ], 'project');

            // Chemin court : réglages recommandés (valeurs par défaut du starter) et mode A, directement au récapitulatif.
            if ($request->request->has('quick')) {
                try {
                    $state->update('options', $this->starterOf($state, $starterId)->resolveOptions($state->draft()['options']), 'options');
                } catch (IncompatibleOptions $e) {
                    foreach ($e->violations as $violation) {
                        $form->addError(new FormError($violation));
                    }

                    return $this->renderStep('project', $starterId, $state, ['form' => $form], Response::HTTP_UNPROCESSABLE_ENTITY);
                }
                $state->update('git', ['mode' => CommitMode::LocalOnly->value, 'provider' => null], 'git');

                return $this->redirectToRoute('generation_wizard_recap', ['starterId' => $starterId], Response::HTTP_SEE_OTHER);
            }

            return $this->redirectToRoute('generation_wizard_options', ['starterId' => $starterId], Response::HTTP_SEE_OTHER);
        }

        return $this->renderStep('project', $starterId, $state, ['form' => $form]);
    }

    #[Route('/options', name: 'generation_wizard_options', methods: ['GET', 'POST'])]
    public function options(string $starterId, Request $request): Response
    {
        $state = WizardState::load($request->getSession(), $starterId);
        if (!$state->isCompleted('project')) {
            return $this->redirectToRoute('generation_wizard_project', ['starterId' => $starterId]);
        }
        $starter = $this->starterOf($state, $starterId);
        $builder = $this->createFormBuilder($state->draft()['options'] + $starter->defaults());
        $essential = $this->essentialOptions($starter);
        foreach (array_diff_key($starter->options, $essential) as $key => $option) {
            $builder->add($key, ChoiceType::class, $this->choiceFieldOptions($option));
        }
        $form = $builder->getForm();
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            /** @var array<string, string> $options */
            $options = array_map(strval(...), array_diff_key((array) $form->getData(), $essential)) + array_intersect_key($state->draft()['options'], $essential);
            try {
                $state->update('options', $starter->resolveOptions($options), 'options');

                return $this->redirectToRoute('generation_wizard_git', ['starterId' => $starterId], Response::HTTP_SEE_OTHER);
            } catch (IncompatibleOptions $e) {
                foreach ($e->violations as $violation) {
                    $form->addError(new FormError($violation));
                }
            }
        }

        return $this->renderStep('options', $starterId, $state, ['form' => $form, 'constraints' => $starter->constraints]);
    }

    #[Route('/git', name: 'generation_wizard_git', methods: ['GET', 'POST'])]
    public function git(string $starterId, Request $request): Response
    {
        $state = WizardState::load($request->getSession(), $starterId);
        if (!$state->isCompleted('options')) {
            return $this->redirectToRoute('generation_wizard_options', ['starterId' => $starterId]);
        }
        $connections = $this->gitAccounts->connections($this->currentUser->id());
        $providers = [];
        foreach ($connections as $connection) {
            if ($connection->configured && $connection->isConnected()) {
                $providers[$connection->label.' ('.$connection->accountLogin.')'] = $connection->provider;
            }
        }
        $draft = $state->draft();
        $form = $this->createFormBuilder([
            'mode' => $draft['git']['mode'] ?? CommitMode::LocalOnly->value,
            'provider' => $draft['git']['provider'] ?? (array_values($providers)[0] ?? null),
        ])
            ->add('mode', ChoiceType::class, [
                'label' => 'Mode de gestion des commits',
                'expanded' => true,
                'attr' => ['class' => 'choice-list'],
                'choices' => [CommitMode::LocalOnly->label() => CommitMode::LocalOnly->value, CommitMode::LocalAndRemote->label() => CommitMode::LocalAndRemote->value],
            ])
            ->add('provider', ChoiceType::class, ['label' => 'Fournisseur Git (mode B)', 'required' => false, 'placeholder' => [] === $providers ? 'Aucun compte connecté' : false, 'choices' => $providers])
            ->getForm();
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            /** @var array{mode: string, provider: ?string} $data */
            $data = $form->getData();
            if (CommitMode::LocalAndRemote->value === $data['mode'] && (null === $data['provider'] || !\in_array($data['provider'], $providers, true))) {
                $form->get('provider')->addError(new FormError('Le mode B exige un compte GitHub ou GitLab connecté.'));
            } else {
                $state->update('git', ['mode' => $data['mode'], 'provider' => CommitMode::LocalAndRemote->value === $data['mode'] ? $data['provider'] : null], 'git');

                return $this->redirectToRoute(
                    $state->isRemote() ? 'generation_wizard_repository' : 'generation_wizard_recap',
                    ['starterId' => $starterId],
                    Response::HTTP_SEE_OTHER,
                );
            }
        }

        return $this->renderStep('git', $starterId, $state, ['form' => $form, 'connections' => $connections, 'branches' => BranchPublicationPolicy::PUBLISHABLE_BRANCHES]);
    }

    #[Route('/repository', name: 'generation_wizard_repository', methods: ['GET', 'POST'])]
    public function repository(string $starterId, Request $request): Response
    {
        $state = WizardState::load($request->getSession(), $starterId);
        if (!$state->isCompleted('git') || !$state->isRemote()) {
            return $this->redirectToRoute('generation_wizard_git', ['starterId' => $starterId]);
        }
        $draft = $state->draft();
        $provider = (string) $draft['git']['provider'];
        $userId = $this->currentUser->id();
        $namespaces = [];
        $repositories = [];
        $apiError = null;
        try {
            foreach ($this->gitAccounts->namespaces($userId, $provider) as $namespace) {
                $namespaces[$namespace->label] = $namespace->path;
            }
        } catch (DomainException $e) {
            $apiError = $e->getMessage();
        }
        $selectedNamespace = (string) ($request->query->get('namespace') ?? $draft['git']['namespace'] ?? (array_values($namespaces)[0] ?? ''));

        $form = $this->createFormBuilder([
            'namespace' => \in_array($selectedNamespace, $namespaces, true) ? $selectedNamespace : null,
            'action' => ($draft['git']['create'] ?? true) ? 'create' : 'existing',
            'repository' => $draft['project']['repository'] ?? '',
            'private' => $draft['git']['private'] ?? true,
        ])
            ->add('namespace', ChoiceType::class, ['label' => 'Organisation ou groupe', 'choices' => $namespaces])
            ->add('action', ChoiceType::class, [
                'label' => 'Dépôt',
                'expanded' => true,
                'attr' => ['class' => 'choice-list'],
                'choices' => ['Créer un nouveau dépôt' => 'create', 'Utiliser un dépôt existant (vide ou sans master/develop)' => 'existing'],
            ])
            ->add('repository', TextType::class, ['label' => 'Nom du dépôt', 'constraints' => [new Assert\NotBlank(message: 'Le nom du dépôt est obligatoire.'), new Assert\Regex(ProjectSettings::NAME_PATTERN, 'Minuscules, chiffres et tirets simples.')]])
            ->add('private', CheckboxType::class, ['label' => 'Dépôt privé (création uniquement)', 'required' => false])
            ->getForm();
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            /** @var array{namespace: string, action: string, repository: string, private: bool} $data */
            $data = $form->getData();
            $state->update('git', ['namespace' => $data['namespace'], 'create' => 'create' === $data['action'], 'private' => $data['private']], 'repository');
            $state->update('project', ['repository' => $data['repository']], 'repository');

            return $this->redirectToRoute('generation_wizard_recap', ['starterId' => $starterId], Response::HTTP_SEE_OTHER);
        }
        if (null === $apiError && '' !== $selectedNamespace) {
            try {
                $repositories = $this->gitAccounts->repositories($userId, $provider, $selectedNamespace);
            } catch (DomainException $e) {
                $apiError = $e->getMessage();
            }
        }

        return $this->renderStep('repository', $starterId, $state, [
            'form' => $form,
            'api_error' => $apiError,
            'repositories' => $repositories,
            'selected_namespace' => $selectedNamespace,
            'namespaces' => $namespaces,
        ]);
    }

    #[Route('/recap', name: 'generation_wizard_recap', methods: ['GET', 'POST'])]
    public function recap(string $starterId, Request $request, RequestGenerationHandler $requestGeneration): Response
    {
        $state = WizardState::load($request->getSession(), $starterId);
        if (!$state->isCompleted('git') || ($state->isRemote() && !$state->isCompleted('repository'))) {
            return $this->redirectToRoute('generation_wizard_git', ['starterId' => $starterId]);
        }
        $command = $this->commandFrom($state, $starterId);
        $starter = $this->starterOf($state, $starterId);
        $error = null;
        $destination = [];
        try {
            $generationRequest = $requestGeneration->buildRequest($command);
            if (null !== $generationRequest->remote) {
                foreach ($this->repositoryNames($starter, $command) as $name) {
                    $destination[] = $this->inspectDestination($command, $name);
                }
            }
        } catch (DomainException $e) {
            $error = $e->getMessage();
        }

        if ($request->isMethod('POST') && null === $error) {
            if (!$this->isCsrfTokenValid('wizard-confirm-'.$starterId, $request->getPayload()->getString('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide.');
            }
            $blocking = array_filter($destination, static fn (array $d): bool => !$d['ok']);
            if ([] === $blocking) {
                try {
                    $id = $requestGeneration($command);
                    $state->reset();

                    return $this->redirectToRoute('generation_show', ['id' => $id], Response::HTTP_SEE_OTHER);
                } catch (DomainException $e) {
                    $error = $e->getMessage();
                }
            } else {
                $error = 'La destination n\'est pas utilisable : corrigez le dépôt avant de lancer la génération.';
            }
        }

        return $this->renderStep('recap', $starterId, $state, [
            'command' => $command,
            'starter' => $starter,
            'error' => $error,
            'destination' => $destination,
            'repository_names' => $this->repositoryNames($starter, $command),
            'mode' => CommitMode::from($command->commitMode),
        ], null === $error ? Response::HTTP_OK : Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    private function commandFrom(WizardState $state, string $starterId): RequestGeneration
    {
        $draft = $state->draft();
        $remote = $state->isRemote();

        return new RequestGeneration(
            ownerId: $this->currentUser->id(),
            starterId: $starterId,
            starterVersion: $draft['version'],
            projectName: (string) ($draft['project']['name'] ?? ''),
            description: (string) ($draft['project']['description'] ?? ''),
            vendor: (string) ($draft['project']['vendor'] ?? ''),
            repositoryName: (string) ($draft['project']['repository'] ?? ''),
            options: $draft['options'],
            commitMode: (string) ($draft['git']['mode'] ?? 'local'),
            provider: $remote ? (string) $draft['git']['provider'] : null,
            namespace: $remote ? (string) ($draft['git']['namespace'] ?? '') : null,
            createRepository: (bool) ($draft['git']['create'] ?? true),
            privateRepository: (bool) ($draft['git']['private'] ?? true),
        );
    }

    /**
     * @return list<string>
     */
    private function repositoryNames(StarterVersion $starter, RequestGeneration $command): array
    {
        foreach ($starter->splits as $split) {
            if ($split->when->matches($command->options)) {
                return array_map(static fn (string $name): string => $command->repositoryName.'-'.$name, array_keys($split->projects));
            }
        }

        return [$command->repositoryName];
    }

    /**
     * Vérification des permissions et de l'état du dépôt avant publication (cahier des charges §6.4).
     *
     * @return array{name: string, ok: bool, message: string, url: ?string}
     */
    private function inspectDestination(RequestGeneration $command, string $name): array
    {
        $full = $command->namespace.'/'.$name;
        try {
            $repository = $this->gitAccounts->inspect($command->ownerId, (string) $command->provider, (string) $command->namespace, $name);
        } catch (DomainException $e) {
            return ['name' => $full, 'ok' => false, 'message' => $e->getMessage(), 'url' => null];
        }

        return match (true) {
            $command->createRepository && null === $repository => ['name' => $full, 'ok' => true, 'message' => 'Le dépôt sera créé ('.($command->privateRepository ? 'privé' : 'public').').', 'url' => null],
            $command->createRepository => ['name' => $full, 'ok' => false, 'message' => 'Ce dépôt existe déjà : choisissez « dépôt existant » ou un autre nom.', 'url' => $repository->webUrl],
            null === $repository => ['name' => $full, 'ok' => false, 'message' => 'Dépôt introuvable ou inaccessible.', 'url' => null],
            default => $this->existingRepositoryStatus($full, $repository),
        };
    }

    /**
     * @return array{name: string, ok: bool, message: string, url: ?string}
     */
    private function existingRepositoryStatus(string $full, RepositoryRef $repository): array
    {
        if (!$repository->canPush) {
            return ['name' => $full, 'ok' => false, 'message' => 'Vous n\'avez pas la permission d\'écriture sur ce dépôt.', 'url' => $repository->webUrl];
        }
        $conflicts = array_intersect($repository->branches, BranchPublicationPolicy::PUBLISHABLE_BRANCHES);
        if ([] !== $conflicts) {
            return ['name' => $full, 'ok' => false, 'message' => 'Le dépôt contient déjà '.implode(' et ', $conflicts).' : rien ne sera écrasé, choisissez un dépôt vide.', 'url' => $repository->webUrl];
        }

        return ['name' => $full, 'ok' => true, 'message' => 'Dépôt existant accessible en écriture, sans master ni develop.', 'url' => $repository->webUrl];
    }

    private function starterOf(WizardState $state, string $starterId): StarterVersion
    {
        return ($this->starters)($starterId, $state->draft()['version']);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function renderStep(string $step, string $starterId, WizardState $state, array $parameters, int $status = Response::HTTP_OK): Response
    {
        $hasInvalidForm = isset($parameters['form']) && $parameters['form'] instanceof FormInterface && $parameters['form']->isSubmitted() && !$parameters['form']->isValid();

        return $this->render('generation/wizard.html.twig', $parameters + [
            'step' => $step,
            'steps' => array_filter(WizardState::STEPS, static fn (string $key): bool => 'repository' !== $key || $state->isRemote(), \ARRAY_FILTER_USE_KEY),
            'state' => $state,
            'draft' => $state->draft(),
            'card' => $this->starters->card($starterId),
        ], new Response(status: $hasInvalidForm ? Response::HTTP_UNPROCESSABLE_ENTITY : $status));
    }

    /**
     * @return array<string, OptionDefinition>
     */
    private function essentialOptions(StarterVersion $starter): array
    {
        return array_filter($starter->options, static fn (OptionDefinition $o): bool => 'essential' === $o->group);
    }

    /**
     * @return array<string, mixed>
     */
    private function choiceFieldOptions(OptionDefinition $option): array
    {
        return [
            'label' => $option->label,
            'help' => $option->help,
            'choices' => array_flip($option->choices),
            'expanded' => \count($option->choices) <= 4,
            'attr' => ['class' => 'choice-list'],
            // Option dépendante (ex. version de React) : masquée côté navigateur tant que la condition est fausse.
            'row_attr' => null === $option->visibleWhen ? [] : ['data-visible-when' => json_encode($option->visibleWhen->expected, \JSON_THROW_ON_ERROR)],
        ];
    }
}
