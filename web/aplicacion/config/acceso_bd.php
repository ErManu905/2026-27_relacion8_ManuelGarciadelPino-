<?php

// Recuperar los datos de conexion desde las variables de entorno
$servidor = getenv("MYSQL_HOST");
$usuario = getenv("MYSQL_USER");
$contrasena = getenv("MYSQL_PASSWORD");
$bd = getenv("MYSQL_DATABASE");

// Comprobar que existen las variables necesarias
if (
    $servidor === false ||
    $usuario === false ||
    $contrasena === false ||
    $bd === false
) {
    throw new RuntimeException("Faltan datos para conectar con MySQL");
}