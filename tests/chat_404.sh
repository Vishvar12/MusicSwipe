#!/bin/bash
# Test de non-régression du bug docs/bugs/2026-12-08-chat-404.md (T34), lancé par `npm run test:http`.
# Prérequis : MAMP démarré, base locale configurée. Crée 3 comptes de test locaux puis les supprime.
# Vérifie qu'un tiers, un compte bloqué ou un identifiant inconnu reçoivent la même réponse 404 sur chat.php.
set -u
cd "$(dirname "$0")/.."
B=${MUSICSWIPE_URL:-http://localhost:8888/MusicSwipe}
P='Test-chat-404-local'
TMP=$(mktemp -d)
trap 'cleanup; rm -rf "$TMP"' EXIT
failed=0

q() { php -r 'require "includes/db.php"; $s = $pdo->prepare($argv[1]); $s->execute(array_slice($argv, 2)); echo implode(",", $s->fetchAll(PDO::FETCH_COLUMN));' -- "$@"; }
cleanup() { for u in a b c; do q "DELETE FROM users WHERE email = ?" "chat404-$u@example.test" >/dev/null; done; }
tok() { curl -s -b "$TMP/$1" -c "$TMP/$1" "$B/$2" | grep -o -E 'name="csrf_token" value="[^"]*"' | head -1 | sed -E 's/.*="([^"]*)"/\1/'; }
post() { local j=$1 p=$2; shift 2; curl -s -o /dev/null -b "$TMP/$j" -c "$TMP/$j" --data-urlencode "csrf_token=$(tok "$j" "$p")" "$@" "$B/$p"; }
expect() { # libellé, compte, id, code attendu
    local code
    code=$(curl -s -o "$TMP/page" -w '%{http_code}' -b "$TMP/$2" "$B/chat.php?id=$3")
    if [ "$code" = "$4" ]; then echo "OK     $1 ($code)"; else echo "ÉCHEC  $1 : attendu $4, obtenu $code"; failed=1; fi
}

cleanup
for u in a b c; do
    post $u register.php --data-urlencode "pseudo=Test $u" --data-urlencode "email=chat404-$u@example.test" --data-urlencode "password=$P" --data-urlencode "password_confirm=$P"
done
q "UPDATE users SET email_verified_at = NOW() WHERE email LIKE 'chat404-_@example.test'" >/dev/null
for u in a b c; do
    rm -f "$TMP/$u"
    post $u login.php --data-urlencode "email=chat404-$u@example.test" --data-urlencode "password=$P"
done
A=$(q "SELECT id FROM users WHERE email = 'chat404-a@example.test'")
curl -s -o /dev/null -b "$TMP/a" "$B/amis.php" # génère le code ami de A
post b amis.php --data "action=request" --data-urlencode "code=$(q "SELECT friend_code FROM users WHERE id = ?" "$A")"
FS=$(q "SELECT id FROM friendships WHERE requested_by = (SELECT id FROM users WHERE email = 'chat404-b@example.test')")
post a amis.php --data "action=accept&friendship_id=$FS"

if [ -z "$FS" ]; then echo "ÉCHEC  préparation : amitié A-B non créée (MAMP démarré ?)"; exit 1; fi
expect "A ouvre sa discussion avec B" a "$FS" 200
expect "C (tiers) ouvre la discussion A-B" c "$FS" 404
expect "C ouvre une discussion inexistante" c 999999999 404
expect "C ouvre chat.php?id=abc" c abc 404
post a amis.php --data "action=block&friendship_id=$FS"
expect "B ouvre la discussion après blocage" b "$FS" 404

exit $failed
