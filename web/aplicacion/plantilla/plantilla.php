<?php

function paginaError($mensaje)
{
  header("HTTP/1.0 404 $mensaje");
  inicioCabecera("PRACTICA");
  finCabecera();
  inicioCuerpo("ERROR");
  echo "<br />\n";
  echo $mensaje;
  echo "<br />\n";
  echo "<br />\n";  echo "<br />\n";
  echo "<a href='/index.php'>Ir a la pagina principal</a>\n";
  
  finCuerpo();  
}

function inicioCabecera($titulo)
{
?>
<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">

        <!-- Always force latest IE rendering engine (even in intranet) & Chrome Frame
        Remove this if you use the .htaccess -->
            <meta http-equiv="X-UA-Compatible"  content="IE=edge,chrome=1">

        <title><?php echo $titulo ?></title>
        <meta name="description" content="">
        <meta name="author" content="Administrador">

        <meta name="viewport" content="width=device-width; initial-scale=1.0">

        <!-- Replace favicon.ico & apple-touch-icon.png in the root of your domain and delete these references -->
        <link rel="shortcut icon" href="/favicon.ico">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        
        <link rel="stylesheet" type="text/css" href="/estilos/base.css">
<?php
}

function finCabecera()
{
?>
    </head>
<?php   
}

function inicioCuerpo($cabecera, $ubicacion = "Inicio") {
    global $access;
    $isLogged = $access->hayUsuario();
?>

    <body>
        <div id="documento">
            <header>
                <h1 id="titulo"><?php echo $cabecera; ?></h1>
            </header>

            <div id="barraLogin">
                <?php if ($isLogged) { ?>
                    Bienvenido,
                    <?php echo htmlspecialchars($access->getNombre(), ENT_QUOTES, "UTF-8"); ?>
                    |
                    <a href="/aplicacion/acceso/loggout.php">Cerrar sesión</a>
                <?php } else { ?>
                    <a href="/aplicacion/acceso/login.php">Iniciar sesión</a>
                <?php } ?>
            </div>

            <div id="barraMenu">
                <ul>
                    <li><a href="/index.php">Inicio</a></li>
                    <?php if ($isLogged) { ?>
                        <li>
                            <a href="/aplicacion/texto/verTextos.php">
                                Registrar textos
                            </a>
                        </li>
                        <li>
                            <a href="/aplicacion/personalizar/index.php">
                                Personalización
                            </a>
                        </li>
                        <?php if ($access->puedePermiso(1)) { ?>
                            <li>
                                <a href="/aplicacion/personalizar/personalizar.php">
                                    Cambiar colores
                                </a>
                            </li>
                        <?php } ?>
                        <?php if ($access->puedePermiso(2)) { ?>
    <li>
        <a href="/aplicacion/usuarios/index.php">
            Administrar usuarios
        </a>
    </li>
<?php } ?>
                    <?php } ?>
                </ul>
            </div>

            <div id="barraUbicacion">
                <?php echo $ubicacion; ?>
            </div>
            
            <div>
<?php
}

function finCuerpo()
{
?>
                <br />
                <br />
            </div>
            <footer>
                <hr width="90%"  />  
                <div>
                    &copy; Copyright  by Profesor
                </div>
            </footer>
        </div>
    </body>
</html>
<?php
}