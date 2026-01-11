<?php
header('Content-Type: application/json');

// Testar conexão com Node.js
$ch = curl_init('http://localhost:3000/');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);

curl_close($ch);

echo json_encode([
    'httpCode' => $httpCode,
    'response' => $response,
    'error' => $error
]);
?>