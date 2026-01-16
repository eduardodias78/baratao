<?php
/**
 * CARDÁPIO DIGITAL - WHITE LABEL
 * Versão: 18.0 - Estrutura Unificada (Header Integrado)
 */

define('BASE_DIR', __DIR__);
require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/security.php';
require_once BASE_DIR . '/includes/auth.php';

date_default_timezone_set('America/Sao_Paulo');
$nonce = bin2hex(random_bytes(16));

header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-{$nonce}' https://cdnjs.cloudflare.com; style-src 'self' https://fonts.googleapis.com https://cdnjs.cloudflare.com 'unsafe-inline'; img-src 'self' data:; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; connect-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self';");

if (!estaAutenticado()) { header('Location: login.php'); exit; }
$usuario = obterUsuarioAutenticado($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'logout') {
    fazerLogout();
    header('Location: login.php');
    exit;
}

$telefoneEmpresa = '5500000000000';
$nomeEmpresa = 'Cardápio Digital';

try {
    $stmtEmpresa = $pdo->query("SELECT nome_fantasia, telefone FROM empresa LIMIT 1");
    $empresa = $stmtEmpresa->fetch(PDO::FETCH_ASSOC);
    if ($empresa) {
        if (!empty($empresa['nome_fantasia'])) $nomeEmpresa = $empresa['nome_fantasia'];
        if (!empty($empresa['telefone'])) {
            $cleanPhone = preg_replace('/[^0-9]/', '', $empresa['telefone']);
            if (strlen($cleanPhone) <= 11) $cleanPhone = '55' . $cleanPhone;
            $telefoneEmpresa = $cleanPhone;
        }
    }
} catch (Exception $e) {}

$hoje = date('Y-m-d');
$dia = (int)date('d');
$mes = (int)date('m');
$ano = (int)date('Y');
$horaAgora = date('H:i:s');
$diasSemanaMap = [0 => 'domingo', 1 => 'segunda', 2 => 'terça', 3 => 'quarta', 4 => 'quinta', 5 => 'sexta', 6 => 'sábado'];
$diaSemanaColuna = $diasSemanaMap[date('w')];

try {
    $stmtFeriado = $pdo->prepare("SELECT count(*) FROM feriado WHERE nr_dia = :d AND nr_mes = :m AND (nr_ano = 0 OR nr_ano = :a)");
    $stmtFeriado->execute([':d' => $dia, ':m' => $mes, ':a' => $ano]);
    $isFeriado = $stmtFeriado->fetchColumn() > 0;
    $colunaDia = $isFeriado ? 'feriado' : $diaSemanaColuna;
    
    $stmtServico = $pdo->prepare("SELECT s.id, s.nome, sh.hora_inicio, sh.hora_termino FROM servicos s JOIN servicos_horario sh ON s.id = sh.id_servico WHERE s.$colunaDia = 1 AND :hora BETWEEN sh.hora_inicio AND sh.hora_termino LIMIT 1");
    $stmtServico->execute([':hora' => $horaAgora]);
    $servicoAtual = $stmtServico->fetch(PDO::FETCH_ASSOC);

    $lojaAberta = false;
    $nomeServico = '';
    $idServicoAtivo = 0;

    if ($servicoAtual) {
        $lojaAberta = true;
        $nomeServico = $servicoAtual['nome'];
        $idServicoAtivo = $servicoAtual['id'];
    }

    $sqlProdutos = "SELECT p.id AS prod_id, p.nome, p.categoria, p.preco_venda AS preco_base, v.id AS var_id, v.nome_variacao, v.fator_multiplicador, v.ordem FROM produtos p JOIN produtos_variacoes v ON p.id = v.id_produto";
    if ($lojaAberta) $sqlProdutos .= " JOIN produtos_servico ps ON p.id = ps.id_produto WHERE p.ativo = 1 AND ps.id_servico = :id_servico ";
    else $sqlProdutos .= " WHERE p.ativo = 1 ";
    $sqlProdutos .= " ORDER BY p.categoria, p.nome, v.ordem";

    $stmtProd = $pdo->prepare($sqlProdutos);
    if ($lojaAberta) $stmtProd->execute([':id_servico' => $idServicoAtivo]);
    else $stmtProd->execute();
    
    $rawProducts = $stmtProd->fetchAll(PDO::FETCH_ASSOC);
    $menuData = [];
    foreach ($rawProducts as $row) {
        $catKey = strtolower(str_replace(' ', '-', $row['categoria']));
        $prodId = $row['prod_id'];
        if (!isset($menuData[$catKey])) $menuData[$catKey] = [];
        $found = false;
        foreach ($menuData[$catKey] as &$prod) {
            if ($prod['id'] == $prodId) {
                $prod['options'][] = ['id' => $row['var_id'], 'description' => $row['nome_variacao'], 'price' => (float)$row['preco_base'] * (float)$row['fator_multiplicador']];
                $found = true; break;
            }
        }
        unset($prod);
        if (!$found) {
            $menuData[$catKey][] = ['id' => $prodId, 'name' => $row['nome'], 'category' => $row['categoria'], 'options' => [['id' => $row['var_id'], 'description' => $row['nome_variacao'], 'price' => (float)$row['preco_base'] * (float)$row['fator_multiplicador']]]];
        }
    }
} catch (Exception $e) {
    error_log("[CARDAPIO] Erro: " . $e->getMessage());
    $menuData = []; $lojaAberta = false;
}

$appData = [
    'user' => ['name' => htmlspecialchars($usuario['nome']), 'id' => $usuario['id'], 'csrfToken' => gerarTokenCSRF()],
    'menu' => $menuData,
    'status' => ['isOpen' => $lojaAberta, 'serviceName' => $nomeServico, 'message' => $lojaAberta ? "Aberto - $nomeServico" : "Fechado (Apenas Agendamento)"],
    'company' => ['name' => $nomeEmpresa, 'phone' => $telefoneEmpresa]
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Cardápio - <?php echo htmlspecialchars($nomeEmpresa); ?></title>
    <link rel="stylesheet" href="css/style_dashboard.css">
    <link rel="stylesheet" href="css/style_cardapio.css" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  </head>
  <body class="page-centered"> 
    <div class="background-animation"></div>

    <div class="principal">
        
        <!-- CONTAINER UNIFICADO DO TOPO (HEADER + STATUS + FILTROS) -->
        <div class="unified-top-container">
            
            <!-- 1. Header -->
            <header class="header-inner">
                <div class="logo-container">
                    <div class="logo-text">
                        <h1><i class="fas fa-utensils logo-icon-page"></i> <?php echo htmlspecialchars($nomeEmpresa); ?></h1>
                        <p class="logo-subtitle">Cardápio Digital</p>
                    </div>
                </div>
                <?php if ((isset($usuario['tipo']) && $usuario['tipo'] !== 'Cliente')): ?>
                    <button type="button" id="btnFecharAba" class="btn-logout" title="Fechar Janela"><i class="fas fa-times"></i> Fechar</button>
                <?php else: ?>
                    <form method="POST" action="cardapio.php" style="display:inline;">
                        <input type="hidden" name="action" value="logout">
                        <button type="submit" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Sair</button>
                    </form>
                <?php endif; ?>
            </header>

            <!-- 2. Status -->
            <div class="status-card">
                <div class="status-indicator"></div>
                <div class="current-time" id="currentTime">--:--</div>
            </div>
            
            <!-- 3. Filtros -->
            <div class="category-nav-container">
                <div class="filters-buttons" id="categoryFilters"></div>
            </div>
        </div>
        <!-- FIM DO TOPO UNIFICADO -->

        <div class="main-layout">
            <main class="menu-section">
                <div id="categoriesMenu">
                    <div class="loading-spinner"><i class="fas fa-spinner fa-spin"></i> Carregando...</div>
                </div>
                <div style="height: 100px;"></div>
            </main>

            <aside class="cart-section" id="cartSection">
                <div class="cart-overlay" data-action="toggle-cart"></div>
                <div class="cart-container">
                    <div class="cart-header">
                        <h3><i class="fas fa-shopping-cart"></i> Pedido</h3>
                        <button class="btn-close-cart" data-action="toggle-cart"><i class="fas fa-times"></i></button>
                    </div>
                    <div class="cart-content">
                        <div class="cart-items" id="cartItems"></div>
                    </div>
                    <div class="cart-footer">
                        <div class="total-row"><span>Total:</span><span id="cartTotal">R$ 0,00</span></div>
                        <div class="cart-actions">
                            <button class="btn-schedule" data-action="open-schedule"><i class="fas fa-calendar-alt"></i> Agendar</button>
                            <button class="btn-finalize" data-action="finalize-order"><i class="fas fa-check"></i> Finalizar</button>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </div>

    <div class="cart-bottom-bar" id="cartBottomBar" data-action="toggle-cart">
        <div class="cart-summary-text">
            <span class="cart-summary-info" id="mobileItemCount">0 itens</span>
            <span class="cart-summary-total" id="mobileTotal">R$ 0,00</span>
        </div>
        <button class="btn-view-cart">Ver Sacola</button>
    </div>

    <div id="modalAgendamento" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Agendar Pedido</h2>
                <button class="close-btn" data-action="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <form id="scheduleForm">
                    <div class="form-group"><label>Data:</label><input type="date" id="agendData" required></div>
                    <div class="form-group">
                        <label>Horário:</label>
                        <select id="agendHorario" required>
                            <option value="">Selecione...</option>
                            <option value="11:00">11:00</option>
                            <option value="12:00">12:00</option>
                            <option value="13:00">13:00</option>
                            <option value="14:00">14:00</option>
                            <option value="delivery">Delivery</option>
                        </select>
                    </div>
                    <button type="submit" class="btn-schedule-confirm">Confirmar</button>
                </form>
            </div>
        </div>
    </div>

    <div id="notificationArea" class="notificationArea"></div>

    <script nonce="<?php echo $nonce; ?>">window.APP_DATA = <?php echo json_encode($appData); ?>;</script>
    <script nonce="<?php echo $nonce; ?>" src="js/logger.js"></script>
    <script src="js/cardapio.js" defer nonce="<?php echo $nonce; ?>"></script>
    <script nonce="<?php echo $nonce; ?>">
        document.addEventListener('DOMContentLoaded', function() {
            const btnFechar = document.getElementById('btnFecharAba');
            if (btnFechar) { btnFechar.addEventListener('click', function() { window.close(); }); }
        });
    </script>
  </body>
</html>