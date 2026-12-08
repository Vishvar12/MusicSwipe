#!/bin/bash
# Test de non-régression du bug docs/bugs/2026-12-08-likes-aucun-resultat.md (A2), lancé par `npm run test:http`.
# Prérequis : MAMP démarré, base locale configurée. Crée un compte de test local puis le supprime.
# Vérifie que l'état « aucun résultat » porte le repère que likes.js fait défiler au-dessus de la barre d'onglets.
# La position à l'écran (390 et 1440 px) se contrôle dans le navigateur : un script curl ne mesure pas la mise en page.
set -u
cd "$(dirname "$0")/.."
B=${MUSICSWIPE_URL:-http://localhost:8888/MusicSwipe}
P='Test-likes-a2-local'
E='likes-a2@example.test'
TMP=$(mktemp -d)
trap 'cleanup; rm -rf "$TMP"' EXIT
failed=0

q() { php -r 'require "includes/db.php"; $s = $pdo->prepare($argv[1]); $s->execute(array_slice($argv, 2)); echo implode(",", $s->fetchAll(PDO::FETCH_COLUMN));' -- "$@"; }
cleanup() { q "DELETE FROM users WHERE email = ?" "$E" >/dev/null; }
tok() { curl -s -b "$TMP/j" -c "$TMP/j" "$B/$1" | grep -o -E '(name="csrf_token" value|name="csrf-token" content)="[^"]*"' | head -1 | sed -E 's/.*="([^"]*)"/\1/'; }
post() { local p=$1; shift; curl -s -o /dev/null -b "$TMP/j" -c "$TMP/j" --data-urlencode "csrf_token=$(tok "$p")" "$@" "$B/$p"; }
check() { if [ "${2:-0}" = 1 ]; then echo "OK     $1"; else echo "ÉCHEC  $1"; failed=1; fi; }

cleanup
post register.php --data-urlencode "pseudo=Test A2" --data-urlencode "email=$E" --data-urlencode "password=$P" --data-urlencode "password_confirm=$P"
q "UPDATE users SET email_verified_at = NOW() WHERE email = ?" "$E" >/dev/null
rm -f "$TMP/j"
post login.php --data-urlencode "email=$E" --data-urlencode "password=$P"
post onboarding.php --data "genres[]=1"
T=$(curl -s -b "$TMP/j" "$B/api/get_tracks.php" | grep -o '"id":[0-9]*' | head -1 | cut -d: -f2)
if [ -z "$T" ]; then echo "ÉCHEC  préparation : aucun morceau à liker (MAMP démarré ?)"; exit 1; fi
curl -s -o /dev/null -b "$TMP/j" -H 'Content-Type: application/json' -H "X-CSRF-Token: $(tok accueil.php)" \
    --data "{\"track_id\":$T,\"action\":\"like\"}" "$B/api/swipe_action.php"

code=$(curl -s -o "$TMP/page" -w '%{http_code}' -b "$TMP/j" "$B/likes.php?q=zzzz-introuvable")
check "recherche sans résultat : 200 et message affiché" $([ "$code" = 200 ] && grep -q 'Aucun morceau ne correspond' "$TMP/page" && echo 1)
check "le message porte le repère data-likes-noresult" $(grep -q 'class="state-block likes__noresult"[^>]*data-likes-noresult' "$TMP/page" && echo 1)
curl -s -o "$TMP/list" -b "$TMP/j" "$B/likes.php"
check "liste avec résultats : pas de repère (aucun défilement)" $(grep -q 'data-likes-noresult' "$TMP/list" || echo 1)
check "likes.js fait défiler le message (scrollIntoView)" $(grep -q "\[data-likes-noresult\]').*scrollIntoView" assets/js/likes.js && echo 1)
check "le message s'arrête au-dessus de la barre d'onglets (scroll-margin-bottom)" \
    $(grep -A1 '^\.likes__noresult {' assets/css/pages.css | grep -q 'scroll-margin-bottom: calc(var(--tabbar-height)' && echo 1)

exit $failed
