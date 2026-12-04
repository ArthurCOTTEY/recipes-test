# Contribuer

## Flux de travail

1. Partir d'une issue (une fonctionnalité cohérente = une issue).
2. Créer une branche depuis `main` : `feat/<sujet>`, `fix/<sujet>`, `chore/<sujet>`, `docs/<sujet>`.
3. Développer avec les tests au fil de l'eau.
4. Vérifier localement :
    ```bash
    vendor/bin/pint --dirty --format agent
    vendor/bin/phpstan analyse
    php artisan test --compact
    npm run types:check
    npm run check
    npm run build:ssr
    ```
5. Ouvrir une Pull Request vers `main` (jamais de push direct sur `main`), remplir le modèle, lier l'issue (`Closes #n`).
6. La CI (tests, Larastan, Pint, TypeScript, lint, build) doit être verte. Ne jamais désactiver un test pour la rendre verte.
7. Fusion en « squash » après revue.

## Commits

[Conventional Commits](https://www.conventionalcommits.org/) : `type(portée): description`
— types : `feat`, `fix`, `refactor`, `test`, `docs`, `chore`, `ci`, `perf`, `style`.
Exemples : `feat(recipes): add ingredient groups`, `fix(seo): include x-default hreflang`.

## Règles

- Respecter [CLAUDE.md](CLAUDE.md) (architecture, sécurité, i18n, SEO, IA).
- Toute chaîne d'interface ajoutée doit l'être dans les 5 fichiers `lang/*.json`.
- Toute migration ajoutée est documentée dans [DATABASE.md](DATABASE.md).
- Aucun secret, aucune donnée réelle d'utilisateur dans le dépôt.
