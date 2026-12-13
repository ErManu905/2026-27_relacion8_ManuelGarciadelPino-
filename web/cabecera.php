<?php
define("RUTABASE", dirname(__FILE__));
define("MODO_TRABAJO", "desarrollo");

// Configuración manejo de errores
if (MODO_TRABAJO == "produccion") {error_reporting(0);} else {error_reporting(E_ALL);}

// Colores de texto
define("TEXTCOLOR", array("Negro" => "black", "Azul" => "blue", "Blanco" => "white", "Rojo" => "red"));

// Colores de fondo
define("BACKGROUNDCOLOR", array("Blanco" => "white", "Rojo" => "red", "Verde" => "green", "Azul" => "blue", "Amarillo" => "yellow"));

// Cargar registros
require_once(RUTABASE . "/aplicacion/clases/RegistroTexto.php");

// Iniciar sesión
if (session_status() == PHP_SESSION_NONE) {session_start();}

// Cargar clases
function loadClass($className) {
    $file = RUTABASE . "/scripts/clases/" . $className . ".php";
    if (file_exists($file)) {require_once($file);}
}

spl_autoload_register("loadClass");

// Cargar datos de conexión a la base de datos
require_once(RUTABASE . "/aplicacion/config/acceso_bd.php");

// Crear objetos de seguridad de la aplicación
$acl = new ACLBD($servidor, $usuario, $contrasena, $bd);
$access = new Acceso();

// Comprobar la conexión con la base de datos
if (!$acl->hayConexion()) {
    die("No se ha podido conectar con la base de datos.");
}

// Cargar plantilla
require_once(RUTABASE . "/aplicacion/plantilla/plantilla.php");
?>