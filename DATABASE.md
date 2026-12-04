# Base de données

MySQL 8 · `utf8mb4` / `utf8mb4_unicode_ci` · moteur InnoDB · clés étrangères contraintes.

## Principes

1. **Une entité, plusieurs traductions.** Chaque contenu traduisible possède une table `<entité>_translations`
   (`<entité>_id`, `locale`, champs textuels, `slug`), avec `unique(<entité>_id, locale)` et `unique(locale, slug)`.
2. **Données invariantes hors traduction.** Quantités, unités (enum), durées, portions, difficulté, ordre des étapes
   sont stockés dans les tables principales : une traduction ne peut pas les modifier.
3. **Statuts en enums PHP** stockés en `string` (lisibles, extensibles sans migration d'enum MySQL).
4. **Unités** : codes stables (`g`, `tbsp`, `clove`…) ; libellés par langue et par catégorie de pluriel CLDR dans
   `lang/{locale}/units.php` (le russe distingue `one`/`few`/`many`). Un test vérifie que chaque unité fléchie couvre
   toutes les catégories de chaque langue.
5. **Agrégats dénormalisés** (`rating_avg`, `ratings_count`, `favorites_count`, `comments_count`) recalculés par Actions/Jobs.
6. **Suppression douce** (`softDeletes`) pour recettes et commentaires.

## Schéma (cible)

### Utilisateurs

| Table     | Colonnes clés                                                                                                                                  |
| --------- | ---------------------------------------------------------------------------------------------------------------------------------------------- |
| `users`   | id, name, username (unique), email, password, role (`member`/`moderator`/`editor`/`admin`), locale, bio, avatar_path, is_banned, 2FA (Fortify) |
| `follows` | follower_id, followed_id, created_at — PK composite                                                                                            |

### Catalogue

| Table                     | Colonnes clés                                      |
| ------------------------- | -------------------------------------------------- |
| `categories`              | id, parent_id, position, image_path                |
| `category_translations`   | category_id, locale, name, slug, description       |
| `tags`                    | id, type (`cuisine`/`diet`/`occasion`/`technique`) |
| `tag_translations`        | tag_id, locale, name, slug                         |
| `ingredients`             | id, default_unit                                   |
| `ingredient_translations` | ingredient_id, locale, name, plural_name, slug     |

### Recettes

| Table                            | Colonnes clés                                                                                                                                                                                                                  |
| -------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `recipes`                        | id, user_id, category_id, status, source (`human`/`ai`), original_locale, difficulty, prep_minutes, cook_minutes, rest_minutes, servings, published_at, rating_avg, ratings_count, favorites_count, comments_count, deleted_at |
| `recipe_translations`            | recipe_id, locale, title, slug, summary, intro, tips, seo_title, seo_description, origin (`human`/`ai`), reviewed_at — FULLTEXT(title, summary)                                                                                |
| `recipe_ingredients`             | id, recipe_id, ingredient_id, quantity (decimal 10,3, null), unit (enum, null), position, group, is_optional                                                                                                                   |
| `recipe_ingredient_translations` | recipe_ingredient_id, locale, note, group_label                                                                                                                                                                                |
| `recipe_steps`                   | id, recipe_id, position, duration_minutes                                                                                                                                                                                      |
| `recipe_step_translations`       | recipe_step_id, locale, instruction                                                                                                                                                                                            |
| `recipe_images`                  | id, recipe_id, disk, path, width, height, variants (json), is_cover, position, source (`upload`/`ai`), processed_at                                                                                                            |
| `recipe_image_translations`      | recipe_image_id, locale, alt                                                                                                                                                                                                   |
| `recipe_tag`                     | recipe_id, tag_id                                                                                                                                                                                                              |
| `slug_redirects`                 | locale, model_type, old_slug, model_id — redirections 301                                                                                                                                                                      |

### Communauté

| Table               | Colonnes clés                                                                                                        |
| ------------------- | -------------------------------------------------------------------------------------------------------------------- |
| `ratings`           | user_id, recipe_id, value (1–5) — unique(user_id, recipe_id)                                                         |
| `comments`          | id, recipe_id, user_id, parent_id, locale, body, status (`visible`/`hidden`), moderated_by, moderated_at, deleted_at |
| `favorites`         | user_id, recipe_id — PK composite                                                                                    |
| `collections`       | id, user_id, name, slug, description, is_public — unique(user_id, slug)                                              |
| `collection_recipe` | collection_id, recipe_id, position                                                                                   |
| `follows`           | follower_id, followed_id — PK composite                                                                              |

Compteurs dénormalisés sur `recipes` (`rating_avg`, `ratings_count`, `favorites_count`, `comments_count`) recalculés par `App\Services\Recipes\RecipeStats` à chaque écriture communautaire.

### Intelligence artificielle

| Table                 | Colonnes clés                                                                                                                                                                                                                                                                                                                      |
| --------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `ai_generations`      | id, type (`recipe`/`translation`/`enrichment`/`seo`/`image`), status, provider, model, subject (morph, `recipe`), requested_by, production_plan_id, locale, prompt_version, input (json), output (json), input_tokens, output_tokens, images_count, cost_usd (decimal 10,6), quality_report (json), error, started_at, finished_at |
| `ai_production_plans` | id, name, is_active, recipes_per_run, source_locale, locales (json), themes (json), auto_publish, with_image, runs_count, last_run_at                                                                                                                                                                                              |

## Index

- `recipes(status, published_at)`, `recipes(category_id)`, `recipes(user_id)`.
- `recipe_translations(locale, slug)` unique ; FULLTEXT `(title, summary)`.
- `comments(recipe_id, status)`, `ai_generations(status, created_at)`, `ai_generations(type, created_at)`.

## Seeders

- `DatabaseSeeder` : comptes de démonstration par rôle (mots de passe factices, environnement local uniquement),
  catégories, ingrédients et recettes de démonstration traduits dans les 5 langues.
- Aucune donnée de production n'est utilisée en développement ou en test.

## Migrations réalisées

| Migration                                                                                                                     | Phase |
| ----------------------------------------------------------------------------------------------------------------------------- | ----- |
| Tables du Starter Kit (users, cache, jobs, passkeys, 2FA)                                                                     | 0     |
| `add_profile_and_role_columns_to_users_table` (username, role, locale, bio, avatar_path, banned_at)                           | 1     |
| `create_catalog_tables` (categories, tags, ingredients + traductions)                                                         | 2     |
| `create_recipes_tables` (recipes, recipe_translations, ingrédients, étapes, images + traductions, recipe_tag, slug_redirects) | 2     |
| `add_processing_columns_to_recipe_images_table` (variants JSON, processed_at)                                                 | 2     |
| `create_community_tables` (ratings, comments, favorites, collections, collection_recipe, follows)                             | 3     |
| `create_ai_tables` (ai_production_plans, ai_generations)                                                                      | 4     |

(Ce tableau est mis à jour à chaque PR qui ajoute une migration.)
