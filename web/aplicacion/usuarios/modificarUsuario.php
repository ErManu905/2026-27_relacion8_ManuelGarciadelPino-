<?php

require_once(dirname(__FILE__) . "/../../cabecera.php");
require_once(__DIR__ . "/vistas.php");

if (!$access->hayUsuario()) {
    header("Location: /aplicacion/acceso/login.php");
    exit;
}

if (!$access->puedePermiso(2) || !$access->puedePermiso(3)) {
    paginaError("No tienes permiso para modificar usuarios.");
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

$roles = $acl->dameRoles();
$errores = [];
$datos = $usuarioActual;
$datos["cod_acl_role"] = $acl->getUsuarioRole($acl->getCodUsuario($usuarioActual["nick"]) ?: 0);
if ($datos["cod_acl_role"] === false) {
    $datos["cod_acl_role"] = 0;
}

if (isset($_POST["guardar"])) {
    foreach (["nombre", "nif", "direccion", "poblacion", "provincia", "cp", "fecha_nacimiento", "cod_acl_role"] as $campo) {
        $datos[$campo] = isset($_POST[$campo]) ? trim($_POST[$campo]) : "";
    }

    $codRole = (int)$datos["cod_acl_role"];
    $contrasenia = isset($_POST["contrasenia"]) ? $_POST["contrasenia"] : "";
    $confirmar = isset($_POST["confirmar_contrasenia"]) ? $_POST["confirmar_contrasenia"] : "";

    $errores = array_merge($errores, validarDatosUsuario($datos));

    if ($codRole <= 0 || !$acl->existeRole($codRole)) {
        $errores[] = "Selecciona un rol valido.";
    }

    if ($contrasenia !== "" && $contrasenia !== $confirmar) {
        $errores[] = "Las contraseñas no coinciden.";
    }

    $codigoACL = $acl->getCodUsuario($usuarioActual["nick"]);
    if ($codigoACL === false) {
        $errores[] = "No existe el usuario correspondiente en ACL.";
    }

    if (count($errores) === 0) {
        $fotoNueva = usuariosSubirFoto($_FILES["foto"] ?? []);

        if ($fotoNueva === false) {
            $errores[] = "La fotografia no es valida o no se ha podido guardar.";
        } elseif ($fotoNueva !== null) {
            $datos["foto"] = $fotoNueva;
        }
    }

    if (count($errores) === 0) {
        // Guardamos primero los datos personales.
        $guardado = $modelo->modificarUsuario($codigo, $datos);

        if (!$guardado) {
            $errores[] = "No se han podido guardar los datos personales.";
        } else {
            // Sincronizamos nombre y rol en ACL.
            $nombreActualizado = $acl->setNombre($codigoACL, $datos["nombre"]);
            $rolActualizado = $nombreActualizado && $acl->setUsuarioRole($codigoACL, $codRole);
            $contraseniaActualizada = true;

            if ($rolActualizado && $contrasenia !== "") {
                $contraseniaActualizada = $acl->setContrasenia($codigoACL, $contrasenia);
            }

            if (!$nombreActualizado || !$rolActualizado || !$contraseniaActualizada) {
                $errores[] = "Los datos personales se guardaron, pero no se pudo completar la sincronizacion con ACL. Revisa el usuario antes de continuar.";
            } else {
                if ($datos["foto"] !== $usuarioActual["foto"] && $usuarioActual["foto"] !== "" && $usuarioActual["foto"] !== "sin-foto.svg") {
                    @unlink(dirname(__DIR__, 2) . "/imagenes/fotos/" . basename($usuarioActual["foto"]));
                }
                header("Location: /aplicacion/usuarios/verUsuario.php?cod_usuario=" . $codigo);
                exit;
            }
        }
    }
}

inicioCabecera("Modificar usuario");
finCabecera();
inicioCuerpo("Modificar usuario", "Inicio > Usuarios > Modificar");
vistaFormularioUsuario($datos, $errores, $roles, false);
finCuerpo();

?>
