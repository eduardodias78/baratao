<?php
/**
 * SISTEMA DE GESTÃO - DASHBOARD (WHITE LABEL)
 * Versão: 20.0 - Security First & Identidade Visual
 */

define('BASE_DIR', __DIR__);

// --- CONFIGURAÇÃO DE FUSO HORÁRIO ---
date_default_timezone_set('America/Sao_Paulo');

require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/logger.php';
require_once BASE_DIR . '/includes/security.php';
require_once BASE_DIR . '/includes/auth.php';

// 1. IMPORTANTE: Carrega Configurações da Empresa (Logo, Redes, Nome)
require_once BASE_DIR . '/includes/config_empresa.php';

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

// --- DADOS DA EMPRESA (Vindos do config_empresa.php) ---
$nomeEmpresa = !empty($empresaConfig['nome']) ? $empresaConfig['nome'] : 'Sistema de Gestão';
$logoEmpresa = !empty($empresaConfig['logo']) ? $empresaConfig['logo'] : '';
$instagram   = !empty($empresaConfig['instagram']) ? $empresaConfig['instagram'] : '';
$facebook    = !empty($empresaConfig['facebook']) ? $empresaConfig['facebook'] : '';
$whatsapp    = !empty($empresaConfig['telefone']) ? $empresaConfig['telefone'] : '';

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
                
                // 1. Resumo Executivo
                $sqlStats = "SELECT 
                    COUNT(id) as total,
                    SUM(CASE WHEN status != 'cancelado' THEN valor_total ELSE 0 END) as faturamento,
                    SUM(CASE WHEN status IN ('entregue','pronto') THEN 1 ELSE 0 END) as concluidos
                    FROM pedidos WHERE DATE(data_pedido) = CURDATE()";
                $stmt = $pdo->prepare($sqlStats);
                $stmt->execute();
                $stats = $stmt->fetch(PDO::FETCH_ASSOC);

                $pedidosHoje = (int)$stats['total'];
                $taxaConclusao = $pedidosHoje > 0 ? ((int)$stats['concluidos'] / $pedidosHoje) * 100 : 0;

                // 2. Métrica de Performance
                $sqlSpeed = "SELECT AVG(
                                TIMESTAMPDIFF(MINUTE, 
                                    data_criacao, 
                                    COALESCE(data_entrega, data_atualizacao)
                                )
                             ) 
                             FROM pedidos 
                             WHERE status = 'entregue' 
                             AND DATE(COALESCE(data_entrega, data_atualizacao)) = CURDATE()";
                             
                $stmtSpeed = $pdo->prepare($sqlSpeed);
                $stmtSpeed->execute();
                $avgDelivery = $stmtSpeed->fetchColumn();
                $tempoMedio = $avgDelivery ? round($avgDelivery) : 0;

                // 3. Alertas
                $sqlAlert = "SELECT COUNT(*) FROM pedidos 
                             WHERE status = 'pendente' 
                             AND TIMESTAMPDIFF(MINUTE, data_criacao, NOW()) > 5";
                $stmtAlert = $pdo->prepare($sqlAlert);
                $stmtAlert->execute();
                $pendentesAtrasados = $stmtAlert->fetchColumn();

                $alerts = [];
                if ($pendentesAtrasados > 0) {
                    $alerts[] = ['type' => 'warning', 'icon' => 'exclamation-triangle', 'message' => "$pendentesAtrasados pedidos aguardando há +5min!", 'time' => ' Agora'];
                } else {
                    $alerts[] = ['type' => 'success', 'icon' => 'check-circle', 'message' => "Pedidos em dia.", 'time' => 'Agora'];
                }

                // 4. Equipe
                $sqlTeam = "SELECT id, nome, tipo, ultimo_acesso,
                                CASE WHEN ultimo_acesso >= DATE_SUB(NOW(), INTERVAL 5 MINUTE) THEN 'online' ELSE 'offline' END as status_calculado
                            FROM usuarios WHERE tipo IN ('Admin', 'Funcionario') AND ativo = 1
                            ORDER BY status_calculado DESC, nome ASC";
                $stmtTeam = $pdo->query($sqlTeam);
                $membros = $stmtTeam->fetchAll(PDO::FETCH_ASSOC);
                
                $team = [];
                foreach($membros as $m) {
                    $isMe = ($m['id'] == $usuarioId);
                    $lastSeen = $m['ultimo_acesso'] ? date('H:i', strtotime($m['ultimo_acesso'])) : 'Nunca';
                    $team[] = ['name' => htmlspecialchars($m['nome']) . ($isMe ? ' (Você)' : ''), 'status' => $m['status_calculado'], 'station' => $m['tipo'], 'last_seen' => $lastSeen];
                }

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
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-{$nonce}' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; img-src 'self' data: https:; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; connect-src 'self';");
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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
            <!-- LOGO NA SIDEBAR -->
            <div class="logo-area" style="display:flex; align-items:center; gap:10px; margin-bottom:10px;">
                <?php if (!empty($logoEmpresa)): ?>
                    <img src="<?php echo htmlspecialchars($logoEmpresa); ?>" 
                         alt="Logo" 
                         style="height:40px; width:40px; border-radius:50%; object-fit:cover;"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                    <i class="fas fa-fire" style="display:none; font-size:24px; color:var(--color-primary);"></i>
                <?php else: ?>
                    <i class="fas fa-fire" style="font-size:24px; color:var(--color-primary);"></i>
                <?php endif; ?>
                <h2 style="margin:0; font-size:18px;">Gestão</h2>
            </div>
            <button class="sidebar-close-btn" id="sidebar-close"><i class="fas fa-times"></i></button>
        </div>
        
        <div class="sidebar-content">
            <div class="menu-group">
                <div class="menu-label">Operacional</div>
                <a href="dashboard.php" class="menu-item active" style="color:var(--color-primary); background:var(--color-background-light); border-left-color:var(--color-primary)">
                    <i class="fas fa-chart-line"></i> Dashboard
                </a>
                <a href="#" class="menu-item" data-action="go-to-cardapio"><i class="fas fa-cash-register"></i> Novo Pedido Balcão</a>
                <a href="#" class="menu-item" data-action="go-to-pedidos-web"><i class="fas fa-clipboard-list"></i> Gestão de Pedidos</a>
                <a href="#" class="menu-item" data-action="go-to-estoque-dia"><i class="fas fa-boxes"></i> Estoque do Dia</a>
            </div>

            <div class="menu-group">
                <div class="menu-label">Cadastros</div>
                <a href="#" class="menu-item" data-action="go-to-produtos"><i class="fas fa-hamburger"></i> Produtos e Categorias</a>
                <a href="#" class="menu-item" data-action="go-to-servicos"><i class="fas fa-calendar-alt"></i> Serviços e Recessos</a>
                <a href="#" class="menu-item" data-action="go-to-taxas"><i class="fas fa-map-marker-alt"></i> Taxas de Entrega</a>
                <a href="#" class="menu-item" data-action="go-to-usuarios"><i class="fas fa-users-cog"></i> Usuários e Equipe</a>
            </div>
        </div>

        <div class="sidebar-footer">
            <!-- REDES SOCIAIS -->
            <div class="social-links" style="display:flex; justify-content:center; gap:15px; margin-bottom:10px;">
                <?php if($instagram): ?>
                    <a href="https://instagram.com/<?php echo htmlspecialchars(str_replace('@', '', $instagram)); ?>" target="_blank" style="color:#E1306C;"><i class="fab fa-instagram fa-lg"></i></a>
                <?php endif; ?>
                <?php if($whatsapp): ?>
                    <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $whatsapp); ?>" target="_blank" style="color:#25D366;"><i class="fab fa-whatsapp fa-lg"></i></a>
                <?php endif; ?>
            </div>
            <small>Versão 20.0<br><?php echo htmlspecialchars($nomeEmpresa); ?></small>
        </div>
    </aside>

    <div class="background-animation"></div>

    <div class="principal">
        <header class="header-section">
            <div class="logo-container">
                <button class="menu-toggle-btn" id="menu-toggle"><i class="fas fa-bars"></i></button>
                
                <!-- LOGO NO HEADER PRINCIPAL -->
                <?php if (!empty($logoEmpresa)): ?>
                    <img src="<?php echo htmlspecialchars($logoEmpresa); ?>" 
                         alt="Logo" 
                         style="height:45px; width:45px; border-radius:50%; object-fit:cover; margin-right:10px;"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                    <div class="logo-icon" style="display:none;"><i class="fas fa-fire"></i></div>
                <?php else: ?>
                    <div class="logo-icon"><i class="fas fa-fire"></i></div>
                <?php endif; ?>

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

        <!-- (Restante do HTML Mantido Igual - Cards, Gráficos, etc) -->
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
                    <button class="action-button" data-action="go-to-cardapio"><i class="fas fa-utensils"></i> <span>Novo Pedido Balcão</span></button>
                    <button class="action-button" data-action="go-to-pedidos-web"><i class="fas fa-clipboard-list"></i> <span>Gestão de Pedidos</span></button>
                    <button class="action-button" data-action="go-to-estoque-dia"><i class="fas fa-boxes"></i> <span>Estoque do Dia</span></button>
                </div>
            </section>

            <section class="dashboard-section smart-alerts-section">
                <h3><i class="fas fa-bell"></i> Notificações</h3>
                <div class="alert-list" id="smart-alerts-list"><div class="empty-state">Carregando...</div></div>
            </section>

            <section class="dashboard-section team-status-section">
                <h3><i class="fas fa-users"></i> Equipe</h3>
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

    <div id="notificationArea" class="notificationArea"></div>
    <script nonce="<?php echo $nonce; ?>" src="js/logger.js"></script>
    <script nonce="<?php echo $nonce; ?>" src="js/dashboard.js"></script>
</body>
</html>