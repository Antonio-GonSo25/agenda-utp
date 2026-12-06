<?php
/**
 * Archivo de configuración de EJEMPLO.
 *
 * 1. Copia este archivo y renómbralo como config.php (en esta misma carpeta).
 * 2. Cambia los valores por los de tu instalación.
 *
 * config.php NO se comparte ni se sube al repositorio, porque contiene
 * la contraseña real de la base de datos.
 */
return [
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'agenda_utp',
        'user'    => 'agenda_app',
        'pass'    => 'cambia_esta_clave',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name'     => 'Agenda UTP',
        // Ruta de la carpeta public/ vista desde el navegador
        'url'      => '/agenda-utp/public',
        'timezone' => 'America/Panama',
        'debug'    => true,   // false en producción: oculta los detalles de los errores
    ],
];
