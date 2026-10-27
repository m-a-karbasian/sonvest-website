#!/bin/sh
# Starts the SONVEST website at SITE_URL from .env (default http://localhost:8080/). Needs PHP 8 and a running
# MariaDB/MySQL; run setup.sh once first. Options: --no-browser. Stop with Ctrl+C.
exec sh "$(cd "$(dirname "$0")" && pwd)/scripts/hub.sh" run "$@"
