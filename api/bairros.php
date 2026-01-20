<?php
/**
 * API DE BAIRROS
 * Arquivo: api/bairros.php
 * Versão: 20.2 - Compatível com DB Real
 */

// Debug (Desative em produção)
ini_set('display_errors', 0);
error_reporting(E_ALL);

if (!defined('BASE_DIR')) define('BASE_DIR', dirname(__DIR__));
require_once BASE_DIR . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

try {
    global $pdo;
    
    if (!$pdo) throw new Exception("Sem conexão com banco.");

    // Mapeamos 'nome_bairro' -> 'bairro'
    // Mapeamos 'valor_taxa'  -> 'taxa'
    $sql = "SELECT 
                id, 
                nome_bairro as bairro, 
                valor_taxa as taxa 
            FROM taxas_entrega 
            WHERE ativo = 1 
            ORDER BY nome_bairro ASC";
    
    $stmt = $pdo->query($sql);
    $bairros = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'sucesso' => true, 
        'dados' => $bairros
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'sucesso' => false, 
        'mensagem' => 'Erro: ' . $e->getMessage()
    ]);
}
?>