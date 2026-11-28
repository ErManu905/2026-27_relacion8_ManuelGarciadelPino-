<?php
require_once(dirname(__FILE__) . "/../../cabecera.php");
require_once(RUTABASE . "/scripts/clases/Acceso.php");

// Crear objeto de acceso
$access = new Acceso();

// Cerrar sesión del usuario
$access->quitarRegistroUsuario();

// Volver a página principal
header("Location: /index.php");
exit;
?>