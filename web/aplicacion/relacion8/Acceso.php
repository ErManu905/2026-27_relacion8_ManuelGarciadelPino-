<?php

class Acceso {

    // Variables de instancia
    private $validated;
    private $nickname;

    /** @var string Nombre del usuario registrado */
    private $userName;

    /** @var array Permisos del usuario */
    private $permissions;


    // Constructor
    public function __construct() {

        $this->validated = false;
        $this->nickname = "";
        $this->userName = "";
        $this->permissions = array();

        $this->readFromSession();

    }

    /**
     * Funcion privada para guardar la información en la sesión
     *
     * @return boolean Devuelve true si se ha podido hacer. False en cualquier otro caso
     */
    private function writeToSession():bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }

        if ($this->validated) {
            $_SESSION["acceso"]["validado"] = true;
            $_SESSION["acceso"]["nick"] = $this->nickname;
            $_SESSION["acceso"]["nombre"] = $this->userName;
            $_SESSION["acceso"]["permisos"] = $this->permissions;
        } else {
            $_SESSION["acceso"] = array("validado" => false);
        }

        return true;
    }

    /**
     * Función privada que recoje la información de la sesión
     *
     * @return boolean Devuelve true si se ha podido recoger
     */
    private function readFromSession():bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE ||
            !isset($_SESSION["acceso"]) ||
            !isset($_SESSION["acceso"]["validado"]) ||
            $_SESSION["acceso"]["validado"] == false) {

            $this->validated = false;
            $this->nickname = "";
            $this->userName = "";
            $this->permissions = array();

            return false;
        }

        if (!isset($_SESSION["acceso"]["nick"]) ||
            !isset($_SESSION["acceso"]["nombre"]) ||
            !isset($_SESSION["acceso"]["permisos"]) ||
            !is_string($_SESSION["acceso"]["nick"]) ||
            !is_string($_SESSION["acceso"]["nombre"]) ||
            !is_array($_SESSION["acceso"]["permisos"])) {

            $this->validated = false;
            $this->nickname = "";
            $this->userName = "";
            $this->permissions = array();

            return false;
        }

        $this->validated = true;
        $this->nickname = $_SESSION["acceso"]["nick"];
        $this->userName = $_SESSION["acceso"]["nombre"];
        $this->permissions = $_SESSION["acceso"]["permisos"];

        return true;
    }

    /**
     * Sirve para registrar un usuario en la aplicación. Almacena
     * los valores en las propiedades apropiadas y en la sesión 
     * para guardar en la sesión la información del usuario validado.
     *
     * @param string $nick nick del usuario a registrar
     * @param string $nombre nombre del usuario a registrar
     * @param array $permisos permisos del usuario a registrar
     * @return boolean Devuelve true si ha podido registrar el usuario
     */
    public function registrarUsuario(string $nickname, string $userName, array $permissions):bool
    {
        if (trim($nickname) == "" || session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }

        $this->validated = true;
        $this->nickname = $nickname;
        $this->userName = $userName;
        $this->permissions = $permissions;

        return $this->writeToSession();
    }


    /**
     * Elimina la información de registro de un usuario
     *
     * @return boolean Devuelve true si ha podido hacerlo
     */
    public function quitarRegistroUsuario():bool {
        $this->validated = false;
        $this->nickname = "";
        $this->userName = "";
        $this->permissions = array();

        return $this->writeToSession();
    }


    /**
     * Función que devuelve si hay o no un usuario registrado
     *
     * @return boolean Devuelve true si hay usuario registrado. False en caso contrario
     */
    public function hayUsuario():bool {
        return $this->validated;
    }


    /**
     * Función que devuelve si el usuario registrado tiene o no el permiso indicado
     *
     * @param integer $numero Numero de permiso a comprobar
     * @return bool Devuelve true si hay usuario registrado y tiene el permiso indicado
     */
    public function puedePermiso(int $number):bool {
        if (!$this->validated || $number < 1 || $number > 10) {
            return false;
        }

        return isset($this->permissions[$number]) && $this->permissions[$number] == true;
    }


    /*
     * Métodos get
     */

    /**
     * Devuelve el nick del usuario indicado o false si no hay usuario
     *
     * @return string|false
     */
    public function getNick():string|false
    {
        if (!$this->hayUsuario()) {
            return false;
        }

        return $this->nickname;
    }

    /**
     * Devuelve el nombre del usuario registrado o false si no hay usuario
     *
     * @return string|false
     */
    public function getNombre():string|false
    {
        if (!$this->hayUsuario()) {
            return false;
        }

        return $this->userName;
    }

}
