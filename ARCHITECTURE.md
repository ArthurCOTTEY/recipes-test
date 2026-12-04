# Architecture

## 1. Vue d'ensemble

```
                    ┌────────────────────────── Navigateur / robot ──────────────────────────┐
                    │  HTML rendu côté serveur (SSR) puis hydratation React (Inertia v3)      │
                    └───────────────▲───────────────────────────────────────┬─────────────────┘
                                    │ HTML / JSON Inertia                   │ requêtes
┌───────────────────────────────────┴───────────────────────────────────────▼────────────────┐
│ Laravel 13 (monolithe modulaire)                                                            │
│  Middleware : SetLocale · HandleInertiaRequests · throttle · auth · can                     │
│  Contrôleurs minces  →  Actions (métier)  →  Modèles Eloquent                               │
│  Policies / Gates · FormRequests · API Resources                                            │
│  Services : Localization · Seo · Ai (Provider, Pricing, Budget, QualityGate) · Media        │
│  Jobs (files : default, ai, images) · Events/Listeners · Scheduler                          │
└──────┬──────────────────────┬─────────────────────────┬────────────────────────┬───────────┘
       │                      │                         │                        │
   MySQL 8               Redis (cache,             Stockage objets         Serveur SSR Node
 (données, FULLTEXT)    files, sessions)          (disque public / S3)   (inertia:start-ssr)
                                                                                 │
                                                              API OpenAI (via backend uniquement)
```

## 2. Choix structurants

| Sujet           | Décision                                                                                                     | Justification                                                                                                                          |
| --------------- | ------------------------------------------------------------------------------------------------------------ | -------------------------------------------------------------------------------------------------------------------------------------- |
| Application     | Monolithe Laravel modulaire                                                                                  | Demandé ; simplicité de déploiement sur infrastructure managée (Laravel Cloud).                                                        |
| Frontend        | Starter Kit React officiel (Inertia v3, TS, Tailwind v4, shadcn/ui)                                          | Imposé ; aucun composant du kit remplacé, seulement thématisé.                                                                         |
| SSR             | Inertia SSR via `@inertiajs/vite` + `php artisan inertia:start-ssr`                                          | SEO prioritaire ; pages publiques rendues côté serveur.                                                                                |
| Localisation    | Implémentation maison légère (`config/localization.php`, middleware `SetLocale`, routes générées par langue) | Pas de dépendance tierce ; contrôle total des segments traduits, hreflang et redirections.                                             |
| Contenu traduit | Table principale + table `*_translations`                                                                    | Une seule entité recette ; quantités/unités non traduisibles par construction.                                                         |
| Rôles           | Enum `UserRole` sur `users.role` + Gates/Policies                                                            | 4 rôles fixes suffisent ; évite un paquet de permissions et des tables supplémentaires. Évolutif vers des permissions fines si besoin. |
| Recherche       | MySQL FULLTEXT sur les traductions + filtres SQL                                                             | Aucune infrastructure supplémentaire. Migration possible vers Laravel Scout (Meilisearch) sans changer l'interface du service.         |
| IA              | Interface `AiProvider` + client HTTP Laravel (pas de SDK)                                                    | Indépendance du fournisseur, testabilité via `Http::fake()`.                                                                           |
| Files d'attente | `database` en local, Redis en production                                                                     | Pas de service supplémentaire en dev ; Redis en prod pour la performance.                                                              |
| Images          | Disque `public` (S3 compatible en prod), variantes WebP générées en Job                                      | Optimisation et indépendance du stockage.                                                                                              |
| Polices         | Auto-hébergées au build par `laravel-vite-plugin/fonts` (sous-ensembles latin + cyrillique)                  | Performance, RGPD, support du russe.                                                                                                   |

## 3. Arborescence cible

```
app/
  Actions/{Recipes,Community,Ai,Users}/      opérations métier unitaires
  Enums/                                     UserRole, RecipeStatus, Difficulty, Unit, AiGenerationStatus…
  Events/ Listeners/
  Http/
    Controllers/Public/                      pages publiques localisées (SSR, SEO)
    Controllers/Account/                     espace membre (recettes, collections, favoris)
    Controllers/Admin/                       back-office
    Middleware/SetLocale.php
    Requests/ Resources/
  Jobs/                                      GenerateRecipe, TranslateRecipe, GenerateRecipeImage, ProcessRecipeImage…
  Models/                                    Recipe, RecipeTranslation, Ingredient, Category, Comment…
  Models/Concerns/HasTranslations.php
  Policies/
  Services/
    Ai/{Contracts,Providers,Prompts,Quality}  fournisseur IA, prompts versionnés, contrôles qualité
    Localization/                             URLs localisées, négociation de langue
    Seo/                                      méta, hreflang, JSON-LD, sitemap
config/localization.php  config/ai.php
lang/{fr,en,es,de,ru}.json                   chaînes d'interface
resources/js/
  components/{ui,site,recipe,admin}
  hooks/use-translations.ts
  layouts/site-layout.tsx                    layout public éditorial
  pages/{public,account,admin,auth,settings}
```

## 4. Localisation et routage

- `config/localization.php` : liste des langues, langue par défaut, noms natifs, segments d'URL traduits.
- `routes/web.php` boucle sur les langues et enregistre, pour chacune, les routes publiques sous le préfixe `/{locale}`
  avec le nom `{locale}.{route}` et les segments traduits (`recettes`, `recipes`, `recetas`, `rezepte`, `recepty`).
- `/` redirige (302) vers la langue préférée (cookie → `Accept-Language` → défaut).
- `SetLocale` fixe `app()->setLocale()` à partir du préfixe ; hors préfixe (compte, admin) : préférence utilisateur → cookie → navigateur.
- `App\Services\Localization\Localizer::route()` produit l'URL d'une route dans une langue ; `LocalizedAlternates` (portée requête)
  reçoit du contrôleur les URLs des traductions existantes (sélecteur de langue + hreflang), sinon les déduit de la route courante.
- Les chaînes d'interface (`lang/{locale}.json`) sont partagées avec React via les props Inertia et consommées par `useTranslations()`.

## 5. Rôles et autorisations

| Rôle        | Droits                                                                                                          |
| ----------- | --------------------------------------------------------------------------------------------------------------- |
| `member`    | Créer/éditer ses recettes (brouillon → soumission), noter, commenter, favoris, collections, suivre des membres. |
| `moderator` | + modérer commentaires et recettes soumises, masquer des contenus, bannir les membres de rang inférieur.        |
| `editor`    | + publier/éditer toute recette, gérer catégories/ingrédients/traductions, lancer des générations IA.            |
| `admin`     | + gérer les utilisateurs et rôles, configuration IA et budgets, supervision.                                    |

Un compte banni (`users.banned_at`) garde l'accès en lecture mais ne peut plus publier, noter, commenter ni accéder au
back-office ; ses contenus restent en place (la modération les masque au besoin). `UserPolicy` interdit d'agir sur son
propre compte et de bannir un rang égal ou supérieur ; chaque changement de rôle ou de bannissement est journalisé.

Les rôles sont hiérarchiques (`UserRole::isAtLeast()`). Les Gates globales (`access-admin`, `moderate-content`,
`manage-content`, `manage-ai`, `manage-users`) sont définies dans `AppServiceProvider` ; les règles par modèle dans les Policies.

## 6. Cycle de vie d'une recette

```
draft ──soumission──▶ pending_review ──validation──▶ published ──▶ archived
  ▲                         │
  └────────rejet────────────┘ (rejected, avec motif)

Recette IA : GenerateRecipe ─▶ QualityGate ─┬─ OK et auto-publication activée ─▶ published
                                            └─ échec / doute ─────────────────▶ pending_review
```

## 7. Traitements asynchrones

| File      | Jobs                                                    |
| --------- | ------------------------------------------------------- |
| `default` | notifications, recalcul des agrégats, sitemap           |
| `ai`      | génération, traduction, enrichissement, métadonnées SEO |
| `images`  | génération d'images IA, redimensionnement/WebP          |

Scheduler (`routes/console.php`) : production IA programmée, régénération des sitemaps, purge des générations anciennes,
remise à zéro/contrôle des budgets.

## 8. Journal des décisions

| Date       | Décision                                                                                                                                                                                                                                                         |
| ---------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 2026-12-04 | Installeur Laravel installé via `composer global require laravel/installer` (PHP 8.3 et Composer déjà présents ; `php.new` inaccessible depuis le conteneur).                                                                                                    |
| 2026-12-04 | Tests sur MySQL au lieu de SQLite en mémoire, pour garantir la parité (FULLTEXT, contraintes).                                                                                                                                                                   |
| 2026-12-04 | `CLAUDE.md`, `AGENTS.md`, `boost.json`, `.mcp.json`, `.claude/skills` retirés du `.gitignore` du kit : documentation permanente versionnée.                                                                                                                      |
| 2026-12-04 | `cloud skills:install` non exécuté : la CLI Laravel Cloud exige PHP ≥ 8.4.1 (conteneur en 8.3). Boost a installé la compétence `deploying-to-cloud`. À refaire sur un poste en PHP 8.4+.                                                                         |
| 2026-12-04 | Langue par défaut `fr`.                                                                                                                                                                                                                                          |
| 2026-12-04 | Rôles par enum plutôt que paquet de permissions (voir §5).                                                                                                                                                                                                       |
| 2026-12-04 | Typographies : Playfair Display (titres) + Manrope (texte), sous-ensembles latin, latin-ext, cyrillique. Cormorant Garamond écartée : accents français mal positionnés dans la version servie.                                                                   |
| 2026-12-04 | Métadonnées SEO rendues deux fois : par `<Seo>` (SSR) et en repli Blade dans `<x-inertia::head>` si le serveur SSR est indisponible. Tests SSR dans le groupe Pest `ssr`.                                                                                        |
| 2026-12-04 | Pluriels des unités calculés côté serveur via ICU (`MessageFormatter`, catégories CLDR) et côté client via `Intl.PluralRules` pour l'ajustement des portions ; les formes sont fournies par le serveur.                                                          |
| 2026-12-04 | `Date::use(CarbonImmutable)` : les PHPDoc des modèles déclarent `CarbonImmutable`.                                                                                                                                                                               |
| 2026-12-04 | Éditeur de recettes : une langue de rédaction par enregistrement. `SaveRecipeRequest::toInput()` produit un objet typé `RecipeInput` consommé par l'action `SaveRecipe` ; les lignes existantes sont mises à jour par identifiant, limitées à la recette éditée. |
| 2026-12-04 | `RecipePolicy` : l'auteur édite tant que la recette est en brouillon ou à reprendre ; modérateur+ relit les recettes soumises ; éditeur+ modifie toute recette. Un compte banni ne peut rien écrire.                                                             |
| 2026-12-04 | L'aperçu privé réutilise la page publique `public/recipes/show` (même rendu, `noindex`), sans dupliquer de composant.                                                                                                                                            |
| 2026-12-04 | Photos : pas de dépendance ajoutée, ré-encodage avec l'extension GD. L'original reste sur le disque privé `local` jusqu'au traitement ; seules les images traitées (`processed_at`) sont visibles publiquement.                                                  |
| 2026-12-04 | Communauté : compteurs dénormalisés (`rating_avg`, `ratings_count`, `favorites_count`, `comments_count`) recalculés depuis les tables sources par `RecipeStats`, sans toucher `updated_at` (le `dateModified` Schema.org reste fidèle au contenu).               |
| 2026-12-04 | Commentaires : texte brut uniquement, un seul niveau de réponse (une réponse à une réponse est rattachée au commentaire racine), suppression douce, masquage par modérateur+.                                                                                    |
| 2026-12-04 | Listes privées (favoris, collections, fil) : les cartes affichent une traduction existante si la recette n'est pas traduite dans la langue du membre, avec un lien vers l'URL de cette langue.                                                                   |
| 2026-12-04 | IA : un seul point d'appel (`AiGateway`) qui vérifie la disponibilité, réserve le coût estimé sous verrou, puis enregistre le coût réel ; le fournisseur réel exige clé API **et** budgets journalier et mensuel > 0.                                            |
| 2026-12-04 | IA : la sortie du modèle est non fiable — nettoyée (`TextSanitizer`), validée par règles Laravel, et les recettes passent par l'action existante `SaveRecipe` (mêmes invariants que la saisie humaine).                                                          |
| 2026-12-04 | IA : modèle texte par défaut `gpt-6.2-sol` (rapport qualité/coût) ; prix relevés dans `config/ai.php` ; prix unitaire des images non confirmé, réservation pessimiste configurable.                                                                              |
| 2026-12-04 | Pagination : les paginators transformés (`through()`) sont exposés via `JsonResource::collection()` pour garder la forme `links`/`meta` attendue par `PaginationNav`.                                                                                            |
| 2026-12-04 | Recherche : FULLTEXT MySQL (titre, résumé) + `LIKE` (titre, ingrédients) dans `RecipeSearch`, sans moteur externe (Scout/Meilisearch) tant que le volume le permet ; les pages de résultats sont `noindex`.                                                      |
| 2026-12-04 | SEO : `robots.txt` et sitemaps générés par l'application (`routes/seo.php`, hors groupe `web`), sitemaps en cache invalidé par `RecipePublished` ; pages d'erreur Inertia localisées via `Inertia::handleExceptionsUsing`.                                       |
