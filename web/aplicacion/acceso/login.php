<?php

require_once(dirname(__FILE__) . "/../../cabecera.php");

$errorMessage = "";

if (isset($_POST["login"])) {
    $nickname = isset($_POST["nickname"]) ? trim($_POST["nickname"]) : "";
    $password = isset($_POST["password"]) ? $_POST["password"] : "";

    if ($nickname === "" || $password === "") {
        $errorMessage = "Introduce el nick y la contraseña.";
    } elseif ($acl->esValido($nickname, $password)) {
        $userId = $acl->getCodUsuario($nickname);

        if ($userId !== false) {
            $userName = $acl->getNombre($userId);
            $permissions = $acl->getPermisos($userId);

            if ($userName !== false && $permissions !== false) {
                if ($access->registrarUsuario($nickname, $userName, $permissions)) {
                    header("Location: /index.php");
                    exit;
                }
            }
        }

        $errorMessage = "No se ha podido iniciar la sesion.";
    } else {
        $errorMessage = "El nick o la contraseña son incorrectos.";
    }
}

inicioCabecera("Iniciar sesion");
finCabecera();
inicioCuerpo("Iniciar sesion", "Acceso");
?>
<h2>Iniciar sesion</h2>
<p>Introduce tus datos para acceder a la aplicacion.</p>

<?php if ($errorMessage !== "") { ?>
    <p><?php echo htmlspecialchars($errorMessage, ENT_QUOTES, "UTF-8"); ?></p>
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
    <button type="submit" name="login" value="1">Entrar</button>
</form>
<?php
finCuerpo();
?>