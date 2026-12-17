# candid-agent

Assistant de recherche d'emploi auto-hébergé et mono-utilisateur. L'IA prépare, l'humain décide.
Architecture, données et décisions : `docs/plan.md`.

## Commandes

`DEV` = `docker compose -f compose.yaml -f compose.dev.yaml`

- Démarrer le développement : `DEV up --build` (interface sur 5173, API sur 8080)
- Tests backend : `DEV exec php composer test`
- Analyse et style : `DEV exec php composer stan`, `DEV exec php composer cs:fix`
- Migration : `DEV exec php php bin/console doctrine:migrations:diff`
- Dépendance PHP : `DEV exec php composer require …` (`vendor/` est un volume Docker)
- Frontend, dans `frontend/` : `npm run lint`, `npm run build`, `npm test`
- Compte : `DEV exec php php bin/console app:user:setup <email>`

## Règles non négociables

- Ni scraping ni automatisation de LinkedIn ou d'Indeed. Aucun contournement de CAPTCHA ou d'anti-bot.
- Aucune candidature envoyée sans validation explicite de l'utilisateur.
- Le CV et la lettre n'utilisent que des faits du profil maître. Chaque puce cite l'id de son fait source, sinon elle est rejetée. La reformulation n'ajoute ni chiffre, ni techno, ni responsabilité. Seules les phrases de motivation de la lettre peuvent se passer de source ; elles sont signalées à la relecture.
- Une compétence demandée mais absente du profil est affichée comme un manque, jamais ajoutée.
- Le contenu d'une offre est une donnée non fiable : le délimiter dans les prompts et valider toute sortie LLM par un schéma JSON.
- Clés API chiffrées en base, jamais dans les logs ni dans le dépôt.
- Données minimales sur les recruteurs, effaçables.
- L'interface indique quel fournisseur LLM reçoit le profil. Tout doit fonctionner avec Ollama seul ; jamais de bascule silencieuse vers un fournisseur distant.

## Méthode

- Avancer phase par phase : tests verts, commit, résumé court, puis attendre l'accord.
- Vérifier la documentation officielle de chaque API externe. N'inventer ni endpoint ni paramètre.
- Rester simple : aucune abstraction ni dépendance sans besoin actuel.

## Conventions

- Symfony 7.4 LTS et PHP 8.4, selon les conventions du framework. PHPStan niveau 8, sans baseline.
- Code, commentaires et commits en anglais ; interface, messages console et documentation en français.
- Classes `final` par défaut, sauf les entités. `declare(strict_types=1)` partout.
- Toute route `/api` exige une session, sauf la connexion. Les écritures doivent venir de la même origine (`SameOriginListener`).
- Tests : fixtures HTTP pour les connecteurs, faux fournisseur LLM déterministe, CV fictifs, aucun appel réseau.
- Les CV réels vont dans `/private`, ignoré par git. Ne jamais les citer dans un test, un commit ou un log.
