<?php
/**
 * Panel de administración y CRUD de eventos (RF-09).
 * TODOS los métodos empiezan verificando el rol en el servidor.
 */
class AdminEventoController
{
    private const IMAGEN_MAX_BYTES = 2 * 1024 * 1024;              // 2 MB
    private const IMAGEN_TIPOS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /* ===================== Panel ===================== */

    public function panel(): void
    {
        Auth::requerirAdmin();

        vista('admin/panel', [
            'titulo'   => 'Administración',
            'cifras'   => Evento::estadisticas(),
            'proximos' => Evento::proximos(5),
        ]);
    }

    /* ===================== Listado ===================== */

    public function listar(): void
    {
        Auth::requerirAdmin();

        $estado = $_GET['estado'] ?? '';
        if (!in_array($estado, ['', 'publicados', 'borradores', 'desactivados'], true)) {
            $estado = '';
        }

        vista('admin/eventos', [
            'titulo'  => 'Eventos · Administración',
            'eventos' => Evento::listarAdmin($estado),
            'estado'  => $estado,
        ]);
    }

    /* ===================== Crear y editar ===================== */

    public function formulario(): void
    {
        Auth::requerirAdmin();

        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: null;
        $actual = $id ? Evento::buscarPorId($id) : null;
        if ($id && !$actual) {
            flash('error', 'El evento no existe.');
            redirigir('admin/eventos.php');
        }

        // Valores iniciales del formulario: los del evento o vacíos
        $datos = $actual ?? [
            'titulo' => '', 'descripcion' => '', 'tipo' => '', 'categoria_id' => '',
            'facilitador' => '', 'lugar' => '', 'modalidad' => 'presencial',
            'fecha_inicio' => '', 'fecha_fin' => '', 'fecha_limite_inscripcion' => '',
            'cupo' => '', 'imagen' => null, 'publicado' => 0, 'inscritos' => 0,
        ];
        $errores = [];

        if (es_post()) {
            verificar_csrf();
            // Mismas reglas que la API (ValidadorEvento); la casilla "publicado" llega solo si se marcó
            [$datos, $errores] = ValidadorEvento::validar(['publicado' => isset($_POST['publicado'])] + $_POST, $actual);

            if (!$errores) {
                $imagen = $this->guardarImagen($_FILES['imagen'] ?? null, $errores);
                if ($imagen) {
                    $datos['imagen'] = $imagen;
                }
            }

            if (!$errores) {
                if ($actual) {
                    Evento::actualizar($actual['id'], $datos);
                    flash('exito', 'Se guardaron los cambios de «' . $datos['titulo'] . '».');
                } else {
                    Evento::crear($datos);
                    flash('exito', 'Se creó el evento «' . $datos['titulo'] . '»'
                        . ($datos['publicado'] ? ' y ya es visible en el catálogo.' : ' como borrador.'));
                }
                redirigir('admin/eventos.php');
            }
            $datos['inscritos'] = $actual['inscritos'] ?? 0;
        }

        // Categorías activas + la actual aunque esté desactivada (para no perderla al editar)
        $categorias = Categoria::activas();
        if ($actual && !in_array($actual['categoria_id'], array_column($categorias, 'id'))) {
            $categorias[] = ['id' => $actual['categoria_id'], 'nombre' => $actual['categoria_nombre'] . ' (desactivada)'];
        }

        vista('admin/evento_form', [
            'titulo'      => $actual ? 'Editar evento' : 'Nuevo evento',
            'actual'      => $actual,
            'datos'       => $datos,
            'errores'     => $errores,
            'categorias'  => $categorias,
        ]);
    }

    /* ===================== Publicar, desactivar, eliminar ===================== */

    public function accion(): void
    {
        Auth::requerirAdmin();
        if (!es_post()) {
            redirigir('admin/eventos.php');
        }
        verificar_csrf();

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $evento = $id ? Evento::buscarPorId($id) : null;
        if (!$evento) {
            flash('error', 'El evento no existe.');
            redirigir('admin/eventos.php');
        }
        $nombre = '«' . $evento['titulo'] . '»';

        switch ($_POST['accion'] ?? '') {
            case 'publicar':
                Evento::cambiarPublicado($id, true);
                flash('exito', "Publicaste $nombre: ya aparece en el catálogo.");
                break;
            case 'despublicar':
                Evento::cambiarPublicado($id, false);
                flash('exito', "$nombre volvió a borrador: ya no aparece en el catálogo.");
                break;
            case 'desactivar':
                Evento::cambiarActivo($id, false);
                flash('exito', "Desactivaste $nombre. Su historial de inscripciones se conserva.");
                break;
            case 'activar':
                Evento::cambiarActivo($id, true);
                flash('exito', "Reactivaste $nombre.");
                break;
            case 'eliminar':
                // RN-05: un evento con historial no se borra, se desactiva
                if (Evento::totalInscripciones($id) > 0) {
                    flash('error', "$nombre tiene inscripciones registradas: no se puede eliminar. Desactívalo para conservar el historial.");
                } else {
                    Evento::eliminar($id);
                    flash('exito', "Eliminaste $nombre.");
                }
                break;
            default:
                flash('error', 'Acción no válida.');
        }
        redirigir('admin/eventos.php');
    }

    /**
     * Guarda la imagen subida en public/uploads/eventos/ y devuelve su ruta relativa.
     * Devuelve null si no se subió ninguna. Agrega un error si el archivo no es válido.
     */
    private function guardarImagen(?array $archivo, array &$errores): ?string
    {
        if (!$archivo || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($archivo['error'] !== UPLOAD_ERR_OK || $archivo['size'] > self::IMAGEN_MAX_BYTES) {
            $errores['imagen'] = 'La imagen no se pudo subir o pesa más de 2 MB.';
            return null;
        }

        // El tipo se comprueba leyendo el CONTENIDO del archivo, no su nombre
        $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
        if (!isset(self::IMAGEN_TIPOS[$tipo]) || !getimagesize($archivo['tmp_name'])) {
            $errores['imagen'] = 'Solo se permiten imágenes JPG, PNG o WEBP.';
            return null;
        }

        $carpeta = BASE_PATH . '/public/uploads/eventos';
        if (!is_dir($carpeta)) {
            mkdir($carpeta, 0775, true);
        }
        // Nombre aleatorio: el usuario no controla el nombre ni la extensión del archivo guardado
        $nombre = bin2hex(random_bytes(12)) . '.' . self::IMAGEN_TIPOS[$tipo];
        if (!move_uploaded_file($archivo['tmp_name'], "$carpeta/$nombre")) {
            $errores['imagen'] = 'No se pudo guardar la imagen.';
            return null;
        }
        return "uploads/eventos/$nombre";
    }
}
