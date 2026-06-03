<?php
$referencia      = "ELLIDER-3-1779870577";
$total_centavos  = 3550000;
$integrity_key   = "test_integrity_3Z7tuyiAdJN4bO6vF2BIX3ahNKlWD5bb";

$cadena    = $referencia . (string)$total_centavos . "COP" . $integrity_key;
$signature = hash('sha256', $cadena);

echo "Cadena usada: " . $cadena . "<br>";
echo "Firma: " . $signature;
?>