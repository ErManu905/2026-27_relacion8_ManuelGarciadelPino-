<?php

require_once(dirname(__FILE__) . "/../../cabecera.php");

// Usar el objeto Acceso que ya ha creado cabecera.php.
$access->quitarRegistroUsuario();

header("Location: /index.php");
exit;

?>