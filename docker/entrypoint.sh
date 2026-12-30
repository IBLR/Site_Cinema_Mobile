#!/bin/sh
set -e

php bin/console app:demo:refresh --no-interaction

exec "$@"
