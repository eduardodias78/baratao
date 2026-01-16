<?php
/**
 * SISTEMA DE GESTÃO - DASHBOARD (WHITE LABEL)
 * Versão: 15.6 - Padrão Data-Action (Links controlados via JS)
 */

define('BASE_DIR', __DIR__);

require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/logger.php';
require_once BASE_DIR . '/includes/security.php';
require_once BASE_DIR . '/includes/auth.php';

// Configuração de Erros
if (!defined('DEV_MODE')) define('DEV_MODE', true);
if (DEV_MODE) { error_reporting(E_ALL); ini_set('display_errors', 1); } 
else { error_reporting(0); ini_set('display_errors', 0); }

Logger::setLogFile(BASE_DIR . '/logs/app.log');

// --- Autenticação ---
if (!estaAutenticado()) { header('Location: login.php'); exit; }
$usuario = obterUsuarioAutenticado($pdo);

if (!$usuario || !in_array($usuario['tipo'], ['Funcionario', 'Admin'])) {
    header('Location: index.php'); exit;
}

$usuarioId = $usuario['id'];
$usuarioNome = $usuario['nome'];
$usuarioTipo = $usuario['tipo'];
$csrfToken = gerarTokenCSRF();

// --- BUSCA DADOS DA EMPRESA ---
$nomeEmpresa = 'Sistema de Gestão';
try {
    $stmtEmpresa = $pdo->query("SELECT nome_fantasia FROM empresa LIMIT 1");
    $empresa = $stmtEmpresa->fetch(PDO::FETCH_ASSOC);
    if ($empresa && !empty($empresa['nome_fantasia'])) $nomeEmpresa = $empresa['nome_fantasia'];
} catch (Exception $e) {}

// --- API BACKEND (AJAX) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $response = ['sucesso' => false, 'mensagem' => 'Erro desconhecido.'];

    if (!isset($_POST['csrf_token']) || !hash_equals($csrfToken, $_POST['csrf_token'])) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Token inválido.']);
        exit;
    }

    try {
        switch ($_POST['action']) {
            case 'getDashboardData':
                $hoje = date('Y-m-d');
                
                // 1. Resumo Executivo
                $sqlStats = "SELECT 
                    COUNT(id) as total,
                    SUM(CASE WHEN status != 'cancelado' THEN valor_total ELSE 0 END) as faturamento,
                    SUM(CASE WHEN status IN ('entregue','pronto') THEN 1 ELSE 0 END) as concluidos
                    FROM pedidos WHERE DATE(data_pedido) = ?";
                $stmt = $pdo->prepare($sqlStats);
                $stmt->execute([$hoje]);
                $stats = $stmt->fetch(PDO::FETCH_ASSOC);

                $pedidosHoje = (int)$stats['total'];
                $taxaConclusao = $pedidosHoje > 0 ? ((int)$stats['concluidos'] / $pedidosHoje) * 100 : 0;

                // 2. Métrica de Performance (Tempo de Entrega)
                $sqlSpeed = "SELECT AVG(TIMESTAMPDIFF(MINUTE, CONCAT(data_pedido, ' ', hora_pedido), data_atualizacao)) 
                             FROM pedidos 
                             WHERE status = 'entregue' AND DATE(data_pedido) = ?";
                $stmtSpeed = $pdo->prepare($sqlSpeed);
                $stmtSpeed->execute([$hoje]);
                $avgDelivery = $stmtSpeed->fetchColumn();
                $tempoMedio = $avgDelivery ? round($avgDelivery) : 0;

                // 3. Alertas
                $stmtAlert = $pdo->prepare("SELECT COUNT(*) FROM pedidos WHERE status = 'pendente' AND TIMESTAMP(data_pedido, hora_pedido) < (NOW() - INTERVAL 15 MINUTE)");
                $stmtAlert->execute();
                $pendentesAtrasados = $stmtAlert->fetchColumn();

                $alerts = [];
                if ($pendentesAtrasados > 0) {
                    $alerts[] = ['type' => 'warning', 'icon' => 'exclamation-triangle', 'message' => "$pendentesAtrasados pedidos aguardando há +15min!", 'time' => 'Agora'];
                } else {
                    $alerts[] = ['type' => 'success', 'icon' => 'check-circle', 'message' => "Pedidos em dia.", 'time' => 'Agora'];
                }

                // 4. Equipe
                $team = [['name' => $usuarioNome, 'status' => 'online', 'station' => $usuarioTipo]];

                $response = [
                    'sucesso' => true,
                    'dados' => [
                        'quickStats' => [
                            'pedidosHoje' => $pedidosHoje,
                            'faturamento' => (float)$stats['faturamento'],
                            'ticketMedio' => $pedidosHoje > 0 ? (float)$stats['faturamento'] / $pedidosHoje : 0,
                            'taxaConclusao' => round($taxaConclusao, 1)
                        ],
                        'teamMembers' => $team,
                        'smartAlerts' => $alerts,
                        'performanceMetrics' => ['currentTime' => $tempoMedio, 'targetTime' => 45]
                    ]
                ];
                break;

            case 'logout':
                fazerLogout();
                $response = ['sucesso' => true];
                break;
        }
    } catch (Exception $e) {
        $response['mensagem'] = $e->getMessage();
    }
    echo json_encode($response);
    exit;
}

$nonce = bin2hex(random_bytes(16));
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-{$nonce}' https://cdnjs.cloudflare.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; img-src 'self' data: https:; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; connect-src 'self';");
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo htmlspecialchars($nomeEmpresa); ?></title>
    <link rel="stylesheet" href="./css/style_dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div id="app-data"
         data-user-name="<?php echo htmlspecialchars($usuarioNome); ?>"
         data-user-id="<?php echo htmlspecialchars($usuarioId); ?>"
         data-csrf-token="<?php echo htmlspecialchars($csrfToken); ?>"
         data-empresa-nome="<?php echo htmlspecialchars($nomeEmpresa); ?>">
    </div>

    <!-- SIDEBAR DE GESTÃO -->
    <div class="sidebar-overlay" id="sidebar-overlay"></div>
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-cogs"></i> Gestão Administrativa</h2>
            <button class="sidebar-close-btn" id="sidebar-close"><i class="fas fa-times"></i></button>
        </div>
        
        <div class="sidebar-content">
            <!-- Grupo: Operacional -->
            <div class="menu-group">
                <div class="menu-label">Operacional</div>
                
                <a href="dashboard.php" class="menu-item" style="color:var(--color-primary); background:var(--color-background-light); border-left-color:var(--color-primary)">
                    <i class="fas fa-chart-line"></i> Dashboard
                </a>
                
                <!-- Usando data-action para controle via JS -->
                <a href="#" class="menu-item" data-action="go-to-cardapio">
                    <i class="fas fa-cash-register"></i> Novo Pedido (Balcão)
                </a>

                <a href="#" class="menu-item" data-action="go-to-pedidos-web">
                    <i class="fas fa-clipboard-list"></i> Gestão de Pedidos
                </a>

                <a href="#" class="menu-item" data-action="go-to-estoque-dia">
                    <i class="fas fa-boxes"></i> Estoque Dia
                </a>
            </div>

            <!-- Grupo: Cadastros (Também padronizados com data-action se desejar, ou href direto com target) -->
            <!-- Como o usuário pediu padronização, vamos usar data-action aqui também para consistência -->
            <div class="menu-group">
                <div class="menu-label">Cadastros</div>
                <a href="#" class="menu-item" data-action="go-to-produtos">
                    <i class="fas fa-hamburger"></i> Produtos e Grupos
                </a>
                <a href="#" class="menu-item" data-action="go-to-servicos">
                    <i class="fas fa-calendar-alt"></i> Serviços e Recessos
                </a>
                <a href="#" class="menu-item" data-action="go-to-usuarios">
                    <i class="fas fa-users-cog"></i> Usuários e Equipe
                </a>
            </div>
        </div>

        <div class="sidebar-footer">
            Versão 15.6<br><?php echo htmlspecialchars($nomeEmpresa); ?>
        </div>
    </aside>

    <div class="background-animation"></div>

    <div class="principal">
        <header class="header-section">
            <div class="logo-container">
                <button class="menu-toggle-btn" id="menu-toggle">
                    <i class="fas fa-bars"></i>
                </button>
                
                <div class="logo-icon"><i class="fas fa-fire"></i></div>
                <div class="logo-text">
                    <h1><?php echo htmlspecialchars($nomeEmpresa); ?></h1>
                    <p class="logo-subtitle">Dashboard do Funcionário</p>
                </div>
            </div>
            <div class="user-welcome">
                <span>Olá, <strong id="user-name-display"><?php echo htmlspecialchars($usuarioNome); ?></strong>!</span>
                <button class="btn-logout" id="btn-logout"><i class="fas fa-sign-out-alt"></i> Sair</button>
            </div>
        </header>

        <!-- Status e Relógio -->
        <section class="status-card" style="justify-content: flex-end;">
            <div class="status-info" style="width: auto;">
                <div class="current-time">
                    <i class="far fa-clock"></i> <span id="current-time-display">--:--</span>
                </div>
            </div>
        </section>

        <div class="dashboard-grid">
            <section class="dashboard-section quick-stats-section">
                <h3><i class="fas fa-chart-line"></i> Resumo do Dia</h3>
                <div class="quick-stats-card">
                    <div class="stat-item"><span class="value" id="stat-pedidos-hoje">0</span><span class="label">Pedidos</span></div>
                    <div class="stat-item"><span class="value" id="stat-faturamento-hoje">R$ 0,00</span><span class="label">Faturamento</span></div>
                    <div class="stat-item"><span class="value" id="stat-ticket-medio">R$ 0,00</span><span class="label">Ticket Médio</span></div>
                    <div class="stat-item"><span class="value" id="stat-taxa-conclusao">0%</span><span class="label">Conclusão</span></div>
                </div>
            </section>

            <section class="dashboard-section quick-actions-section">
                <h3><i class="fas fa-bolt"></i> Ações Rápidas</h3>
                <div class="action-buttons">
                    <button class="action-button" data-action="go-to-pedidos-web"><i class="fas fa-clipboard-list"></i> <span>Gestão de Pedidos</span></button>
                    <button class="action-button" data-action="go-to-cardapio"><i class="fas fa-utensils"></i> <span>Novo Pedido (Balcão)</span></button>
                    <button class="action-button" data-action="go-to-estoque-dia"><i class="fas fa-boxes"></i> <span>Estoque do Dia</span></button>
                </div>
            </section>

            <section class="dashboard-section smart-alerts-section">
                <h3><i class="fas fa-bell"></i> Notificações</h3>
                <div class="alert-list" id="smart-alerts-list"><div class="empty-state">Carregando...</div></div>
            </section>

            <section class="dashboard-section team-status-section">
                <h3><i class="fas fa-users"></i> Equipe Online</h3>
                <div class="team-list" id="team-status-list"><div class="empty-state">Carregando...</div></div>
            </section>

            <section class="dashboard-section performance-section">
                <h3><i class="fas fa-motorcycle"></i> Tempo Médio de Entrega</h3>
                <div class="performance-gauge">
                    <div class="gauge-cover">
                        <span class="gauge-value" id="gauge-value">--</span>
                        <span class="gauge-label">min</span>
                    </div>
                </div>
                <div class="performance-status" id="performance-status">Calculando...</div>
            </section>
        </div>

        <div class="contatos-section">
            <p class="contatos-title">Suporte do Sistema</p>
            <div class="contatos">
                <a href="https://wa.me/5562998286169" target="_blank" class="social-link whatsapp">
                    <i class="fab fa-whatsapp"></i> <span>Suporte Técnico</span>
                </a>
            </div>
        </div>
    </div>

    <div id="notificationArea"></div>
    <script nonce="<?php echo $nonce; ?>" src="js/logger.js"></script>
    <script nonce="<?php echo $nonce; ?>" src="js/dashboard.js"></script>
</body>
</html>