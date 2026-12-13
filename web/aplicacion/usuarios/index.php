<?php

require_once(dirname(__FILE__) . "/../../cabecera.php");
require_once(__DIR__ . "/vistas.php");

// Comprobar que hay un usuario validado.
if (!$access->hayUsuario()) {
    header("Location: /aplicacion/acceso/login.php");
    exit;
}

// Consultar usuarios requiere el permiso 2.
if (!$access->puedePermiso(2)) {
    paginaError("No tienes permiso para consultar los usuarios.");
    exit;
}

// Crear el modelo de usuarios.
$modelo = new UsuarioBD($servidor, $usuario, $contrasena, $bd);
if (!$modelo->hayConexion()) {
    paginaError("No se ha podido conectar con la base de datos.");
    exit;
}

$nick = isset($_GET["nick"]) ? trim($_GET["nick"]) : "";
$provincia = isset($_GET["provincia"]) ? trim($_GET["provincia"]) : "";
$borrado = isset($_GET["borrado"]) ? $_GET["borrado"] : "";
$orden = isset($_GET["orden"]) ? $_GET["orden"] : "nick";

$usuarios = $modelo->dameUsuarios($nick, $provincia, $borrado, $orden);
$filtros = [
    "nick" => $nick,
    "provincia" => $provincia,
    "borrado" => $borrado,
    "orden" => $orden
];

inicioCabecera("Usuarios");
finCabecera();
inicioCuerpo("Administracion de usuarios", "Inicio > Usuarios");
vistaIndexUsuarios($usuarios, $filtros, $access->puedePermiso(3));
finCuerpo();

?>
