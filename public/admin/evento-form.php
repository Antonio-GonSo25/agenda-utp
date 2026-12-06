<?php
require __DIR__ . '/../../app/bootstrap.php';

(new AdminEventoController())->formulario();   // el controlador verifica que sea administrador
