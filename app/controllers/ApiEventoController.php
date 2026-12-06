<?php
/**
 * API REST de eventos (entidad principal).
 *
 *   GET    /api/eventos.php          Lista eventos (público)
 *   GET    /api/eventos.php?id=5     Un evento (público si está visible)
 *   POST   /api/eventos.php          Crea un evento (administrador)
 *   PUT    /api/eventos.php?id=5     Actualiza un evento (administrador)
 *   DELETE /api/eventos.php?id=5     Elimina o desactiva un evento (administrador)
 */
class ApiEventoController
{
    /** Enruta según el método HTTP y si la URL trae ?id= */
    public function manejar(): void
    {
        $id = Api::idDeLaUrl();

        match ([$_SERVER['REQUEST_METHOD'], $id !== null]) {
            ['GET', false]    => $this->listar(),
            ['GET', true]     => $this->obtener($id),
            ['POST', false]   => $this->crear(),
            ['PUT', true]     => $this->actualizar($id),
            ['DELETE', true]  => $this->eliminar($id),
            default           => Api::metodoNoPermitido($id === null ? ['GET', 'POST'] : ['GET', 'PUT', 'DELETE']),
        };
    }

    /* ===================== GET: colección ===================== */

    private function listar(): void
    {
        // El administrador puede pedir todos los eventos (borradores y desactivados incluidos)
        if (($_GET['todos'] ?? '') === '1' && Auth::esAdmin()) {
            $eventos = Evento::listarAdmin();
        } else {
            $eventos = Evento::catalogo(EventoController::leerFiltros());
        }

        Api::responder(200, [
            'total' => count($eventos),
            'datos' => array_map([$this, 'aJson'], $eventos),
        ]);
    }

    /* ===================== GET: un registro ===================== */

    private function obtener(int $id): void
    {
        $evento = $this->buscarOFallar($id);
        $visible = $evento['publicado'] && $evento['activo'];
        if (!$visible && !Auth::esAdmin()) {
            $this->noEncontrado($id);            // un borrador no "existe" para el público
        }
        Api::responder(200, ['datos' => $this->aJson($evento)]);
    }

    /* ===================== POST: crear ===================== */

    private function crear(): void
    {
        Api::requerirAdmin();
        $entrada = Api::leerJson();
        $entrada['publicado'] = filter_var($entrada['publicado'] ?? false, FILTER_VALIDATE_BOOLEAN);

        [$datos, $errores] = ValidadorEvento::validar($entrada, null);
        if ($errores) {
            Api::error(422, 'validacion', 'Hay datos inválidos o incompletos.', $errores);
        }

        $id = Evento::crear($datos);
        Api::responder(201, ['datos' => $this->aJson(Evento::buscarPorId($id))], [
            'Location: ' . url('api/eventos.php?id=' . $id),      // dónde quedó el recurso creado
        ]);
    }

    /* ===================== PUT: actualizar ===================== */

    private function actualizar(int $id): void
    {
        Api::requerirAdmin();
        $actual = $this->buscarOFallar($id);
        $entrada = Api::leerJson();
        $entrada['publicado'] = filter_var($entrada['publicado'] ?? false, FILTER_VALIDATE_BOOLEAN);

        [$datos, $errores] = ValidadorEvento::validar($entrada, $actual);
        if ($errores) {
            Api::error(422, 'validacion', 'Hay datos inválidos o incompletos.', $errores);
        }

        Evento::actualizar($id, $datos);
        Api::responder(200, ['datos' => $this->aJson(Evento::buscarPorId($id))]);
    }

    /* ===================== DELETE: eliminar o desactivar ===================== */

    private function eliminar(int $id): void
    {
        Api::requerirAdmin();
        $evento = $this->buscarOFallar($id);

        // RN-05: con historial de inscripciones se desactiva en vez de borrarse
        if (Evento::totalInscripciones($id) > 0) {
            Evento::cambiarActivo($id, false);
            Api::responder(200, [
                'mensaje' => 'El evento tiene inscripciones registradas: se desactivó en lugar de eliminarse (RN-05).',
                'datos'   => $this->aJson(Evento::buscarPorId($id)),
            ]);
        }

        Evento::eliminar($id);
        Api::responder(204);                     // 204 No Content: eliminado, sin cuerpo
    }

    /* ===================== Apoyo ===================== */

    private function buscarOFallar(int $id): array
    {
        return Evento::buscarPorId($id) ?? $this->noEncontrado($id);
    }

    private function noEncontrado(int $id): never
    {
        Api::error(404, 'no_encontrado', "No existe un evento con id $id.");
    }

    /**
     * Convierte una fila de v_eventos al formato público de la API:
     * tipos correctos (números, booleanos), fechas ISO 8601 y sin columnas internas.
     */
    private function aJson(array $e): array
    {
        $fecha = fn(string $valor) => (new DateTime($valor))->format(DATE_ATOM);

        return [
            'id'                       => (int) $e['id'],
            'titulo'                   => $e['titulo'],
            'descripcion'              => $e['descripcion'],
            'tipo'                     => $e['tipo'],
            'categoria'                => ['id' => (int) $e['categoria_id'], 'nombre' => $e['categoria_nombre']],
            'facilitador'              => $e['facilitador'],
            'lugar'                    => $e['lugar'],
            'modalidad'                => $e['modalidad'],
            'fecha_inicio'             => $fecha($e['fecha_inicio']),
            'fecha_fin'                => $fecha($e['fecha_fin']),
            'fecha_limite_inscripcion' => $fecha($e['fecha_limite_inscripcion']),
            'cupo'                     => (int) $e['cupo'],
            'inscritos'                => (int) $e['inscritos'],
            'cupos_disponibles'        => max(0, (int) $e['cupos_disponibles']),
            'estado_inscripcion'       => EventoController::estadoInscripcion($e)['codigo'],
            'publicado'                => (bool) $e['publicado'],
            'activo'                   => (bool) $e['activo'],
            'imagen'                   => $e['imagen'] ? url($e['imagen']) : null,
            'enlace'                   => url('evento.php?id=' . $e['id']),
        ];
    }
}
