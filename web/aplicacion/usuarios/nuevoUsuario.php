<?php

require_once(dirname(__FILE__) . "/../../cabecera.php");
require_once(__DIR__ . "/vistas.php");

if (!$access->hayUsuario()) {
    header("Location: /aplicacion/acceso/login.php");
    exit;
}

if (!$access->puedePermiso(2) || !$access->puedePermiso(3)) {
    paginaError("No tienes permiso para crear usuarios.");
    exit;
}

$modelo = new UsuarioBD($servidor, $usuario, $contrasena, $bd);
if (!$modelo->hayConexion()) {
    paginaError("No se ha podido conectar con la base de datos.");
    exit;
}

$roles = $acl->dameRoles();
$errores = [];
$datos = [
    "nick" => "",
    "nombre" => "",
    "nif" => "",
    "direccion" => "",
    "poblacion" => "",
    "provincia" => "",
    "cp" => "00000",
    "fecha_nacimiento" => "",
    "cod_acl_role" => 0
];

if (isset($_POST["guardar"])) {
    foreach ($datos as $campo => $valor) {
        if (isset($_POST[$campo])) {
            $datos[$campo] = trim($_POST[$campo]);
        }
    }

    $datos["nick"] = mb_strtolower($datos["nick"], "UTF-8");
    $codRole = (int)$datos["cod_acl_role"];
    $contrasenia = isset($_POST["contrasenia"]) ? $_POST["contrasenia"] : "";
    $confirmar = isset($_POST["confirmar_contrasenia"]) ? $_POST["confirmar_contrasenia"] : "";

    if ($datos["nick"] === "" || mb_strlen($datos["nick"], "UTF-8") > 50) {
        $errores[] = "El nick es obligatorio y no puede superar 50 caracteres.";
    }

    $errores = array_merge($errores, validarDatosUsuario($datos));

    if ($contrasenia === "") {
        $errores[] = "La contraseña es obligatoria.";
    }

    if ($contrasenia !== $confirmar) {
        $errores[] = "Las contraseñas no coinciden.";
    }

    if ($codRole <= 0 || !$acl->existeRole($codRole)) {
        $errores[] = "Selecciona un rol valido.";
    }

    if ($modelo->existeNick($datos["nick"]) || $acl->existeUsuario($datos["nick"])) {
        $errores[] = "Ese nick ya existe.";
    }

    if (count($errores) === 0) {
        $foto = usuariosSubirFoto($_FILES["foto"] ?? []);

        if ($foto === false) {
            $errores[] = "La fotografia no es valida o no se ha podido guardar. Maximo 2 MB; formatos JPG, PNG, GIF o WEBP.";
        }

        if ($foto === null) {
            $foto = "sin-foto.svg";
        }
    }

    if (count($errores) === 0) {

        // Primero se crea el usuario en ACL.
        $creadoACL = $acl->anadirUsuario(
            $datos["nombre"],
            $datos["nick"],
            $contrasenia,
            $codRole
        );

        if (!$creadoACL) {
            $errores[] = "No se ha podido crear el usuario en ACL.";
        } else {
            $codigoACL = $acl->getCodUsuario($datos["nick"]);

            $datosInsertar = $datos;
            $datosInsertar["foto"] = $foto;
            $codigoUsuario = $modelo->insertarUsuario($datosInsertar);

            if ($codigoUsuario === false) {
                if ($codigoACL !== false) {
                    $acl->setBorrado($codigoACL, true);
                }
                if ($foto !== "sin-foto.svg") {
                    @unlink(dirname(__DIR__, 2) . "/imagenes/fotos/" . $foto);
                }
                $errores[] = "No se ha podido guardar el usuario en la tabla usuarios.";
            } else {
                header("Location: /aplicacion/usuarios/verUsuario.php?cod_usuario=" . $codigoUsuario);
                exit;
            }
        }
    }
}

inicioCabecera("Nuevo usuario");
finCabecera();
inicioCuerpo("Nuevo usuario", "Inicio > Usuarios > Nuevo");
vistaFormularioUsuario($datos, $errores, $roles, true);
finCuerpo();

?>
