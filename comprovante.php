<?php
/**
 * COMPROVANTE DIGITAL - WHITE LABEL
 * Versão: 20.0 - Padronização Visual
 */

define('BASE_DIR', __DIR__);

require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/auth.php'; 

// Verifica se tem ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Pedido inválido.");
}

$pedidoId = (int)$_GET['id'];

// --- BUSCA NOME DA EMPRESA ---
$nomeEmpresa = 'Comprovante de Pedido';
try {
    $stmtEmpresa = $pdo->query("SELECT nome_fantasia, telefone FROM empresa LIMIT 1");
    $empresa = $stmtEmpresa->fetch(PDO::FETCH_ASSOC);
    if ($empresa && !empty($empresa['nome_fantasia'])) {
        $nomeEmpresa = $empresa['nome_fantasia'];
    }
} catch (Exception $e) { }

try {
    // 1. Busca Dados do Pedido e Cliente
    $stmt = $pdo->prepare("
        SELECT p.*, u.nome, u.telefone, u.endereco, u.ponto_referencia
        FROM pedidos p
        JOIN usuarios u ON p.id_usuario = u.id
        WHERE p.id = :id
    ");
    $stmt->execute([':id' => $pedidoId]);
    $pedido = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pedido) die("Pedido não encontrado.");

    // 2. Busca Itens
    $stmtItens = $pdo->prepare("SELECT * FROM itens_pedido WHERE id_pedido = :id");
    $stmtItens->execute([':id' => $pedidoId]);
    $itens = $stmtItens->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    die("Erro no sistema: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedido #<?php echo $pedidoId; ?> - <?php echo htmlspecialchars($nomeEmpresa); ?></title>
    
    <!-- Fontes e Ícones -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Courier+Prime:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
    
    <!-- CSS Externo -->
    <link rel="stylesheet" href="css/style_comprovante.css">
    
    <!-- SweetAlert2 (Opcional, mas mantendo o padrão) -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

    <div class="page-container">
        <div class="cupom">
            <!-- Cabeçalho -->
            <div class="header">
                <h1><?php echo htmlspecialchars($nomeEmpresa); ?></h1>
                <p class="subtitle">Comprovante de Pedido</p>
                <div class="order-id">#<?php echo str_pad($pedidoId, 6, '0', STR_PAD_LEFT); ?></div>
                <small class="date"><i class="far fa-clock"></i> <?php echo date('d/m/Y H:i', strtotime($pedido['data_criacao'])); ?></small>
            </div>

            <!-- Dados do Cliente -->
            <div class="section">
                <div class="row">
                    <span class="label">CLIENTE</span>
                    <span class="value bold"><?php echo htmlspecialchars($pedido['nome']); ?></span>
                </div>
                <div class="row">
                    <span class="label">TELEFONE</span>
                    <span class="value"><?php echo htmlspecialchars($pedido['telefone']); ?></span>
                </div>
            </div>

            <!-- Entrega -->
            <div class="section">
                <div class="row">
                    <span class="label">TIPO ENTREGA</span>
                    <span class="value badge <?php echo strtolower($pedido['tipo_entrega']); ?>">
                        <?php echo strtoupper($pedido['tipo_entrega']); ?>
                    </span>
                </div>
                
                <?php if($pedido['tipo_entrega'] == 'Delivery'): ?>
                    <div class="address-box">
                        <strong>Endereço de Entrega:</strong><br>
                        <?php echo htmlspecialchars($pedido['endereco']); ?>
                        <?php if(!empty($pedido['ponto_referencia'])): ?>
                            <br><small>Ref: <?php echo htmlspecialchars($pedido['ponto_referencia']); ?></small>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Itens do Pedido -->
            <div class="section items-section">
                <table class="table-items">
                    <thead>
                        <tr>
                            <th width="15%">Qtd</th>
                            <th>Item</th>
                            <th align="right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($itens as $item): ?>
                        <tr>
                            <td class="qty"><?php echo $item['quantidade']; ?>x</td>
                            <td class="item-name">
                                <?php echo htmlspecialchars($item['nome_produto']); ?>
                                <?php if($item['descricao_variacao']): ?>
                                    <div class="variation"><?php echo htmlspecialchars($item['descricao_variacao']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="price">R$ <?php echo number_format($item['subtotal'], 2, ',', '.'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Totais e Pagamento -->
            <div class="section total-section">
                <div class="row total-row">
                    <span>TOTAL A PAGAR</span>
                    <span>R$ <?php echo number_format($pedido['valor_total'], 2, ',', '.'); ?></span>
                </div>
                
                <div class="payment-info">
                    <div class="row">
                        <span class="label">FORMA PAGAMENTO</span>
                        <span class="value bold"><?php echo htmlspecialchars($pedido['metodo_pagamento']); ?></span>
                    </div>
                    
                    <!-- Observações (Inclui Troco se houver) -->
                    <?php if(!empty($pedido['observacoes'])): ?>
                        <div class="obs-box">
                            <strong><i class="fas fa-info-circle"></i> Observações:</strong><br>
                            <?php echo nl2br(htmlspecialchars($pedido['observacoes'])); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Status -->
            <div class="status-box <?php echo strtolower($pedido['status']); ?>">
                STATUS: <?php echo strtoupper($pedido['status']); ?>
            </div>
            
            <div class="footer">
                <p>Obrigado pela preferência!</p>
                <small>Gerado em <?php echo date('d/m/Y H:i'); ?></small>
            </div>

            <!-- Botões de Ação (Não saem na impressão) -->
            <div class="no-print actions-bar">
                <button onclick="window.print()" class="btn-print"><i class="fas fa-print"></i> Imprimir</button>
                <button onclick="window.close()" class="btn-close"><i class="fas fa-times"></i> Fechar</button>
            </div>
        </div>
    </div>

    <script src="js/comprovante.js"></script>
</body>
</html>