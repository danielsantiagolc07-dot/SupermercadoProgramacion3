<?php

$servidor = "localhost";
$usuario = "root";
$password = "1234";
$bd = "supermercado";

$conexion = mysqli_connect($servidor, $usuario, $password, $bd);

if (!$conexion) {
    die("<p style='color:red;font-family:Arial;padding:20px'>
         ❌ Error de conexión a la base de datos: " . mysqli_connect_error() . "
         <br>Verifica los datos en conexion.php
         </p>");
}

mysqli_set_charset($conexion, "utf8");
?>
