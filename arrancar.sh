#!/usr/bin/env bash
#
# Fuerzalia - arranque en local (macOS o Linux).
#
#   ./arrancar.sh
#
# Crea la base de datos, importa el esquema y los datos iniciales,
# genera config/config.php si no existe y levanta el servidor.
# Se puede ejecutar las veces que haga falta: no borra nada que ya exista.
#
# Variables que puedes cambiar sin tocar el script:
#   DB_NAME  DB_USER  DB_PASS  DB_HOST  PUERTO
#
set -euo pipefail

export DB_NAME="${DB_NAME:-fuerzalia}"
export DB_USER="${DB_USER:-root}"
export DB_PASS="${DB_PASS:-}"
export DB_HOST="${DB_HOST:-127.0.0.1}"
export PUERTO="${PUERTO:-8000}"

RAIZ="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$RAIZ"

verde()  { printf '\033[0;32m%s\033[0m\n' "$1"; }
rojo()   { printf '\033[0;31m%s\033[0m\n' "$1"; }
gris()   { printf '\033[0;90m%s\033[0m\n' "$1"; }
titulo() { printf '\n\033[1m%s\033[0m\n' "$1"; }

# ---------------------------------------------------------------------
titulo "1. Comprobando lo que hace falta"

if ! command -v php >/dev/null 2>&1; then
    rojo "✗ No hay PHP instalado."
    echo
    echo "  macOS ya no lo trae de serie. Con Homebrew:"
    echo "      brew install php"
    echo
    echo "  Si no tienes Homebrew, mira https://brew.sh"
    echo "  O usa Docker: docker compose up   (ver el README)"
    exit 1
fi

PHP_VER="$(php -r 'echo PHP_VERSION;')"
PHP_MAJOR="$(php -r 'echo PHP_MAJOR_VERSION;')"

if [ "$PHP_MAJOR" -lt 8 ]; then
    rojo "✗ Tienes PHP $PHP_VER y hace falta PHP 8 o superior."
    exit 1
fi
verde "✓ PHP $PHP_VER"

# La lista se pide una sola vez: con 'pipefail' activo, 'php -m | grep -q'
# mata a php con SIGPIPE en cuanto grep encuentra la línea y el pipeline
# se daría por fallido aunque la extensión sí esté.
MODULOS="$(php -m)"

tiene_extension() { grep -qi "^$1$" <<<"$MODULOS"; }

for ext in pdo_mysql mbstring json; do
    if ! tiene_extension "$ext"; then
        rojo "✗ Falta la extensión de PHP: $ext"
        echo "  En macOS con Homebrew suele venir incluida; prueba 'brew reinstall php'."
        exit 1
    fi
done
verde "✓ Extensiones pdo_mysql, mbstring y json"

if tiene_extension curl; then
    verde "✓ cURL (Open Food Facts y la IA funcionarán)"
else
    gris  "○ Sin cURL: la app funciona, pero sin Open Food Facts ni IA"
fi

if ! command -v mysql >/dev/null 2>&1; then
    rojo "✗ No hay cliente de MySQL."
    echo
    echo "  Con Homebrew:"
    echo "      brew install mysql && brew services start mysql"
    echo
    echo "  O usa Docker: docker compose up   (ver el README)"
    exit 1
fi
verde "✓ Cliente de MySQL"

# Comando de conexión, con o sin contraseña.
if [ -n "$DB_PASS" ]; then
    MYSQL=(mysql -h "$DB_HOST" -u "$DB_USER" "-p${DB_PASS}")
else
    MYSQL=(mysql -h "$DB_HOST" -u "$DB_USER")
fi

if ! "${MYSQL[@]}" -e 'SELECT 1' >/dev/null 2>&1; then
    rojo "✗ No se puede conectar a MySQL en $DB_HOST como '$DB_USER'."
    echo
    echo "  ¿Está el servidor arrancado?   brew services start mysql"
    echo "  ¿Usuario o contraseña distintos?"
    echo "      DB_USER=tuusuario DB_PASS=tupass ./arrancar.sh"
    exit 1
fi
verde "✓ Conexión con MySQL"

# ---------------------------------------------------------------------
titulo "2. Base de datos"

"${MYSQL[@]}" -e "CREATE DATABASE IF NOT EXISTS \`$DB_NAME\`
                  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
verde "✓ Base de datos '$DB_NAME' lista"

TABLAS="$("${MYSQL[@]}" -N -B -e "SELECT COUNT(*) FROM information_schema.tables
                                  WHERE table_schema = '$DB_NAME';")"

if [ "$TABLAS" -eq 0 ]; then
    "${MYSQL[@]}" "$DB_NAME" < database/schema.sql
    verde "✓ Esquema importado"
    "${MYSQL[@]}" "$DB_NAME" < database/seeds.sql
    verde "✓ Ejercicios y alimentos iniciales importados"
else
    gris "○ Ya había $TABLAS tablas: no se toca nada"
    echo "     Para empezar de cero:"
    echo "       mysql -u $DB_USER -e 'DROP DATABASE $DB_NAME' && ./arrancar.sh"
fi

EJER="$("${MYSQL[@]}" -N -B -e "SELECT COUNT(*) FROM \`$DB_NAME\`.exercises;" 2>/dev/null || echo 0)"
ALIM="$("${MYSQL[@]}" -N -B -e "SELECT COUNT(*) FROM \`$DB_NAME\`.foods;" 2>/dev/null || echo 0)"
gris "  $EJER ejercicios · $ALIM alimentos"

# ---------------------------------------------------------------------
titulo "3. Configuración"

if [ -f config/config.php ]; then
    gris "○ config/config.php ya existe: no se sobrescribe"
else
    php -r '
        $c = require "config/config.example.php";
        $c["app"]["url"]         = "http://localhost:" . getenv("PUERTO");
        $c["app"]["env"]         = "development";
        $c["db"]["host"]         = getenv("DB_HOST");
        $c["db"]["name"]         = getenv("DB_NAME");
        $c["db"]["user"]         = getenv("DB_USER");
        $c["db"]["pass"]         = getenv("DB_PASS");
        $c["session"]["secure"]  = false;
        $c["mail"]["driver"]     = "log";
        // Con la que se cifran las claves de API que cada usuario guarda en su perfil.
        $c["security"]["encryption_key"] = bin2hex(random_bytes(32));
        file_put_contents("config/config.php", "<?php\n\nreturn " . var_export($c, true) . ";\n");
    '
    verde "✓ config/config.php creado (entorno de desarrollo)"
    gris "  Los correos se escriben en /logs en vez de enviarse."
    gris "  Para probar la IA, entra en Perfil > Asistente de IA y pega tu clave."
fi

mkdir -p logs
chmod 755 logs 2>/dev/null || true

# ---------------------------------------------------------------------
titulo "4. Revisión final"
php database/diagnostico.php || true

# ---------------------------------------------------------------------
titulo "5. Arrancando"
echo
verde "  Fuerzalia está en:  http://localhost:$PUERTO"
echo
gris  "  Crea tu cuenta en 'Crear una cuenta' y completa el perfil."
gris  "  Para parar el servidor: Ctrl+C"
echo

php -S "localhost:$PUERTO" -t public
