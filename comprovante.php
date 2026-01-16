<?php
/**
 * COMPROVANTE DIGITAL - WHITE LABEL
 * Versão: 9.0 - Nome da Empresa Dinâmico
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
$nomeEmpresa = 'Comprovante de Pedido'; // Fallback
try {
    $stmtEmpresa = $pdo->query("SELECT nome_fantasia FROM empresa LIMIT 1");
    $empresa = $stmtEmpresa->fetch(PDO::FETCH_ASSOC);
    if ($empresa && !empty($empresa['nome_fantasia'])) {
        $nomeEmpresa = $empresa['nome_fantasia'];
    }
} catch (Exception $e) {
    // Silêncio
}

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
    <style>
        body { font-family: 'Courier New', Courier, monospace; background: #eee; padding: 20px; margin: 0; }
        .cupom { 
            background: #fff6e5; 
            max-width: 400px; 
            margin: 0 auto; 
            padding: 20px; 
            border: 1px solid #ccc; 
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        .header { text-align: center; border-bottom: 2px dashed #333; padding-bottom: 10px; margin-bottom: 10px; }
        .header h2 { margin: 0; color: #e84118; font-size: 1.5em; }
        .info-group { margin-bottom: 15px; border-bottom: 1px solid #eee; padding-bottom: 10px; }
        .label { font-weight: bold; display: block; color: #555; font-size: 0.9em; }
        .table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 0.9em; }
        .table th { text-align: left; border-bottom: 1px solid #000; }
        .table td { padding: 5px 0; vertical-align: top; }
        .total { text-align: right; font-size: 1.3em; font-weight: bold; border-top: 2px dashed #333; padding-top: 10px; margin-top: 10px; color: #e84118; }
        .status { text-align: center; margin-top: 20px; font-weight: bold; background: #333; color: #fff; padding: 8px; border-radius: 4px; }
        .footer { text-align: center; margin-top: 20px; font-size: 0.8em; color: #777; }
    </style>
</head>
<body>
    <div class="cupom">
        <div class="header">
            <!-- NOME DINÂMICO -->
            <h1><?php echo htmlspecialchars($nomeEmpresa); ?></h1>
            <p>Comprovante de Pedido #<?php echo $pedidoId; ?></p>
            <small><?php echo date('d/m/Y H:i', strtotime($pedido['data_criacao'])); ?></small>
        </div>

        <div class="info-group">
            <span class="label">CLIENTE:</span>
            <strong><?php echo htmlspecialchars($pedido['nome']); ?></strong><br>
            <?php echo htmlspecialchars($pedido['telefone']); ?>
        </div>

        <div class="info-group">
            <span class="label">TIPO DE ENTREGA:</span>
            <strong><?php echo strtoupper($pedido['tipo_entrega']); ?></strong>
            
            <?php if($pedido['tipo_entrega'] == 'Delivery'): ?>
                <br><br>
                <span class="label">ENDEREÇO:</span>
                <?php echo htmlspecialchars($pedido['endereco']); ?>
                <?php if(!empty($pedido['ponto_referencia'])): ?>
                    <br><em>Ref: <?php echo htmlspecialchars($pedido['ponto_referencia']); ?></em>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <div class="info-group">
            <span class="label">AGENDAMENTO:</span>
            Data: <strong><?php echo date('d/m/Y', strtotime($pedido['data_pedido'])); ?></strong><br>
            Hora: <strong><?php echo substr($pedido['hora_pedido'], 0, 5); ?></strong>
        </div>

        <table class="table">
            <thead><tr><th width="10%">Qtd</th><th>Item</th><th style="text-align:right">Total</th></tr></thead>
            <tbody>
                <?php foreach($itens as $item): ?>
                <tr>
                    <td><?php echo $item['quantidade']; ?>x</td>
                    <td>
                        <?php echo htmlspecialchars($item['nome_produto']); ?>
                        <?php if($item['descricao_variacao']) echo "<br><small style='color:#666'>(".$item['descricao_variacao'].")</small>"; ?>
                    </td>
                    <td style="text-align:right">R$ <?php echo number_format($item['subtotal'], 2, ',', '.'); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="total">
            TOTAL: R$ <?php echo number_format($pedido['valor_total'], 2, ',', '.'); ?>
        </div>

        <div class="status">
            STATUS: <?php echo strtoupper($pedido['status']); ?>
            Você pode acompanhar a confirmação do seu pedido pelo WhatsApp.
        </div>
        
        <div class="footer">
            Este é um comprovante digital.<br>
            Apresente ou envie este link para confirmação.
        </div>
    </div>
</body>
</html>