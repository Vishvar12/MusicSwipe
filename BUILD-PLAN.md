# BUILD-PLAN.md — MusicSwipe

> Plan de construction de la séance 4 (gabarit du cours). Les tickets suivent l'ordre données → comptes → CRUD → lien entre entités → recherche → tableau de bord, puis les bonus.
> Le détail de chaque ticket (critères, preuves, décisions) est dans `AI-LOG.md` ; la définition des tables dans `data-model.md` ; les règles dans `AGENTS.md`.
> Une case cochée = ticket fusionné dans `main` (`git log --merges`).

## Tickets ordonnés

### Socle (MVP noté)
- [x] **T0** — Structure, `tokens.css`, header / footer / nav, `db.php` sans message brut — terminé quand une page vide stylée s'affiche à 390 et 1440 px, sans couleur hors `tokens.css`, et que `config.local.php` est absent de `git status`.
- [x] **T1** — Authentification (US-01, US-02) : inscription, connexion, déconnexion, CSRF, playlist « Mes likes » créée — terminé quand le mot de passe est haché en base et que les pages privées renvoient vers `login.php` en navigation privée.
- [x] **T2** — Onboarding des genres (US-03) — terminé quand `user_genres` est rempli et que 0 genre est refusé à l'écran et sur le serveur.
- [x] **T3** — Swipe et lecteur 30 s (US-04) — terminé quand like / dislike sont en base, qu'aucun morceau n'est reproposé, que l'audio s'arrête au swipe et à 30 s, avec les 5 états et le clavier ← →.
- [x] **T4** — « Mes likes » : lire, noter, retirer (US-05, US-07, US-08) — terminé quand lecture, modification et suppression marchent et que B ne peut ni modifier ni supprimer chez A (testé).
- [x] **T5** — Recherche, filtre, tri, pagination (US-06) — terminé quand l'URL est partageable, survit au rechargement, affiche « Aucun résultat » et ignore les valeurs invalides.
- [x] **T6** — Dashboard et profil (US-09, US-10) — terminé quand les compteurs égalent `COUNT(*)` dans phpMyAdmin, que le compte B est à 0 et que la modification est visible en base.
- [x] **T7** — Audit de sécurité et préparation du déploiement — terminé quand la checklist à 2 comptes est cochée et notée dans `AI-LOG.md`.

### Bonus (après un MVP complet)
> Périmètre élargi à la demande de l'étudiant (écarts notés dans `AI-LOG.md`). Critère commun : les contrôles listés dans l'entrée `AI-LOG.md` du ticket passent, avec test à plusieurs comptes dès qu'il y a des données personnelles.
- [x] **T8** — Photo de profil — vérifié par 15 contrôles (fichiers piégés refusés, compte B intact).
- [x] **T9** — Amis et messagerie à deux — vérifié par 51 contrôles à 3 comptes.
- [x] **T10** — Sons du jour et flammes — vérifié par 34 contrôles.
- [x] **T11 à T14** — Catalogue Deezer côté serveur, swipe immersif, accueil, Wrapped.
- [x] **T15 à T18** — Genres et catalogue, tout Deezer, lecteur plein écran, playlists personnelles privées.
- [x] **T19** — Retour à 30 s, hors ligne, titres manquants — vérifié par 254 contrôles rejoués.
- [x] **T20 à T23** — Wrapped en images, écoute, découverte, bibliothèque.
- [x] **T24 à T28** — Finitions, page publique, découvrir autrement, titres et artistes, entre amis.
- [x] **T29, T30** — Refonte du design et retours.
- [x] **T31** — Scripts en TypeScript.

### Contrôle et livraison (séances 5 et 6)
- [x] **T32** — Lint, tests unitaires, TypeScript plus strict — terminé quand `npm run lint` et `npm test` passent.
- [x] **T33** — Recette du MVP (`recette.md`) — terminé quand chaque user story a son verdict et chaque anomalie un numéro.
- [x] **T34** — Bug A1 : discussion d'autres comptes sans 404 — terminé quand le test HTTP échoue sur l'ancien code et passe sur le nouveau.
- [x] **T35** — Contre-audit sécurité et revue de code par l'IA — terminé quand chaque remarque est corrigée ou reportée avec sa raison.
- [x] **A2** — « Aucun résultat » invisible sur mobile — terminé quand le message est visible à 390 px et couvert par un test HTTP.
- [x] **T36** — Documents de livraison (README, `data-model.md`, `soutenance.md`) — terminé quand le guide d'installation marche sur un clone neuf.
- [x] **T37** — Sous-agents `code-reviewer`, `bug-fixer`, `test-writer` — terminé quand chacun a été essayé sur un cas réel et que son résultat est vérifié.
- [x] **T39** — `brief.md`, `tache.md`, `BUILD-PLAN.md` (séances 1, 3 et 4) — terminé quand chaque fichier suit le gabarit du cours et que chaque fait cité est vérifié dans le dépôt.
- [ ] **T38** — Fiabiliser « Annuler le dernier swipe » (voir `tache.md`) — terminé quand le scénario de la revue ne retire plus le titre et qu'un test HTTP le prouve.
- [ ] **Déploiement** — URL publique (hébergeur PHP 8 + MySQL, `docs/DEPLOY.md`) — terminé quand l'URL est dans le README et que le test à 2 comptes passe en ligne.

## Comment je vérifie chaque ticket
- `npm run build`, `npm run lint` et `npm test` : sorties montrées avant le commit.
- `npm run test:http` (MAMP démarré) pour toute réponse de page ou d'API.
- Navigateur à 390 px et 1440 px, console sans erreur, `php_error.log` sans nouvelle ligne.
- phpMyAdmin : la ligne attendue est créée, modifiée ou supprimée.
- Test à 2 comptes (`AGENTS.md`) dès que le ticket touche à des données personnelles.
- Relecture du `git diff` ligne par ligne, puis relecture par l'agent `code-reviewer`.

## Modèle de message de commit
```
<type>(<zone>): <ce qui change, au présent> (<ticket>)
```
Types : `feat`, `fix`, `docs`, `test`, `chore`. Exemple : `fix(likes): limiter la modification de note aux likes du compte connecté (T38)`.

## Définition de « terminé » commune à tous les tickets
- Critères d'acceptation des user stories concernées passés.
- 4 états d'écran présents (chargement, vide, erreur avec Réessayer, succès).
- Build, lint et tests OK ; console et journal PHP propres.
- Responsive vérifié à 390 et 1440 px.
- Test à 2 comptes si données personnelles.
- Diff relu, commit sur sa branche, fusion dans `main` après validation.
- Entrée datée dans `AI-LOG.md`.
