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

| Variable                                        | Rôle                                    | Défaut                                 |
| ----------------------------------------------- | --------------------------------------- | -------------------------------------- |
| `AI_PROVIDER`                                   | `fake` ou `openai`                      | `fake`                                 |
| `OPENAI_API_KEY`                                | Clé API (jamais commitée)               | vide                                   |
| `OPENAI_BASE_URL`                               | URL de l'API                            | `https://api.openai.com/v1`            |
| `AI_TEXT_MODEL`                                 | Modèle texte                            | `gpt-6.2-sol` (équilibre qualité/coût) |
| `AI_IMAGE_MODEL`                                | Modèle image                            | `gpt-image-2`                          |
| `AI_DAILY_BUDGET_USD` / `AI_MONTHLY_BUDGET_USD` | Plafonds de dépense                     | `0` (= désactivé)                      |
| `AI_AUTO_PUBLISH`                               | Publication automatique après contrôles | `false`                                |

Autres variables : `AI_IMAGE_QUALITY` (`medium`), `AI_IMAGE_COST_ESTIMATE_USD` (`0.25`, réservation pessimiste par image),
`AI_AUTHOR_USERNAME` (`mijote`, compte éditorial auquel les recettes IA sont attribuées), `AI_TIMEOUT` (120 s).

Les tarifs par modèle (USD par million de jetons, niveau standard) sont déclarés dans `config/ai.php`, relevés le
2026-12-04 sur developers.openai.com/api/docs/pricing. **Le prix unitaire des images n'a pas pu être confirmé** :
une estimation pessimiste est réservée avant l'appel, puis le coût réel est recalculé depuis `usage` s'il est renvoyé.
Ces valeurs doivent être revérifiées avant toute activation. Un modèle absent du tableau est facturé au tarif connu le
plus élevé (le budget se trompe toujours du côté prudent).

## 3. Appels API

Implémentation : `App\Services\Ai\Providers\OpenAiProvider` (client HTTP Laravel), `FakeAiProvider`, liés dans
`AppServiceProvider` selon `AI_PROVIDER`. Tout appel passe par `App\Services\Ai\AiGateway`, qui :

1. refuse l'appel si le fournisseur est indisponible (statut `disabled`) ;
2. sous verrou (`Cache::lock('ai-budget')`), vérifie le budget avec le coût estimé et le **réserve** sur la ligne
   `ai_generations` (statut `running`) — deux appels simultanés ne peuvent pas dépasser le plafond ;
3. remplace l'estimation par le coût réel calculé depuis `usage` (jetons d'entrée, jetons en cache, jetons de sortie) ;
4. en cas d'erreur 429/5xx/réseau : coût remis à 0, statut `pending`, le Job réessaie (`backoff` 30 s, 2 min, 5 min) ;
   autres erreurs : `failed`. Une sortie invalide reste facturée et passe en `failed` avec le détail de validation.

Statuts : `pending`, `running`, `succeeded`, `failed`, `skipped_budget`, `disabled`.

- API **Responses** d'OpenAI avec **Structured Outputs** (`text.format` = `json_schema`, `strict: true`) pour garantir
  un JSON conforme au schéma de recette. La documentation officielle est consultée avant implémentation
  (developers.openai.com) et les versions de modèles sont figées dans la configuration.
- Génération d'images via l'API Images ; l'image renvoyée est stockée, redimensionnée et convertie en WebP par un Job.
- Délai d'expiration, retries exponentiels sur 429/5xx, aucune relance sur 4xx de validation.

## 4. Opérations

| Opération                | Job                                        | Sortie                                                                                                                          |
| ------------------------ | ------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------- |
| Génération de recette    | `GenerateRecipe` → `FinalizeAiRecipe`      | Recette complète (langue source) : titre, résumé, ingrédients (quantité, unité enum), étapes, durées, portions, catégorie, tags |
| Traduction               | `TranslateRecipe`                          | Traduction des seuls champs textuels ; quantités/unités jamais transmises comme texte libre                                     |
| Enrichissement éditorial | `EnrichRecipe`                             | Introduction, astuces                                                                                                           |
| Métadonnées SEO          | `GenerateRecipeSeo`                        | `seo_title` (≤ 60 car.), `seo_description` (≤ 155 car.)                                                                         |
| Image                    | `GenerateRecipeImage`                      | Photo culinaire, alt traduit                                                                                                    |
| Production programmée    | commande `ai:run-plans` (Scheduler, 03:17) | N recettes/jour selon plan actif, thèmes pris en rotation, une exécution par jour                                               |

## 5. Contrôles qualité (QualityGate)

Une recette IA n'est publiée automatiquement que si **tous** les contrôles passent et que `AI_AUTO_PUBLISH=true` :

- JSON conforme au schéma, champs obligatoires présents ;
- ≥ 3 ingrédients, ≥ 3 étapes, durées et portions plausibles (bornes configurables) ;
- unités dans l'enum autorisé, quantités positives ;
- titre unique (pas de doublon proche dans la même langue) ;
- longueurs de texte dans les bornes, pas de contenu interdit (liste de termes, URLs, mentions d'avis) ;
- aucune donnée nutritionnelle, note ou avis inventé (le schéma ne les autorise pas) ;
- traductions complètes pour les langues requises par le plan.

Implémentation : `App\Services\Ai\QualityGate`, rapport stocké dans `ai_generations.quality_report` et affiché dans
la file de relecture et le cockpit. Publication automatique = `AI_AUTO_PUBLISH=true` **et** option cochée sur la
demande ou le plan **et** tous les contrôles réussis.

Sinon la recette passe en `pending_review` avec le rapport de contrôle visible dans le back-office.

Relance : une génération `failed`, `skipped_budget` ou `disabled` peut être relancée depuis le cockpit ; une nouvelle
ligne est créée (l'originale reste dans l'historique et les coûts). Le cockpit affiche les coûts par jour (30 jours) et
par mois (6 mois).

Points d'entrée : `App\Services\Ai\AiRecipeAssistant` (cockpit `/admin/ai`, assistant de l'éditeur de recettes,
plans de production). Les traductions IA n'écrasent jamais une traduction humaine ; l'enrichissement ne remplit que les
champs vides. Chaque sortie est nettoyée (`TextSanitizer` : balises et caractères de contrôle retirés) puis validée par
les règles Laravel avant écriture. Les identifiants de lignes (ingrédients, étapes) renvoyés par une traduction doivent
correspondre exactement à ceux de la recette.

## 6. Interdits

Pas de fausses informations nutritionnelles, de faux avis, de fausses notes, de faux témoignages ni de faux auteurs
humains. Les recettes IA sont attribuées à un compte éditorial explicite et marquées `source = ai`.

## 7. Tests

`AI_PROVIDER=fake` en test ; le fournisseur OpenAI est testé avec `Http::fake()` (requête construite, parsing,
calcul de coût, gestion d'erreurs). Aucun appel réseau réel n'est autorisé dans la suite de tests.
