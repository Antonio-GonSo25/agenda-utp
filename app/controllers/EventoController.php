<?php
/**
 * Catálogo de eventos (RF-01) y detalle de un evento (RF-02).
 */
class EventoController
{
    /* ===================== RF-01 Catálogo ===================== */

    public function catalogo(): void
    {
        $filtros = self::leerFiltros();

        vista('eventos/catalogo', [
            'titulo'     => 'Eventos',
            'filtros'    => $filtros,
            'eventos'    => Evento::catalogo($filtros),
            'categorias' => Categoria::activas(),
            'tipos'      => Evento::TIPOS,
        ]);
    }

    /* ===================== RF-02 Detalle ===================== */

    public function detalle(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $evento = $id ? Evento::buscarPorId($id) : null;

        // Un borrador o un evento desactivado solo lo puede ver el administrador
        $visible = $evento && $evento['publicado'] && $evento['activo'];
        if (!$evento || (!$visible && !Auth::esAdmin())) {
            http_response_code(404);
            vista('errores/mensaje', [
                'titulo'  => 'Evento no encontrado',
                'mensaje' => 'El evento que buscas no existe o ya no está disponible.',
            ]);
            return;
        }

        // ¿El usuario con sesión ya tiene una inscripción en este evento?
        $miInscripcion = Auth::usuario() ? Inscripcion::buscar(Auth::id(), $evento['id']) : null;

        vista('eventos/detalle', [
            'titulo'        => $evento['titulo'],
            'evento'        => $evento,
            'estado'        => self::estadoInscripcion($evento),
            'visible'       => $visible,
            'miInscripcion' => $miInscripcion,
        ]);
    }

    /* ===================== Reglas de negocio ===================== */

    /**
     * ¿Se puede inscribir alguien en este evento ahora mismo?
     * Devuelve un código y el mensaje que verá el usuario.
     * El orden importa: se informa primero la razón más importante.
     */
    public static function estadoInscripcion(array $evento): array
    {
        $ahora = time();

        if (!$evento['publicado'] || !$evento['activo']) {
            return ['codigo' => 'no_disponible', 'mensaje' => 'Este evento no está disponible.'];
        }
        if (strtotime($evento['fecha_fin']) < $ahora) {
            return ['codigo' => 'finalizado', 'mensaje' => 'Este evento ya terminó.'];
        }
        if (strtotime($evento['fecha_limite_inscripcion']) < $ahora) {          // RN-03
            return ['codigo' => 'cerrado', 'mensaje' => 'El periodo de inscripción terminó.'];
        }
        if ($evento['cupos_disponibles'] <= 0) {                                 // RN-01
            return ['codigo' => 'lleno', 'mensaje' => 'Evento lleno: no quedan cupos.'];
        }
        return ['codigo' => 'abierto', 'mensaje' => 'Inscripción abierta.'];
    }

    /* ===================== Validación de filtros ===================== */

    /** Lee los filtros de la URL (?q=...&categoria=...) y descarta los inválidos. También la usa la API. */
    public static function leerFiltros(): array
    {
        // Si alguien manipula la URL y envía un arreglo (?q[]=x), se ignora
        $texto = fn(string $clave) => is_string($_GET[$clave] ?? null) ? trim($_GET[$clave]) : '';

        $q         = $texto('q');
        $tipo      = $texto('tipo');
        $desde     = $texto('desde');
        $categoria = filter_input(INPUT_GET, 'categoria', FILTER_VALIDATE_INT);
        $fecha     = DateTime::createFromFormat('Y-m-d', $desde);

        return [
            'q'         => mb_substr($q, 0, 100),
            'categoria' => $categoria ?: null,
            'tipo'      => array_key_exists($tipo, Evento::TIPOS) ? $tipo : '',
            'desde'     => ($fecha && $fecha->format('Y-m-d') === $desde) ? $desde : '',
        ];
    }
}
