# DESIGN.md — MusicSwipe

> Fichier « à quoi ça ressemble ». Tous les tokens vivent dans `assets/css/tokens.css` ; aucun écran ne doit contenir de couleur hexadécimale en dur.

## 1. Principes directeurs
- **La pochette éclaire tout (T29) :** le fond est une lumière liquide (WebGL) aux couleurs de la pochette en cours ; elle bat sur le son réel de l'extrait.
- **Les titres sont des égaliseurs :** chaque lettre s'étire (police variable) sous la souris et sur les basses ; la ligne garde toujours sa largeur.
- **Des objets de disquaire :** vinyles qui sortent de leur pochette, disques d'or, billets, éventails de pochettes. Les panneaux sont du verre teinté.
- **Mobile d'abord :** swipe pensé pour le pouce (390 px), puis élargi (768 px tablette, 1440 px desktop).
- **Lisibilité avant décoration :** la lumière est plafonnée pour que le texte reste lisible ; la pochette et les boutons Cœur / Croix sont toujours visibles sans scroller sur mobile.
- **Jamais la couleur seule :** chaque statut porte un texte ou une icône avec libellé.
- **Textes :** phrases normales (pas de petits titres en capitales, pas de flèches décoratives).

## 2. Design tokens (`assets/css/tokens.css`)

### Couleurs du thème « Rose » (contrastes calculés selon la formule WCAG 2.x)
| Token | Valeur | Usage | Sur `--bg-main` | Sur `--bg-surface` |
|---|---|---|---|---|
| `--bg-main` | `#22061a` | Fond de page, verre (`--glass`, `--glass-strong`) | — | — |
| `--bg-surface` | `#47163a` | Modales, bulles, panneaux (`--panel`) | — | — |
| `--text-primary` | `#fff0e6` | Texte principal | 17,0:1 ✅ | 13,1:1 ✅ |
| `--text-secondary` | `#e9c3cd` | Texte secondaire, métadonnées | 11,9:1 ✅ | 9,1:1 ✅ |
| `--primary` | `#ff86a4` | Bouton principal, Cœur | 8,3:1 ✅ | 6,4:1 ✅ |
| `--primary-text` | `#22061a` | Texte sur `--primary` / `--danger` / `--accent` | 8,3:1 sur primary ✅ | — |
| `--accent` | `#ffd5bf` | Survol, focus, badge | 14,0:1 ✅ | 10,8:1 ✅ |
| `--border` | `#bf8aa0` | Bordures de champs | 6,6:1 ✅ | 5,1:1 ✅ |
| `--danger` | `#ff9f96` | Croix, Retirer, erreurs (sur fond de verre foncé) | 9,6:1 ✅ | 7,4:1 ✅ |
| `--success` | `#8df0b6` | Messages de succès | 13,8:1 ✅ | 10,6:1 ✅ |
| `--warning` | `#ffd873` | Avertissements, flamme | 13,8:1 ✅ | 10,6:1 ✅ |
| `--light-1` … `--light-4` | voir `tokens.css` | Couleurs de la lumière ; remplacées par celles de la pochette (`light.js`) | — | — |
| `--tile-0` … `--tile-5` | voir `tokens.css` | Cartes de mix, genres, Wrapped (texte `--text-primary`) | ≥ 5,6:1 ✅ | — |
| `--vinyl`, `--gold-1…3`, `--shine`, `--shadow` | voir `tokens.css` | Disques, disques d'or, reflets | décoratif | décoratif |

Cinq thèmes (rose, océan, forêt, coucher de soleil, nuit noire) : texte principal ≥ 15,9:1, secondaire ≥ 11,5:1 sur `--bg-main` ; texte sur `--primary` ≥ 8,3:1. Le **premier bloc `:root` reste en hexadécimal simple** : les emails et le manifeste le lisent.

### Lumière du fond
| Intensité (`$lightMood`, lu dans `data-light`) | Luminance maximale | Texte principal | Texte secondaire | Pages |
|---|---|---|---|---|
| `calm` | 0,07 | ≥ 7:1 | ≥ 5:1 | pages de lecture |
| `normal` (par défaut) | 0,082 | ≥ 7,1:1 | ≥ 4,7:1 | la plupart |
| `vivid` | 0,14 | ≥ 5,0:1 | remplacé par le texte principal | page publique, genres, swipe, Wrapped, lecteur plein écran |

**Thème Rose :** la pochette choisit la lumière, et `light.js` en tire aussi `--primary` et `--accent` (contraste d'au moins 7:1 sur `--bg-main`). **Autres thèmes :** la pochette ne fait que nuancer la lumière (teinte à ± 8°, clarté, saturation) ; boutons et liens gardent la couleur du thème, et chaque thème a ses propres `--tile-*`. Pochette noir et blanc : les couleurs du thème restent. Sans WebGL : dégradé fixe.

### Typographie (Google Fonts, variables)
| Token | Valeur | Usage |
|---|---|---|
| `--font-display` | `'Anybody'` (largeur 50–150 %, graisse 100–900) | Titres, chiffres, boutons |
| `--font-family` | `'Instrument Sans'` | Texte |
| `--fs-xs` … `--fs-xl` | `12px`, `14px`, `16px`, `20px`, `26px` | Métadonnées → sous-titres |
| `--fs-2xl`, `--fs-3xl` | fluides (`clamp`) | Titres de page |
| `--fw-regular` … `--fw-black` | `400`, `600`, `700`, `850` | Graisses |
| `--stretch`, `--stretch-tight`, `--stretch-wide` | `92%`, `68%`, `132%` | Largeurs de lettres |

### Espacements, rayons, mouvement
| Token | Valeur |
|---|---|
| `--space-1` … `--space-9` | `4px` → `clamp(96px, 14vw, 200px)` |
| `--radius-xs` / `sm` / `md` / `lg` / `full` | `4px` (pochettes), `10px`, `20px`, `32px` (panneaux), rond |
| `--glass`, `--glass-strong`, `--glass-blur`, `--panel` | Verre teinté, plus ou moins opaque |
| `--focus-ring` | `2px solid var(--accent)` + `outline-offset: 3px` |
| `--ease`, `--spring`, `--transition` | Courbes ; tout est coupé si `prefers-reduced-motion: reduce` |

### Points de rupture (mobile-first, `min-width`)
- Base : 0–767 px (cible maquette 390 × 844)
- `768px` : tablette — liste en 2 colonnes possible
- `1024px` : desktop — pastille de navigation en haut, contenu centré `--container-max: 1280px` (cible 1440 × 900)

## 3. Composants
| Composant | Variantes | États | Tokens clés |
|---|---|---|---|
| **Button** | `primary`, `secondary` (contour), `ghost`, `danger` ; tailles `md` (44 px), `lg` (52 px) | hover, focus-visible, disabled, loading (« Enregistrement… » + spinner) | `--primary`, `--primary-text`, `--danger`, `--radius-sm` |
| **SwipeButton** | `like` (Cœur), `dislike` (Croix) — ronds 64 px, `aria-label` explicite | hover, active (scale 0.95), disabled pendant l'envoi | `--primary`, `--danger`, `--radius-full` |
| **TrackCard** (swipe) | — | normal, glissement (rotation + badge « J'AIME » / « JE PASSE »), skeleton | `--bg-surface`, `--radius-md`, `--shadow-card` |
| **AudioPlayer** | intégré à TrackCard et TrackRow | lecture, pause, chargement, erreur (« Extrait indisponible ») ; barre 0–30 s | `--primary`, `--border` |
| **TrackRow** (Mes likes) | carte de verre, disque qui sort de la pochette | normal, survol, lecture en cours, édition de note, skeleton | `--bg-surface`, `--border` |
| **GenrePill** | sélectionnable (onboarding, profil), filtre | inactif, actif (fond `--primary` + icône ✓), focus | `--radius-full` |
| **Input** | texte, email, mot de passe (afficher/masquer), recherche, textarea (note) | focus, erreur (bordure + message `--danger` sous le champ), disabled | `--border`, `--radius-sm` |
| **Select** | filtre genre, tri | focus, disabled | idem Input |
| **StatCard** | très grand chiffre qui monte (`data-count-up`) | normal, skeleton | `--font-display` |
| **Alert / Toast** | `success`, `error`, `warning` (icône + texte) | visible, fermé ; `role="status"` ou `role="alert"` | `--success`, `--danger`, `--warning` |
| **Modal** | confirmation de suppression | ouverte (focus piégé, Échap ferme), fermée | `--overlay`, `--shadow-modal` |
| **EmptyState** | avec / sans action | — | icône, message, Button |
| **Pagination** | précédent / numéros / suivant | page courante (`aria-current="page"`), disabled | `--primary` |
| **NavBar** | pastille de verre flottante, 5 onglets (Accueil, Découvrir, Mes likes, Amis, Profil) : en bas sur mobile, en haut sur desktop | onglet actif (pastille pleine + texte foncé, `aria-current`), glisse d'une page à l'autre | `--glass` |

## 4. États d'écran obligatoires
| Écran | Chargement | Vide | Erreur (+ Réessayer) | Succès | Aucun résultat |
|---|---|---|---|---|---|
| Connexion / Inscription | bouton « Connexion… » désactivé | — | message sous le champ / en tête de formulaire | redirection | — |
| Onboarding | bouton désactivé pendant l'envoi | — | « Choisis au moins un genre » | redirection vers Swipe | — |
| Swipe | skeleton de carte + audio « Chargement… » | « Tu as tout découvert ! » + liens | « Impossible de charger les morceaux » + Réessayer ; « Extrait indisponible » | carte suivante + mini-toast « Ajouté à Mes likes » | — |
| Mes likes | skeleton de 3 lignes | « Aucun morceau liké pour l'instant » + « Commencer à swiper » | message + Réessayer | toast « Note enregistrée » / « Morceau retiré » | « Aucun morceau ne correspond à ta recherche » + « Réinitialiser les filtres » |
| Profil / Dashboard | skeleton des StatCards | compteurs à 0 + « Commencer à swiper » | message + Réessayer | toast « Profil mis à jour » | — |

## 5. Accessibilité (WCAG AA)
- Contrastes : ≥ 4,5:1 texte normal, ≥ 3:1 grand texte et composants (vérifiés au §2, y compris sur la lumière).
- Titres égaliseurs : les lettres animées sont masquées aux lecteurs d'écran, qui lisent le titre entier.
- Focus visible partout via `--focus-ring` ; ordre de tabulation logique.
- Zones tactiles ≥ 44 × 44 px (Cœur / Croix 64 px).
- Swipe : toujours une alternative boutons + clavier (← = je passe, → = j'aime, Espace = lecture/pause).
- Chaque champ a un `<label>` ; les erreurs sont reliées par `aria-describedby`.
- Images de pochette : `alt="Pochette de {titre} – {artiste}"`.
- Respect de `prefers-reduced-motion` (pas d'animation de rotation).
- `lang="fr"` sur `<html>`.

## 6. Maquettes Figma (`docs/screens/`)

> Ces maquettes datent d'avant la refonte T29 : elles restent la référence pour le **contenu et les états** de chaque écran, plus pour les couleurs ni la typographie.

### Cadres à créer
- Mobile : frame **390 × 844** (iPhone 14). Desktop : frame **1440 × 900**.
- Grille mobile : 4 colonnes, marges 16 px, gouttière 16 px. Desktop : 12 colonnes, marges 80 px, gouttière 24 px.
- Créer d'abord une page Figma « Design System » avec les styles de couleurs et textes nommés exactement comme les tokens (`bg-main`, `primary`…), puis les composants du §3.

### Écrans et états à dessiner
| # | Écran | Blocs (de haut en bas, mobile) | États à dessiner |
|---|---|---|---|
| 01 | Accueil | Logo + nom ; titre « Swipe, découvre, crée ta playlist » ; illustration / carte exemple ; 3 bénéfices (icône + texte) ; Button primary « Créer un compte » ; Button secondary « Se connecter » | rempli |
| 02 | Connexion / Inscription | Logo ; titre ; Inputs (pseudo, email, mot de passe, confirmation pour l'inscription) ; Button primary ; lien vers l'autre formulaire | rempli, erreur (champ en erreur + message), chargement (bouton désactivé) |
| 03 | Onboarding genres | Titre « Qu'est-ce que tu écoutes ? » ; sous-titre ; grille de 10 GenrePills (2 colonnes mobile) ; compteur « 3 genres choisis » ; Button primary « Continuer » collé en bas | rempli (3 actifs), erreur (aucun genre) |
| 04 | Swipe | NavBar ; TrackCard (pochette carrée ~340 px, titre, artiste, badge genre) ; AudioPlayer (play/pause + barre 0:00–0:30) ; SwipeButtons Croix / Cœur ; indication « ← je passe · j'aime → » | rempli, glissement (badge J'AIME), chargement (skeleton), vide (tout découvert), erreur (Réessayer + extrait indisponible) |
| 05 | Mes likes | NavBar ; titre + nombre de morceaux ; barre de recherche ; Select genre + Select tri ; liste de TrackRows (pochette 56 px, titre, artiste, badge genre, note, play, ✎, Retirer) ; Pagination | rempli, vide, chargement, erreur, aucun résultat, modale de suppression, édition de note |
| 06 | Profil / Dashboard | NavBar ; avatar initiale + pseudo ; 4 StatCards (Swipes, Likes, Dislikes, Taux de like) ; « Genre le plus liké » ; formulaire pseudo + GenrePills ; Button « Enregistrer » ; Button ghost « Se déconnecter » | rempli, vide (compteurs à 0), chargement, succès (toast) |

Desktop : mêmes blocs, NavBar en header, Swipe centré (carte max 420 px), Mes likes en tableau large avec filtres sur une ligne, Dashboard avec StatCards en 4 colonnes.

### Nommage des exports (PNG, x1)
Format : `NN-ecran-appareil-etat.png`, tout en minuscules, sans accent ni espace.
```
docs/screens/
├── 00-design-system.png
├── 01-accueil-mobile.png              01-accueil-desktop.png
├── 02-login-mobile.png                02-login-mobile-erreur.png
├── 02-register-mobile.png             02-login-desktop.png
├── 03-onboarding-mobile.png           03-onboarding-mobile-erreur.png
├── 04-swipe-mobile.png                04-swipe-mobile-glissement.png
├── 04-swipe-mobile-chargement.png     04-swipe-mobile-vide.png
├── 04-swipe-mobile-erreur.png         04-swipe-desktop.png
├── 05-likes-mobile.png                05-likes-mobile-vide.png
├── 05-likes-mobile-chargement.png     05-likes-mobile-erreur.png
├── 05-likes-mobile-aucun-resultat.png 05-likes-mobile-modale-suppression.png
├── 05-likes-desktop.png
├── 06-profil-mobile.png               06-profil-mobile-vide.png
└── 06-profil-desktop.png
```
Ajouter aussi le lien du fichier Figma (en lecture) dans le `README.md`.

### Fichier Figma
[MusicSwipe sur Figma](https://www.figma.com/design/6Li5ySI7w7VZokzkZHBZIb/MusicSwipe), 3 pages :
- **00 · Design System** : variables de couleur, rayons et espacements (collection « MusicSwipe tokens », noms identiques à `tokens.css`), 7 styles de texte, 2 ombres, 18 icônes, 18 composants (Button, SwipeButton, GenrePill, Badge, Input, Toast, Cover, AudioPlayer, TrackCard, TrackRow, StatCard, Logo, NavBar / Mobile, Header / Desktop, StateBlock, Modal, Pagination, SearchField, Select).
- **01 · Mobile (390×844)** : 25 écrans, chacun nommé comme son fichier d'export.
- **02 · Desktop (1440×900)** : *à faire* (le composant `Header / Desktop` est prêt).

> Les PNG actuels de `docs/screens/` ont été découpés dans une capture d'ensemble (≈ 225 px de large). Pour une meilleure netteté, sélectionner les cadres de la page 01 → Export PNG x2 → écraser les fichiers (les noms correspondent déjà).

### Références
| Écran | Rempli | États |
|---|---|---|
| Vue d'ensemble | ![](docs/screens/00-apercu-mobile.png) | ![](docs/screens/00-design-system.png) |
| Accueil | ![](docs/screens/01-accueil-mobile.png) | — |
| Connexion / Inscription | ![](docs/screens/02-login-mobile.png) | [erreur](docs/screens/02-login-mobile-erreur.png) · [chargement](docs/screens/02-login-mobile-chargement.png) · [inscription + erreur champ](docs/screens/02-register-mobile.png) |
| Onboarding | ![](docs/screens/03-onboarding-mobile.png) | [erreur](docs/screens/03-onboarding-mobile-erreur.png) |
| Swipe | ![](docs/screens/04-swipe-mobile.png) | [glissement](docs/screens/04-swipe-mobile-glissement.png) · [chargement](docs/screens/04-swipe-mobile-chargement.png) · [vide](docs/screens/04-swipe-mobile-vide.png) · [erreur](docs/screens/04-swipe-mobile-erreur.png) · [extrait indisponible](docs/screens/04-swipe-mobile-erreur-audio.png) |
| Mes likes | ![](docs/screens/05-likes-mobile.png) | [chargement](docs/screens/05-likes-mobile-chargement.png) · [vide](docs/screens/05-likes-mobile-vide.png) · [erreur](docs/screens/05-likes-mobile-erreur.png) · [aucun résultat](docs/screens/05-likes-mobile-aucun-resultat.png) · [édition note](docs/screens/05-likes-mobile-edition-note.png) · [modale suppression](docs/screens/05-likes-mobile-modale-suppression.png) · [succès](docs/screens/05-likes-mobile-succes.png) |
| Profil / Dashboard | ![](docs/screens/06-profil-mobile.png) | [chargement](docs/screens/06-profil-mobile-chargement.png) · [vide](docs/screens/06-profil-mobile-vide.png) · [succès](docs/screens/06-profil-mobile-succes.png) |

**Desktop (à faire)** : mêmes blocs que le mobile, `Header / Desktop` en haut à la place de la NavBar, contenu centré `max-width: 1100px` ; Swipe : carte centrée (max 420 px) ; Mes likes : filtres sur une ligne + liste en 2 colonnes ; Profil : 4 StatCards sur une ligne, formulaire à droite.

**Défauts connus des maquettes** : sur `05-likes-mobile`, la pagination est partiellement masquée par la barre de navigation (le contenu défile en réalité) ; sur `06-profil-mobile-succes`, le toast recouvre l'avatar (en code, le placer en bas au-dessus de la NavBar).

### Composants T12 → T14
`feed` / `hero` / `row` / `tile` (accueil), `genre-tile--0…5`, `banner` + `lines` (artiste, album, genre, recherche), `mini` (mini-lecteur au-dessus de la barre d'onglets ; la croix `mini__stop` arrête la musique), `wall` (mur de pochettes de la page publique), `stories` / `story--0…4` (Wrapped plein écran, sans navigation ; les zones précédent / suivant sont sous les boutons, sans contour), `level`, `badge-card`, `compat`. Le mouvement est coupé avec `prefers-reduced-motion`. L'égaliseur du swipe est décoratif : il n'analyse pas le son.

### Composants T15 → T18
Photo dans `genre-tile`, lecteur plein écran `full`, fenêtre « Ajouter à une playlist », mosaïque de playlist, carte `Défi du jour`, sélecteur `themes`. Cinq thèmes dans `tokens.css` (rose, océan, forêt, coucher de soleil, nuit noire) : tous les contrastes de texte sont ≥ 4,5:1.

### Composants T20 → T23
`story--photo`, `podium`, `quiz`, `months`, `clock`, `art` (personnalités animées), `confetti`, `soulmates` (Wrapped) ; `full__row` et `full__sleep` (file, minuterie) ; `mix-card`, `chips`, `reorder`. Toutes les animations sont coupées avec `prefers-reduced-motion`.

### Composant T24
`shell` : cadre plein écran sous le mini-lecteur, utilisé seulement quand un titre est en cours. Dans le lecteur plein écran, la notification s'affiche en haut.

### Composants T25 (page publique)
`landing-bar`, `demo`, `steps`, `features`, `tags`, `promo`, `team`, `faq`, `cta`, `landing-foot`. Apparition au défilement, coupée avec `prefers-reduced-motion`.

### Composants T26 → T28
`describe` (formulaire de playlist décrite), `line__reason` (pourquoi ce titre), `facts` (fiche du titre), `reactions` et `message__reaction` (discussion), `listening` (écoute d'un ami).

### Refonte T29 (« La pochette éclaire tout »)
Trois feuilles : `base.css` (page, typographie), `components.css` (partagé), `pages.css` (propre à une page). Scripts, tous en JavaScript natif : `boot.js` (avant l'affichage), `light.js` (fond), `sound.js` (analyse de l'extrait, formes d'onde `canvas[data-wave]`), `fx.js` (effets).

| Attribut | Effet |
|---|---|
| `class="eq" data-eq` | titre égaliseur ; `max-height` fixe sa taille maximale |
| `data-light-cover="url"` | la pochette éclaire la page à l'ouverture |
| `data-glow` | la pochette survolée éclaire la page |
| `data-tilt` | carte inclinée et reflet holographique |
| `data-beat` | `--bass` (0 à 1) suit les basses |
| `data-count-up="n"` | compteur qui monte |
| `data-marquee` | bande défilante |

Composants : `fan` (éventail, `fan_html()`), `sleeve` (pochette et vinyle, `sleeve_html()`), `holo`, `mix-card`, `gold` (disque d'or des badges), `tickets`, `friend-code` (billet), `disc-avatar` (avatar au centre d'un disque, tourne si l'ami écoute), `sound` (son envoyé dans la discussion), `profile__disc`, `theme`, `story--*` (Wrapped, `data-cover` = lumière de l'écran).
