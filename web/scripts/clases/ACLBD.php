<?php

require_once(dirname(__FILE__) . "/ACLBase.php");

/**
 * ACL que guarda los usuarios y los roles en una base de datos MySQL.
 * Mantiene los mismos métodos que ACLBase y ACLArray.
 */
class ACLBD extends ACLBase
{
    private ?mysqli $connection = null;
    private bool $connectionAvailable = false;

    /**
     * Abre la conexión con la base de datos.
     */
    public function __construct(string $server, string $user, string $password, string $database)
    {
        try {
            $this->connection = new mysqli($server, $user, $password, $database);

            if ($this->connection->connect_errno !== 0) {
                $this->connection = null;
                return;
            }

            if (!$this->connection->set_charset("utf8mb4")) {
                $this->connection->close();
                $this->connection = null;
                return;
            }

            $this->connectionAvailable = true;
        } catch (mysqli_sql_exception $error) {
            $this->connection = null;
            $this->connectionAvailable = false;
        }
    }

    /**
     * Comprueba si la conexión con MySQL está disponible.
     */
    public function hayConexion(): bool
    {
        return $this->connectionAvailable && $this->connection !== null;
    }

    /**
     * Cierra la conexión cuando se destruye el objeto.
     */
    public function __destruct()
    {
        if ($this->connection !== null) {
            $this->connection->close();
        }
    }

    /**
     * Prepara una consulta SQL.
     * Devuelve false si no hay conexión o si la consulta no se puede preparar.
     */
    private function prepareQuery(string $sql): mysqli_stmt|false
    {
        if (!$this->connectionAvailable || $this->connection === null) {
            return false;
        }

        try {
            return $this->connection->prepare($sql);
        } catch (mysqli_sql_exception $error) {
            return false;
        }
    }

    /**
     * Ejecuta una consulta preparada.
     */
    private function executeQuery(mysqli_stmt $statement): bool
    {
        try {
            return $statement->execute();
        } catch (mysqli_sql_exception $error) {
            return false;
        }
    }

    /**
     * Normaliza el nombre de un rol.
     */
    private function normalizeRoleName(string $name): string
    {
        $name = trim($name);
        $name = mb_strtolower($name, "UTF-8");
        return mb_substr($name, 0, 30, "UTF-8");
    }

    /**
     * Añade un rol a la ACL.
     * Las claves del array de permisos van del 1 al 10.
     */
    public function anadirRole(string $nombre, array $permisos = []): bool
    {
        $nombre = $this->normalizeRoleName($nombre);

        if ($nombre === "" || !$this->connectionAvailable) {
            return false;
        }

        if ($this->existeNombreRole($nombre)) {
            return false;
        }

        // Si un permiso no aparece en el array, se guarda como 0.
        $rolePermissions = [];

        for ($number = 1; $number <= 10; $number++) {
            $rolePermissions[$number] = 0;

            if (isset($permisos[$number]) && $permisos[$number]) {
                $rolePermissions[$number] = 1;
            }
        }

        $statement = $this->prepareQuery(
            "INSERT INTO acl_roles
            (nombre, perm1, perm2, perm3, perm4, perm5,
             perm6, perm7, perm8, perm9, perm10)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        if ($statement === false) {
            return false;
        }

        $perm1 = $rolePermissions[1];
        $perm2 = $rolePermissions[2];
        $perm3 = $rolePermissions[3];
        $perm4 = $rolePermissions[4];
        $perm5 = $rolePermissions[5];
        $perm6 = $rolePermissions[6];
        $perm7 = $rolePermissions[7];
        $perm8 = $rolePermissions[8];
        $perm9 = $rolePermissions[9];
        $perm10 = $rolePermissions[10];

        $statement->bind_param(
            "siiiiiiiiii",
            $nombre,
            $perm1,
            $perm2,
            $perm3,
            $perm4,
            $perm5,
            $perm6,
            $perm7,
            $perm8,
            $perm9,
            $perm10
        );

        $success = $this->executeQuery($statement);
        $statement->close();

        return $success;
    }

    /**
     * Comprueba si ya existe un rol con ese nombre.
     */
    private function existeNombreRole(string $role): bool
    {
        return $this->getCodRole($role) !== false;
    }

    /**
     * Obtiene el código de un rol a partir de su nombre.
     */
    public function getCodRole(string $nombre): int|false
    {
        if (!$this->connectionAvailable) {
            return false;
        }

        $nombre = $this->normalizeRoleName($nombre);

        if ($nombre === "") {
            return false;
        }

        $statement = $this->prepareQuery(
            "SELECT cod_acl_role FROM acl_roles WHERE nombre = ?"
        );

        if ($statement === false) {
            return false;
        }

        $statement->bind_param("s", $nombre);

        if (!$this->executeQuery($statement)) {
            $statement->close();
            return false;
        }

        $statement->bind_result($roleCode);
        $found = $statement->fetch();
        $statement->close();

        if ($found !== true) {
            return false;
        }

        return (int)$roleCode;
    }

    /**
     * Comprueba si existe un rol por su código.
     */
    public function existeRole(int $codRole): bool
    {
        if (!$this->connectionAvailable || $codRole <= 0) {
            return false;
        }

        $statement = $this->prepareQuery(
            "SELECT cod_acl_role FROM acl_roles WHERE cod_acl_role = ?"
        );

        if ($statement === false) {
            return false;
        }

        $statement->bind_param("i", $codRole);

        if (!$this->executeQuery($statement)) {
            $statement->close();
            return false;
        }

        $statement->bind_result($foundCode);
        $found = $statement->fetch();
        $statement->close();

        return $found === true;
    }

    /**
     * Devuelve los diez permisos de un rol o false si no existe.
     */
    public function getPermisosRole(int $codRole): array|false
    {
        if (!$this->connectionAvailable || !$this->existeRole($codRole)) {
            return false;
        }

        $statement = $this->prepareQuery(
            "SELECT perm1, perm2, perm3, perm4, perm5,
                    perm6, perm7, perm8, perm9, perm10
             FROM acl_roles
             WHERE cod_acl_role = ?"
        );

        if ($statement === false) {
            return false;
        }

        $statement->bind_param("i", $codRole);

        if (!$this->executeQuery($statement)) {
            $statement->close();
            return false;
        }

        $statement->bind_result(
            $perm1,
            $perm2,
            $perm3,
            $perm4,
            $perm5,
            $perm6,
            $perm7,
            $perm8,
            $perm9,
            $perm10
        );

        $found = $statement->fetch();
        $statement->close();

        if ($found !== true) {
            return false;
        }

        // Se conservan las claves del 1 al 10, igual que en ACLArray.
        return [
            1 => (bool)$perm1,
            2 => (bool)$perm2,
            3 => (bool)$perm3,
            4 => (bool)$perm4,
            5 => (bool)$perm5,
            6 => (bool)$perm6,
            7 => (bool)$perm7,
            8 => (bool)$perm8,
            9 => (bool)$perm9,
            10 => (bool)$perm10
        ];
    }

    /**
     * Comprueba si un rol tiene un permiso concreto.
     */
    public function getPermisoRole(int $codRole, int $numero): bool
    {
        if ($numero < 1 || $numero > 10) {
            return false;
        }

        $permissions = $this->getPermisosRole($codRole);

        if ($permissions === false) {
            return false;
        }

        return $permissions[$numero];
    }

    /**
     * Añade un usuario a la ACL.
     * La contraseña se guarda con SHA1, como en la clase ACLBD facilitada.
     */
    public function anadirUsuario(string $nombre, string $nick, string $contrasena, int $codRole): bool
    {
        if (!$this->connectionAvailable || !$this->existeRole($codRole)) {
            return false;
        }

        $nick = mb_strtolower(trim($nick), "UTF-8");
        $nick = mb_substr($nick, 0, 50, "UTF-8");
        $nombre = mb_substr($nombre, 0, 50, "UTF-8");

        if ($nick === "" || $contrasena === "" || $this->existeUsuario($nick)) {
            return false;
        }

        // Se utiliza SHA1 porque es el algoritmo activo en la clase ACLBD facilitada.
        $passwordHash = sha1($contrasena);

        $statement = $this->prepareQuery(
            "INSERT INTO acl_usuarios
            (nick, nombre, contrasenia, cod_acl_role, borrado)
            VALUES (?, ?, ?, ?, 0)"
        );

        if ($statement === false) {
            return false;
        }

        $statement->bind_param("sssi", $nick, $nombre, $passwordHash, $codRole);

        $success = $this->executeQuery($statement);
        $statement->close();

        return $success;
    }

    /**
     * Obtiene el código ACL de un usuario a partir de su nick.
     */
    public function getCodUsuario(string $nick): int|false
    {
        if (!$this->connectionAvailable) {
            return false;
        }

        $nick = mb_strtolower(trim($nick), "UTF-8");
        $nick = mb_substr($nick, 0, 50, "UTF-8");

        if ($nick === "") {
            return false;
        }

        $statement = $this->prepareQuery(
            "SELECT cod_acl_usuario FROM acl_usuarios WHERE nick = ?"
        );

        if ($statement === false) {
            return false;
        }

        $statement->bind_param("s", $nick);

        if (!$this->executeQuery($statement)) {
            $statement->close();
            return false;
        }

        $statement->bind_result($userCode);
        $found = $statement->fetch();
        $statement->close();

        if ($found !== true) {
            return false;
        }

        return (int)$userCode;
    }

    /**
     * Comprueba si existe un usuario por su código ACL.
     */
    public function existeCodUsuario(int $codUsuario): bool
    {
        if (!$this->connectionAvailable || $codUsuario <= 0) {
            return false;
        }

        $statement = $this->prepareQuery(
            "SELECT cod_acl_usuario FROM acl_usuarios WHERE cod_acl_usuario = ?"
        );

        if ($statement === false) {
            return false;
        }

        $statement->bind_param("i", $codUsuario);

        if (!$this->executeQuery($statement)) {
            $statement->close();
            return false;
        }

        $statement->bind_result($foundCode);
        $found = $statement->fetch();
        $statement->close();

        return $found === true;
    }

    /**
     * Comprueba si existe un usuario con ese nick.
     */
    public function existeUsuario(string $nick): bool
    {
        return $this->getCodUsuario($nick) !== false;
    }

    /**
     * Comprueba el nick, la contraseña y el estado de borrado del usuario.
     */
    public function esValido(string $nick, string $contrasena): bool
    {
        if ($contrasena === "") {
            return false;
        }

        $userCode = $this->getCodUsuario($nick);

        if ($userCode === false || $this->getBorrado($userCode)) {
            return false;
        }

        $statement = $this->prepareQuery(
            "SELECT contrasenia FROM acl_usuarios WHERE cod_acl_usuario = ?"
        );

        if ($statement === false) {
            return false;
        }

        $statement->bind_param("i", $userCode);

        if (!$this->executeQuery($statement)) {
            $statement->close();
            return false;
        }

        $statement->bind_result($passwordHash);
        $found = $statement->fetch();
        $statement->close();

        if ($found !== true) {
            return false;
        }

        // Se compara con SHA1, igual que al crear y modificar la contraseña.
        return hash_equals($passwordHash, sha1($contrasena));
    }

    /**
     * Comprueba si un usuario tiene un permiso concreto.
     */
    public function getPermiso(int $codUsuario, int $numero): bool
    {
        if ($numero < 1 || $numero > 10) {
            return false;
        }

        if (!$this->existeCodUsuario($codUsuario) || $this->getBorrado($codUsuario)) {
            return false;
        }

        $codRole = $this->getUsuarioRole($codUsuario);

        if ($codRole === false) {
            return false;
        }

        return $this->getPermisoRole($codRole, $numero);
    }

    /**
     * Devuelve los permisos del rol asignado a un usuario.
     */
    public function getPermisos(int $codUsuario): array|false
    {
        if (!$this->existeCodUsuario($codUsuario) || $this->getBorrado($codUsuario)) {
            return false;
        }

        $codRole = $this->getUsuarioRole($codUsuario);

        if ($codRole === false) {
            return false;
        }

        return $this->getPermisosRole($codRole);
    }

    /**
     * Devuelve el nombre de un usuario.
     */
    public function getNombre(int $codUsuario): string|false
    {
        if (!$this->existeCodUsuario($codUsuario)) {
            return false;
        }

        $statement = $this->prepareQuery(
            "SELECT nombre FROM acl_usuarios WHERE cod_acl_usuario = ?"
        );

        if ($statement === false) {
            return false;
        }

        $statement->bind_param("i", $codUsuario);

        if (!$this->executeQuery($statement)) {
            $statement->close();
            return false;
        }

        $statement->bind_result($name);
        $found = $statement->fetch();
        $statement->close();

        if ($found !== true) {
            return false;
        }

        return $name;
    }

    /**
     * Devuelve el estado de borrado lógico del usuario.
     * True significa que está borrado; false significa que no lo está.
     */
    public function getBorrado(int $codUsuario): bool
    {
        if (!$this->existeCodUsuario($codUsuario)) {
            return false;
        }

        $statement = $this->prepareQuery(
            "SELECT borrado FROM acl_usuarios WHERE cod_acl_usuario = ?"
        );

        if ($statement === false) {
            return false;
        }

        $statement->bind_param("i", $codUsuario);

        if (!$this->executeQuery($statement)) {
            $statement->close();
            return false;
        }

        $statement->bind_result($deleted);
        $found = $statement->fetch();
        $statement->close();

        if ($found !== true) {
            return false;
        }

        return (bool)$deleted;
    }

    /**
     * Devuelve el código del rol asignado a un usuario.
     */
    public function getUsuarioRole(int $codUsuario): int|false
    {
        if (!$this->existeCodUsuario($codUsuario)) {
            return false;
        }

        $statement = $this->prepareQuery(
            "SELECT cod_acl_role FROM acl_usuarios WHERE cod_acl_usuario = ?"
        );

        if ($statement === false) {
            return false;
        }

        $statement->bind_param("i", $codUsuario);

        if (!$this->executeQuery($statement)) {
            $statement->close();
            return false;
        }

        $statement->bind_result($roleCode);
        $found = $statement->fetch();
        $statement->close();

        if ($found !== true) {
            return false;
        }

        return (int)$roleCode;
    }

    /**
     * Cambia el nombre de un usuario.
     */
    public function setNombre(int $codUsuario, string $nombre): bool
    {
        if (!$this->existeCodUsuario($codUsuario)) {
            return false;
        }

        $nombre = mb_substr($nombre, 0, 50, "UTF-8");

        $statement = $this->prepareQuery(
            "UPDATE acl_usuarios SET nombre = ? WHERE cod_acl_usuario = ?"
        );

        if ($statement === false) {
            return false;
        }

        $statement->bind_param("si", $nombre, $codUsuario);
        $success = $this->executeQuery($statement);
        $statement->close();

        return $success;
    }

    /**
     * Cambia la contraseña de un usuario.
     */
    public function setContrasenia(int $codUsuario, string $contrasenia): bool
    {
        if (!$this->existeCodUsuario($codUsuario) || $contrasenia === "") {
            return false;
        }

        // Se utiliza SHA1, igual que en anadirUsuario().
        $passwordHash = sha1($contrasenia);

        $statement = $this->prepareQuery(
            "UPDATE acl_usuarios SET contrasenia = ? WHERE cod_acl_usuario = ?"
        );

        if ($statement === false) {
            return false;
        }

        $statement->bind_param("si", $passwordHash, $codUsuario);
        $success = $this->executeQuery($statement);
        $statement->close();

        return $success;
    }

    /**
     * Cambia el estado de borrado lógico de un usuario.
     */
    public function setBorrado(int $codUsuario, bool $borrado): bool
    {
        if (!$this->existeCodUsuario($codUsuario)) {
            return false;
        }

        $deleted = $borrado ? 1 : 0;

        $statement = $this->prepareQuery(
            "UPDATE acl_usuarios SET borrado = ? WHERE cod_acl_usuario = ?"
        );

        if ($statement === false) {
            return false;
        }

        $statement->bind_param("ii", $deleted, $codUsuario);
        $success = $this->executeQuery($statement);
        $statement->close();

        return $success;
    }

    /**
     * Asigna un rol a un usuario.
     */
    public function setUsuarioRole(int $codUsuario, int $role): bool
    {
        if (!$this->existeCodUsuario($codUsuario) || !$this->existeRole($role)) {
            return false;
        }

        $statement = $this->prepareQuery(
            "UPDATE acl_usuarios SET cod_acl_role = ? WHERE cod_acl_usuario = ?"
        );

        if ($statement === false) {
            return false;
        }

        $statement->bind_param("ii", $role, $codUsuario);
        $success = $this->executeQuery($statement);
        $statement->close();

        return $success;
    }

    /**
     * Devuelve un array con el código de cada usuario y su nick.
     */
    public function dameUsuarios(): array
    {
        $users = [];

        if (!$this->connectionAvailable) {
            return $users;
        }

        $statement = $this->prepareQuery(
            "SELECT cod_acl_usuario, nick FROM acl_usuarios ORDER BY cod_acl_usuario"
        );

        if ($statement === false || !$this->executeQuery($statement)) {
            if ($statement !== false) {
                $statement->close();
            }
            return $users;
        }

        $statement->bind_result($userCode, $nick);

        while ($statement->fetch()) {
            $users[(int)$userCode] = $nick;
        }

        $statement->close();

        return $users;
    }

    /**
     * Devuelve un array con el código de cada rol y su nombre.
     */
    public function dameRoles(): array
    {
        $roles = [];

        if (!$this->connectionAvailable) {
            return $roles;
        }

        $statement = $this->prepareQuery(
            "SELECT cod_acl_role, nombre FROM acl_roles ORDER BY cod_acl_role"
        );

        if ($statement === false || !$this->executeQuery($statement)) {
            if ($statement !== false) {
                $statement->close();
            }
            return $roles;
        }

        $statement->bind_result($roleCode, $roleName);

        while ($statement->fetch()) {
            $roles[(int)$roleCode] = $roleName;
        }

        $statement->close();

        return $roles;
    }
}

?>
