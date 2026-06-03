<?php

session_start();
include("conexion.php");

// CREAR CARRITO SI NO EXISTE
if(!isset($_SESSION['carrito'])){
    $_SESSION['carrito'] = [];
}

// ELIMINAR PRODUCTO
if(isset($_GET['eliminar'])){

    $idEliminar = $_GET['eliminar'];

    unset($_SESSION['carrito'][$idEliminar]);

    header("Location: CarritoDeCompras.php");
}

$total = 0;

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrito de Compras</title>

    <link rel="stylesheet" href="../css/CarritoDeCompras.css">
    <a href="pago.php" class="btn-pagar">💳 Proceder al pago</a>
</head>
<body>

<h1>🛒 Carrito de Compras</h1>

<?php

if(empty($_SESSION['carrito'])){

    echo "<p class='vacio'>El carrito está vacío.</p>";

}else{

?>

<table>

    <tr>
        <th>Producto</th>
        <th>Precio</th>
        <th>Cantidad</th>
        <th>Subtotal</th>
        <th>Acción</th>
    </tr>

    <?php

    foreach($_SESSION['carrito'] as $id_producto => $cantidad){

        $sql = "SELECT * FROM productos 
                WHERE id_producto = '$id_producto'";

        $resultado = mysqli_query($conexion, $sql);

        $producto = mysqli_fetch_assoc($resultado);

        $subtotal = $producto['precio'] * $cantidad;

        $total += $subtotal;

    ?>

    <tr>

        <td>
            <?php echo $producto['nombre_producto']; ?>
        </td>

        <td>
            $<?php echo number_format($producto['precio']); ?>
        </td>

        <td>
            <?php echo $cantidad; ?>
        </td>

        <td>
            $<?php echo number_format($subtotal); ?>
        </td>

        <td>
            <a class="btn-eliminar"
               href="CarritoDeCompras.php?eliminar=<?php echo $id_producto; ?>">
               Eliminar
            </a>
        </td>

    </tr>

    <?php } ?>

</table>

<div class="total">
    Total: $<?php echo number_format($total); ?>
</div>

<?php } ?>

</body>
</html>