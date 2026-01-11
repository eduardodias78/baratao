<?php
/**
 * Teste de Debug
 * Arquivo: api/debug.php
 */

// ==================== HEADERS ====================
header('Content-Type: application/json; charset=utf-8');

// ==================== INCLUIR ARQUIVOS ====================
try {
    require_once '../config/database.php';
    echo json_encode(['status' => 'Database OK', 'pdo' => true]);
} catch (Exception $e) {
    echo json_encode(['status' => 'Database Error', 'error' => $e->getMessage()]);
    exit;
}

try {
    require_once '../includes/security.php';
    echo json_encode(['status' => 'Security OK']);
} catch (Exception $e) {
    echo json_encode(['status' => 'Security Error', 'error' => $e->getMessage()]);
    exit;
}

try {
    require_once '../includes/auth.php';
    echo json_encode(['status' => 'Auth OK']);
} catch (Exception $e) {
    echo json_encode(['status' => 'Auth Error', 'error' => $e->getMessage()]);
    exit;
}

// Testar função
try {
    if (function_exists('gerarTokenReset')) {
        echo json_encode(['status' => 'gerarTokenReset exists']);
    } else {
        echo json_encode(['status' => 'gerarTokenReset NOT FOUND']);
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'Function Test Error', 'error' => $e->getMessage()]);
}
?>