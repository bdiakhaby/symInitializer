# Design system de la plateforme

Une identité d'outil de développeur, sobre et lisible, construite sur deux couleurs de marque :

- **#014AAD**, bleu principal : boutons primaires, sélection, accents ;
- **#CBDFEE**, bleu ciel pâle : éléments mis en avant, marqueur, focus en mode sombre ;
- **#0A1330** comme encre : texte et titres en mode clair, panneaux sombres.

Les titres sont en **Bricolage Grotesque**, le texte en **Geist**, les étiquettes et le code en **JetBrains Mono**. Le mode sombre (fond nuit #070B1E) est le mode par défaut. Le mode clair s'applique si le système le demande.

Aucun framework CSS ni CDN : une feuille de style servie par AssetMapper, des polices auto-hébergées et quelques contrôleurs Stimulus. **Toutes les couleurs sont définies une seule fois**, dans les tokens en tête de `assets/styles/app.css` (bloc `:root` et bloc `prefers-color-scheme: light`). Changer de palette se fait à cet endroit.

| Élément | Emplacement |
|---|---|
| Tokens, base, composants, écrans | `assets/styles/app.css` (sections numérotées 1 à 9) |
| Composants Twig (macros) | `templates/_ui.html.twig` |
| Thème des formulaires | `templates/form/theme.html.twig` (déclaré dans `config/packages/twig.yaml`) |
| Interactions | `assets/controllers/{toast,nav,copy,poll}_controller.js` |
| Polices (woff2, SIL OFL 1.1) | `assets/fonts/` (licences dans `assets/fonts/OFL.txt`) |
| Captures de référence | `docs/design/screenshots/` |

## 1. Principes

1. **Le chemin vers la génération d'abord** : un appel à l'action principal par écran, options avancées repliées, valeurs par défaut présélectionnées (voir la vision dans `docs/architecture/vue-ensemble.md`).
2. **Un seul accent**, #014AAD, pour l'action et l'état courant :
   - texte blanc sur l'aplat ;
   - en mode sombre, la teinte dérivée #5B9BF0 sert aux liens et aux bordures de sélection, car #014AAD y est trop foncé pour du texte ;
   - les couleurs sémantiques (succès, avertissement, danger) ne servent qu'aux statuts.
3. **Contenu avant décoration** : le décor se limite à :
   - un grain discret et des halos bleus sur le fond ;
   - la grille du hero ;
   - l'accroche, avec un marqueur #CBDFEE en clair ou un dégradé #CBDFEE → #5B9BF0 en sombre.
4. **Accessible par défaut** : contrastes WCAG AA, focus visible sur tout élément interactif, libellés explicites, `aria-current`, `role="alert"` sur les erreurs, lien d'évitement, respect de `prefers-reduced-motion`.
5. **Responsive** : grilles fluides (`auto-fit`), navigation repliable sous 860 px, colonnes secondaires masquées sous 640 px (`.hide-sm`), aucun débordement horizontal (vérifié par script, voir §6).

## 2. Tokens (`:root`)

| Famille | Tokens | Valeurs (clair) |
|---|---|---|
| Marque | `--brand`, `--brand-hover`, `--brand-press`, `--brand-light`, `--sky`, `--night` | `#014AAD`, `#0A5BC9`, `#013C8C`, `#5B9BF0`, `#CBDFEE`, `#070B1E` |
| Accent | `--accent`, `--accent-hover`, `--accent-press`, `--accent-fg`, `--accent-soft`, `--accent-soft-fg` (liens, texte d'accent), `--accent-strong` (bordure de sélection), `--focus` | clair : soft `#CBDFEE`, texte `#014AAD`, focus `#014AAD` ; sombre : texte et bordure `#5B9BF0`, focus `#CBDFEE` |
| Ombres de bouton | `--btn-shadow-soft`, `--btn-shadow-soft-hover`, `--shadow-brand-sm` | ombre bleutée douce `0 4px 14px rgba(1,74,173,.28)`, jamais sombre |
| Neutres | `--bg`, `--bg-subtle`, `--surface`, `--border`, `--text`, `--text-muted`, `--text-subtle` | clair : `#F5F7FC`, `#FFFFFF`, `#DDE3F3`, `#0A1330`, `#4A5578` ; sombre : `#070B1E`, surfaces `rgba(255,255,255,.05)`, `#EEF2FF`, `#A9B3D6` |
| Sémantique | `--success(-soft)`, `--warning(-soft)`, `--danger(-soft)`, `--danger-fill` | clair : `#087250`, `#8F5600`, `#C8243F` ; sombre : `#5EE6B0`, `#FFC46B`, `#FF6B81` |
| Typographie | `--font-display` (Bricolage Grotesque, 700 à 800), `--font-sans` (Geist), `--font-mono` (JetBrains Mono : code, badges, surtitres), `--text-xs` → `--text-4xl` | 12 → 60 px (titre du hero fluide avec `clamp`) |
| Espacements | `--space-1` → `--space-20` | grille de 4 px |
| Formes | `--radius-sm/--radius/--radius-lg/--radius-xl/--radius-full` | 6, 10, 14, 20 px, pilule |
| Matière | `--noise`, `--noise-opacity`, `--glow-1`, `--glow-2` | grain SVG, halos bleus |
| Mouvement | `--ease`, `--duration` | `cubic-bezier(.2,.7,.2,1)`, 180 ms |

**Boutons** :

- **primaire** : fond #014AAD, texte blanc, aucun contour visible, rayon de 10 px, ombre bleutée douce. Au survol, il passe en #0A5BC9 et monte de 1 px ; à l'appui, il passe en #013C8C et revient à sa place ;
- **secondaire** : fond transparent, bordure fine de 1 px (#CBDFEE en clair, rgba(203,223,238,.25) en sombre) ; au survol, un fond très léger ;
- **danger** : aplat rouge, texte contrasté.

Aucun bouton n'a d'ombre sombre ni de double contour.

**Focus** : anneau net de 2 px, décalé de 2 px, uniquement au focus clavier (`:focus-visible`) : #014AAD en clair, #CBDFEE en sombre.

**Sélection** (options, étape active) : fond #CBDFEE, bordure #014AAD et texte #0A1330 en clair ; teinte #5B9BF0 en sombre.

**Contrastes calculés (WCAG 2.1, AA ≥ 4,5:1 pour le texte courant)** :

| Mode | Texte | Fond | Contraste |
|---|---|---|---|
| Les deux | blanc | #014AAD | 8,1:1 |
| Les deux | blanc | survol #0A5BC9 | 6,3:1 |
| Les deux | blanc | appui #013C8C | 10,4:1 |
| Clair | #0A1330 | #F5F7FC | 17,1:1 |
| Clair | #4A5578 | #F5F7FC | 6,9:1 |
| Clair | #014AAD | #F5F7FC | 7,6:1 |
| Clair | #014AAD | #CBDFEE | 5,9:1 |
| Clair | #0A1330 | #CBDFEE | 13,3:1 |
| Clair | succès / avertissement / danger | leur fond | ≥ 4,7:1 |
| Sombre | #EEF2FF | #070B1E | 17,5:1 |
| Sombre | #A9B3D6 | surface | 8,6:1 |
| Sombre | #5B9BF0 | #070B1E | 6,9:1 |
| Sombre | #5B9BF0 | surface | 6,3:1 |
| Sombre | #CBDFEE | #070B1E | 14,3:1 |

## 3. Composants

| Composant | Classes / macro | Usage |
|---|---|---|
| Bouton | `.btn` + `.btn-secondary`, `.btn-ghost`, `.btn-danger`, `.btn-danger-soft`, tailles `.btn-sm`, `.btn-lg`, `.btn-block` | une seule action primaire (`.btn`) par zone |
| Icône | `ui.icon(nom, classe)` | jeu d'icônes au trait (24×24, `currentColor`) défini dans la macro |
| Carte | `.card`, `.card-flush` + `.card-header/-body/-footer`, `.card-interactive` | conteneur de base ; `-interactive` pour les cartes cliquables |
| Badge | `.badge` + `-accent/-success/-warning/-danger`, `.badge-dot`, `.badge-pulse` ; `ui.status(statut)` | versions, états ; statut d'une génération |
| Puce de technologie | `ui.tech(libellé)` | Un petit losange de couleur d'accent, puis le libellé court. Le détail est en texte atténué : ce qui suit « — » ou est entre parenthèses. Sur la fiche starter, la liste est verticale (`.tech-list-stacked`), une technologie par ligne. |
| Logo de starter | `ui.starter_logo(id)` | Aplat et icône par starter : API en blanc sur #014AAD, Twig en #014AAD sur #CBDFEE |
| Alerte | `ui.alert(type, contenu)` → `.alert-*` | message contextuel dans la page |
| Notification | `.toast` (contrôleur `toast`) | messages flash : disparaissent après 6 s, sauf les erreurs |
| État vide | `ui.empty(icône, titre, texte, action, url)` | listes sans contenu, avec l'action suivante |
| Champ | `.field`, `.help`, `.field-errors` (thème de formulaire) | label, aide reliée par `aria-describedby`, erreurs |
| Choix en cartes | `.choice-grid` > `.choice` (thème : `choice_widget_expanded`) | toutes les options à ≤ 4 choix |
| Options repliées | `details.advanced` | champs facultatifs |
| Stepper | `.wizard-progress` | étapes de l'assistant (fait / en cours / à venir) |
| Récapitulatif latéral | `.recap-list` dans `.sticky` | choix courants, valeurs par défaut en italique |
| Tableau | `.table` (+ `.table-kv`, `.hide-sm`) | historique, administration, récapitulatif |
| Progression | `.progress` (`.is-active` rayé animé, `.is-success`, `.is-failed`) et `.timeline` | suivi de génération |
| Statistique, empreinte, terminal | `.stat`, `.fingerprint`, `.terminal` | tableau de bord, résultat, accueil |

### Champs obligatoires et erreurs

- Un astérisque rouge marque chaque champ obligatoire.
- Les formulaires sont en `novalidate` : l'infobulle native du navigateur disparaît trop vite pour être remarquée.
- À l'envoi, `form_validation_controller.js` (posé sur `<body>`) vérifie les champs obligatoires :
  - il affiche « Ce champ est obligatoire. » sous chaque champ vide ;
  - il place le focus sur le premier champ en erreur ;
  - il bloque l'envoi.
- Le serveur revalide toujours avec les contraintes Symfony, en français. Il renvoie 422 pour que Turbo réaffiche le formulaire, et le focus va au premier champ en erreur.
- Dans le thème `form/theme.html.twig`, le champ porte `aria-invalid="true"` ; son `aria-describedby` désigne son aide et sa liste d'erreurs (`<id>_errors`).
- Test : `tests/Functional/Shared/RequiredFieldsTest.php`.

## 4. Écrans

| Écran | Gabarit | Points clés |
|---|---|---|
| Accueil | `catalog/home.html.twig` | hero (proposition de valeur, 2 appels à l'action, preuve), aperçu terminal, starters, atouts, étapes |
| Catalogue, détail | `catalog/index.html.twig`, `catalog/show.html.twig`, `catalog/_card.html.twig` | cartes riches : logo, version, technologies, inclus ; détail avec options et colonne « Ce que vous recevez » |
| Connexion, inscription | `identity/_auth_layout.html.twig` | écran partagé : argumentaire à gauche, formulaire centré à droite (masqué sous 1024 px) |
| Tableau de bord | `generation/dashboard.html.twig` | démarrer un projet en un clic, projets récents, connexions Git (facultatives) |
| Assistant | `generation/wizard.html.twig` | stepper, chemin court « Réglages recommandés », récapitulatif latéral persistant |
| Récapitulatif | idem, étape `recap` | sections Projet / Options / Publication avec liens « Modifier », bouton « Générer le projet » |
| Suivi et résultat | `generation/show.html.twig`, `generation/_progress.html.twig` | pourcentage, barre animée, timeline des 12 étapes, carte de résultat (téléchargement, commandes à copier, empreinte) |
| Historique | `generation/history.html.twig` | tableau des générations, synchronisations distantes si présentes |
| Compte et connexions Git | `git_provider/account.html.twig` | une carte par fournisseur, état, connexion/révocation, garanties de sécurité |
| Administration | `identity/admin_users.html.twig` | utilisateurs, journal d'audit |

## 5. Règles d'écriture

- Libellés à l'infinitif ou au nominatif, en français, sans jargon : « Configurer ce starter », « Générer le projet ».
- Les identifiants techniques (branches, chemins, packages) sont en `code` ou `.mono`.
  - `code` ne se coupe pas d'une ligne à l'autre (`white-space: nowrap`).
  - Les listes à coches (`.checklist`) placent la coche en position absolue : un `code` ou un lien dans une puce reste ainsi sur la ligne du texte.
- Pas de style en ligne pour les couleurs : toujours un token.

## 6. Vérification

Captures réalisées avec Chrome (Playwright) sur un serveur local et une base SQLite jetable, en 1440×900 (×2), 390×844 (×2) et en mode sombre : `docs/design/screenshots/`. Le script contrôle aussi qu'aucune page n'a de débordement horizontal (`document.documentElement.scrollWidth <= clientWidth`), en desktop comme en mobile.

Les tests fonctionnels et d'acceptation (PHPUnit) vérifient le contenu et les parcours ; ils ne dépendent pas des classes CSS.
