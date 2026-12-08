# Bug : « z » retire de « Mes likes » un titre remis par un autre chemin (T38)

- **Origine :** revue du commit `8d4b74b` par l'agent `code-reviewer` (T37, remarques n°1 à n°3). Sévérité S3.
- **Reproduction :** like par swipe d'un titre → retrait dans « Mes likes » → ajout par le cœur du mini-lecteur → « z » dans la minute. Obtenu : 200 et titre retiré de « Mes likes ». Attendu : 404 « Rien à annuler. », titre gardé. Reproduit par `tests/undo_swipe.sh` (cas 3) sur l'ancien code.
- **Cause :** `undo_swipe.php` vérifie seulement que `swipes.action` n'a pas changé. Or le retrait garde la ligne de `swipes` (`delete_like()`), et le nouvel ajout laisse `action = 'like'` : rien ne distingue le swipe d'origine du nouvel ajout.
- **Hypothèse écartée :** faire oublier le swipe par `like_track()`. `api/like_track.php` ferme la session (`session_write_close()`) avant l'appel : l'oubli ne serait jamais enregistré.
- **Correction :** `forget_undoable_swipe()` (`includes/tracks.php`), appelée par `api/delete_like.php`, seul chemin qui retire un titre de « Mes likes ». Remarque n°3 : 404 avant la transaction quand la session ne contient rien à annuler.
- **Tests :** `tests/undo_swipe.sh` (11 vérifications, dans `npm run test:http`) et 3 vérifications de `forget_undoable_swipe()` dans `tests/run.php`. Casse volontaire : sans l'appel dans `delete_like.php`, le cas 3 échoue ; sans la comparaison d'`action`, le cas 2 échoue (remarque n°2) ; avec un oubli de n'importe quel titre, le cas 4 et le test unitaire échouent.
- **Piège rencontré :** OPcache de MAMP (`revalidate_freq=2`) : une casse lancée moins de 2 s après une restauration teste l'ancienne version du fichier. Attendre 3 s entre deux casses.
