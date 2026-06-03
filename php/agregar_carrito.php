<?php

session_start();

// CREAR CARRITO SI NO EXISTE
if(!isset($_SESSION['carrito'])){
    $_SESSION['carrito'] = [];
}

// RECIBIR DATOS
$id_producto = $_POST['id_producto'];
$cantidad = $_POST['cantidad'];

// VALIDAR
if($cantidad <= 0){
    $cantidad = 1;
}

// AGREGAR PRODUCTO
if(isset($_SESSION['carrito'][$id_producto])){

    $_SESSION['carrito'][$id_producto] += $cantidad;

}else{

    $_SESSION['carrito'][$id_producto] = $cantidad;
}

// REDIRECCIONAR
header("Location: CarritoDeCompras.php");

?>