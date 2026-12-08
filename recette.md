# Recette — MusicSwipe

> Ticket T33 (séance 5, « Contrôler ce que l'IA produit »), branche `docs/recette`, réalisée le 08/12/2026.
> **Version testée :** commit `d85fbc7` (`main` après T32), en local sur MAMP (Apache 2.4, MySQL 8), Chrome (panneau navigateur de Claude Code).
> **Méthode :** chaque critère d'acceptation de `PROJECT.md` (US-01 à US-10, puis les règles de sécurité de US-11 à US-30) devient au moins un scénario, avec des cas limites ajoutés (champ vide, texte trop long, accents / emoji / apostrophes, double envoi, valeurs hors bornes, utilisateur déconnecté, liste vide, bouton « Précédent »).
> - **Côté serveur :** 81 vérifications rejouées avec `curl` et trois comptes de test locaux (A, B, C), chacun dans sa propre session, contrôlées dans la base MySQL. Détail en [annexe](#annexe--détail-des-vérifications-serveur).
> - **Côté écran :** parcours joués dans le navigateur avec le compte A, à 390 px et 1440 px.
>
> Les comptes de test (`recette-a|b|c@example.test`) ont été supprimés après la recette.

## 1. Synthèse

| Domaine | Vérifications | Résultat |
|---|---|---|
| US-01 Inscription | 11 | ✅ 11 OK |
| US-02 Connexion, déconnexion, pages protégées | 15 (+ 2 navigateur) | ✅ tout OK |
| US-03 Onboarding | 4 | ✅ 4 OK |
| US-04 Swipe et extrait 30 s | 10 (+ 6 navigateur) | ✅ tout OK |
| US-05 / US-06 Mes likes, recherche, filtre, tri | 8 (+ 1 navigateur) | ✅ OK, 1 anomalie d'affichage mineure (A2) |
| US-07 Note personnelle | 6 (+ 1 navigateur) | ✅ tout OK |
| US-08 Retrait | 4 (+ 2 navigateur) | ✅ tout OK |
| US-09 / US-10 Profil | 6 (+ 1 navigateur) | ✅ tout OK, 1 suggestion (A3) |
| Fonctions ajoutées T8 à T31 (playlists, amis, discussion, duo, historique) | 15 | ⚠️ 14 OK, 1 KO (A1) |
| Déconnexion | 2 | ✅ 2 OK |
| **Total serveur** | **81** | **80 OK, 1 KO** |

**Aucune anomalie bloquante ni majeure.** Aucune fuite de données entre comptes, aucune erreur SQL, aucun script exécuté.

## 2. Scénarios joués dans le navigateur

| # | Scénario | Étapes | Attendu | Résultat |
|---|---|---|---|---|
| N01 | Écoute + like au clavier | Swipe → clic sur la page → Espace → attendre 3 s → flèche → | Extrait lancé ; like enregistré ; l'extrait du morceau swipé s'arrête ; carte suivante | ✅ OK : lecture à 2,5 s, like en base, carte suivante. Si un extrait jouait, la carte suivante enchaîne sa lecture (comportement voulu, `swipe.ts` → `player.autoPlay()`) |
| N02 | Dislike au clavier | Flèche ← | Dislike, carte suivante | ✅ OK |
| N03 | Erreur réseau au swipe | Coupure simulée de `fetch` vers `api/swipe_action.php` puis ← | Carte conservée, message et bouton « Réessayer » | ✅ OK : « Ton choix n'a pas pu être enregistré. Vérifie ta connexion. » + « Réessayer » ; après rétablissement, « Réessayer » enregistre le dislike (1 seule ligne en base) |
| N04 | Erreur audio | Source de l'extrait remplacée par un fichier absent | « Extrait indisponible », swipe possible | ✅ OK : « Extrait indisponible — tu peux quand même swiper. », puis ← passe au morceau suivant |
| N05 | Limite de 30 s | Lecture puis saut à 28,5 s | Arrêt à 30 s | ✅ OK : lecture arrêtée, remise à 0, bouton « Écouter l'extrait » |
| N06 | Note personnelle | Mes likes → Modifier la note → « parfait pour courir » → Enregistrer | « Note enregistrée » | ✅ OK |
| N07 | Modale de retrait, annulation clavier | Retirer → modale → Échap | Modale fermée, rien supprimé, focus rendu au bouton | ✅ OK : titre « Retirer « Superpowers » de Mes likes ? », focus revenu sur « Retirer Superpowers de Mes likes » |
| N08 | Modale de retrait, confirmation | Retirer → Retirer | Morceau retiré + message | ✅ OK : « Morceau retiré de Mes likes », ligne absente de la liste |
| N09 | Aucun résultat | `likes.php?q=zzzz` | « Aucun morceau ne correspond à ta recherche » + « Réinitialiser les filtres » | ✅ OK, mais à 390 px le message est sous le bas de l'écran (voir A2) |
| N10 | Compteurs du profil | `profil.php` après 8 swipes | Valeurs = `COUNT(*)` en base | ✅ OK : 8 swipes, 2 likes (contenu de « Mes likes »), 4 dislikes, 50 % |
| N11 | « Précédent » après déconnexion | Se déconnecter → Précédent | Pas d'accès à « Mes likes » | ✅ OK : renvoi vers `login.php`, aucune donnée affichée |
| N12 | Responsive | Mes likes, swipe, profil à 390 px ; Mes likes à 1440 px | Pas de défilement horizontal, rendu conforme aux maquettes | ✅ OK : largeur de page = largeur d'écran (390 / 1440) |
| N13 | Création de playlist (T32) | « + » → nom entouré d'espaces → Créer et ajouter | Playlist créée sans les espaces, morceau ajouté | ✅ OK (recette de T32) |

## 3. Cas limites couverts

| Cas limite | Où | Résultat |
|---|---|---|
| Champ vide (validation HTML contournée) | Inscription, onboarding, profil | Refusé côté serveur avec message (R06, R19, R55) |
| Texte trop long | Pseudo 31 car., note 256 car., message 501 car. | Refusé (R07, R42, R68) ; 255 caractères accentués acceptés (R43) |
| Accents, emoji, apostrophes | Pseudo « Zoé 🎧 », note « parfait pour courir 🏃 l'été », message « Salut 👋 l'ami » | Enregistrés et réaffichés tels quels (R01, R41, R64) |
| Double envoi / double clic | 3 inscriptions simultanées, 4 likes simultanés, retrait en double | 1 compte, 1 swipe, 1 ligne de playlist ; 2e retrait → 404 propre (R25, R50 + test parallèle) |
| Utilisateur déconnecté | 8 pages privées, 2 API | `login.php` / 401 (R17, R18) |
| Liste vide | Compte C sans like | « Aucun morceau liké pour l'instant » + « Commencer à swiper » (R34, R52) |
| Valeurs hors bornes | `sort=DROP`, `genre=abc`, `page=-4`, `page=999`, `track_id=-3`, genre `999999` | Valeur par défaut ou 400, jamais d'erreur (R20, R29, R37, R40) |
| Type inattendu | Note envoyée en tableau | 400 (R46) |
| Bouton « Précédent » | Après déconnexion | Aucune page privée réaffichée (N11) |
| Écran mobile | 390 px | Voir N12 et A2 |

## 4. Test d'isolation à deux comptes (équivalent RLS)

| Test (plan d'`AGENTS.md`) | Résultat |
|---|---|
| 1. A like des morceaux ; B ouvre `likes.php` | ✅ B ne voit aucun morceau de A (R35) |
| 2. B ouvre `profil.php` | ✅ Compteurs de B uniquement ; C à 0 (R52) |
| 3. B supprime un like de A | ✅ 404, ligne de A intacte (R47) |
| 4. B modifie la note d'un like de A | ✅ 404, note de A inchangée (R45) |
| 5. B envoie `user_id` / `playlist_id` de A dans le corps | ✅ Ignorés : seul B est modifié (R32, R48, R56) |
| 6. Déconnecté : pages privées et API | ✅ `login.php` / 401 (R17, R18) |
| 7. `<script>alert(1)</script>` en pseudo et en note | ✅ Affiché échappé (`&lt;script&gt;`) (R44, R53) |
| 8. Recherche `' OR 1=1 --` (et `%`) | ✅ « Aucun morceau ne correspond », aucune erreur SQL (R38, R39) |
| 9. POST sans jeton CSRF | ✅ 403 (R11, R22, R31) |
| Ajouts T8 à T31 : playlist privée de A ouverte / modifiée / supprimée par B | ✅ 404 ou refus, playlist intacte (R58 à R60) |
| Ajouts T8 à T31 : discussion A-B lue ou écrite par C | ✅ Messages : 404 (R66, R67). ⚠️ Page `chat.php` : redirection au lieu de 404 (A1) |
| Ajouts T8 à T31 : mix à deux A-B ouvert par C | ✅ 404 (R69) |
| Ajouts T8 à T31 : B bloqué écrit à A ; B accepte sa propre demande | ✅ Refusé (R62, R70) |

## 5. Anomalies

| # | Sévérité | Anomalie | Constat | Suite |
|---|---|---|---|---|
| A1 | S3 Mineur | `chat.php?id=<discussion d'autres comptes>` ne répond pas 404 comme l'écrit US-11 | Réponse : `302` vers `amis.php` avec « Conversation introuvable. ». Même réponse pour une discussion inexistante, bloquée ou d'un autre : **aucune donnée ne fuite**. Les API (`get_messages`, `send_message`) répondent bien 404. Écart entre la documentation et le code | **Corrigé en T34** : 404, voir [`docs/bugs/2026-12-08-chat-404.md`](docs/bugs/2026-12-08-chat-404.md) |
| A2 | S3 Mineur | À 390 px, le message « Aucun morceau ne correspond à ta recherche » commence à 896 px, sous le bas de l'écran (844 px) | Après une recherche sans résultat, l'utilisateur ne voit que le formulaire et doit défiler pour comprendre | **Corrigé** : le message défile au-dessus de la barre d'onglets, voir [`docs/bugs/2026-12-08-likes-aucun-resultat.md`](docs/bugs/2026-12-08-likes-aucun-resultat.md) |
| A3 | S4 Suggestion | Le profil affiche « Likes 2 » (contenu de « Mes likes ») mais « Taux de like 50 % » (4 likes / 8 swipes) | Choix fait en T6 : retirer un morceau ne change pas le taux. Pour un lecteur, les chiffres ne se recoupent pas | Libellé « Dans Mes likes » à envisager, hors MVP |
| A4 | Observation | Console : « Transition was aborted… » et « unknown error … fetching the script » | Transition de page CSS (`@view-transition`) interrompue par une navigation rapide, et service worker refusé par le navigateur de test (déjà noté en T31). Aucune erreur levée par le code JS du projet | Rien à corriger |
| A5 | Observation | Journal PHP : `deezer : échec artist/…/radio (HTTP 200)` | Deezer refuse la radio de certains artistes ; l'erreur est interceptée, journalisée, et la page reste utilisable (US-13) | Rien à corriger |

## 6. Checklist sécurité (séance 5)

| Point | Vérification | État |
|---|---|---|
| Secrets | `config.local.php` ignoré par Git ; `git log -p` ne contient que des valeurs d'exemple ; aucun mot de passe dans les fichiers versionnés | ✅ |
| Isolation des données (« RLS ») | Plan à 2 comptes ci-dessus, y compris les tables ajoutées après T7 | ✅ (A1 : écart de code HTTP, sans fuite) |
| Identité côté serveur | `user_id` / `playlist_id` envoyés par le client ignorés | ✅ |
| Validation serveur | Champs vides, longueurs, types, listes blanches | ✅ |
| XSS | Pseudo et note `<script>` affichés en texte | ✅ |
| Injection SQL | `' OR 1=1 --`, `%`, tri `DROP` sans effet | ✅ |
| CSRF | POST sans jeton → 403 | ✅ |
| Dépendances | `npm audit` : 0 vulnérabilité (seule dépendance : `typescript`, en développement) | ✅ |
| Fichiers internes | `tests/`, `scripts/`, `node_modules/` → 403 (T32) | ✅ ; `package.json` et l'en-tête `Server: Apache/2.4.62` restent visibles → à traiter en T35 |

## 7. Non testé dans cette recette

- Réception réelle des emails (confirmation, mot de passe oublié) : seuls le jeton en base et la réponse identique ont été vérifiés.
- Envoi d'une photo de profil, Wrapped en images, mode hors ligne dans l'application installée, écoute en ce moment entre deux amis.
- Panne complète de Deezer (seuls des refus ponctuels ont été observés).
- Production (application pas encore déployée) : la recette sera rejouée sur l'URL publique en T36 / séance 6.

## 8. Bilan

Les 10 user stories « Must » passent leurs critères d'acceptation, y compris les cas d'erreur et les cas limites. L'isolation entre comptes tient sur toutes les tables testées. Deux anomalies mineures (A1, A2) sont à traiter en T34 avec un rapport de bug.

## Annexe : détail des vérifications serveur

**US-01 Inscription**

| # | Vérification | Résultat |
|---|---|---|
| R01 | inscription valide (pseudo accentué + emoji) | ✅ OK |
| R02 | mot de passe haché | ✅ OK |
| R03 | playlist « Mes likes » créée | ✅ OK |
| R04 | jeton de confirmation créé | ✅ OK |
| R05 | email déjà utilisé : message + pseudo conservé + pas de doublon | ✅ OK |
| R06 | pseudo vide (validation HTML contournée) refusé | ✅ OK |
| R07 | pseudo de 31 caractères refusé | ✅ OK |
| R08 | mot de passe de 7 caractères refusé | ✅ OK |
| R09 | confirmation différente refusée | ✅ OK |
| R10 | email invalide refusé | ✅ OK |
| R11 | inscription sans jeton CSRF : 403 | ✅ OK |

**US-02 Connexion**

| # | Vérification | Résultat |
|---|---|---|
| R12 | email non confirmé : connexion refusée | ✅ OK |
| R13 | mauvais mot de passe : message générique | ✅ OK |
| R14 | email inconnu : même message générique | ✅ OK |
| R15 | connexion sans genre → onboarding | ✅ OK |
| R16 | mot de passe oublié : même réponse compte existant / inconnu | ✅ OK |
| R17 | déconnecté : swipe.php → login.php | ✅ OK |
| R17 | déconnecté : likes.php → login.php | ✅ OK |
| R17 | déconnecté : profil.php → login.php | ✅ OK |
| R17 | déconnecté : onboarding.php → login.php | ✅ OK |
| R17 | déconnecté : amis.php → login.php | ✅ OK |
| R17 | déconnecté : playlists.php → login.php | ✅ OK |
| R17 | déconnecté : historique.php → login.php | ✅ OK |
| R17 | déconnecté : wrapped.php → login.php | ✅ OK |
| R18 | déconnecté : API → 401 | ✅ OK |
| R18b | déconnecté : POST API note → 401 | ✅ OK |

**US-03 Onboarding**

| # | Vérification | Résultat |
|---|---|---|
| R19 | aucun genre : refusé | ✅ OK |
| R20 | seulement des genres inexistants : refusé | ✅ OK |
| R21 | genres valides + inexistant + doublon : 2 lignes, → swipe | ✅ OK |
| R22 | onboarding sans jeton CSRF : 403 | ✅ OK |

**US-04 Swipe**

| # | Vérification | Résultat |
|---|---|---|
| R23 | get_tracks : morceaux proposés | ✅ OK |
| R24 | like : swipe + ajout à Mes likes | ✅ OK |
| R25 | même like envoyé 2 fois : 1 seule ligne | ✅ OK |
| R26 | dislike enregistré, pas dans Mes likes | ✅ OK |
| R27 | morceaux swipés non reproposés | ✅ OK |
| R28 | action inconnue : 400 | ✅ OK |
| R29 | track_id négatif : 400 | ✅ OK |
| R30 | morceau inexistant : refusé | ✅ OK |
| R31 | swipe sans jeton CSRF : 403 | ✅ OK |
| R32 | user_id de A envoyé par B : ignoré | ✅ OK |

**US-05 / US-06 Mes likes**

| # | Vérification | Résultat |
|---|---|---|
| R33 | A voit ses 3 likes | ✅ OK |
| R34 | C (aucun like) : état vide + Commencer à swiper | ✅ OK |
| R35 | B ne voit pas les likes de A | ✅ OK |
| R36 | recherche + tri : critères pré-remplis | ✅ OK |
| R37 | sort / genre / page invalides : 200, valeurs par défaut | ✅ OK |
| R38 | recherche « ' OR 1=1 -- » : aucun résultat, pas d'erreur | ✅ OK |
| R39 | recherche « % » (joker SQL) : aucun résultat | ✅ OK |
| R40 | page au-delà de la dernière : pas d'erreur | ✅ OK |

**US-07 Note**

| # | Vérification | Résultat |
|---|---|---|
| R41 | note avec emoji et apostrophe enregistrée | ✅ OK |
| R42 | note de 256 caractères refusée (400) | ✅ OK |
| R43 | note de 255 caractères accentués acceptée | ✅ OK |
| R44 | note <script> affichée échappée | ✅ OK |
| R45 | B modifie la note d'un morceau de A : 404, note intacte | ✅ OK |
| R46 | note envoyée en tableau : 400 | ✅ OK |

**US-08 Retrait**

| # | Vérification | Résultat |
|---|---|---|
| R47 | B supprime un like de A : 404, ligne intacte | ✅ OK |
| R48 | B envoie le playlist_id de A : ignoré | ✅ OK |
| R49 | A retire un like : supprimé | ✅ OK |
| R50 | retrait en double (double clic) : 404 propre | ✅ OK |

**US-09 / US-10 Profil**

| # | Vérification | Résultat |
|---|---|---|
| R51 | compteurs = COUNT(*) en base (5 swipes, 2 likes dans la playlist) | ✅ OK |
| R52 | C : compteurs à 0 + Commencer à swiper | ✅ OK |
| R53 | pseudo <script> de B affiché échappé | ✅ OK |
| R54 | pseudo + 2 genres mis à jour | ✅ OK |
| R55 | pseudo vide + aucun genre : 2 messages, rien changé | ✅ OK |
| R56 | user_id de A envoyé par B : seul B modifié | ✅ OK |

**Fonctions ajoutées (T8 à T31) : isolation**

| # | Vérification | Résultat |
|---|---|---|
| R57 | A crée une playlist privée | ✅ OK |
| R58 | B ouvre la playlist de A : 404 | ✅ OK |
| R59 | B ajoute un titre dans la playlist de A : 404 | ✅ OK |
| R60 | B supprime la playlist de A : refusé | ✅ OK |
| R61 | B demande A en ami par son code | ✅ OK |
| R62 | B accepte sa propre demande : refusé | ✅ OK |
| R63 | A accepte | ✅ OK |
| R64 | A écrit à B | ✅ OK |
| R65 | C ouvre la discussion A-B : 404 | ❌ KO |
| R66 | C lit les messages A-B : 404 | ✅ OK |
| R67 | C écrit dans la discussion A-B : 404 | ✅ OK |
| R68 | message de 501 caractères refusé | ✅ OK |
| R69 | C ouvre le mix à deux A-B : 404 | ✅ OK |
| R70 | B bloqué ne peut plus écrire à A | ✅ OK |
| R71 | historique de B sans écoute de A | ✅ OK |

**Déconnexion**

| # | Vérification | Résultat |
|---|---|---|
| R72 | GET logout.php ne déconnecte pas | ✅ OK |
| R73 | POST logout : session détruite, pages privées → login | ✅ OK |
