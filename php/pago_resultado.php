<?php
session_start();
include("conexion.php");

// ── Guard ────────────────────────────────────────────────────────────────
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit();
}

// ════════════════════════════════════════════════════════════════════════
//  Wompi redirige aquí con estos parámetros GET:
//    id            → ID de la transacción en Wompi
//    reference     → tu referencia (ELLIDER-uid-timestamp)
//    amount        → monto en centavos
//    currency      → COP
//    status        → APPROVED | DECLINED | VOIDED | ERROR
// ════════════════════════════════════════════════════════════════════════

$transaccion_id = $_GET['id']        ?? '';
$referencia     = $_GET['reference'] ?? '';
$status         = $_GET['status']    ?? '';
$monto          = isset($_GET['amount']) ? (int)$_GET['amount'] / 100 : 0;

// ── Si el pago fue aprobado → guardar pedido y limpiar carrito ───────────
$pedido_id = null;

if ($status === 'APPROVED' && !empty($referencia)) {

    $uid = (int)$_SESSION['id_usuario'];
    $ref = mysqli_real_escape_string($conexion, $referencia);
    $tid = mysqli_real_escape_string($conexion, $transaccion_id);

    // 1. Crear registro en tabla pedidos
    $sqlPedido = "INSERT INTO pedidos
                    (id_usuario, referencia_pago, transaccion_id, total, estado, fecha)
                  VALUES
                    ($uid, '$ref', '$tid', $monto, 'pagado', NOW())";

    if (mysqli_query($conexion, $sqlPedido)) {
        $pedido_id = mysqli_insert_id($conexion);

        // 2. Guardar detalle de cada producto
        if (isset($_SESSION['carrito'])) {
            foreach ($_SESSION['carrito'] as $id_producto => $cantidad) {
                $idp = (int)$id_producto;
                $res = mysqli_query($conexion, "SELECT precio FROM productos WHERE id_producto = $idp");
                if ($p = mysqli_fetch_assoc($res)) {
                    $precio_u  = $p['precio'];
                    $subtotal  = $precio_u * $cantidad;
                    mysqli_query($conexion,
                        "INSERT INTO detalle_pedido (id_pedido, id_producto, cantidad, precio_unitario, subtotal)
                         VALUES ($pedido_id, $idp, $cantidad, $precio_u, $subtotal)"
                    );
                }
            }
            // 3. Vaciar carrito
            $_SESSION['carrito'] = [];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resultado de Pago – El Líder</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Lato:wght@400;700&display=swap" rel="stylesheet">

    <style>
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }

        body {
            font-family: 'Lato', Arial, sans-serif;
            background: #f6f1dc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .card {
            background: white;
            border: 2px solid #f0d46b;
            border-radius: 15px;
            padding: 48px 44px;
            max-width: 460px;
            width: 100%;
            text-align: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            animation: aparecer 0.5s ease;
        }

        @keyframes aparecer {
            from { opacity:0; transform:scale(0.95); }
            to   { opacity:1; transform:scale(1); }
        }

        .icono { font-size: 64px; margin-bottom: 16px; }

        h1 {
            font-family: 'Playfair Display', serif;
            color: #b8860b;
            font-size: 26px;
            margin-bottom: 10px;
        }

        .estado {
            display: inline-block;
            padding: 6px 18px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 20px;
        }
        .estado.aprobado { background: #e6f9ee; color: #1e7e34; border: 1px solid #a0d9b0; }
        .estado.fallido  { background: #fff0f0; color: #c0392b; border: 1px solid #f5b8b8; }
        .estado.otro     { background: #fff8e1; color: #8b6508; border: 1px solid #f0d46b;  }

        .detalle {
            background: #fafafa;
            border: 1px dashed #ddd;
            border-radius: 10px;
            padding: 16px 20px;
            margin-bottom: 24px;
            text-align: left;
        }
        .detalle p { font-size: 13.5px; color: #555; margin-bottom: 6px; }
        .detalle p:last-child { margin-bottom: 0; }
        .detalle strong { color: #333; }

        .btn {
            display: inline-block;
            padding: 13px 28px;
            background: #d4a017;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: bold;
            font-size: 15px;
            transition: 0.3s;
            margin: 6px;
        }
        .btn:hover { background: #b8860b; transform: translateY(-2px); }

        .btn-sec {
            background: transparent;
            color: #b8860b;
            border: 2px solid #d4a017;
        }
        .btn-sec:hover { background: #fef7e0; transform: translateY(-2px); }
    </style>
</head>
<body>
<div class="card">

    <?php if ($status === 'APPROVED'): ?>

        <div class="icono">✅</div>
        <h1>¡Pago exitoso!</h1>
        <span class="estado aprobado">APROBADO</span>

        <div class="detalle">
            <?php if ($pedido_id): ?>
            <p><strong>Pedido #:</strong> <?= $pedido_id ?></p>
            <?php endif; ?>
            <p><strong>Referencia:</strong> <?= htmlspecialchars($referencia) ?></p>
            <p><strong>Total pagado:</strong> $<?= number_format($monto) ?> COP</p>
            <p><strong>ID transacción:</strong> <?= htmlspecialchars($transaccion_id) ?></p>
        </div>

        <p style="color:#666;font-size:14px;margin-bottom:22px;">
            Recibirás un correo de confirmación. Tu pedido está siendo preparado. 🎉
        </p>

        <a href="productos.php" class="btn">Seguir comprando</a>

    <?php elseif ($status === 'DECLINED'): ?>

        <div class="icono">❌</div>
        <h1>Pago rechazado</h1>
        <span class="estado fallido">RECHAZADO</span>

        <div class="detalle">
            <p><strong>Referencia:</strong> <?= htmlspecialchars($referencia) ?></p>
            <p>Tu pago no pudo procesarse. Verifica los datos de tu tarjeta e intenta de nuevo.</p>
        </div>

        <a href="pago.php" class="btn">Intentar de nuevo</a>
        <a href="CarritoDeCompras.php" class="btn btn-sec">Ver carrito</a>

    <?php else: ?>

        <div class="icono">⚠️</div>
        <h1>Estado pendiente</h1>
        <span class="estado otro"><?= htmlspecialchars(strtoupper($status ?: 'DESCONOCIDO')) ?></span>

        <div class="detalle">
            <p><strong>Referencia:</strong> <?= htmlspecialchars($referencia) ?></p>
            <p>Tu pago está siendo procesado. Te notificaremos por correo en breve.</p>
        </div>

        <a href="../inicio.html" class="btn">Ir al inicio</a>

    <?php endif; ?>

</div>
</body>
</html>
