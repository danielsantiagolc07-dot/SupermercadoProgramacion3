<?php
$referencia     = "TEST-" . time();
$total_centavos = 5000000;
$integrity_key  = "test_integrity_3Z7tuyiAdJN4bO6vF2BIX3ahNKlWD5bb";
$public_key     = "pub_test_Krf1oIOn972DaU9UNHAX2xjkDWWPgiQc";
$redirect       = "https://sneezing-overspend-colony.ngrok-free.dev/ProyectoSupermercado/php/pago_resultado.php";

$cadena    = $referencia . (string)$total_centavos . "COP" . $integrity_key;
$signature = hash('sha256', $cadena);

// Redirigir directo al checkout de Wompi
$url = "https://checkout.wompi.co/p/?public-key={$public_key}&currency=COP&amount-in-cents={$total_centavos}&reference={$referencia}&signature:integrity={$signature}&redirect-url=" . urlencode($redirect);
?>
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body>
    <p>Referencia: <?= $referencia ?></p>
    <p>Firma: <?= $signature ?></p>
    <a href="<?= $url ?>" style="
        display:inline-block;
        padding:14px 28px;
        background:#00c853;
        color:white;
        text-decoration:none;
        border-radius:8px;
        font-size:16px;
        font-family:Arial;
        font-weight:bold;
        margin-top:20px">
        💳 Pagar con Wompi
    </a>
</body>
</html>