#!/bin/sh
# One-time setup: downloads WordPress + WooCommerce into .site/, creates the database and loads the site data.
# Options: --fresh  build demo data instead of loading data/snapshot
exec sh "$(dirname "$0")/scripts/hub.sh" setup "$@"
