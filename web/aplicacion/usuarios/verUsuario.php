<?php

require_once(dirname(__FILE__) . "/../../cabecera.php");
require_once(__DIR__ . "/vistas.php");

if (!$access->hayUsuario()) {
    header("Location: /aplicacion/acceso/login.php");
    exit;
}

if (!$access->puedePermiso(2)) {
    paginaError("No tienes permiso para consultar usuarios.");
    exit;
}

$codigo = isset($_GET["cod_usuario"]) ? (int)$_GET["cod_usuario"] : 0;
if ($codigo <= 0) {
    paginaError("El codigo de usuario no es valido.");
    exit;
}

$modelo = new UsuarioBD($servidor, $usuario, $contrasena, $bd);
$usuarioActual = $modelo->obtenerPorCodigo($codigo);

if ($usuarioActual === false) {
    paginaError("El usuario solicitado no existe.");
    exit;
}

inicioCabecera("Ver usuario");
finCabecera();
inicioCuerpo("Datos del usuario", "Inicio > Usuarios > Ver");
vistaVerUsuario($usuarioActual, $access->puedePermiso(3));
finCuerpo();

?>
