# soutenance.md — MusicSwipe

> Plan de soutenance (séance 6). À relire avant de passer et à répéter sur l'URL de production.
> **À compléter avant le jour J :** l'URL publique et les deux comptes de démo, créés et confirmés à l'avance (mots de passe donnés au jury à l'oral, jamais écrits ici).

## 1. Pitch (1 min) — « Pourquoi cette appli ? »
- **Problème :** les plateformes de streaming ont des catalogues immenses et des recommandations qui tournent en rond ; on réécoute toujours les mêmes titres et on oublie ceux découverts par hasard.
- **Cible :** Camélia, 21 ans, étudiante, écoute sur son téléphone dans les transports, par sessions de 5 à 10 minutes.
- **Solution :** MusicSwipe, une décision en 30 secondes. On écoute un extrait, on swipe à droite pour garder ou à gauche pour passer, et chaque coup de cœur arrive dans « Mes likes ». On les retrouve ensuite avec la recherche, le filtre par genre et une note personnelle.

## 2. Démo scénarisée (5 min) — « Est-ce que ça marche ? »
Données préparées : le compte A a des genres choisis, une dizaine de likes avec des notes et une playlist privée ; le compte B est un second compte vide ou presque.

1. **Page publique** sans compte : la démo du swipe ne crée rien en base.
2. **Connexion avec le compte A**, sur un téléphone ou en mode appareil à 390 px.
3. **Swipe :** écouter un extrait, liker (→ ou glisser), passer (←), annuler avec « z ». L'extrait s'arrête à chaque swipe.
4. **Mes likes :** modifier une note (Update), retirer un morceau avec la modale de confirmation (Delete).
5. **Recherche :** taper un artiste, filtrer par genre, trier, puis recharger la page : les critères restent dans l'URL. Faire une recherche sans résultat pour montrer l'état « aucun résultat ».
6. **Profil :** compteurs (swipes, likes, taux de like, genre favori), puis changer de pseudo.
7. **Passage en 1440 px :** même écran sur ordinateur (responsive).
8. **Isolation :** se connecter avec le compte B dans une fenêtre privée. B ne voit rien de A. Dans la console, un `fetch` de B qui supprime un morceau de A répond 404 et la ligne de A reste intacte.
9. **Si le temps le permet :** un bonus (amis et son du jour, Wrapped, playlists privées).

## 3. Choix techniques (2 min) — « Pourquoi comme ça ? »
- **PHP 8 + MySQL sans framework** (et non Next.js + Supabase comme dans le cours), choisi dès le départ (`AI-LOG.md`, 26/11) : je maîtrise le langage, tout tourne en local sur MAMP, et la sécurité équivalente à la RLS s'obtient par un filtre systématique sur la session. En contrepartie, ce filtre est écrit à la main dans chaque requête.
- **« RLS » en PHP :** l'utilisateur vient toujours de `$_SESSION['user_id']`. Chaque requête sur une donnée personnelle filtre par propriétaire, et après un UPDATE ou un DELETE, `rowCount()` vérifie qu'une ligne a bien changé (sinon 404). À montrer : `delete_like()` dans `includes/likes.php`.
- **Requêtes préparées PDO uniquement**, même pour le tri (liste blanche), `e()` sur toute sortie HTML, jeton CSRF sur chaque POST, `session_regenerate_id` à la connexion, mots de passe hachés.
- **Modèle de données :** 7 tables pour le socle (`users`, `genres`, `user_genres`, `tracks`, `swipes`, `playlists`, `playlist_tracks`), 20 en tout. Retirer un like garde le swipe : le morceau n'est pas reproposé et le taux de like reste juste (`data-model.md`).
- **Deezer appelé par le serveur** (API gratuite, sans clé) : aucune donnée de l'utilisateur ne part chez Deezer, et les réponses sont gardées en cache.
- **TypeScript compilé en JavaScript natif :** pas de librairie, et les `.js` compilés sont versionnés pour que l'hébergeur n'ait pas besoin de Node.
- **Déploiement sur PlanetHoster et non Vercel :** Vercel ne fait pas tourner PHP avec MySQL. Un piège rencontré en ligne : `APP_URL` resté sur localhost envoyait des liens de confirmation inutilisables.

## 4. Méthode IA (2 min) — « Qui a décidé ? »
**Contexte :** `PROJECT.md` (quoi et pourquoi), `DESIGN.md` (tokens, états d'écran), `AGENTS.md` (règles de sécurité, workflow). Par exemple, la règle « jamais d'identité venant du client » a guidé chaque endpoint : l'agent ne lit jamais un `user_id` dans le corps d'une requête.

**Pilotage :** pour chaque ticket, l'agent propose un plan et j'attends de le valider ; une branche par ticket ; modifications minimales ; commits en Conventional Commits ; une entrée dans `AI-LOG.md`.

**Contrôle :** exemples à citer, tirés d'`AI-LOG.md` :
- **Proposition refusée :** activer tout TypeScript strict aurait donné 683 erreurs, soit une réécriture des 22 scripts. Refusé (T32) : version partielle, 16 erreurs corrigées par des types.
- **Revue par une seconde IA (T35) :** 12 remarques classées de S1 à S4, toutes vérifiées dans le code. Une était fausse en partie (`rename_playlist` filtrait déjà par propriétaire), une proposition aurait créé une fausse erreur (`rowCount()` sur une pochette inchangée), et la limite de 12 Mpx pour les photos aurait refusé des photos de téléphone. Résultat : 6 corrigées, 5 reportées, 1 déjà corrigée.
- **Erreur de l'IA attrapée par un test :** la première correction de l'annulation de swipe laissait un défaut. Le test « dislike, puis ajout aux likes, puis annulation » l'a montré avant le commit.
- **Bug traité avec la méthode de la séance 5 :** une discussion d'un autre compte répondait par une redirection au lieu d'un 404 (rapport `docs/bugs/2026-12-08-chat-404.md`, hypothèses classées, test qui échoue sur l'ancien code).
- **Choix de design refusé par moi :** un fond blanc essayé pour les emails, que j'ai refusé : le design sombre d'origine a été rétabli.

## 5. Limites assumées et suite (1 min) — « Et après ? »
| Limite | Pourquoi | Prochaine étape |
|---|---|---|
| Limites de tentatives comptées en session | Simple, sans table en plus | Table des tentatives par compte et par adresse IP |
| Hors ligne : copies lisibles sur un appareil partagé si on ferme sans se déconnecter | Le service worker ne sait pas à quel compte appartient une page | Cache nommé par compte, vidé à l'expiration de la session |
| Pas de suppression de compte | Hors MVP | Les cascades en base sont prêtes : il manque l'écran et la confirmation |
| TypeScript partiellement strict | Environ 1 100 erreurs à corriger | Script par script, avec un test à chaque fois |
| Dépendance à Deezer | Seule API autorisée | Le catalogue en base reste utilisable si Deezer tombe |

## 6. Questions anticipées
- **« Où est l'équivalent de la RLS ? »** → `WHERE p.user_id = :uid` dans chaque requête, avec la valeur prise dans la session. Montrer `includes/likes.php` et le test 3 du plan à 2 comptes.
- **« Que se passe-t-il si B envoie le `track_id` d'un morceau de A ? »** → 404, car le DELETE ne touche aucune ligne (`rowCount() = 0`) ; vérifié dans la recette.
- **« Qu'avez-vous écrit vous-même ? »** → les fichiers de contexte, le choix et l'ordre des tickets, la validation de chaque plan, le tri des remarques de revue, les refus. `AI-LOG.md` sert de preuve.
- **« Pourquoi pas Vercel ? »** → Vercel n'exécute pas PHP avec MySQL ; PlanetHoster fournit PHP 8, MySQL, phpMyAdmin et HTTPS.
- **« Comment savez-vous que ça marche ? »** → `npm run lint`, `npm test` (43 vérifications), `npm run test:http`, une recette de 81 vérifications et 13 scénarios dans le navigateur, et le plan à 2 comptes.
- **« Et les mots de passe ? »** → `password_hash` et `password_verify` ; 5 échecs entraînent un blocage de 5 minutes ; les liens de réinitialisation sont à usage unique, valables 1 h, et seule leur empreinte est stockée en base.
- **Si je ne sais pas :** dire que ce cas n'est pas géré et expliquer comment je le traiterais.

## 7. Plan B si la démo casse
- Application lancée en local sur MAMP (`http://localhost:8888/MusicSwipe/`), avec les mêmes comptes de démo.
- Vidéo du parcours de démo enregistrée à l'avance, et captures d'écran (`docs/screens/` pour les maquettes).
- Si Deezer ne répond pas : les 28 titres de départ et le catalogue déjà importé restent jouables.
- Ne rien pousser sur `main` ni redéployer le jour de la soutenance.
