<?php
/**
 * Gestión de categorías (RF-10).
 */
class AdminCategoriaController
{
    public function index(): void
    {
        Auth::requerirAdmin();

        // ?editar=ID carga la categoría en el formulario
        $editarId = filter_input(INPUT_GET, 'editar', FILTER_VALIDATE_INT) ?: null;
        $editando = $editarId ? Categoria::buscarPorId($editarId) : null;

        $datos = ['nombre' => $editando['nombre'] ?? '', 'descripcion' => $editando['descripcion'] ?? ''];
        $errores = [];

        if (es_post()) {
            verificar_csrf();
            $accion = $_POST['accion'] ?? 'guardar';
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: null;

            if ($accion === 'guardar') {
                $datos = [
                    'nombre'      => trim((string) ($_POST['nombre'] ?? '')),
                    'descripcion' => trim((string) ($_POST['descripcion'] ?? '')),
                ];
                if ($datos['nombre'] === '' || mb_strlen($datos['nombre']) > 80) {
                    $errores['nombre'] = 'El nombre es obligatorio (máximo 80 caracteres).';
                } elseif (Categoria::existeNombre($datos['nombre'], $id)) {
                    $errores['nombre'] = 'Ya existe una categoría con ese nombre.';
                }
                if (mb_strlen($datos['descripcion']) > 255) {
                    $errores['descripcion'] = 'Máximo 255 caracteres.';
                }

                if (!$errores) {
                    $descripcion = $datos['descripcion'] !== '' ? $datos['descripcion'] : null;
                    if ($id) {
                        Categoria::actualizar($id, $datos['nombre'], $descripcion);
                        flash('exito', 'Categoría actualizada.');
                    } else {
                        Categoria::crear($datos['nombre'], $descripcion);
                        flash('exito', 'Categoría «' . $datos['nombre'] . '» creada.');
                    }
                    redirigir('admin/categorias.php');
                }
                $editando = $id ? Categoria::buscarPorId($id) : null;
            } else {
                $categoria = $id ? Categoria::buscarPorId($id) : null;
                if ($categoria) {
                    $this->cambiarEstado($categoria, $accion);
                }
                redirigir('admin/categorias.php');
            }
        }

        vista('admin/categorias', [
            'titulo'     => 'Categorías · Administración',
            'categorias' => Categoria::todasConConteo(),
            'editando'   => $editando,
            'datos'      => $datos,
            'errores'    => $errores,
        ]);
    }

    private function cambiarEstado(array $categoria, string $accion): void
    {
        $nombre = '«' . $categoria['nombre'] . '»';
        if ($accion === 'desactivar') {
            Categoria::cambiarActivo($categoria['id'], false);
            flash('exito', "Desactivaste $nombre: ya no se ofrece para eventos nuevos.");
        } elseif ($accion === 'activar') {
            Categoria::cambiarActivo($categoria['id'], true);
            flash('exito', "Reactivaste $nombre.");
        } elseif ($accion === 'eliminar') {
            try {
                Categoria::eliminar($categoria['id']);
                flash('exito', "Eliminaste $nombre.");
            } catch (PDOException $e) {
                // La clave foránea (ON DELETE RESTRICT) impide borrar una categoría con eventos
                flash('error', "$nombre tiene eventos asociados: no se puede eliminar. Desactívala en su lugar.");
            }
        }
    }
}
