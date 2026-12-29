<?php
// Khusus TES LOKAL (kunci uji, jangan dipakai di server). Jalankan: php sign-test.php
$pair = sodium_crypto_sign_seed_keypair(hash('sha256', 'kunci-tes-lokal-gmi', true));

$body = json_decode(file_get_contents(__DIR__ . '/body.json'), true, 512, JSON_THROW_ON_ERROR);

function urutkan(array &$a): void {
    foreach ($a as &$v) if (is_array($v)) urutkan($v);
    if (!array_is_list($a)) ksort($a, SORT_STRING);
}
urutkan($body);
$json = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

$ts = time();
$teks = implode("\n", ['POST', '/api/integrasi/v1/external-warehouse-instructions', $ts, $json]);
$sig = base64_encode(sodium_crypto_sign_detached($teks, sodium_crypto_sign_secretkey($pair)));

echo "Isi .env:\nEXTERNAL_WAREHOUSE_PUBLIC_KEYS='{\"test-postman\":\"" . base64_encode(sodium_crypto_sign_publickey($pair)) . "\"}'\n\n";
echo "Headers:\nContent-Type: application/json\nAccept: application/json\nX-Key-ID: test-postman\n";
echo "X-Request-ID: " . bin2hex(random_bytes(8)) . "\nX-Timestamp: $ts\nX-Signature: $sig\n\nBody (raw JSON):\n$json\n";
