# Roadmap

Légende : ✅ terminé · 🚧 en cours · ⏳ à faire · ⛔ bloqué

Chaque phase se termine par un compte rendu (fonctionnalités, migrations, tests, PR, décisions, problèmes).

## Phase 0 — Audit et initialisation

- ✅ Lecture de https://laravel.com/for/agents (après ouverture de l'hôte dans la politique réseau).
- ✅ Audit : PHP 8.3.6, Composer 2.8, Node 22 / npm 10, Redis 7 présents ; Laravel Installer et MySQL absents → installés.
- ✅ `laravel new recipe-platform --database=mysql --react --npm --boost --pest --no-interaction` (Laravel 13.45, Inertia 3.8, Fortify 1.44, Boost 2.11, Pest 4.7).
- ✅ Directives Boost chargées (AGENTS.md, compétences `.claude/skills`).
- ✅ MySQL 8 configuré (bases `recipe_platform` et `recipe_platform_testing`), migrations exécutées.
- ✅ Application démarrée (`/` et `/login` répondent 200), 42 tests du kit verts sur MySQL.
- ⛔ `cloud skills:install` : CLI Laravel Cloud requiert PHP ≥ 8.4.1 (voir ARCHITECTURE.md §8).
- ✅ Documentation permanente (CLAUDE.md, README, ARCHITECTURE, DATABASE, AI, SEO, DEPLOYMENT, CONTRIBUTING, ROADMAP).

## Phase 1 — Fondations

- ✅ CI GitHub Actions (MySQL + Redis) : tests, Larastan, Pint, TypeScript, lint, build SSR.
- ✅ Localisation : `config/localization.php`, middleware `SetLocale`, routes publiques préfixées, segments traduits, négociation de langue.
- ✅ Chaînes d'interface `lang/{fr,en,es,de,ru}.json` + `useTranslations()` + test de complétude.
- ✅ Rôles (`UserRole`), Gates, champ `locale`/`username` sur `users`.
- ✅ Design system : palette, typographie (latin + cyrillique), layout public éditorial, en-tête, pied de page, sélecteur de langue.
- ✅ Inertia SSR activé et vérifié par test HTML.
- ✅ Composant `<Seo>` (title, description, canonical, hreflang, Open Graph).

- ⏳ Traduction des pages d'authentification et de paramètres du Starter Kit (encore en anglais).

## Phase 2 — Recettes

- ✅ Modèle de données (recettes, traductions, ingrédients, étapes, catégories, tags, images) + factories + seeders (3 recettes de démonstration en 5 langues).
- ✅ Pages publiques : liste paginée, catégories, fiche recette (SSR, Schema.org Recipe + BreadcrumbList, hreflang par traduction existante, unités au pluriel localisé, portions ajustables).
- ✅ Accueil éditorial alimenté par les dernières recettes publiées de la langue.
- ✅ Espace membre : création/modification de recette (formulaire multi-sections, une langue de rédaction à la fois, onglets de traduction), brouillons, aperçu privé `noindex`, soumission.
- ✅ Ajout d'ingrédients au catalogue par l'équipe éditoriale (`/admin/ingredients`, Phase 6) ; les membres choisissent dans le catalogue existant.
- ✅ Upload de photos : validation (type réel, poids, dimensions, 12 max), original privé à nom aléatoire, ré-encodage GD en WebP 480/960/1600 px dans la file `images` (métadonnées EXIF supprimées, orientation corrigée), couverture, texte alternatif par langue, `srcset`.
- ✅ Workflow de publication (draft → pending_review → published / rejected avec motif), file de modération, événement `RecipePublished`, redirections 301 écrites au changement de titre d'une recette publiée.
- ⏳ Signalement des traductions à mettre à jour quand des lignes partagées (ingrédients, étapes) sont ajoutées dans une autre langue (traitement par la traduction IA, Phase 4).

## Phase 3 — Communauté ✅

- ✅ Profils publics localisés (`/fr/chefs/{username}`, JSON-LD `ProfilePage`, `noindex` sans recette), abonnements et fil d'actualité du tableau de bord.
- ✅ Notes (1–5, une par membre, jamais sur sa propre recette), commentaires en texte brut avec un niveau de réponse, favoris, collections privées ou publiques.
- ✅ Modération des commentaires (masquer / rétablir), comptes bannis bloqués, rate limiting (`community`, `comments`).
- ✅ Bannissement depuis le back-office (Phase 6).

## Phase 4 — Intelligence artificielle ✅

- ✅ `AiProvider` + `OpenAiProvider` (Responses API, Structured Outputs strict) + `FakeAiProvider`.
- ✅ Historique `ai_generations`, calcul des coûts, `BudgetGuard` avec réservation sous verrou.
- ✅ Jobs : génération, traduction, enrichissement, SEO, images.
- ✅ QualityGate + publication automatique contrôlée.
- ✅ Plans de production programmés (`ai:run-plans`, Scheduler).
- ✅ Cockpit `/admin/ai` et assistant IA dans l'éditeur de recettes.
- ⏳ Activation en production : décision et budget à fixer par le propriétaire (clé API, plafonds, revérification des tarifs).

## Phase 5 — SEO et recherche ✅

- ✅ Recherche FULLTEXT multilingue (titre, résumé) + correspondance par ingrédient, filtres (catégorie, thème,
  durée, difficulté), tris (pertinence, récentes, mieux notées, plus rapides), pagination (#15).
- ✅ Sitemaps par langue avec hreflang et images, `robots.txt` dynamique, pages d'erreur localisées rendues en SSR
  (403/404/410/419/429/500/503), recette archivée → 410 (#16).
- ✅ Images WebP + `srcset` (livrées en Phase 2) ; cache des sitemaps invalidé à la publication.

## Phase 6 — Administration ✅

- ✅ Tableau de bord `/admin` : recettes par statut, couverture de traduction par langue, membres, notes,
  commentaires, dépenses IA (#17).
- ✅ Membres `/admin/users` : recherche, filtres, changement de rôle (administrateurs, jamais sur soi-même),
  bannissement selon la hiérarchie des rôles, journalisation des changements (#17).
- ✅ Catégories et ingrédients : traductions dans les 5 langues, slugs stables au renommage, suppression refusée si
  utilisés (#17). Modération des recettes et commentaires livrée en Phases 2 et 3.
- ✅ Supervision IA : historique filtrable, erreurs, relance des générations échouées/ignorées, coûts par jour et par
  mois, budgets, plans de production (#18).

## Phase 7 — Stabilisation

- ⏳ Couverture de tests complète, audit sécurité (`/security-review`), audit performance, audit SEO (HTML brut).
- ⏳ Documentation finale, préparation production (DEPLOYMENT.md).

## Modifications de la roadmap

| Date       | Changement                                             | Raison                                                            |
| ---------- | ------------------------------------------------------ | ----------------------------------------------------------------- |
| 2026-12-04 | Le composant `<Seo>` et le SSR sont avancés en Phase 1 | Toutes les pages publiques en dépendent ; le SEO est prioritaire. |
