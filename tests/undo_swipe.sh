#!/bin/bash
# Test de non-régression de docs/bugs/2026-12-08-undo-swipe.md (T38), lancé par `npm run test:http`.
# Prérequis : MAMP démarré, base locale configurée. Crée un compte de test local puis le supprime.
# « z » n'annule un swipe que s'il est resté tel quel : un titre remis dans « Mes likes » par un autre chemin y reste.
set -u
cd "$(dirname "$0")/.."
B=${MUSICSWIPE_URL:-http://localhost:8888/MusicSwipe}
P='Test-undo-local'
E='undo-a@example.test'
TMP=$(mktemp -d)
trap 'cleanup; rm -rf "$TMP"' EXIT
failed=0

q() { php -r 'require "includes/db.php"; $s = $pdo->prepare($argv[1]); $s->execute(array_slice($argv, 2)); echo implode(",", $s->fetchAll(PDO::FETCH_COLUMN));' -- "$@"; }
cleanup() { q "DELETE FROM users WHERE email = ?" "$E" >/dev/null; }
tok() { curl -s -b "$TMP/j" -c "$TMP/j" "$B/$1" | grep -o -E '(name="csrf_token" value|name="csrf-token" content)="[^"]*"' | head -1 | sed -E 's/.*="([^"]*)"/\1/'; }
post() { local p=$1; shift; curl -s -o /dev/null -b "$TMP/j" -c "$TMP/j" --data-urlencode "csrf_token=$(tok "$p")" "$@" "$B/$p"; }
# Corps JSON construit par printf : sous le bash 3.2 de macOS, des accolades littérales dans "$( … )" subissent l'expansion d'accolades.
api() { # endpoint, corps JSON → code HTTP
    curl -s -o "$TMP/resp" -w '%{http_code}' -b "$TMP/j" -c "$TMP/j" -H 'Content-Type: application/json' \
        -H "X-CSRF-Token: $(tok accueil.php)" --data "$2" "$B/api/$1"
}
swipe() { api swipe_action.php "$(printf '{"track_id":%s,"action":"%s"}' "$1" "$2")"; }
track() { printf '{"track_id":%s}' "$1"; }
liked() { q "SELECT COUNT(*) FROM playlist_tracks pt JOIN playlists p ON p.id = pt.playlist_id JOIN users u ON u.id = p.user_id
             WHERE u.email = ? AND pt.track_id = ?" "$E" "$1"; }
swiped() { q "SELECT COUNT(*) FROM swipes s JOIN users u ON u.id = s.user_id WHERE u.email = ? AND s.track_id = ?" "$E" "$1"; }
check() { if [ "$2" = "$3" ]; then echo "OK     $1"; else echo "ÉCHEC  $1 : attendu « $3 », obtenu « $2 »"; failed=1; fi; }

cleanup
post register.php --data-urlencode "pseudo=Test undo" --data-urlencode "email=$E" --data-urlencode "password=$P" --data-urlencode "password_confirm=$P"
q "UPDATE users SET email_verified_at = NOW() WHERE email = ?" "$E" >/dev/null
rm -f "$TMP/j"
post login.php --data-urlencode "email=$E" --data-urlencode "password=$P"
post onboarding.php --data "genres[]=1"
set -- $(curl -s -b "$TMP/j" "$B/api/get_tracks.php" | grep -o '"id":[0-9]*' | head -4 | cut -d: -f2)
if [ $# -lt 4 ]; then echo "ÉCHEC  préparation : moins de 4 morceaux à swiper (MAMP démarré ?)"; exit 1; fi
X=$1 Y=$2 Z=$3 W=$4

# 1. Annulation normale d'un like : le titre quitte « Mes likes » et revient dans la pile
swipe "$X" like >/dev/null
check "annuler un like : 200" "$(api undo_swipe.php '')" 200
check "annuler un like : retiré de Mes likes" "$(liked "$X")" 0
check "annuler un like : swipe effacé" "$(swiped "$X")" 0
check "pas de seconde annulation (404)" "$(api undo_swipe.php '')" 404

# 2. Dislike puis ajout aux likes (cœur du mini-lecteur) : « z » ne retire pas le titre (revue T35)
swipe "$Y" dislike >/dev/null
api like_track.php "$(track "$Y")" >/dev/null
check "dislike puis ajout aux likes : rien à annuler (404)" "$(api undo_swipe.php '')" 404
check "dislike puis ajout aux likes : titre gardé" "$(liked "$Y")" 1

# 3. Like par swipe, retiré dans Mes likes, remis par le cœur : « z » ne le retire pas (revue T37, remarque n°1)
swipe "$Z" like >/dev/null
api delete_like.php "$(track "$Z")" >/dev/null
check "préparation : titre retiré de Mes likes" "$(liked "$Z")" 0
api like_track.php "$(track "$Z")" >/dev/null
check "retiré puis remis : rien à annuler (404)" "$(api undo_swipe.php '')" 404
check "retiré puis remis : titre gardé dans Mes likes" "$(liked "$Z")" 1

# 4. Un retrait d'un autre titre n'empêche pas d'annuler le dernier swipe
swipe "$W" dislike >/dev/null
api delete_like.php "$(track "$Y")" >/dev/null
check "retrait d'un autre titre : annulation possible (200)" "$(api undo_swipe.php '')" 200
check "dislike annulé : swipe effacé" "$(swiped "$W")" 0

exit $failed
