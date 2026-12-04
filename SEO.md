# SEO

Le SEO est une exigence de premier rang : **aucune** fonctionnalité publique n'est terminée tant que son HTML brut
(reçu par un robot, sans JavaScript) ne contient pas le contenu et les métadonnées attendus.

## 1. Rendu serveur

- Inertia SSR (`npm run build:ssr` puis `php artisan inertia:start-ssr`). En dev, le SSR fonctionne via le plugin Vite.
- Les balises `<head>` sont produites par le composant `<Seo>` (Inertia `<Head>`), rendu par le SSR.
- Le JSON-LD est généré côté serveur (PHP) et injecté tel quel.
- Vérification : `curl -s http://localhost:8000/fr/recettes/<slug> | grep -E '<title|canonical|hreflang|ld\+json'`
  et tests Pest qui inspectent la réponse HTML.

## 2. URLs

| Page      | fr                      | en                      | es                         | de                      | ru                      |
| --------- | ----------------------- | ----------------------- | -------------------------- | ----------------------- | ----------------------- |
| Accueil   | `/fr`                   | `/en`                   | `/es`                      | `/de`                   | `/ru`                   |
| Recettes  | `/fr/recettes`          | `/en/recipes`           | `/es/recetas`              | `/de/rezepte`           | `/ru/recepty`           |
| Recette   | `/fr/recettes/{slug}`   | `/en/recipes/{slug}`    | …                          | …                       | …                       |
| Catégorie | `/fr/categories/{slug}` | `/en/categories/{slug}` | `/es/categorias/{slug}`    | `/de/kategorien/{slug}` | `/ru/kategorii/{slug}`  |
| Recherche | `/fr/recherche`         | `/en/search`            | `/es/buscar`               | `/de/suche`             | `/ru/poisk`             |
| Profil    | `/fr/chefs/{username}`  | `/en/cooks/{username}`  | `/es/cocineros/{username}` | `/de/koeche/{username}` | `/ru/povara/{username}` |

- Slugs en minuscules ASCII translittérés (le russe est translittéré).
- Changement de slug → entrée `slug_redirects` → redirection **301**.
- `/` → 302 vers la langue négociée ; `x-default` pointe vers la version dans la langue par défaut (`fr`).

## 3. Métadonnées par page

`<title>`, `<meta name="description">`, `<link rel="canonical">`, `<link rel="alternate" hreflang="…">` pour chaque
traduction existante + `x-default`, Open Graph (`og:title`, `og:description`, `og:image`, `og:url`, `og:locale`,
`og:locale:alternate`), Twitter card. Pages paginées : canonical auto-référent, `noindex` pour les pages de résultats
de recherche filtrées.

## 4. Données structurées

- `Recipe` : name, description, image (plusieurs ratios), author, datePublished, prepTime/cookTime/totalTime (ISO 8601),
  recipeYield, recipeCategory, recipeCuisine, keywords, recipeIngredient, recipeInstructions (HowToStep).
  `aggregateRating` **uniquement** s'il existe de vraies notes. Pas de `nutrition` sans données vérifiées.
- `BreadcrumbList` sur recettes et catégories ; `WebSite` + `SearchAction` sur l'accueil.

## 5. Sitemaps et robots

- `/sitemap.xml` : index → `/sitemaps/{locale}.xml` (accueil, liste des recettes, catégories ayant des recettes
  publiées, recettes publiées traduites, profils de cuisiniers publiant) avec `xhtml:link` hreflang + `x-default`
  et `image:image` pour la photo de couverture (`App\Services\Seo\SitemapBuilder`).
- Mise en cache une heure par langue (`sitemap.{locale}`) ; le listener `ClearSitemapCache` l'invalide à chaque
  `RecipePublished`. Les fichiers XML portent `X-Robots-Tag: noindex`. Routes dans `routes/seo.php` (hors groupe `web` :
  pas de session ni de cookie), limitées à 120 requêtes/min.
- `/robots.txt` dynamique (`SeoController::robots`) : en production, `Disallow` des zones compte/admin/tableau de bord/
  paramètres/authentification et des résultats de recherche avec paramètres (`/fr/recherche?`…), lien vers le
  sitemap ; `Disallow: /` hors production. Le fichier statique `public/robots.txt` a été supprimé.

## 5 bis. Recherche

- `/fr/recherche` (segment traduit par langue) : `App\Services\Search\RecipeSearch` combine FULLTEXT (mode booléen,
  préfixes `mot*` pour les mots de 3 lettres et plus) sur titre et résumé de la traduction, une correspondance `LIKE`
  sur tous les mots du titre (robuste aux mots courts) et une correspondance sur les ingrédients (nom ou pluriel).
- Filtres : catégorie, thème (tag), difficulté, durée totale maximale ; tris : pertinence (score `MATCH`), récentes,
  mieux notées, plus rapides. Les paramètres invalides sont ignorés plutôt que de produire une erreur.
- SEO : la page sans paramètre est indexable (canonical = URL de base) ; toute page de résultats est `noindex, follow`.
  L'accueil déclare un `WebSite` + `SearchAction` pointant vers cette page.

## 6. Erreurs et performance

- Pages d'erreur (`public/error`) localisées et rendues côté serveur via `Inertia::handleExceptionsUsing` :
  403/404/410/429/500/503 (5xx détaillées seulement en debug), `noindex`. La langue vient du premier segment d'URL,
  sinon de la négociation. 419 (session expirée) → retour à la page avec un message. Recette archivée → 410 Gone ;
  ancien slug → 301 vers le slug courant.
- Images : WebP, `srcset`/`sizes`, `width`/`height` explicites, `loading="lazy"` hors image principale, `fetchpriority="high"` sur le visuel LCP.
- Polices auto-hébergées préchargées ; CSS critique via Vite.
