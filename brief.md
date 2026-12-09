# brief.md — MusicSwipe

> Mini-brief de la séance 1 (gabarit du cours : 8 rubriques).
> **Reconstitué le 2026-12-08** à partir du cahier des charges d'origine ([`docs/cahier-des-charges.pdf`](docs/cahier-des-charges.pdf)), qui a servi de brief au démarrage. Il dit ce qui était prévu au départ, avant les choix de la séance 2. Pour l'état réel du projet, voir `PROJECT.md` §11.

## Nom provisoire du projet
MusicSwipe — *Swipe, découvre, crée ta playlist.*

## Utilisateurs cibles
- Amateurs de musique, utilisateurs de plateformes de streaming.
- Personnes qui veulent découvrir de nouveaux artistes et diversifier leurs goûts.
- Cible prioritaire : étudiants et jeunes actifs, sur smartphone, par sessions courtes.

## Problème à résoudre
Les catalogues de streaming sont immenses et leurs recommandations tournent en rond : on réécoute toujours les mêmes morceaux, et les titres découverts par hasard sont vite oubliés.

## Proposition de valeur
Découvrir un morceau en 30 secondes et décider d'un geste (swipe à droite : j'aime, à gauche : je passe). Chaque morceau aimé va tout seul dans une playlist personnelle « Mes likes ».

## Fonctionnalités du MVP
1. Compte personnel : inscription, connexion, déconnexion.
2. Choix des genres musicaux préférés à la première connexion.
3. Swipe sur des cartes de morceaux avec un extrait audio de 30 s (un seul à la fois), aussi avec des boutons Cœur / Croix.
4. Playlist automatique « Mes likes » : consulter, réécouter, trier, supprimer.
5. Profil : pseudo, genres préférés, nombre de morceaux aimés et statistiques de découverte.

## Hors périmètre (ce qu'on ne fait pas dans le MVP)
- Partage de playlists et playlists collaboratives.
- Profils publics, classements, administration.
- Paiement ou abonnement.
- Lecture de morceaux complets (extraits de 30 s seulement).

## Contraintes
- Projet individuel, BAC+2, réalisé avec un coding agent et versionné sur GitHub.
- Stack du cahier des charges : Next.js, Supabase, Vercel. **Remplacée en séance 2** par PHP 8 sans framework + MySQL (MAMP), stack déjà maîtrisée ; décision notée dans `AI-LOG.md` (2026-11-26).
- Mobile d'abord (écrans tactiles), interface sombre, palette rose / violet du cahier des charges.
- Catalogue issu d'une API musicale autorisée (Deezer, gratuite, sans clé).
- Données personnelles protégées : chaque compte ne voit et ne modifie que ses propres données.

## Critère de réussite
Sur smartphone et sans aide, un nouvel utilisateur crée son compte, choisit ses genres, swipe des morceaux en écoutant leur extrait, puis retrouve ceux qu'il a aimés dans « Mes likes », toujours là après déconnexion. Le cahier des charges ne chiffre pas ce critère : il reprend son parcours principal (§2 et §3), vérifié dans `recette.md`.
