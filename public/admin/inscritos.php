<?php
require __DIR__ . '/../../app/bootstrap.php';

(new AdminInscritosController())->index();   // el controlador verifica que sea administrador
