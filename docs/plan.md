# Plan : architecture, données, risques

Validé le 17/12/2026. Chaque phase se termine par un arrêt pour accord.

## Sources d'offres
- Phase 2 : Greenhouse, Lever, Ashby et ajout manuel par collage de texte.
- **LinkedIn et Indeed** : collage de texte uniquement, avec l'origine enregistrée. Ni scraping ni automatisation.
- **Welcome to the Jungle, Glassdoor et autres** : connecteur seulement si une API officielle autorise cet usage, à vérifier au début de la phase 2. Sinon, collage de texte.
- **France Travail** : reporté. L'accès est suspendu pour les nouveaux demandeurs ([réponse du 19/10/2026](https://www.data.gouv.fr/dataservices/api-offres-demploi/discussions)).
- Adzuna écarté : son API ne renvoie qu'un extrait de la description, trop peu pour noter une offre.

## Architecture
- Monorepo `backend/` et `frontend/`. Compose : php, worker (Messenger + Scheduler), PostgreSQL, Gotenberg, front ; Ollama en profil optionnel.
- Messenger sur transport Doctrine, sans Redis. Gotenberg et PostgreSQL restent sur le réseau interne.
- Authentification : session Symfony (`json_login`), un seul utilisateur créé par commande console, protection CSRF.
- **Sources** : `JobSourceInterface` et services tagués, sortie en `JobOfferDto`. Endpoints publics vérifiés : Greenhouse (`content=true`), Lever (instances globale et UE, `skip`/`limit`), Ashby (`includeCompensation=true`).
- **LLM** : `symfony/ai-platform` seul, derrière `LlmProviderInterface`. Il fournit les ponts Anthropic et générique compatible OpenAI, la sortie structurée validée, le décompte des tokens et un mock.
  - Réserve : il est en 1.0.0-BETA1. Version figée, types confinés aux deux adaptateurs, sans AI Bundle car la configuration vit en base.
  - Écartés : adaptateurs HTTP maison (plus de code à maintenir) et AI Bundle (configuration statique en YAML).
- Un service unique entoure chaque appel : cache, réservation du budget avant l'appel, validation du schéma, coût réel. Plafond atteint : appel refusé.
- **Candidature** : `ApplicationChannelInterface` (e-mail, assisté). La validation porte sur l'empreinte du CV, de la lettre et du destinataire ; toute modification l'annule.

## Schéma de données
- `User` ; `Profile` 1-n `ProfileFact` (type, texte, technos, chiffres, dates, statut validé) ; `SearchCriteria`.
- `CompanyBoard` (ATS, identifiant, actif) ; `JobOffer` (contenu normalisé, empreinte) 1-n `JobOfferSource` (source, id externe, URL), pour dédupliquer sans perdre l'origine.
- `OfferScore` : note, points forts, manques, justification, modèle, version du prompt, avis pertinent ou non.
- `ResumeVersion` et `CoverLetter` : contenu JSON où chaque puce ou affirmation porte ses `factIds`, langue, PDF, résultat des contrôles.
- `Application` (statut kanban, canal, empreinte validée, date d'envoi, contact minimal effaçable), unique par offre ; `ApplicationEvent` en historique.
- `LlmProviderConfig` (base_url, clé chiffrée par sodium, modèle par tâche, tarifs, local ou distant) ; `LlmUsage`.

## Phases
- 0 Socle, avec `git init` et CLAUDE.md ; 1 Profil, comparatif d'extraction en premier ; 2 Collecte ; 3 Scoring, puis **STOP pour un essai réel** ; 4 CV et lettre ; 5 Candidature ; 6 Dashboard.
- Chaque phase : tests d'abord, interface minimale, CI verte, commit, résumé, puis accord. Les cinq tests dédiés arrivent avec la fonction qu'ils protègent.

## Risques
- **Fait embelli** : ids, chiffres et technos se contrôlent par code. Une responsabilité ajoutée est plus floue : second contrôle LLM, rejet en cas de doute, puis relecture humaine du diff. Ce n'est pas une garantie absolue.
- **Injection dans une offre** : contenu délimité comme donnée, aucun outil donné au modèle, sortie à schéma strict, rendu échappé. Le LLM ne peut jamais déclencher un envoi.
- **Petits modèles Ollama** : JSON ou notes médiocres possibles. Nouvel essai borné, puis échec visible ; jamais de bascule silencieuse vers un fournisseur distant.
- **CV à deux colonnes** : ordre de lecture cassé. Service Python seulement si le comparatif le justifie.
- **Double envoi** : contrainte unique, verrou et aucun réessai automatique si le résultat SMTP est incertain.
- **Couverture Maroc et Luxembourg** : faible au MVP, elle dépend des entreprises listées et de l'ajout manuel.

## Décisions
- Le fait source est obligatoire aussi dans la lettre, sauf pour les phrases de motivation, signalées à la relecture.
- À décider avant la phase 1 : les CV réels peuvent-ils être envoyés à un LLM distant ? D'ici là, Ollama local uniquement.
