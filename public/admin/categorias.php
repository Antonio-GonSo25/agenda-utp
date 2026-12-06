<?php
require __DIR__ . '/../../app/bootstrap.php';

(new AdminCategoriaController())->index();   // el controlador verifica que sea administrador
