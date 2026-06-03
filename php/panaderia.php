<?php

include("conexion.php");

// CONSULTAR PRODUCTOS DE PANADERIA
$sql = "SELECT * FROM productos 
        WHERE id_categoria = 4";

$resultado = mysqli_query($conexion, $sql);

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panadería</title>

    <link rel="stylesheet" href="../css/fv.css">
</head>
<body>

    <h1>🥖 Panadería</h1>

    <div class="contenedor">

        <?php while($fila = mysqli_fetch_assoc($resultado)){ ?>

            <div class="producto">

            
                <!-- NOMBRE -->
                <h2><?php echo $fila['nombre_producto']; ?></h2>

                <!-- PRECIO -->
                <p class="precio">
                    $<?php echo number_format($fila['precio']); ?>
                </p>

                <!-- STOCK -->
                <p class="stock">
                    Stock disponible: <?php echo $fila['stock']; ?>
                </p>

                <!-- FORMULARIO -->
                <form action="agregar_carrito.php" method="POST">

                    <input type="hidden"
                           name="id_producto"
                           value="<?php echo $fila['id_producto']; ?>">

                    <!-- CANTIDAD -->
                    <label>Cantidad:</label><br>

                    <input type="number"
                           name="cantidad"
                           min="1"
                           max="<?php echo $fila['stock']; ?>"
                           value="1"
                           required>

                    <br>

                    <!-- BOTON -->
                    <button type="submit" class="btn">
                        Agregar al carrito
                    </button>

                </form>

            </div>

        <?php } ?>

    </div>

</body>
</html>