# tache.md — T38 : fiabiliser « Annuler le dernier swipe »

> Prompt de tâche de la séance 3 (six rubriques). Une tâche = un fichier = un objectif. À donner à l'agent avant d'agir : « Lis tache.md, propose un plan et attends ma validation. »
> Origine : revue du commit `8d4b74b` par l'agent `code-reviewer` (T37, remarques n°1 à n°3, notées dans `AI-LOG.md`).

## Objectif
La touche « z » (ou le bouton Annuler) n'annule un swipe que s'il est resté exactement celui fait sur `swipe.php` : un titre retiré puis remis dans « Mes likes » par un autre chemin n'est plus retiré par l'annulation.

## Contexte (fichiers à lire)
- `AGENTS.md`, `PROJECT.md` (Should have : « Annuler le dernier swipe »), `data-model.md` (tables `swipes`, `playlist_tracks`)
- `api/undo_swipe.php`, `includes/tracks.php` (`remember_swipe()`, `take_undoable_swipe()`, `like_track()`), `includes/likes.php` (`delete_like()`)
- `api/like_track.php`, `assets/ts/miniplayer.ts` (bouton cœur du mini-lecteur)
- `tests/run.php`, `tests/likes_noresult.sh` (modèle de test HTTP), `docs/bugs/2026-12-08-chat-404.md` (modèle de rapport)

## Contraintes
- Le morceau annulé vient toujours de la session, jamais du client ; toute requête filtre par `$_SESSION['user_id']`.
- PDO préparé uniquement ; la lecture et les suppressions restent dans une seule transaction.
- Une seule annulation, dans la minute, comme aujourd'hui (tests existants inchangés).
- Modification minimale : pas de nouvelle table ni de nouvelle colonne.

## Étapes attendues
1. Reproduire le scénario de la remarque n°1 avec un compte de test local : like par swipe → retirer dans « Mes likes » → remettre avec le cœur du mini-lecteur → « z » dans la minute.
2. Proposer un plan court et attendre ma validation.
3. Corriger : `like_track()` oublie le swipe annulable de ce morceau, ou bien la session garde une marque de la ligne exacte (à choisir dans le plan).
4. Renvoyer 404 « Rien à annuler. » avant la transaction quand la session ne contient rien (remarque n°3).
5. Écrire `tests/undo_swipe.sh` (ajouté à `npm run test:http`) : dislike puis ajout aux likes puis annulation → 404 et titre toujours dans « Mes likes » ; puis le scénario de l'étape 1. Casse volontaire de chaque vérification.
6. Rapport `docs/bugs/2026-12-08-undo-swipe.md`, entrée `AI-LOG.md`, relecture par l'agent `code-reviewer`.

## Critères de fin
- Scénario de l'étape 1 : le titre reste dans « Mes likes » après « z ».
- Annulation normale (like ou dislike par swipe, puis « z ») toujours fonctionnelle dans le navigateur, à 390 px et 1440 px, console sans erreur.
- `npm run build`, `npm run lint`, `npm test`, `npm run test:http` OK, sorties montrées.
- Nouveau test en échec sur l'ancien code (casse volontaire montrée).
- Aucun compte `@example.test` restant en base ; aucune nouvelle ligne dans `php_error.log`.

## Interdits
- Modifier une valeur attendue d'un test existant, `as any`, `@ts-ignore`.
- Toucher à d'autres écrans ou fonctionnalités que l'annulation.
- Ajouter une dépendance, une table ou une colonne.
- Committer, pousser ou fusionner sans ma relecture du diff.
