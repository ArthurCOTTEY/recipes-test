# CLAUDE.md — Plateforme internationale de recettes

Ce fichier est la référence permanente pour tout agent IA ou développeur travaillant sur ce dépôt.
Il complète les directives Laravel Boost importées ci-dessous (versions exactes des paquets, règles Pint/Pest/Inertia/Wayfinder).

@AGENTS.md

> Les compétences Boost se trouvent dans `.claude/skills/` (`laravel-best-practices`, `inertia-react-development`,
> `tailwindcss-development`, `testing-best-practices`, `fortify-development`, `wayfinder-development`,
> `deploying-to-cloud`, `infer-conventions`). Activez celle qui correspond au domaine avant d'écrire du code.

## 1. Vision

Une plateforme éditoriale de recettes, **internationale dès le premier jour** (fr, en, es, de, ru), alliant :

- des recettes rédigées par la communauté et par l'équipe éditoriale ;
- une production assistée par IA (OpenAI) **contrôlée** : génération, traduction, enrichissement, images, SEO ;
- un référencement naturel de premier plan (SSR, hreflang, Schema.org, sitemaps) ;
- une identité visuelle chaleureuse, éditoriale et très photographique.

Documents détaillés : [ARCHITECTURE.md](ARCHITECTURE.md), [DATABASE.md](DATABASE.md), [AI.md](AI.md), [SEO.md](SEO.md),
[DEPLOYMENT.md](DEPLOYMENT.md), [CONTRIBUTING.md](CONTRIBUTING.md), [ROADMAP.md](ROADMAP.md).

## 2. Pile technique

Laravel 13 · PHP 8.3+ · Inertia v3 (SSR) · React 19 · TypeScript · Tailwind CSS v4 · shadcn/ui · Wayfinder ·
Fortify (auth, 2FA, passkeys) · MySQL 8 · Redis (cache, files d'attente, sessions en production) ·
Laravel Queues · Scheduler · Pest 4 · Larastan (niveau 7) · Pint · Vite+ (lint/format `vp check`).

## 3. Règles d'architecture

Monolithe Laravel **modulaire par domaine**, sans microservices, sans couches d'abstraction inutiles.

| Couche             | Emplacement                                               | Rôle                                                                                 |
| ------------------ | --------------------------------------------------------- | ------------------------------------------------------------------------------------ |
| Modèles            | `app/Models`                                              | Eloquent, relations, casts, scopes. Pas de logique métier lourde.                    |
| Enums              | `app/Enums`                                               | Statuts, rôles, unités, difficultés (clés TitleCase).                                |
| Actions            | `app/Actions/<Domaine>`                                   | Une opération métier unitaire (`CreateRecipe`, `PublishRecipe`). Méthode `handle()`. |
| Services           | `app/Services/<Domaine>`                                  | Orchestration et intégrations (ex. `Services/Ai`, `Services/Localization`).          |
| Contrôleurs        | `app/Http/Controllers/{Public,Account,Admin}`             | Minces : valider (FormRequest), autoriser, appeler une Action, rendre.               |
| Form Requests      | `app/Http/Requests`                                       | Toute validation d'entrée.                                                           |
| Ressources         | `app/Http/Resources`                                      | Sérialisation des props Inertia (jamais de modèle brut côté public).                 |
| Policies           | `app/Policies`                                            | Toute autorisation sur un modèle.                                                    |
| Jobs               | `app/Jobs`                                                | Tout traitement long (IA, images, sitemap).                                          |
| Events / Listeners | `app/Events`, `app/Listeners`                             | Effets secondaires découplés (ex. `RecipePublished`).                                |
| Pages React        | `resources/js/pages/{public,account,admin,auth,settings}` | Composition uniquement.                                                              |
| Composants         | `resources/js/components/{ui,site,recipe,admin}`          | Réutilisables, sans logique métier.                                                  |

Règles :

- Un contrôleur ne dépasse pas ~7 méthodes RESTful ; au-delà, créer un contrôleur dédié.
- Aucune logique métier dans les composants React : le serveur calcule, le client affiche.
- Toute requête de liste est paginée et précharge ses relations (`with()`), pas de N+1 (`Model::preventLazyLoading()` en dev).
- Pas de nouveau dossier racine ni de nouvelle dépendance sans justification documentée dans ARCHITECTURE.md.

## 4. Conventions Laravel / PHP

- Suivre les directives Boost (accolades obligatoires, promotion de propriétés, types de retour, PHPDoc avec array shapes).
- Créer les fichiers via `php artisan make:* --no-interaction`.
- Noms de routes : `{locale}.recipes.show` pour le public localisé, `account.*`, `admin.*` sinon.
- Configuration métier dans `config/*.php` (ex. `config/localization.php`, `config/ai.php`) — jamais `env()` hors de `config/`.
- Formatage : `vendor/bin/pint --dirty --format agent` avant chaque commit.

## 5. Conventions React / TypeScript

- Composants fonctionnels, fichiers en kebab-case, exports nommés pour les composants, `export default` pour les pages.
- Types partagés dans `resources/js/types`. Pas de `any`.
- Routes : URLs publiques localisées fournies par le serveur (props) ; routes non localisées via Wayfinder (`@/routes`, `@/actions`).
- Textes d'interface : **toujours** via `useTranslations()` (`t('clé')`), jamais en dur.
- Composants shadcn/ui dans `components/ui` (non modifiés sauf thème) ; composants du site public dans `components/site`.
- Vérifications : `npm run types:check`, `npm run check` (lint + format Vite+).

## 6. Sécurité

- Validation systématique via FormRequest ; autorisation via Policy/Gate dans chaque contrôleur.
- Rôles : `admin`, `editor`, `moderator`, `member` (enum `App\Enums\UserRole`). Voir ARCHITECTURE.md §Rôles.
- Rate limiting sur l'authentification, les commentaires, les notes, la recherche et toute action IA.
- Uploads : images uniquement (`mimes:jpg,jpeg,png,webp`, taille max), ré-encodage serveur, noms aléatoires, disque `public`.
- Aucun secret dans Git. `.env.example` ne contient que des valeurs factices. Les clés API IA ne transitent jamais vers le navigateur.
- Les contenus générés par IA sont traités comme **non fiables** : validés par schéma, nettoyés, jamais rendus en HTML brut.
- Pas de `{!! !!}` Blade ni de `dangerouslySetInnerHTML` sauf JSON-LD sérialisé côté serveur avec `JSON_HEX_TAG`.

## 7. Base de données

- MySQL 8, `utf8mb4_unicode_ci`. Les tests tournent sur MySQL (`recipe_platform_testing`), jamais SQLite.
- Contenu traduisible = table principale + table `*_translations` (`locale`, champs textuels, `slug`). **Jamais** une recette dupliquée par langue.
- Quantités, unités, durées, portions vivent dans les tables principales (non traduites) → les traductions ne peuvent pas les altérer.
- Clés étrangères contraintes, index sur toutes les colonnes de filtre, `unique(locale, slug)`.
- Migrations irréversibles interdites sans plan de rollback documenté. Détails : DATABASE.md.

## 8. Traductions (i18n)

- Langues : `fr`, `en`, `es`, `de`, `ru` (`config/localization.php`). Langue par défaut : `fr`.
- URLs publiques préfixées et segments traduits : `/fr/recettes/{slug}`, `/en/recipes/{slug}`, `/de/rezepte/{slug}`…
- Chaînes d'interface dans `lang/{locale}.json` ; toute clé ajoutée doit l'être **dans les 5 fichiers** (un test le vérifie).
- Les pages non publiques (compte, admin) utilisent la langue de l'utilisateur, sans préfixe d'URL.
- Sélecteur de langue présent sur toutes les pages publiques ; il pointe vers l'URL équivalente traduite (ou l'accueil de la langue si la traduction n'existe pas).

## 9. SEO

- Toutes les pages publiques sont rendues côté serveur (Inertia SSR). Vérifier le HTML brut (`curl`) et non le DOM.
- Chaque page publique fournit : `title`, `description`, `canonical`, `hreflang` (5 langues + `x-default`), Open Graph, JSON-LD.
- Recette : Schema.org `Recipe` + `BreadcrumbList`. **Jamais** de note agrégée fictive : `aggregateRating` uniquement si de vraies notes existent.
- Sitemaps XML par langue, `robots.txt` dynamique, redirections 301 des anciens slugs. Détails : SEO.md.

## 10. Intégration OpenAI

- Tous les appels passent par le backend, via l'interface `App\Services\Ai\Contracts\AiProvider` (fournisseur interchangeable).
- Appels HTTP via le client HTTP de Laravel (pas de SDK), facilement simulables avec `Http::fake()`.
- Toute génération est asynchrone (Job en file `ai`), historisée (`ai_generations`) avec jetons et coût estimé.
- Plafonds de budget journalier/mensuel vérifiés **avant** chaque appel. Sans clé API **et** budget configurés, le fournisseur réel est désactivé.
- En local et en test, le fournisseur `fake` renvoie des réponses déterministes.
- Publication automatique uniquement si tous les contrôles qualité passent ; sinon statut `pending_review`.
- Interdits : fausses valeurs nutritionnelles, faux avis, fausses notes, faux auteurs. Détails : AI.md.

## 11. Git

- Ne jamais pousser directement sur `main`. Une branche par fonctionnalité : `feat/…`, `fix/…`, `chore/…`, `docs/…`.
- Commits conventionnels (`feat(recipes): …`, `fix(seo): …`, `test: …`, `docs: …`).
- Une PR = une fonctionnalité cohérente, liée à son issue (`Closes #n`), tests + analyse verts avant revue.
- Ne jamais committer `.env`, clés, dumps de base de production.

## 12. Tests

- Pest 4. Tests de fonctionnalité en priorité (`php artisan make:test --pest NomTest`).
- Base MySQL de test : `recipe_platform_testing` (voir `phpunit.xml`). `RefreshDatabase` partout.
- IA : `Http::fake()` ou fournisseur `fake` ; aucun appel réseau réel en test.
- Ne jamais désactiver/ignorer un test pour obtenir une CI verte.

## 13. Commandes utiles

```bash
composer run dev                 # serveur + queue + logs + vite (via artisan dev)
php artisan test --compact       # tests
php artisan test --compact --filter=NomDuTest
vendor/bin/pint --dirty --format agent
vendor/bin/phpstan analyse       # Larastan niveau 7
npm run types:check              # TypeScript
npm run check                    # lint + format (Vite+)
npm run build:ssr                # build client + SSR
php artisan inertia:start-ssr    # serveur SSR (production)
php artisan queue:work --queue=default,ai,images
php artisan schedule:work
php artisan migrate:fresh --seed # base de démo
```

## 14. Environnement de développement (conteneur cloud)

- MySQL local : base `recipe_platform`, utilisateur `recipes` (mot de passe local factice, voir `.env.example`).
- `NODE_USE_ENV_PROXY=1` est nécessaire derrière le proxy du conteneur pour que le build télécharge les polices.
- Composer ne peut pas télécharger les archives `api.github.com` dans ce conteneur : `composer config -g preferred-install source`.
