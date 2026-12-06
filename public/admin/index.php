<?php
require __DIR__ . '/../../app/bootstrap.php';

(new AdminEventoController())->panel();   // el controlador verifica que sea administrador
