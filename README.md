# candid-agent

Assistant de recherche d'emploi open source, auto-hébergé et mono-utilisateur, pour le marché francophone (France, Maroc, Luxembourg).

**L'IA prépare, l'humain décide.** Le but est d'envoyer peu de candidatures, bien ciblées et honnêtes, pas de faire du volume.

## État du projet

Le socle est en place : Docker, connexion, CI. Les fonctions ci-dessous arrivent phase par phase.

- [x] Phase 0 : socle
- [ ] Phase 1 : profil, import du CV, faits validés, critères de recherche
- [ ] Phase 2 : collecte des offres
- [ ] Phase 3 : notation des offres
- [ ] Phase 4 : CV et lettre adaptés
- [ ] Phase 5 : candidature, toujours après validation
- [ ] Phase 6 : tableau de bord

L'architecture et les risques sont décrits dans [docs/plan.md](docs/plan.md).

## Installation

Il faut Docker avec Compose v2.24 ou plus récent.

1. Copier la configuration, puis remplir `APP_SECRET` et `POSTGRES_PASSWORD` dans `.env` :

   ```sh
   cp .env.example .env
   ```

2. Démarrer :

   ```sh
   docker compose up --build --detach --wait
   ```

3. Créer l'utilisateur. Le mot de passe est demandé ensuite, 12 caractères minimum :

   ```sh
   docker compose exec php php bin/console app:user:setup vous@exemple.fr
   ```

4. Ouvrir <http://localhost:8080>.

Mot de passe oublié : relancer la commande de l'étape 3, elle remplace le compte existant.

### Accès depuis une autre machine

Par défaut, l'application n'écoute que sur la machine locale. Pour l'exposer, placez-la derrière un reverse proxy HTTPS et renseignez `TRUSTED_PROXIES`. Ne l'exposez pas en HTTP simple.

### Sauvegarde

```sh
docker compose exec -T database pg_dump -U app app > sauvegarde.sql
```

## Limites

- **LinkedIn et Indeed ne sont ni explorés ni automatisés.** Leurs offres s'ajouteront en collant leur texte.
- **Aucune candidature ne part sans validation explicite.**
- L'API Offres d'emploi de France Travail est fermée aux nouveaux demandeurs depuis l'automne 2026. Son connecteur attend la réouverture.
- Le Maroc et le Luxembourg dépendront surtout des entreprises suivies et de l'ajout manuel.
- Un seul utilisateur par installation.

## Contribuer

Voir [CONTRIBUTING.md](CONTRIBUTING.md).

## Licence

[AGPL-3.0](LICENSE)
