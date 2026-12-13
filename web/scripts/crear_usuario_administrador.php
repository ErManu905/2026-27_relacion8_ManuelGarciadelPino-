<?php

// Script temporal: ejecutar solo desde la terminal y borrar despues de usarlo.
if (PHP_SAPI !== "cli") {
    exit("Acceso no permitido");
}

require_once(__DIR__ . "/clases/ACLBD.php");
require_once(__DIR__ . "/clases/UsuarioBD.php");
require_once(__DIR__ . "/../aplicacion/config/acceso_bd.php");

$acl = new ACLBD($servidor, $usuario, $contrasena, $bd);
$modelo = new UsuarioBD($servidor, $usuario, $contrasena, $bd);

if (!$acl->hayConexion() || !$modelo->hayConexion()) {
    exit("No se ha podido conectar con MySQL.\n");
}

$codigoRole = $acl->getCodRole("administradores");
if ($codigoRole === false) {
    exit("No existe el rol administradores. Ejecuta primero crear_roles.php.\n");
}

// Estos datos son los que utilizaba el usuario profesor en ACLArray de la relacion 8.
$nick = "profesor";
$nombre = "Es usuario profesor";
$contrasenia = "profe";

$codigoACL = $acl->getCodUsuario($nick);

if ($codigoACL === false) {
    if (!$acl->anadirUsuario($nombre, $nick, $contrasenia, $codigoRole)) {
        exit("No se ha podido crear el usuario en ACL.\n");
    }
    $codigoACL = $acl->getCodUsuario($nick);
} else {
    $acl->setNombre($codigoACL, $nombre);
    $acl->setUsuarioRole($codigoACL, $codigoRole);
    $acl->setContrasenia($codigoACL, $contrasenia);
    $acl->setBorrado($codigoACL, false);
}

if ($codigoACL === false) {
    exit("No se ha podido recuperar el codigo del usuario ACL.\n");
}

$usuarioActual = $modelo->obtenerPorNick($nick);

if ($usuarioActual === false) {
    $datos = [
        "nick" => $nick,
        "nombre" => $nombre,
        "nif" => "",
        "direccion" => "Direccion de prueba",
        "poblacion" => "",
        "provincia" => "",
        "cp" => "00000",
        "fecha_nacimiento" => "",
        "foto" => "sin-foto.svg"
    ];

    if ($modelo->insertarUsuario($datos) === false) {
        $acl->setBorrado($codigoACL, true);
        exit("Se creo en ACL, pero no en usuarios. Se ha marcado la cuenta ACL como borrada.\n");
    }
} else {
    $modelo->setBorrado((int)$usuarioActual["cod_usuario"], false);
}

echo "Usuario de prueba creado o actualizado.\n";
echo "Nick: profesor\n";
echo "Contrasena temporal: profe\n";
echo "Cambia esta contrasena despues de comprobar el inicio de sesion.\n";

?>
