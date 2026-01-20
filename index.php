<?php
/**
 * INDEX (HOME) - VERSÃO 20.18
 * Layout: Simplificado (Novo Pedido + Histórico)
 */

define('BASE_DIR', __DIR__);

if (file_exists(BASE_DIR . '/includes/security.php')) require_once BASE_DIR . '/includes/security.php';
if (file_exists(BASE_DIR . '/includes/auth.php')) require_once BASE_DIR . '/includes/auth.php';

if (!function_exists('h')) { function h($str) { return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8'); } }
if (!function_exists('getLinkWhats')) { function getLinkWhats($num) { if (empty($num)) return '#'; return "https://wa.me/" . preg_replace('/\D/', '', $num); } }
if (!function_exists('getLinkMaps')) { function getLinkMaps($code) { if (empty($code)) return '#'; return "https://www.google.com/maps/search/?api=1&query=" . urlencode($code); } }

$apiPath = BASE_DIR . '/api/index.php';
$homeData = file_exists($apiPath) ? require $apiPath : [
    'empresa' => ['nome' => 'Sistema', 'logo' => '', 'telefone' => '', 'pluscode' => ''],
    'status' => ['loja_aberta' => false, 'servicos' => ['almoco'=>false, 'jantinha'=>false, 'assados'=>false]]
];

$empresa = $homeData['empresa'];
$status  = $homeData['status'];

$isLogged = function_exists('estaAutenticado') ? estaAutenticado() : false;
$usuarioNome = ($isLogged && isset($_SESSION['usuario_nome'])) ? $_SESSION['usuario_nome'] : 'Visitante';
$usuarioId = ($isLogged && isset($_SESSION['usuario_id'])) ? $_SESSION['usuario_id'] : 0;
$nonce = isset($nonce) ? $nonce : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo h($empresa['nome']); ?> - Início</title>
    <link rel="stylesheet" href="css/style_index.css?v=20.18">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" nonce="<?php echo $nonce; ?>"></script>
</head>
<body>
    
    <div id="appData" 
         data-user-name="<?php echo h($usuarioNome); ?>" 
         data-user-id="<?php echo h($usuarioId); ?>"
         data-empresa-nome="<?php echo h($empresa['nome']); ?>"
         data-loja-aberta="<?php echo $status['loja_aberta'] ? 'true' : 'false'; ?>"
         style="display:none;"></div>

    <div class="principal">
        
        <header class="header-section">
            <div class="logo-container">
                <?php if (!empty($empresa['logo'])): ?>
                    <img src="<?php echo h($empresa['logo']); ?>" alt="Logo" class="logo-icon" style="object-fit:cover;">
                <?php else: ?>
                    <div class="logo-icon"><i class="fas fa-utensils"></i></div>
                <?php endif; ?>
                <div class="logo-text">
                    <h1><?php echo h($empresa['nome']); ?></h1>
                    <p class="logo-subtitle">Bem-vindo</p>
                </div>
            </div>
            
            <div class="header-actions">
                <?php if ($isLogged): ?>
                    <div class="user-welcome">
                        <span>Olá, <strong><?php echo h($usuarioNome); ?></strong></span>
                    </div>
                    <button class="btn-pill btn-logout" data-action="logout"><i class="fas fa-sign-out-alt"></i> Sair</button>
                <?php else: ?>
                    <a href="login.php" class="btn-pill btn-outline"><i class="fas fa-sign-in-alt"></i> Entrar</a>
                    <a href="registro.php" class="btn-pill btn-primary"><i class="fas fa-user-plus"></i> Criar Conta</a>
                <?php endif; ?>
            </div>
        </header>

        <!-- STATUS CARD -->
        <section class="status-card">
            <div class="status-info">
                <div class="status-indicator">
                    <div id="statusDot" class="status-dot"></div>
                    <span id="statusText" class="status-text">Verificando...</span>
                </div>
                <div class="available-services">
                    <!-- Exibe o que tem disponível -->
                    <?php if($status['servicos']['almoco']): ?><span class="service-tag available"><i class="fas fa-sun"></i> Almoço</span><?php endif; ?>
                    <?php if($status['servicos']['assados']): ?><span class="service-tag available"><i class="fas fa-fire"></i> Assados</span><?php endif; ?>
                    <?php if($status['servicos']['jantinha']): ?><span class="service-tag available"><i class="fas fa-moon"></i> Jantinha</span><?php endif; ?>
                </div>
            </div>
            <div class="current-time">
                <i class="far fa-clock"></i> <span id="currentTime">--:--</span>
            </div>
        </section>

        <!-- MENU GRID (REORGANIZADO) -->
        <main class="menu-grid" style="grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));">
            
            <!-- 1. CARD NOVO PEDIDO (DESTAQUE) -->
            <div class="menu-card featured" data-category="geral">
                <div class="card-icon"><i class="fas fa-utensils"></i></div>
                <h3>Fazer Pedido</h3>
                <p class="card-description">Acesse nosso cardápio completo. Almoço, Assados e Jantinha.</p>
                <div class="quick-features">
                    <span class="feature-item"><i class="fas fa-motorcycle"></i> Delivery</span>
                    <span class="feature-item"><i class="fas fa-shopping-bag"></i> Retirada</span>
                </div>
                <!-- Este botão abre o cardápio direto -->
                <button class="btn-card featured" data-action="open-menu" data-type="todos">Ver Cardápio</button>
            </div>

            <!-- 2. CARD MEUS PEDIDOS (HISTÓRICO) -->
            <div class="menu-card">
                <div class="card-icon" style="background: #e3f2fd; color: #2196f3;"><i class="fas fa-history"></i></div>
                <h3>Meus Pedidos</h3>
                <p class="card-description">Acompanhe o status do seu pedido atual ou veja seu histórico.</p>
                <div class="quick-features">
                    <span class="feature-item"><i class="fas fa-clock"></i> Status</span>
                    <span class="feature-item"><i class="fas fa-list"></i> Detalhes</span>
                </div>
                <?php if ($isLogged): ?>
                    <a href="historico_pedidos.php" class="btn-card" style="text-decoration:none; display:inline-block;">Ver Histórico</a>
                <?php else: ?>
                    <a href="login.php" class="btn-card">Entrar para ver</a>
                <?php endif; ?>
            </div>

        </main>

        <!-- CONTATOS -->
        <section class="contatos-section">
            <h3 class="contatos-title">Fale Conosco</h3>
            <div class="contatos">
                <?php if (!empty($empresa['telefone'])): ?>
                    <a href="<?php echo getLinkWhats($empresa['telefone']); ?>" target="_blank" class="social-link whatsapp">
                        <i class="fab fa-whatsapp"></i> WhatsApp
                    </a>
                <?php endif; ?>
                <?php if (!empty($empresa['instagram'])): ?>
                    <a href="<?php echo h($empresa['instagram']); ?>" target="_blank" class="social-link instagram">
                        <i class="fab fa-instagram"></i> Instagram
                    </a>
                <?php endif; ?>
                <?php if (!empty($empresa['pluscode'])): ?>
                    <a href="<?php echo getLinkMaps($empresa['pluscode']); ?>" target="_blank" class="social-link location">
                        <i class="fas fa-map-marker-alt"></i> Localização
                    </a>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <!-- MODAL FECHADO -->
    <div id="modalEstabelecimentoFechado" class="modal" aria-hidden="true">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-store-slash"></i> Estamos Fechados</h2>
                <button class="close-btn" data-action="close-closed-modal">&times;</button>
            </div>
            <div class="modal-body">
                <div id="currentStatusInfo"></div>
                <div class="modal-actions" style="display:flex; flex-direction:column; gap:10px;">
                    <button class="btn-pill btn-primary" id="btnRedirectCardapio" style="width:100%; justify-content:center;">
                        <i class="fas fa-calendar-alt"></i> Ver Cardápio (Agendar)
                    </button>
                    <button class="btn-pill btn-outline" data-action="close-closed-modal" style="width:100%; justify-content:center;">
                        Fechar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="js/index.js?v=20.18" nonce="<?php echo $nonce; ?>"></script>
</body>
</html>