<?php
require __DIR__ . '/../../app/bootstrap.php';

Api::iniciar();
(new ApiSesionController())->manejar();
