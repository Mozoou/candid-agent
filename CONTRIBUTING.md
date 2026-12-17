# Contribuer

## Environnement de développement

Créez `.env` comme dans le [README](README.md#installation), puis :

```sh
docker compose -f compose.yaml -f compose.dev.yaml up --build
```

L'interface est sur <http://localhost:5173>, l'API sur <http://localhost:8080/api>. Cette pile a sa propre base, séparée de celle de production, mais utilise le même port 8080 : arrêtez l'autre avant.

`backend/vendor` vit dans un volume Docker pour rester rapide. Pour l'autocomplétion de l'éditeur, lancez aussi `composer install` dans `backend/` sur votre machine.

## Vérifications

Backend, dans le conteneur `php` de développement :

```sh
php bin/console doctrine:database:create --env=test --if-not-exists
php bin/console doctrine:migrations:migrate --env=test --no-interaction
composer test
composer stan
composer cs:fix
```

Frontend, dans `frontend/` :

```sh
npm ci
npm run lint
npm run build
npm test
```

La CI lance les mêmes vérifications.

## Règles

- Les règles non négociables sont dans [CLAUDE.md](CLAUDE.md). Une contribution qui en contourne une est refusée.
- Aucun CV réel, aucune donnée personnelle et aucune clé dans le dépôt, fixtures comprises.
- Aucun appel réseau réel dans les tests.
- Tout changement de comportement vient avec son test.
- Les contributions sont publiées sous licence AGPL-3.0.
