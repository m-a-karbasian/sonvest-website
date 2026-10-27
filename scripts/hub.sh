#!/bin/sh
# Runs scripts/hub.php (website tool) with PHP from PHP_BIN (environment or .env) or php on PATH.
DIR="$(cd "$(dirname "$0")" && pwd)"
SH_PHP_CONFIG=.env exec sh "$DIR/php.sh" "$DIR/hub.php" "$@"
