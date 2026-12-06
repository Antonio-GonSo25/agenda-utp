<?php
require __DIR__ . '/../app/bootstrap.php';

vista('inicio', [
    'titulo'   => 'Inicio',
    'usuario'  => Auth::usuario(),
    'proximos' => Evento::proximos(3),
]);
