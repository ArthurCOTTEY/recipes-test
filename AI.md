# Intelligence artificielle

## 1. Principes

- **Backend uniquement** : aucune clé ni appel IA côté navigateur.
- **Indépendance du fournisseur** : le code métier dépend de `App\Services\Ai\Contracts\AiProvider`.
  Implémentations : `OpenAiProvider` (production) et `FakeAiProvider` (local, tests, CI).
- **Asynchrone** : chaque opération est un Job sur la file `ai` (images : `images`), avec `tries`, `backoff` et `timeout`.
- **Traçabilité** : chaque appel crée une ligne `ai_generations` (entrée, sortie, jetons, coût, rapport qualité, erreur).
- **Budget d'abord** : `BudgetGuard` vérifie les plafonds journaliers et mensuels **avant** l'appel ; refus → statut `skipped_budget`.
- **Sûreté par défaut** : sans `OPENAI_API_KEY` **et** sans budget > 0, le fournisseur réel est désactivé et rien de coûteux ne s'exécute.

## 2. Configuration (`config/ai.php`)

| Variable                                        | Rôle                                    | Défaut                                                    |
| ----------------------------------------------- | --------------------------------------- | --------------------------------------------------------- |
| `AI_PROVIDER`                                   | `fake` ou `openai`                      | `fake`                                                    |
| `OPENAI_API_KEY`                                | Clé API (jamais commitée)               | vide                                                      |
| `OPENAI_BASE_URL`                               | URL de l'API                            | `https://api.openai.com/v1`                               |
| `AI_TEXT_MODEL`                                 | Modèle texte                            | à fixer selon la doc officielle au moment de l'activation |
| `AI_IMAGE_MODEL`                                | Modèle image                            | idem                                                      |
| `AI_DAILY_BUDGET_USD` / `AI_MONTHLY_BUDGET_USD` | Plafonds de dépense                     | `0` (= désactivé)                                         |
| `AI_AUTO_PUBLISH`                               | Publication automatique après contrôles | `false`                                                   |

Les tarifs par modèle (entrée/sortie par million de jetons, prix par image) sont déclarés dans `config/ai.php`
et doivent être vérifiés sur la page de tarification officielle avant toute activation.

## 3. Appels API

- API **Responses** d'OpenAI avec **Structured Outputs** (`text.format` = `json_schema`, `strict: true`) pour garantir
  un JSON conforme au schéma de recette. La documentation officielle est consultée avant implémentation
  (developers.openai.com) et les versions de modèles sont figées dans la configuration.
- Génération d'images via l'API Images ; l'image renvoyée est stockée, redimensionnée et convertie en WebP par un Job.
- Délai d'expiration, retries exponentiels sur 429/5xx, aucune relance sur 4xx de validation.

## 4. Opérations

| Opération                | Job                               | Sortie                                                                                                                          |
| ------------------------ | --------------------------------- | ------------------------------------------------------------------------------------------------------------------------------- |
| Génération de recette    | `GenerateRecipe`                  | Recette complète (langue source) : titre, résumé, ingrédients (quantité, unité enum), étapes, durées, portions, catégorie, tags |
| Traduction               | `TranslateRecipe`                 | Traduction des seuls champs textuels ; quantités/unités jamais transmises comme texte libre                                     |
| Enrichissement éditorial | `EnrichRecipe`                    | Introduction, astuces                                                                                                           |
| Métadonnées SEO          | `GenerateRecipeSeo`               | `seo_title` (≤ 60 car.), `seo_description` (≤ 155 car.)                                                                         |
| Image                    | `GenerateRecipeImage`             | Photo culinaire, alt traduit                                                                                                    |
| Production programmée    | `RunAiProductionPlan` (Scheduler) | N recettes/jour selon plan actif                                                                                                |

## 5. Contrôles qualité (QualityGate)

Une recette IA n'est publiée automatiquement que si **tous** les contrôles passent et que `AI_AUTO_PUBLISH=true` :

- JSON conforme au schéma, champs obligatoires présents ;
- ≥ 3 ingrédients, ≥ 3 étapes, durées et portions plausibles (bornes configurables) ;
- unités dans l'enum autorisé, quantités positives ;
- titre unique (pas de doublon proche dans la même langue) ;
- longueurs de texte dans les bornes, pas de contenu interdit (liste de termes, URLs, mentions d'avis) ;
- aucune donnée nutritionnelle, note ou avis inventé (le schéma ne les autorise pas) ;
- traductions complètes pour les langues requises par le plan.

Sinon la recette passe en `pending_review` avec le rapport de contrôle visible dans le back-office.

## 6. Interdits

Pas de fausses informations nutritionnelles, de faux avis, de fausses notes, de faux témoignages ni de faux auteurs
humains. Les recettes IA sont attribuées à un compte éditorial explicite et marquées `source = ai`.

## 7. Tests

`AI_PROVIDER=fake` en test ; le fournisseur OpenAI est testé avec `Http::fake()` (requête construite, parsing,
calcul de coût, gestion d'erreurs). Aucun appel réseau réel n'est autorisé dans la suite de tests.
