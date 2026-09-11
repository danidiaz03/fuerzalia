#!/bin/sh
# Fuerzalia - Lanza toda la suite de tests (unitarios + integración + HTTP).
#
# Uso:
#   ./tests.sh              todo
#   ./tests.sh Unit          solo tests/Unit
#   ./tests.sh Integration   solo tests/Integration
#   ./tests.sh Strength      cualquier archivo o clase que contenga "Strength"
#
# Variables de entorno:
#   FUERZALIA_TEST_DB   nombre de la base de datos de test (por defecto "fuerzalia_test")

set -e

cd "$(dirname "$0")"

php tests/run.php "$@"
