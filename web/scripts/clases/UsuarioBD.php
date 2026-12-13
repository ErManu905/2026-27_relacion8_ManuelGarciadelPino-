<?php

/**
 * Modelo para trabajar con la tabla usuarios.
 * Las tablas ACL se gestionan desde ACLBD, no desde esta clase.
 */
class UsuarioBD
{
    private ?mysqli $connection = null;

    /** Abre la conexion con la base de datos. */
    public function __construct(string $server, string $user, string $password, string $database)
    {
        try {
            $this->connection = new mysqli($server, $user, $password, $database);

            if ($this->connection->connect_errno !== 0) {
                $this->connection = null;
                return;
            }

            $this->connection->set_charset("utf8mb4");
        } catch (mysqli_sql_exception $error) {
            $this->connection = null;
        }
    }

    /** Comprueba si hay conexion con MySQL. */
    public function hayConexion(): bool
    {
        return $this->connection !== null;
    }

    /** Cierra la conexion. */
    public function __destruct()
    {
        if ($this->connection !== null) {
            $this->connection->close();
        }
    }

    /** Devuelve usuarios aplicando filtros y ordenacion. */
    public function dameUsuarios(string $nick = "", string $provincia = "", string $borrado = "", string $orden = "nick"): array
    {
        $usuarios = [];

        if ($this->connection === null) {
            return $usuarios;
        }

        $consulta = "SELECT cod_usuario, nick, nombre, nif, direccion,
                            poblacion, provincia, cp, fecha_nacimiento,
                            borrado, foto
                     FROM usuarios
                     WHERE 1 = 1";

        // Los textos se escapan antes de incorporarlos a la consulta.
        if (trim($nick) !== "") {
            $nick = $this->connection->real_escape_string(trim($nick));
            $consulta .= " AND nick LIKE '%" . $nick . "%'";
        }

        if (trim($provincia) !== "") {
            $provincia = $this->connection->real_escape_string(trim($provincia));
            $consulta .= " AND provincia LIKE '%" . $provincia . "%'";
        }

        if ($borrado === "0" || $borrado === "1") {
            $consulta .= " AND borrado = " . (int)$borrado;
        }

        // Solo permitimos ordenar por estas columnas.
        $ordenes = [
            "nick" => "nick",
            "nombre" => "nombre",
            "provincia" => "provincia",
            "poblacion" => "poblacion",
            "cp" => "cp"
        ];

        if (!isset($ordenes[$orden])) {
            $orden = "nick";
        }

        $consulta .= " ORDER BY " . $ordenes[$orden];

        try {
            $resultado = $this->connection->query($consulta);

            if ($resultado === false) {
                return $usuarios;
            }

            while ($fila = $resultado->fetch_assoc()) {
                $usuarios[] = $fila;
            }

            $resultado->free();
        } catch (mysqli_sql_exception $error) {
            return $usuarios;
        }

        return $usuarios;
    }

    /** Busca un usuario por su codigo. */
    public function obtenerPorCodigo(int $codUsuario): array|false
    {
        if ($this->connection === null || $codUsuario <= 0) {
            return false;
        }

        $consulta = "SELECT cod_usuario, nick, nombre, nif, direccion,
                           poblacion, provincia, cp, fecha_nacimiento,
                           borrado, foto
                    FROM usuarios
                    WHERE cod_usuario = ?";

        try {
            $statement = $this->connection->prepare($consulta);
            if ($statement === false) {
                return false;
            }

            $statement->bind_param("i", $codUsuario);
            if (!$statement->execute()) {
                $statement->close();
                return false;
            }

            $statement->bind_result(
                $codigo, $nick, $nombre, $nif, $direccion,
                $poblacion, $provincia, $cp, $fecha, $borrado, $foto
            );

            if (!$statement->fetch()) {
                $statement->close();
                return false;
            }

            $usuario = [
                "cod_usuario" => (int)$codigo,
                "nick" => $nick,
                "nombre" => $nombre,
                "nif" => $nif,
                "direccion" => $direccion,
                "poblacion" => $poblacion,
                "provincia" => $provincia,
                "cp" => $cp,
                "fecha_nacimiento" => $fecha,
                "borrado" => (int)$borrado,
                "foto" => $foto
            ];

            $statement->close();
            return $usuario;
        } catch (mysqli_sql_exception $error) {
            return false;
        }
    }

    /** Busca un usuario por su nick. */
    public function obtenerPorNick(string $nick): array|false
    {
        if ($this->connection === null) {
            return false;
        }

        $nick = mb_strtolower(trim($nick), "UTF-8");

        try {
            $statement = $this->connection->prepare(
                "SELECT cod_usuario, nick, nombre, nif, direccion,
                        poblacion, provincia, cp, fecha_nacimiento,
                        borrado, foto
                 FROM usuarios WHERE nick = ?"
            );

            if ($statement === false) {
                return false;
            }

            $statement->bind_param("s", $nick);
            if (!$statement->execute()) {
                $statement->close();
                return false;
            }

            $statement->bind_result(
                $codigo, $nickDB, $nombre, $nif, $direccion,
                $poblacion, $provincia, $cp, $fecha, $borrado, $foto
            );

            if (!$statement->fetch()) {
                $statement->close();
                return false;
            }

            $usuario = [
                "cod_usuario" => (int)$codigo,
                "nick" => $nickDB,
                "nombre" => $nombre,
                "nif" => $nif,
                "direccion" => $direccion,
                "poblacion" => $poblacion,
                "provincia" => $provincia,
                "cp" => $cp,
                "fecha_nacimiento" => $fecha,
                "borrado" => (int)$borrado,
                "foto" => $foto
            ];

            $statement->close();
            return $usuario;
        } catch (mysqli_sql_exception $error) {
            return false;
        }
    }

    /** Comprueba si ya existe un nick en la tabla usuarios. */
    public function existeNick(string $nick): bool
    {
        if ($this->connection === null) {
            return false;
        }

        $nick = mb_strtolower(trim($nick), "UTF-8");

        try {
            $statement = $this->connection->prepare(
                "SELECT cod_usuario FROM usuarios WHERE nick = ?"
            );

            if ($statement === false) {
                return false;
            }

            $statement->bind_param("s", $nick);
            if (!$statement->execute()) {
                $statement->close();
                return false;
            }

            $statement->store_result();
            $existe = $statement->num_rows > 0;
            $statement->close();

            return $existe;
        } catch (mysqli_sql_exception $error) {
            return false;
        }
    }

    /** Inserta un usuario y devuelve su codigo nuevo. */
    public function insertarUsuario(array $datos): int|false
    {
        if ($this->connection === null) {
            return false;
        }

        $nick = mb_strtolower(trim($datos["nick"]), "UTF-8");
        $nombre = mb_substr(trim($datos["nombre"]), 0, 50, "UTF-8");
        $nif = mb_substr(trim($datos["nif"]), 0, 10, "UTF-8");
        $direccion = mb_substr(trim($datos["direccion"]), 0, 50, "UTF-8");
        $poblacion = mb_substr(trim($datos["poblacion"]), 0, 30, "UTF-8");
        $provincia = mb_substr(trim($datos["provincia"]), 0, 30, "UTF-8");
        $cp = mb_substr(trim($datos["cp"]), 0, 5, "UTF-8");
        $fecha = ($datos["fecha_nacimiento"] === "") ? null : $datos["fecha_nacimiento"];
        $foto = mb_substr($datos["foto"], 0, 50, "UTF-8");

        try {
            $statement = $this->connection->prepare(
                "INSERT INTO usuarios
                (nick, nombre, nif, direccion, poblacion, provincia, cp,
                 fecha_nacimiento, borrado, foto)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?)"
            );

            if ($statement === false) {
                return false;
            }

            $statement->bind_param(
                "sssssssss",
                $nick, $nombre, $nif, $direccion, $poblacion,
                $provincia, $cp, $fecha, $foto
            );

            if (!$statement->execute()) {
                $statement->close();
                return false;
            }

            $codigo = $this->connection->insert_id;
            $statement->close();

            return (int)$codigo;
        } catch (mysqli_sql_exception $error) {
            return false;
        }
    }

    /** Modifica los datos personales, pero nunca el nick. */
    public function modificarUsuario(int $codUsuario, array $datos): bool
    {
        if ($this->connection === null || $codUsuario <= 0) {
            return false;
        }

        $nombre = mb_substr(trim($datos["nombre"]), 0, 50, "UTF-8");
        $nif = mb_substr(trim($datos["nif"]), 0, 10, "UTF-8");
        $direccion = mb_substr(trim($datos["direccion"]), 0, 50, "UTF-8");
        $poblacion = mb_substr(trim($datos["poblacion"]), 0, 30, "UTF-8");
        $provincia = mb_substr(trim($datos["provincia"]), 0, 30, "UTF-8");
        $cp = mb_substr(trim($datos["cp"]), 0, 5, "UTF-8");
        $fecha = ($datos["fecha_nacimiento"] === "") ? null : $datos["fecha_nacimiento"];
        $foto = mb_substr($datos["foto"], 0, 50, "UTF-8");

        try {
            $statement = $this->connection->prepare(
                "UPDATE usuarios
                 SET nombre = ?, nif = ?, direccion = ?, poblacion = ?,
                     provincia = ?, cp = ?, fecha_nacimiento = ?, foto = ?
                 WHERE cod_usuario = ?"
            );

            if ($statement === false) {
                return false;
            }

            $statement->bind_param(
                "ssssssssi",
                $nombre, $nif, $direccion, $poblacion,
                $provincia, $cp, $fecha, $foto, $codUsuario
            );

            $success = $statement->execute();
            $statement->close();
            return $success;
        } catch (mysqli_sql_exception $error) {
            return false;
        }
    }

    /** Realiza el borrado logico en la tabla usuarios. */
    public function setBorrado(int $codUsuario, bool $borrado): bool
    {
        if ($this->connection === null || $codUsuario <= 0) {
            return false;
        }

        $estado = $borrado ? 1 : 0;

        try {
            $statement = $this->connection->prepare(
                "UPDATE usuarios SET borrado = ? WHERE cod_usuario = ?"
            );

            if ($statement === false) {
                return false;
            }

            $statement->bind_param("ii", $estado, $codUsuario);
            $success = $statement->execute();
            $statement->close();
            return $success;
        } catch (mysqli_sql_exception $error) {
            return false;
        }
    }
}

?>
