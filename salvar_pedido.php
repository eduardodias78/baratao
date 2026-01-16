<?php
/**
 * BARATÃO ASSADOS - SALVAR PEDIDO (API)
 * Versão: 7.1 - Correção Colunas Tabela Usuários
 */

date_default_timezone_set('America/Sao_Paulo'); 

define('BASE_DIR', __DIR__);
require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/auth.php';
require_once BASE_DIR . '/includes/security.php';

header('Content-Type: application/json');

// 1. Verificações de Segurança
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido.']);
    exit;
}

if (!estaAutenticado()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Usuário não autenticado.']);
    exit;
}

// 2. Receber Dados
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Dados inválidos.']);
    exit;
}

$usuario = obterUsuarioAutenticado($pdo);
$userId = $usuario['id'];
$userTipo = $usuario['tipo']; 

// 3. Extrair Dados do Pedido
$cartItems = $data['cart'] ?? [];
$scheduleDate = $data['date'] ?? date('Y-m-d');
$rawTime = $data['time'] ?? '00:00';
$totals = $data['totals'] ?? ['total' => 0];
$isScheduled = $data['is_scheduled'] ?? false;

if (empty($cartItems)) {
    echo json_encode(['success' => false, 'message' => 'Carrinho vazio.']);
    exit;
}

// --- LÓGICA DE STATUS, ESTOQUE E DATA DE ENTREGA ---
$statusInicial = 'pendente';
$baixarEstoqueAgora = false;
$dataEntrega = null;

if ($userTipo !== 'Cliente' && $isScheduled === false) {
    $statusInicial = 'entregue';
    $baixarEstoqueAgora = true;
    $dataEntrega = date('Y-m-d H:i:s'); 
}

// Tratamento de Horário
$tipoEntrega = 'Retirada';
$horaPedido = $rawTime;

if (strtolower($rawTime) === 'delivery') {
    $tipoEntrega = 'Delivery';
    $horaPedido = '12:00:00'; 
} else {
    $horaPedido = (strpos($rawTime, ':') !== false) ? $rawTime . ':00' : '00:00:00';
    if (strlen($horaPedido) > 8) $horaPedido = substr($horaPedido, 0, 8);
}

$dataAgendamento = $scheduleDate . ' ' . $horaPedido;

try {
    $pdo->beginTransaction();

    // 4. Inserir PEDIDO
    $stmt = $pdo->prepare("
        INSERT INTO pedidos (
            id_usuario, status, valor_total, data_pedido, data_agendamento, 
            hora_pedido, tipo_entrega, metodo_pagamento, data_criacao, criado_por,
            data_entrega
        ) VALUES (
            :id_usuario, :status, :valor_total, :data_pedido, :data_agendamento, 
            :hora_pedido, :tipo_entrega, 'PIX', NOW(), :criado_por,
            :data_entrega
        )
    ");
    
    $stmt->execute([
        ':id_usuario'       => $userId,
        ':status'           => $statusInicial,
        ':valor_total'      => $totals['total'],
        ':data_pedido'      => $scheduleDate,
        ':data_agendamento' => $dataAgendamento,
        ':hora_pedido'      => $horaPedido,
        ':tipo_entrega'     => $tipoEntrega,
        ':criado_por'       => $userId,
        ':data_entrega'     => $dataEntrega
    ]);

    $pedidoId = $pdo->lastInsertId();

    // 5. Inserir Itens e Baixar Estoque
    $stmtItem = $pdo->prepare("
        INSERT INTO itens_pedido (
            id_pedido, id_produto, id_variacao, nome_produto, 
            descricao_variacao, quantidade, preco_unitario, subtotal
        ) VALUES (
            :id_pedido, :id_produto, :id_variacao, :nome_produto, 
            :descricao_variacao, :quantidade, :preco_unitario, :subtotal
        )
    ");

    if ($baixarEstoqueAgora) {
        $stmtEstoque = $pdo->prepare("UPDATE estoque SET quantidade_atual = quantidade_atual - :qty, last_updated = NOW() WHERE id_variacao = :id_variacao");
    }

    foreach ($cartItems as $item) {
        $subtotal = $item['price'] * $item['qty'];
        $varId = (isset($item['varId']) && is_numeric($item['varId'])) ? $item['varId'] : null;

        $stmtItem->execute([
            ':id_pedido'          => $pedidoId,
            ':id_produto'         => $item['prodId'],
            ':id_variacao'        => $varId,
            ':nome_produto'       => $item['name'],
            ':descricao_variacao' => $item['optionDesc'],
            ':quantidade'         => $item['qty'],
            ':preco_unitario'     => $item['price'],
            ':subtotal'           => $subtotal
        ]);

        if ($baixarEstoqueAgora && $varId) {
            $stmtEstoque->execute([':qty' => $item['qty'], ':id_variacao' => $varId]);
        }
    }

    // 6. BUSCAR DADOS DO CLIENTE PARA WHATSAPP (CORRIGIDO)
    // Busca apenas as colunas que EXISTEM na tabela usuarios
    $dadosCliente = [];
    if ($userTipo === 'Cliente') {
        $stmtCliente = $pdo->prepare("SELECT nome, telefone, endereco, ponto_referencia FROM usuarios WHERE id = :id");
        $stmtCliente->execute([':id' => $userId]);
        $dadosCliente = $stmtCliente->fetch(PDO::FETCH_ASSOC);
    }

    $pdo->commit();

    $msg = 'Pedido realizado com sucesso!';
    if ($userTipo !== 'Cliente') {
        $msg = $isScheduled ? 'Agendamento Balcão registrado (Pendente)!' : 'Venda Balcão registrada (Entregue)!';
    }

    echo json_encode([
        'success' => true, 
        'message' => $msg,
        'orderId' => $pedidoId,
        'clientData' => $dadosCliente,
        'orderDetails' => [
            'total' => $totals['total'],
            'type' => $tipoEntrega,
            'date' => $scheduleDate,
            'time' => $horaPedido
        ]
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("[ERRO PEDIDO] " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Erro ao salvar: ' . $e->getMessage()
    ]);
}