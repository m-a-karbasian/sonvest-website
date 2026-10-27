#!/bin/sh
# Same as run-website.sh (kept for existing habits). Options: --no-browser
exec sh "$(cd "$(dirname "$0")" && pwd)/run-website.sh" "$@"
