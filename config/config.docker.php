<?php
/**
 * Fuerzalia - Configuración para «docker compose up».
 *
 * Parte de config.example.php y solo cambia lo que el contenedor necesita.
 * Los valores vienen de las variables de entorno de docker-compose.yml.
 * Solo para desarrollo: en Hostinger se usa config.php a mano.
 */

$config = require __DIR__ . '/config.example.php';

$config['app']['url'] = getenv('FUERZALIA_URL') ?: 'http://localhost:8080';
$config['app']['env'] = 'development';

$config['db']['host'] = getenv('FUERZALIA_DB_HOST') ?: 'db';
$config['db']['name'] = getenv('FUERZALIA_DB_NAME') ?: 'fuerzalia';
$config['db']['user'] = getenv('FUERZALIA_DB_USER') ?: 'fuerzalia';
$config['db']['pass'] = getenv('FUERZALIA_DB_PASS') ?: 'fuerzalia';

// Sin HTTPS en local.
$config['session']['secure'] = false;

// Los correos se escriben en /logs en vez de enviarse.
$config['mail']['driver'] = 'log';

// Estable entre reinicios para que las claves de API guardadas sigan
// descifrándose. Cámbiala con FUERZALIA_ENCRYPTION_KEY si quieres.
$config['security']['encryption_key'] = getenv('FUERZALIA_ENCRYPTION_KEY')
    ?: 'clave-de-desarrollo-en-docker-no-usar-en-produccion';

return $config;
