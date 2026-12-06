<?php
/**
 * Punto de arranque: TODAS las páginas lo incluyen en su primera línea.
 * Prepara la configuración, los errores, la zona horaria, la sesión y las clases.
 */

define('BASE_PATH', dirname(__DIR__));

/** Devuelve una sección de config/config.php, por ejemplo config('db'). */
function config(string $seccion): array
{
    static $config = null;

    if ($config === null) {
        $archivo = BASE_PATH . '/config/config.php';
        if (!file_exists($archivo)) {
            http_response_code(500);
            exit('Falta config/config.php. Copia config/config.example.php como config.php y ajusta tus datos.');
        }
        $config = require $archivo;
    }

    return $config[$seccion] ?? [];
}

// Errores: se muestran solo en modo debug; siempre se registran en el log
error_reporting(E_ALL);
ini_set('display_errors', config('app')['debug'] ? '1' : '0');

date_default_timezone_set(config('app')['timezone']);

// Cualquier excepción que nadie atrape termina aquí
set_exception_handler(function (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    if (config('app')['debug']) {
        echo '<h1>Error</h1><pre>' . htmlspecialchars($e->getMessage()) . '</pre>';
    } else {
        echo 'Ocurrió un error inesperado. Intenta de nuevo más tarde.';
    }
});

// Carga automática de clases: Usuario -> app/models/Usuario.php, etc.
spl_autoload_register(function (string $clase) {
    foreach (['core', 'models', 'controllers'] as $carpeta) {
        $archivo = BASE_PATH . "/app/$carpeta/$clase.php";
        if (file_exists($archivo)) {
            require $archivo;
            return;
        }
    }
});

require BASE_PATH . '/app/core/helpers.php';

// Sesión con cookie protegida
session_name('agenda_utp_sesion');
session_set_cookie_params([
    'httponly' => true,    // JavaScript no puede leer la cookie
    'samesite' => 'Lax',   // no se envía en formularios de otros sitios
]);
session_start();
