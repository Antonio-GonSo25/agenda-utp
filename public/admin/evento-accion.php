<?php
require __DIR__ . '/../../app/bootstrap.php';

(new AdminEventoController())->accion();   // el controlador verifica que sea administrador
