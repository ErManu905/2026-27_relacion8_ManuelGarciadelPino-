<?php

require_once(dirname(__FILE__) . "/../../cabecera.php");
require_once(__DIR__ . "/vistas.php");

if (!$access->hayUsuario()) {
    header("Location: /aplicacion/acceso/login.php");
    exit;
}

if (!$access->puedePermiso(2) || !$access->puedePermiso(3)) {
    paginaError("No tienes permiso para borrar usuarios.");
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

$mensajeError = "";

if (isset($_POST["confirmar"])) {
    $codigoACL = $acl->getCodUsuario($usuarioActual["nick"]);

    if ($codigoACL === false) {
        $mensajeError = "No existe el usuario correspondiente en ACL.";
    } elseif (!$acl->setBorrado($codigoACL, true)) {
        $mensajeError = "No se ha podido marcar el usuario como borrado en ACL.";
    } elseif (!$modelo->setBorrado($codigo, true)) {
        // Si falla la tabla usuarios, deshacemos el cambio en ACL.
        $acl->setBorrado($codigoACL, false);
        $mensajeError = "No se ha podido marcar el usuario como borrado.";
    } else {
        header("Location: /aplicacion/usuarios/index.php");
        exit;
    }
}

inicioCabecera("Borrar usuario");
finCabecera();
inicioCuerpo("Borrar usuario", "Inicio > Usuarios > Borrar");
if ($mensajeError !== "") {
    echo "<p>" . htmlspecialchars($mensajeError, ENT_QUOTES, "UTF-8") . "</p>";
}
vistaConfirmarBorrado($usuarioActual);
finCuerpo();

?>
