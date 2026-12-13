<?php

// Este archivo solo se puede ejecutar desde la terminal
if (PHP_SAPI !== "cli") {
    exit("Acceso no permitido");
}

// Cargar la clase ACLBD
require_once(__DIR__ . "/clases/ACLBD.php");

// Cargar los datos de conexion
require_once(__DIR__ . "/../aplicacion/config/acceso_bd.php");

// Crear el objeto ACLBD
$acl = new ACLBD($servidor, $usuario, $contrasena, $bd);

// Comprobar la conexion
if (!$acl->hayConexion()) {
    exit("No se ha podido conectar con MySQL.\n");
}

// Comprobar si existe el rol normales
$codNormales = $acl->getCodRole("normales");

if ($codNormales === false) {

    // Crear rol normales
    $creado = $acl->anadirRole("normales", [
        1 => true
    ]);

    if (!$creado) {
        exit("No se pudo crear el rol normales.\n");
    }

    echo "Rol normales creado correctamente.\n";

} else {
    echo "El rol normales ya existe.\n";
}

// Comprobar si existe el rol administradores
$codAdministradores = $acl->getCodRole("administradores");

if ($codAdministradores === false) {

    // Crear rol administradores
    $creado = $acl->anadirRole("administradores", [
        1 => true,
        2 => true,
        3 => true
    ]);

    if (!$creado) {
        exit("No se pudo crear el rol administradores.\n");
    }

    echo "Rol administradores creado correctamente.\n";

} else {
    echo "El rol administradores ya existe.\n";
}

// Mostrar los roles existentes
echo "\nRoles registrados:\n";

$roles = $acl->dameRoles();

foreach ($roles as $codigo => $nombre) {
    echo $codigo . " - " . $nombre . "\n";
}

?>