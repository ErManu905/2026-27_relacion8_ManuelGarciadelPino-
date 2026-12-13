<?php

require_once(__DIR__ . "/funciones.php");

function vistaIndexUsuarios(array $usuarios, array $filtros, bool $puedeEditar): void
{
?>
<h2>Usuarios</h2>

<form method="get" action="">
    <p>
        <label for="nick">Nick:</label>
        <input type="text" name="nick" id="nick" value="<?php echo usuariosEscapar($filtros["nick"]); ?>">
    </p>
    <p>
        <label for="provincia">Provincia:</label>
        <input type="text" name="provincia" id="provincia" value="<?php echo usuariosEscapar($filtros["provincia"]); ?>">
    </p>
    <p>
        <label for="borrado">Borrado:</label>
        <select name="borrado" id="borrado">
            <option value="">Todos</option>
            <option value="0" <?php if ($filtros["borrado"] === "0") echo "selected"; ?>>No</option>
            <option value="1" <?php if ($filtros["borrado"] === "1") echo "selected"; ?>>Si</option>
        </select>
    </p>
    <p>
        <label for="orden">Ordenar por:</label>
        <select name="orden" id="orden">
            <?php foreach (["nick" => "Nick", "nombre" => "Nombre", "provincia" => "Provincia", "poblacion" => "Poblacion", "cp" => "Codigo postal"] as $valor => $texto) { ?>
                <option value="<?php echo $valor; ?>" <?php if ($filtros["orden"] === $valor) echo "selected"; ?>><?php echo $texto; ?></option>
            <?php } ?>
        </select>
    </p>
    <button type="submit">Filtrar</button>
    <a href="/aplicacion/usuarios/index.php">Limpiar</a>
</form>

<?php if ($puedeEditar) { ?>
    <p><a href="/aplicacion/usuarios/nuevoUsuario.php">Añadir usuario</a></p>
<?php } ?>

<table border="1" cellpadding="5">
    <thead>
        <tr>
            <th>Nick</th>
            <th>Nombre</th>
            <th>Provincia</th>
            <th>Borrado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
    <?php if (count($usuarios) === 0) { ?>
        <tr><td colspan="5">No se han encontrado usuarios.</td></tr>
    <?php } else { ?>
        <?php foreach ($usuarios as $usuario) { ?>
            <tr>
                <td><?php echo usuariosEscapar($usuario["nick"]); ?></td>
                <td><?php echo usuariosEscapar($usuario["nombre"]); ?></td>
                <td><?php echo usuariosEscapar($usuario["provincia"]); ?></td>
                <td><?php echo ((int)$usuario["borrado"] === 1) ? "Si" : "No"; ?></td>
                <td>
                    <a href="/aplicacion/usuarios/verUsuario.php?cod_usuario=<?php echo (int)$usuario["cod_usuario"]; ?>">Ver</a>
                    <?php if ($puedeEditar) { ?>
                        |
                        <a href="/aplicacion/usuarios/modificarUsuario.php?cod_usuario=<?php echo (int)$usuario["cod_usuario"]; ?>">Modificar</a>
                        |
                        <a href="/aplicacion/usuarios/borrarUsuario.php?cod_usuario=<?php echo (int)$usuario["cod_usuario"]; ?>">Borrar</a>
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
    <?php } ?>
    </tbody>
</table>
<?php
}

function vistaFormularioUsuario(array $datos, array $errores, array $roles, bool $nuevo): void
{
?>
<h2><?php echo $nuevo ? "Nuevo usuario" : "Modificar usuario"; ?></h2>

<?php if (count($errores) > 0) { ?>
    <ul>
        <?php foreach ($errores as $error) { ?>
            <li><?php echo usuariosEscapar($error); ?></li>
        <?php } ?>
    </ul>
<?php } ?>

<form method="post" action="" enctype="multipart/form-data">
    <?php if ($nuevo) { ?>
        <p>
            <label for="nick">Nick:</label>
            <input type="text" name="nick" id="nick" maxlength="50" required value="<?php echo usuariosEscapar($datos["nick"]); ?>">
        </p>
    <?php } else { ?>
        <p><strong>Nick:</strong> <?php echo usuariosEscapar($datos["nick"]); ?> (no se puede modificar)</p>
    <?php } ?>

    <p><label for="nombre">Nombre:</label>
        <input type="text" name="nombre" id="nombre" maxlength="50" value="<?php echo usuariosEscapar($datos["nombre"]); ?>"></p>
    <p><label for="nif">NIF:</label>
        <input type="text" name="nif" id="nif" maxlength="10" value="<?php echo usuariosEscapar($datos["nif"]); ?>"></p>
    <p><label for="direccion">Direccion:</label>
        <input type="text" name="direccion" id="direccion" maxlength="50" required value="<?php echo usuariosEscapar($datos["direccion"]); ?>"></p>
    <p><label for="poblacion">Poblacion:</label>
        <input type="text" name="poblacion" id="poblacion" maxlength="30" value="<?php echo usuariosEscapar($datos["poblacion"]); ?>"></p>
    <p><label for="provincia">Provincia:</label>
        <input type="text" name="provincia" id="provincia" maxlength="30" value="<?php echo usuariosEscapar($datos["provincia"]); ?>"></p>
    <p><label for="cp">Codigo postal:</label>
        <input type="text" name="cp" id="cp" maxlength="5" required value="<?php echo usuariosEscapar($datos["cp"]); ?>"></p>
    <p><label for="fecha_nacimiento">Fecha de nacimiento:</label>
        <input type="date" name="fecha_nacimiento" id="fecha_nacimiento" value="<?php echo usuariosEscapar((string)$datos["fecha_nacimiento"]); ?>"></p>

    <p><label for="cod_acl_role">Rol:</label>
        <select name="cod_acl_role" id="cod_acl_role" required>
            <?php foreach ($roles as $codigo => $nombreRol) { ?>
                <option value="<?php echo (int)$codigo; ?>" <?php if ((int)$datos["cod_acl_role"] === (int)$codigo) echo "selected"; ?>>
                    <?php echo usuariosEscapar($nombreRol); ?>
                </option>
            <?php } ?>
        </select>
    </p>

    <?php if ($nuevo) { ?>
        <p><label for="contrasenia">Contraseña:</label>
            <input type="password" name="contrasenia" id="contrasenia" required></p>
        <p><label for="confirmar_contrasenia">Confirmar contraseña:</label>
            <input type="password" name="confirmar_contrasenia" id="confirmar_contrasenia" required></p>
    <?php } else { ?>
        <p>Para cambiar la contraseña, introduce una nueva. Déjala vacía para conservar la actual.</p>
        <p><label for="contrasenia">Nueva contraseña:</label>
            <input type="password" name="contrasenia" id="contrasenia"></p>
        <p><label for="confirmar_contrasenia">Confirmar contraseña:</label>
            <input type="password" name="confirmar_contrasenia" id="confirmar_contrasenia"></p>
    <?php } ?>

    <p><label for="foto">Fotografia:</label>
        <input type="file" name="foto" id="foto" accept="image/jpeg,image/png,image/gif,image/webp"></p>
    <?php if (!$nuevo && $datos["foto"] !== "") { ?>
        <p>Fotografia actual: <?php echo usuariosEscapar($datos["foto"]); ?></p>
    <?php } ?>

    <button type="submit" name="guardar" value="1">Guardar</button>
    <a href="/aplicacion/usuarios/index.php">Cancelar</a>
</form>
<?php
}

function vistaVerUsuario(array $usuario, bool $puedeEditar): void
{
?>
<h2>Datos del usuario</h2>
<p><strong>Nick:</strong> <?php echo usuariosEscapar($usuario["nick"]); ?></p>
<p><strong>Nombre:</strong> <?php echo usuariosEscapar($usuario["nombre"]); ?></p>
<p><strong>NIF:</strong> <?php echo usuariosEscapar($usuario["nif"]); ?></p>
<p><strong>Direccion:</strong> <?php echo usuariosEscapar($usuario["direccion"]); ?></p>
<p><strong>Poblacion:</strong> <?php echo usuariosEscapar($usuario["poblacion"]); ?></p>
<p><strong>Provincia:</strong> <?php echo usuariosEscapar($usuario["provincia"]); ?></p>
<p><strong>Codigo postal:</strong> <?php echo usuariosEscapar($usuario["cp"]); ?></p>
<p><strong>Fecha de nacimiento:</strong> <?php echo usuariosEscapar((string)$usuario["fecha_nacimiento"]); ?></p>
<p><strong>Borrado:</strong> <?php echo ((int)$usuario["borrado"] === 1) ? "Si" : "No"; ?></p>
<p><img src="/imagenes/fotos/<?php echo rawurlencode($usuario["foto"] !== "" ? $usuario["foto"] : "sin-foto.svg"); ?>" alt="Fotografia del usuario" width="150"></p>
<?php if ($puedeEditar) { ?>
    <p>
        <a href="/aplicacion/usuarios/modificarUsuario.php?cod_usuario=<?php echo (int)$usuario["cod_usuario"]; ?>">Modificar</a>
        |
        <a href="/aplicacion/usuarios/borrarUsuario.php?cod_usuario=<?php echo (int)$usuario["cod_usuario"]; ?>">Borrar</a>
    </p>
<?php } ?>
<p><a href="/aplicacion/usuarios/index.php">Volver al listado</a></p>
<?php
}

function vistaConfirmarBorrado(array $usuario): void
{
?>
<h2>Borrar usuario</h2>
<p>¿Seguro que deseas borrar logicamente este usuario?</p>
<p><strong>Nick:</strong> <?php echo usuariosEscapar($usuario["nick"]); ?></p>
<p><strong>Nombre:</strong> <?php echo usuariosEscapar($usuario["nombre"]); ?></p>
<form method="post" action="">
    <button type="submit" name="confirmar" value="1">Confirmar borrado</button>
    <a href="/aplicacion/usuarios/verUsuario.php?cod_usuario=<?php echo (int)$usuario["cod_usuario"]; ?>">Cancelar</a>
</form>
<?php
}

?>
