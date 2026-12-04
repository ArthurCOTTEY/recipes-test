# Recipe Platform — plateforme internationale de recettes

Application web de recettes multilingue (🇫🇷 fr · 🇬🇧 en · 🇪🇸 es · 🇩🇪 de · 🇷🇺 ru), communautaire et assistée par IA,
construite avec **Laravel 13, Inertia v3 (SSR), React 19, TypeScript, Tailwind CSS v4, shadcn/ui, MySQL et Redis**.

## Fonctionnalités (cible)

Recettes structurées et traduites · ingrédients et étapes · photos · catégories et tags · notes, commentaires,
favoris, collections, abonnements · recherche · génération/traduction/illustration par IA avec contrôle qualité,
historique et plafonds de coûts · back-office · SEO international (SSR, hreflang, Schema.org, sitemaps).

L'avancement détaillé est suivi dans [ROADMAP.md](ROADMAP.md).

## Prérequis

- PHP ≥ 8.3 (extensions : pdo_mysql, mbstring, intl, gd, redis recommandée), Composer 2
- Node.js 22+, npm 10+
- MySQL 8
- Redis 7 (optionnel en local, requis en production)

## Installation locale

```bash
git clone https://github.com/ArthurCOTTEY/recipes-test.git recipe-platform && cd recipe-platform
cp .env.example .env            # puis renseigner DB_USERNAME / DB_PASSWORD
composer install
php artisan key:generate
mysql -uroot -e "CREATE DATABASE recipe_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE DATABASE recipe_platform_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate --seed
npm install
npm run build
composer run dev                # http://localhost:8000
```

## Qualité

```bash
php artisan test --compact      # tests Pest (MySQL : recipe_platform_testing)
vendor/bin/phpstan analyse      # Larastan niveau 7
vendor/bin/pint --test          # style PHP
npm run types:check             # TypeScript
npm run check                   # lint + format
npm run build:ssr               # build client + SSR
```

## Documentation

| Document                           | Contenu                                               |
| ---------------------------------- | ----------------------------------------------------- |
| [CLAUDE.md](CLAUDE.md)             | Règles permanentes pour agents IA et développeurs     |
| [ARCHITECTURE.md](ARCHITECTURE.md) | Architecture, choix techniques, journal des décisions |
| [DATABASE.md](DATABASE.md)         | Schéma, conventions, migrations                       |
| [AI.md](AI.md)                     | Intégration IA, budgets, contrôles qualité            |
| [SEO.md](SEO.md)                   | URLs, métadonnées, données structurées, sitemaps      |
| [DEPLOYMENT.md](DEPLOYMENT.md)     | Déploiement sur infrastructure managée                |
| [CONTRIBUTING.md](CONTRIBUTING.md) | Flux Git, commits, PR                                 |
| [ROADMAP.md](ROADMAP.md)           | Phases et avancement                                  |

## Licence

Propriétaire — tous droits réservés.
