<?php

/** Convierte texto para mostrarlo de forma segura en HTML. */
function usuariosEscapar(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES, "UTF-8");
}

/** Comprueba los campos comunes de un formulario de usuario. */
function validarDatosUsuario(array $datos): array
{
    $errores = [];

    if (trim($datos["direccion"]) === "") {
        $errores[] = "La direccion es obligatoria.";
    }

    if (mb_strlen($datos["nombre"], "UTF-8") > 50) {
        $errores[] = "El nombre no puede superar los 50 caracteres.";
    }

    if (mb_strlen($datos["nif"], "UTF-8") > 10) {
        $errores[] = "El NIF no puede superar los 10 caracteres.";
    }

    if (mb_strlen($datos["direccion"], "UTF-8") > 50) {
        $errores[] = "La direccion no puede superar los 50 caracteres.";
    }

    if (mb_strlen($datos["poblacion"], "UTF-8") > 30) {
        $errores[] = "La poblacion no puede superar los 30 caracteres.";
    }

    if (mb_strlen($datos["provincia"], "UTF-8") > 30) {
        $errores[] = "La provincia no puede superar los 30 caracteres.";
    }

    if (!preg_match('/^[0-9]{5}$/', $datos["cp"])) {
        $errores[] = "El codigo postal debe tener cinco cifras.";
    }

    if ($datos["fecha_nacimiento"] !== "") {
        $fecha = DateTime::createFromFormat("Y-m-d", $datos["fecha_nacimiento"]);
        if (!$fecha || $fecha->format("Y-m-d") !== $datos["fecha_nacimiento"]) {
            $errores[] = "La fecha de nacimiento no es valida.";
        }
    }

    return $errores;
}

/** Sube una fotografia y devuelve su nombre. Devuelve null si no se adjunto. */
function usuariosSubirFoto(array $archivo): string|null|false
{
    if (!isset($archivo["error"]) || $archivo["error"] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($archivo["error"] !== UPLOAD_ERR_OK) {
        return false;
    }

    if ($archivo["size"] > 2 * 1024 * 1024) {
        return false;
    }

    $informacion = getimagesize($archivo["tmp_name"]);
    if ($informacion === false) {
        return false;
    }

    $tipos = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/gif" => "gif",
        "image/webp" => "webp"
    ];

    $mime = $informacion["mime"];
    if (!isset($tipos[$mime])) {
        return false;
    }

    $carpeta = dirname(__DIR__, 2) . "/imagenes/fotos";

    if (!is_dir($carpeta) && !mkdir($carpeta, 0775, true)) {
        return false;
    }

    // Diez bytes aleatorios producen veinte caracteres hexadecimales.
    $nombre = bin2hex(random_bytes(10)) . "." . $tipos[$mime];
    $destino = $carpeta . "/" . $nombre;

    if (!move_uploaded_file($archivo["tmp_name"], $destino)) {
        return false;
    }

    return $nombre;
}

?>
