#!/bin/bash
# Test de sécurité US-07 (note d'un autre compte), lancé par `npm run test:http`.
# Prérequis : serveur local démarré, base locale configurée. Crée 2 comptes de test locaux puis les supprime.
# A et B likent le même morceau ; la note écrite par B ne doit modifier que la ligne de B (US-07, sécurité).
# Le morceau choisi n'est dans la playlist d'aucun autre compte : même sur un code cassé, aucune vraie donnée n'est touchée.
set -u
cd "$(dirname "$0")/.."
B=${MUSICSWIPE_URL:-http://localhost:8888/MusicSwipe}
P='Test-note-owner-local'
TMP=$(mktemp -d)
trap 'cleanup; rm -rf "$TMP"' EXIT
failed=0

q() { php -r 'require "includes/db.php"; $s = $pdo->prepare($argv[1]); $s->execute(array_slice($argv, 2)); echo implode(",", $s->fetchAll(PDO::FETCH_COLUMN));' -- "$@"; }
cleanup() { for u in a b; do q "DELETE FROM users WHERE email = ?" "noteowner-$u@example.test" >/dev/null; done; }
tok() { curl -s -b "$TMP/$1" -c "$TMP/$1" "$B/$2" | grep -o -E '(name="csrf_token" value|name="csrf-token" content)="[^"]*"' | head -1 | sed -E 's/.*="([^"]*)"/\1/'; }
post() { local j=$1 p=$2; shift 2; curl -s -o /dev/null -b "$TMP/$j" -c "$TMP/$j" --data-urlencode "csrf_token=$(tok "$j" "$p")" "$@" "$B/$p"; }
api() { # compte, endpoint, corps JSON → code HTTP
    curl -s -o "$TMP/resp" -w '%{http_code}' -b "$TMP/$1" -H 'Content-Type: application/json' \
        -H "X-CSRF-Token: $(tok "$1" accueil.php)" --data "$3" "$B/api/$2"
}
note() { q "SELECT COALESCE(pt.personal_note, '(vide)') FROM playlist_tracks pt JOIN playlists p ON p.id = pt.playlist_id
            JOIN users u ON u.id = p.user_id WHERE u.email = ? AND pt.track_id = ?" "noteowner-$1@example.test" "$T"; }
check() { if [ "$2" = "$3" ]; then echo "OK     $1"; else echo "ÉCHEC  $1 : attendu « $3 », obtenu « $2 »"; failed=1; fi; }
# Corps JSON construit par printf : sous le bash 3.2 de macOS, des accolades littérales dans "$( … )" subissent l'expansion d'accolades.
j() { printf '{"track_id":%s,"%s":"%s"}' "$1" "$2" "$3"; }

cleanup
T=$(q "SELECT id FROM tracks WHERE id NOT IN (SELECT track_id FROM playlist_tracks) ORDER BY id LIMIT 1")
T2=$(q "SELECT id FROM tracks WHERE id NOT IN (SELECT track_id FROM playlist_tracks) ORDER BY id LIMIT 1 OFFSET 1")
if [ -z "$T" ] || [ -z "$T2" ]; then echo "ÉCHEC  préparation : aucun morceau libre en base"; exit 1; fi
for u in a b; do
    post $u register.php --data-urlencode "pseudo=Test note $u" --data-urlencode "email=noteowner-$u@example.test" --data-urlencode "password=$P" --data-urlencode "password_confirm=$P"
done
q "UPDATE users SET email_verified_at = NOW() WHERE email LIKE 'noteowner-_@example.test'" >/dev/null
for u in a b; do
    rm -f "$TMP/$u"
    post $u login.php --data-urlencode "email=noteowner-$u@example.test" --data-urlencode "password=$P"
    post $u onboarding.php --data "genres[]=1"
done

# 1. A like le morceau T et écrit sa note ; A like aussi T2 (que B n'a pas)
api a swipe_action.php "$(j $T action 'like')" >/dev/null
api a swipe_action.php "$(j $T2 action 'like')" >/dev/null
api a update_note.php "$(j $T note 'note de A')" >/dev/null
api a update_note.php "$(j $T2 note 'note de A 2')" >/dev/null
if [ "$(note a)" != "note de A" ]; then echo "ÉCHEC  préparation : note de A non enregistrée (serveur démarré ?)"; exit 1; fi
# 2. B like le même morceau ; 3. B écrit sa note
api b swipe_action.php "$(j $T action 'like')" >/dev/null
check "B enregistre sa note (200)" "$(api b update_note.php "$(j $T note 'note de B')")" 200
check "la note de B est enregistrée chez B" "$(note b)" "note de B"
check "la note de A est intacte en base" "$(note a)" "note de A"
curl -s -o "$TMP/page" -b "$TMP/a" "$B/likes.php"
check "likes.php de A n'affiche pas la note de B" "$(grep -c 'data-note="note de B"' "$TMP/page")" 0
# B efface sa note : la note de A ne doit pas être effacée
api b update_note.php "$(j $T note '')" >/dev/null
check "B efface sa note : note de A intacte" "$(note a)" "note de A"
# B vise un morceau que seul A possède : refusé, rien de modifié
check "B modifie la note d'un morceau de A seul (404)" "$(api b update_note.php "$(j $T2 note 'pirate')")" 404
check "note de A sur T2 intacte" "$(q "SELECT personal_note FROM playlist_tracks WHERE track_id = ?" "$T2")" "note de A 2"

exit $failed
