# Déploiement

> Aucun déploiement en production n'est effectué sans autorisation explicite du propriétaire du projet.

## Cible recommandée : Laravel Cloud

Infrastructure managée officielle (compétence Boost `deploying-to-cloud`, CLI `laravel/cloud-cli`, nécessite PHP ≥ 8.4.1 en local).

| Ressource              | Usage                                                                             |
| ---------------------- | --------------------------------------------------------------------------------- |
| Application (PHP 8.3+) | Web + build Vite (`npm ci && npm run build:ssr`)                                  |
| Processus SSR          | `php artisan inertia:start-ssr` (processus en arrière-plan / daemon)              |
| Workers                | `php artisan queue:work redis --queue=default,ai,images --tries=3`                |
| `retry_after` (queues) | 240 s par défaut (> `timeout` de 180 s des Jobs IA : pas de double appel facturé) |
| Scheduler              | activé (`schedule:run` chaque minute)                                             |
| MySQL 8                | base principale                                                                   |
| Redis (KV)             | cache, files, sessions                                                            |
| Stockage objets (S3)   | images (`FILESYSTEM_DISK=s3`)                                                     |

## Variables d'environnement de production

`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `APP_KEY` (générée), `DB_*`, `REDIS_*`,
`CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`, `SESSION_DRIVER=redis`, `SESSION_SECURE_COOKIE=true`,
`FILESYSTEM_DISK=s3` + `AWS_*`, `MAIL_*`, et pour l'IA : `AI_PROVIDER`, `OPENAI_API_KEY`, `AI_*_BUDGET_USD` (voir AI.md ; le fournisseur réel reste désactivé tant que clé **et** budgets ne sont pas définis). Le Scheduler lance `ai:run-plans` chaque nuit à 03:17.
Les secrets sont saisis dans l'interface de l'hébergeur, jamais dans Git.

## Étapes de déploiement

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build:ssr
php artisan migrate --force
php artisan optimize
php artisan storage:link
```

## Avant la mise en production (check-list)

- [ ] Tests, analyse statique et build verts sur `main`.
- [ ] `APP_DEBUG=false`, HTTPS forcé, cookies sécurisés.
- [ ] SSR actif et vérifié (`curl` d'une page recette).
- [ ] Sitemap soumis, `robots.txt` de production.
- [ ] Budgets IA définis et validés par le propriétaire (dépense).
- [ ] Sauvegardes MySQL automatiques activées.
- [ ] Supervision des erreurs et des files configurée.

## Environnement local

Voir [README.md](README.md). Les services requis sont MySQL 8 et (optionnellement) Redis.
