<?php

require_once(dirname(__FILE__) . "/../../cabecera.php");

// Cargar clases de seguridad
require_once(RUTABASE . "/scripts/clases/ACLArray.php");
require_once(RUTABASE . "/scripts/clases/Acceso.php");

// Crear objetos de seguridad
$acl = new ACLArray();
$access = new Acceso();

$errorMessage = "";

// Comprobar formulario
if (isset($_POST["login"])) {

    $nickname = "";
    $password = "";

    if (isset($_POST["nickname"])) {$nickname = trim($_POST["nickname"]);}

    if (isset($_POST["password"])) {$password = $_POST["password"];}

    // Comprobar datos del usuario
    if ($acl->esValido($nickname, $password)) {
        $userId = $acl->getCodUsuario($nickname);

        if ($userId !== false) {
            $userName = $acl->getNombre($userId);
            $permissions = $acl->getPermisos($userId);

            // Registrar usuario en la sesión
            if ($userName !== false && $permissions !== false) {

                if ($access->registrarUsuario($nickname, $userName, $permissions)) {
                    header("Location: /index.php");
                    exit;
                }
            }
        }

        $errorMessage = "No se ha podido iniciar la sesión.";
    } else {$errorMessage = "El nick o la contraseña son incorrectos.";}
}

// Mostrar página
inicioCabecera("Iniciar sesión");
finCabecera();
inicioCuerpo("Iniciar sesión", "Acceso");
?>

<h2>Iniciar sesión</h2>
<p>Introduce tus datos para acceder a la aplicación.</p>

<?php if ($errorMessage != "") { ?>
    <p>
        <?php echo htmlspecialchars($errorMessage, ENT_QUOTES, "UTF-8"); ?>
    </p>
<?php } ?>

<form method="post" action="">
    <p>
        <label for="nickname">Nick:</label>
        <input type="text" name="nickname" id="nickname" required>
    </p>
    <p>
        <label for="password">Contraseña:</label>
        <input type="password" name="password" id="password" required>
    </p>
    <button type="submit" name="login" value="1">
        Entrar
    </button>
</form>

<?php
finCuerpo();
?>