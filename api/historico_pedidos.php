<?php
/**
 * API - HISTÓRICO DE PEDIDOS
 * Versão: 20.5 - Schema Real (id_usuario)
 */

if (!defined('BASE_DIR')) define('BASE_DIR', dirname(__DIR__));
require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/auth.php';

header('Content-Type: application/json');

// Log simples para debug (opcional, pode remover em produção)
function logApi($msg) {
    // file_put_contents(__DIR__ . '/debug_api.txt', date('H:i:s') . " - " . $msg . PHP_EOL, FILE_APPEND);
}

if (!estaAutenticado()) {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Não autorizado']);
    exit;
}

$usuario = obterUsuarioAutenticado($pdo);
$idUsuario = $usuario['id'];

try {
    // 1. Busca Pedidos do Usuário
    // CORREÇÃO CRÍTICA: Usando 'id_usuario' conforme estrutura do banco
    $sql = "SELECT 
                id, 
                data_pedido, 
                valor_total, 
                status, 
                endereco_entrega, 
                metodo_pagamento,
                tipo_entrega
            FROM pedidos 
            WHERE id_usuario = :id_user 
            ORDER BY id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id_user' => $idUsuario]);
    $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $dadosFormatados = [];

    foreach ($pedidos as $p) {
        // 2. Busca Itens
        $stmtItens = $pdo->prepare("SELECT nome_produto, descricao_variacao, quantidade, preco_unitario, observacoes FROM itens_pedido WHERE id_pedido = :id_p");
        $stmtItens->execute([':id_p' => $p['id']]);
        $itens = $stmtItens->fetchAll(PDO::FETCH_ASSOC);

        $listaItens = [];
        foreach ($itens as $i) {
            // Formata a variação junto com o nome se existir
            $nomeCompleto = $i['nome_produto'];
            if (!empty($i['descricao_variacao']) && $i['descricao_variacao'] !== 'Único') {
                $nomeCompleto .= ' (' . $i['descricao_variacao'] . ')';
            }

            $listaItens[] = [
                'name' => $nomeCompleto,
                'qtd' => (float)$i['quantidade'], // Pode ser decimal (ex: 0.5 kg)
                'price' => (float)$i['preco_unitario'],
                'obs' => $i['observacoes'] ?? ''
            ];
        }

        // Ajuste de endereço para Retirada
        $endereco = $p['endereco_entrega'];
        if ($p['tipo_entrega'] === 'Retirada') {
            $endereco = 'Retirada no Balcão';
        }

        $dadosFormatados[] = [
            'id' => $p['id'],
            'date' => $p['data_pedido'], // Formato YYYY-MM-DD do banco
            'total' => (float)$p['valor_total'], // Nome correto da coluna: valor_total
            'status' => strtolower($p['status']),
            'address' => $endereco,
            'payment' => $p['metodo_pagamento'],
            'items' => $listaItens
        ];
    }

    echo json_encode(['sucesso' => true, 'dados' => $dadosFormatados]);

} catch (Exception $e) {
    error_log("Erro API Pedidos: " . $e->getMessage());
    echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao buscar dados.']);
}
?>