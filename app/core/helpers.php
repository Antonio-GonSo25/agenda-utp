<?php
/**
 * Funciones pequeñas que usan todas las páginas.
 */

/** Escapa un valor para imprimirlo en HTML sin riesgo de XSS. */
function e(mixed $valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Construye la URL de una página dentro de public/. Ej.: url('login.php') */
function url(string $ruta = ''): string
{
    return rtrim(config('app')['url'], '/') . '/' . ltrim($ruta, '/');
}

/** Envía al navegador a otra página y detiene el script. */
function redirigir(string $ruta): never
{
    header('Location: ' . url($ruta));
    exit;
}

/** ¿La petición actual es un envío de formulario? */
function es_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/**
 * Muestra una vista dentro de un diseño (cabecera + pie).
 * Las claves de $_variables se convierten en variables dentro de la vista.
 *
 * Diseños: 'principal' (barra de navegación) o 'acceso' (login y registro,
 * tarjeta centrada sobre fondo de color).
 */
function vista(string $_vista, array $_variables = [], string $_diseno = 'principal'): void
{
    // Los parámetros llevan "_" para no chocar con variables de la vista
    // (por ejemplo, una vista que use $datos o $nombre).
    extract($_variables, EXTR_SKIP);
    require BASE_PATH . "/app/views/layout/{$_diseno}_inicio.php";
    require BASE_PATH . "/app/views/$_vista.php";
    require BASE_PATH . "/app/views/layout/{$_diseno}_fin.php";
}

/**
 * Devuelve 'activo' si la página actual es $pagina (para resaltar el menú).
 * Si $pagina termina en "/", basta con que la página actual esté en esa carpeta.
 */
function activo(string $pagina): string
{
    $actual = str_replace(config('app')['url'] . '/', '', $_SERVER['SCRIPT_NAME']);
    $coincide = str_ends_with($pagina, '/') ? str_starts_with($actual, $pagina) : $actual === $pagina;
    return $coincide ? 'activo' : '';
}

/** Logo de la aplicación (escudo de la UTP), usado en la barra, el login y el favicon. */
function logo_url(): string
{
    return url('img/escudo-utp.png');
}

/**
 * Iniciales para el avatar, al estilo de los nombres panameños:
 * "Ana Pérez" -> "AP"; "Antonio Miguel González Soriano" -> "AG"
 * (con 4 palabras o más se toma el primer apellido, no el segundo).
 */
function iniciales(string $nombre): string
{
    $partes = preg_split('/\s+/', trim($nombre));
    $total  = count($partes);
    $nombreInicial   = mb_substr($partes[0] ?? '', 0, 1);
    $apellidoInicial = match (true) {
        $total >= 4 => mb_substr($partes[$total - 2], 0, 1),
        $total >= 2 => mb_substr($partes[$total - 1], 0, 1),
        default     => '',
    };
    return mb_strtoupper($nombreInicial . $apellidoInicial);
}

/* ---------- Fechas en español (sin depender de extensiones) ---------- */

const DIAS_ES  = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
const MESES_ES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio',
                  'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

/** "2026-12-12 14:00:00" -> "sábado 12 de diciembre de 2026" */
function fecha_larga(string $fecha): string
{
    $t = strtotime($fecha);
    return DIAS_ES[date('w', $t)] . ' ' . date('j', $t) . ' de ' . MESES_ES[date('n', $t) - 1] . ' de ' . date('Y', $t);
}

/** "2026-12-12 14:00:00" -> "12 dic" */
function fecha_corta(string $fecha): string
{
    $t = strtotime($fecha);
    return date('j', $t) . ' ' . mb_substr(MESES_ES[date('n', $t) - 1], 0, 3);
}

/** "2026-12-12 14:00:00" -> "2:00 p. m." */
function hora(string $fecha): string
{
    $t = strtotime($fecha);
    return date('g:i', $t) . (date('A', $t) === 'AM' ? ' a. m.' : ' p. m.');
}

/* ---------- Mensajes flash: se muestran una sola vez ---------- */

function flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function obtener_flash(): array
{
    $mensajes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $mensajes;
}

/* ---------- Protección CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Campo oculto que va dentro de cada <form method="post">. */
function campo_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Detiene la petición si el formulario no trae el token correcto. */
function verificar_csrf(): void
{
    $enviado = $_POST['csrf'] ?? '';
    if (!is_string($enviado) || !hash_equals(csrf_token(), $enviado)) {
        http_response_code(403);
        vista('errores/mensaje', [
            'titulo'  => 'Formulario no válido',
            'mensaje' => 'La página expiró o el formulario no es válido. Vuelve atrás, recarga la página e inténtalo de nuevo.',
        ]);
        exit;
    }
}
