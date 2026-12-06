<?php
/**
 * Lista de inscritos de un evento y registro de asistencia (RF-11).
 */
class AdminInscritosController
{
    public function index(): void
    {
        Auth::requerirAdmin();

        $eventoId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $evento = $eventoId ? Evento::buscarPorId($eventoId) : null;
        if (!$evento) {
            flash('error', 'El evento no existe.');
            redirigir('admin/eventos.php');
        }

        // La asistencia solo se registra cuando el evento ya comenzó
        $puedeMarcar = strtotime($evento['fecha_inicio']) <= time();

        if (es_post()) {
            verificar_csrf();
            if (!$puedeMarcar) {
                flash('error', 'La asistencia se registra a partir del inicio del evento.');
            } else {
                // Solo se aceptan enteros; cualquier otro valor se descarta
                $ids = array_values(array_filter(
                    array_map(fn($v) => filter_var($v, FILTER_VALIDATE_INT), (array) ($_POST['asistio'] ?? [])),
                    fn($v) => $v !== false
                ));
                $marcadas = Inscripcion::guardarAsistencia($eventoId, $ids);
                flash('exito', "Asistencia guardada: $marcadas persona(s) marcadas como presentes.");
            }
            redirigir('admin/inscritos.php?id=' . $eventoId);
        }

        vista('admin/inscritos', [
            'titulo'      => 'Inscritos · ' . $evento['titulo'],
            'evento'      => $evento,
            'inscritos'   => Inscripcion::delEvento($eventoId),
            'puedeMarcar' => $puedeMarcar,
        ]);
    }
}
