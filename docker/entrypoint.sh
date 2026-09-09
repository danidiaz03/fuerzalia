#!/bin/bash
# Fuerzalia - arranque del contenedor web.
set -e

cd /var/www/html

# La configuración real no está en el repositorio. Si no existe, se crea
# apuntando a la de Docker, que a su vez parte de config.example.php.
if [ ! -f config/config.php ]; then
    echo "<?php return require __DIR__ . '/config.docker.php';" > config/config.php
    echo "[fuerzalia] config/config.php creado (apunta a config.docker.php)"
fi

mkdir -p logs
chmod 777 logs 2>/dev/null || true

echo "[fuerzalia] listo en http://localhost:8080"

exec "$@"
