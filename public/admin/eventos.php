<?php
require __DIR__ . '/../../app/bootstrap.php';

(new AdminEventoController())->listar();   // el controlador verifica que sea administrador
