#!/bin/bash
# Nightly backup of pin.sg: the YOURLS database, the user folder (settings and form), index.php and .htaccess.
# Prints nothing when it works, so cron only sends an email when something fails.
set -euo pipefail
umask 077
SITE=${SITE:?Set SITE to the folder YOURLS is installed in}
DEST=${DEST:?Set DEST to a private folder outside the website}
PHP=${PHP:-php}
KEEP=${KEEP:-14}

mkdir -p "$DEST"
chmod 700 "$DEST"
work=$(mktemp -d "$DEST/.work.XXXXXX")
trap 'rm -rf "$work"' EXIT
trap 'echo "pin.sg backup FAILED at line $LINENO" >&2' ERR

# Take the login from config.php. It goes in a private file, never on a command line.
"$PHP" -r '
    include $argv[1];
    [ $host, $port ] = array_pad( explode( ":", YOURLS_DB_HOST, 2 ), 2, "3306" );
    $q = function ( $v ) { return "\"" . addcslashes( $v, "\\\"" ) . "\""; };
    file_put_contents( $argv[2] . "/my.cnf", "[client]\nhost=" . $q( $host ) . "\nport=" . (int) $port
        . "\nuser=" . $q( YOURLS_DB_USER ) . "\npassword=" . $q( YOURLS_DB_PASS ) . "\n" );
    file_put_contents( $argv[2] . "/dbname", YOURLS_DB_NAME );
' "$SITE/user/config.php" "$work"

mkdir "$work/pinsg"
mysqldump --defaults-extra-file="$work/my.cnf" --single-transaction --no-tablespaces \
    --default-character-set=utf8mb4 "$(cat "$work/dbname")" > "$work/pinsg/database.sql"
tail -n 1 "$work/pinsg/database.sql" | grep -q 'Dump completed'
cp -a "$SITE/user" "$SITE/index.php" "$SITE/.htaccess" "$work/pinsg/"

tar -C "$work" -czf "$work/backup.tar.gz" pinsg
tar -tzf "$work/backup.tar.gz" > /dev/null
mv "$work/backup.tar.gz" "$DEST/pinsg-$(date -u +%Y%m%d-%H%M%S).tar.gz"

# Only reached after a good backup: drop all but the newest ones.
ls -1 "$DEST"/pinsg-*.tar.gz | sort -r | tail -n +$((KEEP + 1)) | while read -r old; do rm -f -- "$old"; done
date -u +%Y-%m-%dT%H:%M:%SZ > "$DEST/last-success.txt"
