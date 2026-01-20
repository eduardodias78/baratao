<?php
/**
 * API - PROCESSAMENTO DE PEDIDOS
 * Contexto: ERP Baratão Assados
 * Versão: 20.0 - Status Automático + Notificação Híbrida (API/Link)
 */

ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

try {
    define('ROOT_DIR', dirname(__DIR__)); 

    if (!file_exists(ROOT_DIR . '/config/database.php')) {
        throw new Exception("Erro Crítico: Arquivo config/database.php não encontrado.");
    }

    require_once ROOT_DIR . '/config/database.php';
    require_once ROOT_DIR . '/includes/auth.php';
    require_once ROOT_DIR . '/includes/security.php';
    // NOVO: Inclui o serviço de WhatsApp
    require_once ROOT_DIR . '/includes/WhatsAppService.php';

    session_start();
    
    if (!isset($_SESSION['usuario_id']) && !estaAutenticado()) {
        throw new Exception('Usuário não autenticado. Faça login novamente.');
    }

    // Garante que temos o TIPO do usuário
    $usuario = function_exists('obterUsuarioAutenticado') ? obterUsuarioAutenticado($pdo) : ['id' => $_SESSION['usuario_id'], 'nome' => $_SESSION['usuario_nome'] ?? 'Cliente', 'tipo' => $_SESSION['usuario_tipo'] ?? 'Cliente'];

    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!$data) {
        throw new Exception('Dados inválidos (JSON malformado ou vazio).');
    }

    if (isset($data['csrf_token']) && function_exists('verificarTokenCSRF')) {
        if (!verificarTokenCSRF($data['csrf_token'])) {
             throw new Exception('Sessão expirada (Token Inválido). Atualize a página.');
        }
    }

    $pdo->beginTransaction();

    $valorTotalCalculado = 0.00;
    $itensParaInserir = [];

    if (!isset($data['cart']) || empty($data['cart'])) {
        throw new Exception("O carrinho está vazio.");
    }

    foreach ($data['cart'] as $item) {
        $stmtProd = $pdo->prepare("
            SELECT p.nome, pv.nome_variacao, pv.fator_multiplicador, p.preco_venda 
            FROM produtos p 
            JOIN produtos_variacoes pv ON p.id = pv.id_produto 
            WHERE p.id = :pid AND pv.id = :vid
        ");
        $stmtProd->execute([':pid' => $item['prodId'], ':vid' => $item['varId']]);
        $prodDb = $stmtProd->fetch(PDO::FETCH_ASSOC);

        if (!$prodDb) {
            throw new Exception("Produto '{$item['name']}' não está mais disponível.");
        }

        $precoUnitario = (float)$prodDb['preco_venda'] * (float)$prodDb['fator_multiplicador'];
        $subtotal = $precoUnitario * (int)$item['qty'];
        $valorTotalCalculado += $subtotal;

        $itensParaInserir[] = [
            'id_produto' => $item['prodId'],
            'id_variacao' => $item['varId'],
            'nome_produto' => $prodDb['nome'],
            'descricao_variacao' => $prodDb['nome_variacao'],
            'quantidade' => $item['qty'],
            'preco_unitario' => $precoUnitario,
            'subtotal' => $subtotal
        ];
    }

    $metodoPagamento = isset($data['metodo_pagamento']) ? $data['metodo_pagamento'] : 'Não Informado';
    $trocoPara = isset($data['troco_para']) ? (float)$data['troco_para'] : 0.00;
    
    $obsPagamento = "";
    if ($metodoPagamento === 'Dinheiro' && $trocoPara > 0) {
        $trocoDevolver = $trocoPara - $valorTotalCalculado;
        $obsPagamento = " | Pagamento: Dinheiro (Troco p/ R$ " . number_format($trocoPara, 2, ',', '.') . " -> Devolver R$ " . number_format($trocoDevolver, 2, ',', '.') . ")";
    } else {
        $obsPagamento = " | Pagamento: " . $metodoPagamento;
    }

    // LÓGICA DE STATUS (BALCÃO = ENTREGUE)
    $tipoUsuario = isset($usuario['tipo']) ? $usuario['tipo'] : 'Cliente';
    $statusInicial = ($tipoUsuario === 'Funcionario' || $tipoUsuario === 'Admin') ? 'entregue' : 'pendente';

    $sqlPedido = "INSERT INTO pedidos (
        id_usuario, status, valor_total, data_pedido, hora_pedido, 
        tipo_entrega, metodo_pagamento, observacoes, data_agendamento, criado_por
    ) VALUES (
        :uid, :status, :total, :data, :hora, 
        :entrega, :pagto, :obs, :agendamento, :criador
    )";

    $dataPedido = date('Y-m-d');
    $horaPedido = date('H:i:s');
    $dataAgendamento = $data['is_scheduled'] ? ($data['date'] . ' ' . $data['time']) : null;
    $observacoesFinais = (isset($data['observacoes']) ? $data['observacoes'] : '') . $obsPagamento;

    $stmtInsert = $pdo->prepare($sqlPedido);
    $stmtInsert->execute([
        ':uid' => $usuario['id'],
        ':status' => $statusInicial, 
        ':total' => $valorTotalCalculado,
        ':data' => $dataPedido,
        ':hora' => $horaPedido,
        ':entrega' => $data['is_scheduled'] ? 'Delivery' : 'Retirada',
        ':pagto' => $metodoPagamento,
        ':obs' => trim($observacoesFinais),
        ':agendamento' => $dataAgendamento,
        ':criador' => $usuario['id']
    ]);

    $pedidoId = $pdo->lastInsertId();

    $sqlItem = "INSERT INTO itens_pedido (
        id_pedido, id_produto, id_variacao, nome_produto, 
        descricao_variacao, quantidade, preco_unitario, subtotal
    ) VALUES (
        :pid, :prod, :var, :nome, :desc, :qtd, :preco, :sub
    )";
    $stmtItem = $pdo->prepare($sqlItem);

    foreach ($itensParaInserir as $item) {
        $stmtItem->execute([
            ':pid' => $pedidoId,
            ':prod' => $item['id_produto'],
            ':var' => $item['id_variacao'],
            ':nome' => $item['nome_produto'],
            ':desc' => $item['descricao_variacao'],
            ':qtd' => $item['quantidade'],
            ':preco' => $item['preco_unitario'],
            ':sub' => $item['subtotal']
        ]);
    }

    $pdo->commit();

    // --- LÓGICA DE NOTIFICAÇÃO HÍBRIDA (NOVO) ---
    $whatsappSent = false;
    
    // Só tenta enviar se for Cliente (Funcionário não precisa se notificar)
    if ($tipoUsuario === 'Cliente') {
        try {
            // Busca telefone da loja
            $stmtEmpresa = $pdo->query("SELECT telefone, nome_fantasia FROM empresa LIMIT 1");
            $empresa = $stmtEmpresa->fetch(PDO::FETCH_ASSOC);
            
            if ($empresa && !empty($empresa['telefone'])) {
                $zapService = new WhatsAppService();
                
                // Monta mensagem bonita
                $linkComprovante = "https://" . $_SERVER['HTTP_HOST'] . "/comprovante.php?id=" . $pedidoId;
                $msg  = "🔔 *NOVO PEDIDO #{$pedidoId}*\n\n";
                $msg .= "👤 Cliente: {$usuario['nome']}\n";
                $msg .= "💰 Total: R$ " . number_format($valorTotalCalculado, 2, ',', '.') . "\n";
                $msg .= "💳 Pagamento: {$metodoPagamento}\n\n";
                $msg .= "📄 *VER DETALHES:* \n{$linkComprovante}";

                // Tenta enviar
                $whatsappSent = $zapService->enviarMensagem($empresa['telefone'], $msg);
            }
        } catch (Exception $e) {
            // Se der erro no envio, apenas loga e segue (não cancela o pedido)
            error_log("Erro ao enviar notificação de pedido: " . $e->getMessage());
        }
    }

    echo json_encode([
        'success' => true, 
        'orderId' => $pedidoId,
        'clientData' => ['nome' => $usuario['nome']],
        'whatsappSent' => $whatsappSent, // Informa ao JS se enviou ou não
        'message' => 'Pedido realizado com sucesso!'
    ]);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("[ERRO API PEDIDO] " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>