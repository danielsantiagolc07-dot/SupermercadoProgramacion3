<?php
session_start();
include("conexion.php");

// ── Guard: debe haber sesión y carrito con productos ──────────────────────
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_SESSION['carrito']) || empty($_SESSION['carrito'])) {
    header("Location: CarritoDeCompras.php");
    exit();
}

// ── Reconstruir productos del carrito ────────────────────────────────────
$items = [];
$total = 0;

foreach ($_SESSION['carrito'] as $id_producto => $cantidad) {
    $id  = (int)$id_producto;
    $sql = "SELECT * FROM productos WHERE id_producto = $id";
    $res = mysqli_query($conexion, $sql);
    if ($producto = mysqli_fetch_assoc($res)) {
        $subtotal = $producto['precio'] * $cantidad;
        $total   += $subtotal;
        $items[]  = [
            'nombre'   => $producto['nombre_producto'],
            'precio'   => $producto['precio'],
            'cantidad' => $cantidad,
            'subtotal' => $subtotal,
        ];
    }
}

// ── Datos del usuario logueado ───────────────────────────────────────────
$uid  = (int)$_SESSION['id_usuario'];
$uRes = mysqli_query($conexion, "SELECT * FROM usuarios WHERE id_usuario = $uid");
$user = mysqli_fetch_assoc($uRes);

// ════════════════════════════════════════════════════════════════════════════
//  WOMPI CONFIG  (reemplaza con tus llaves reales en producción)
//  Obtén tus llaves en https://comercios.wompi.co
// ════════════════════════════════════════════════════════════════════════════
$WOMPI_PUBLIC_KEY    = "pub_test_Krf1oIOn972DaU9UNHAX2xjkDWWPgiQc";
$WOMPI_INTEGRITY_KEY = "test_integrity_3Z7tuyiAdJN4bO6vF2BIX3ahNKlWD5bb";
$WOMPI_REDIRECT      = "https://sneezing-overspend-colony.ngrok-free.dev/ProyectoSupermercado/php/pago_resultado.php";

// Wompi recibe el total en CENTAVOS
$total_centavos = $total * 100;

// Referencia única por pedido
$referencia = "ELLIDER-" . $_SESSION['id_usuario'] . "-" . time();

// Firma de integridad SHA-256
$cadena_integridad = $referencia . (string)$total_centavos . "COP" . $WOMPI_INTEGRITY_KEY;
$signature         = hash('sha256', $cadena_integridad);

// Debug temporal - borra esto cuando funcione
echo "<pre style='background:#fff;padding:10px;font-size:12px'>";
echo "Referencia: " . $referencia . "\n";
echo "Total centavos: " . $total_centavos . "\n";
echo "Signature: " . $signature . "\n";
echo "</pre>";

// Referencia única por pedido
$referencia = "ELLIDER-" . $uid . "-" . time();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pago Seguro – El Líder</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Lato:wght@400;700&display=swap" rel="stylesheet">

    <!-- SDK de Wompi (widget de pago) -->
    <script src="https://checkout.wompi.co/widget.js"></script>

    <style>
        :root {
            --oro:      #d4a017;
            --oro-dark: #b8860b;
            --crema:    #f6f1dc;
            --blanco:   #ffffff;
            --gris:     #777;
            --borde:    #f0d46b;
            --texto:    #333;
        }

        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }

        body {
            font-family: 'Lato', Arial, sans-serif;
            background: var(--crema);
            min-height: 100vh;
            padding: 30px 16px 60px;
            color: var(--texto);
        }

        /* ── Header ── */
        .header {
            text-align: center;
            margin-bottom: 32px;
        }
        .header h1 {
            font-family: 'Playfair Display', serif;
            color: var(--oro-dark);
            font-size: 32px;
            letter-spacing: 2px;
        }
        .header p { color: var(--gris); font-size: 14px; margin-top: 4px; }

        /* ── Layout dos columnas ── */
        .layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            max-width: 900px;
            margin: 0 auto;
        }

        @media (max-width: 680px) {
            .layout { grid-template-columns: 1fr; }
        }

        /* ── Tarjeta genérica ── */
        .card {
            background: var(--blanco);
            border: 2px solid var(--borde);
            border-radius: 15px;
            padding: 28px 26px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            animation: subir 0.4s ease both;
        }
        .card:nth-child(2) { animation-delay: 0.1s; }

        @keyframes subir {
            from { opacity:0; transform:translateY(20px); }
            to   { opacity:1; transform:translateY(0); }
        }

        .card h2 {
            font-family: 'Playfair Display', serif;
            color: var(--oro-dark);
            font-size: 20px;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--borde);
        }

        /* ── Resumen del carrito ── */
        .item-fila {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 10px 0;
            border-bottom: 1px dashed #eee;
            font-size: 14px;
            gap: 8px;
        }
        .item-fila:last-of-type { border-bottom: none; }

        .item-nombre { font-weight: bold; color: #444; }
        .item-det    { color: var(--gris); font-size: 12.5px; margin-top: 2px; }
        .item-sub    { font-weight: bold; color: var(--oro-dark); white-space: nowrap; }

        .total-linea {
            display: flex;
            justify-content: space-between;
            margin-top: 18px;
            padding-top: 14px;
            border-top: 2px solid var(--borde);
            font-size: 18px;
            font-weight: bold;
        }
        .total-linea span:last-child { color: var(--oro-dark); }

        /* ── Formulario de datos ── */
        .input-group { margin-bottom: 16px; }
        .input-group label {
            display: block;
            font-weight: bold;
            color: #8b6508;
            font-size: 13px;
            margin-bottom: 6px;
        }
        .input-group input,
        .input-group select {
            width: 100%;
            padding: 11px 13px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            font-family: 'Lato', Arial, sans-serif;
            outline: none;
            transition: 0.25s;
            color: var(--texto);
        }
        .input-group input:focus,
        .input-group select:focus {
            border-color: var(--oro);
            box-shadow: 0 0 5px rgba(212,160,23,0.35);
        }
        .input-group input[readonly] {
            background: #fafafa;
            color: #888;
        }

        .fila-dos {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        /* ── Botón de pago ── */
        .btn-pagar {
            width: 100%;
            padding: 15px;
            background: var(--oro);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 17px;
            font-weight: bold;
            font-family: 'Lato', Arial, sans-serif;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .btn-pagar:hover {
            background: var(--oro-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(184,134,11,0.35);
        }
        .btn-pagar:active { transform: translateY(0); }

        .seguro-badge {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            color: #888;
            margin-top: 12px;
            justify-content: center;
        }

        .badge-wompi {
            display: inline-block;
            background: #00c853;
            color: white;
            font-size: 11px;
            font-weight: bold;
            padding: 2px 8px;
            border-radius: 20px;
        }

        /* ── Volver ── */
        .volver {
            display: block;
            text-align: center;
            margin-top: 24px;
            color: var(--oro-dark);
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
        }
        .volver:hover { text-decoration: underline; }
    </style>
</head>
<body>

<div class="header">
    <h1>EL LÍDER</h1>
    <p>Pago seguro · Finaliza tu compra</p>
</div>

<div class="layout">

    <!-- ══ Columna 1: Resumen ══ -->
    <div class="card">
        <h2>🛒 Resumen del pedido</h2>

        <?php foreach ($items as $item): ?>
        <div class="item-fila">
            <div>
                <div class="item-nombre"><?= htmlspecialchars($item['nombre']) ?></div>
                <div class="item-det">
                    <?= $item['cantidad'] ?> × $<?= number_format($item['precio']) ?>
                </div>
            </div>
            <div class="item-sub">$<?= number_format($item['subtotal']) ?></div>
        </div>
        <?php endforeach; ?>

        <div class="total-linea">
            <span>Total a pagar</span>
            <span>$<?= number_format($total) ?> COP</span>
        </div>
    </div>

    <!-- ══ Columna 2: Datos + Pago ══ -->
    <div class="card">
        <h2>📋 Datos de entrega</h2>

        <div class="fila-dos">
            <div class="input-group">
                <label>Nombre</label>
                <input type="text" id="nombre"
                       value="<?= htmlspecialchars($user['nombre'] . ' ' . $user['apellido']) ?>"
                       readonly>
            </div>
            <div class="input-group">
                <label>Teléfono</label>
                <input type="tel" id="telefono"
                       value="<?= htmlspecialchars($user['telefono'] ?? '') ?>"
                       placeholder="300 123 4567">
            </div>
        </div>

        <div class="input-group">
            <label>Correo electrónico</label>
            <input type="email" id="correo"
                   value="<?= htmlspecialchars($user['correo']) ?>"
                   readonly>
        </div>

        <div class="input-group">
            <label>Dirección de entrega</label>
            <input type="text" id="direccion"
                   value="<?= htmlspecialchars($user['direccion'] ?? '') ?>"
                   placeholder="Calle, número, barrio, ciudad">
        </div>

        <div class="input-group">
            <label>Notas adicionales (opcional)</label>
            <input type="text" id="notas" placeholder="Ej: Dejar en portería, apartamento 302…">
        </div>

        <!-- ══════════════════════════════════════════════════════════
             BOTÓN WOMPI
             El widget de Wompi abre automáticamente su modal de pago.
             Solo necesitas pasar: public-key, currency, amount-in-cents,
             reference (única por transacción) y redirect-url.
        ═══════════════════════════════════════════════════════════════ -->
    <?php
$url_wompi = "https://checkout.wompi.co/p/?public-key={$WOMPI_PUBLIC_KEY}&currency=COP&amount-in-cents={$total_centavos}&reference={$referencia}&signature:integrity={$signature}&redirect-url=" . urlencode($WOMPI_REDIRECT);
?>

<a href="<?= $url_wompi ?>" class="btn-pagar">
    🔒 Pagar $<?= number_format($total) ?> COP con Wompi
</a>
        <!-- Wompi renderiza su propio botón verde arriba.
             El botón de abajo es un placeholder visual para cuando
             estés en modo desarrollo sin el script activo. Puedes
             eliminarlo cuando Wompi esté configurado. -->
      

        <div class="seguro-badge">
    🔐 Serás redirigido al portal seguro de
    <span class="badge-wompi">WOMPI</span>
</div>
    </div>

</div>

<a class="volver" href="CarritoDeCompras.php">← Volver al carrito</a>

</body>
</html>
