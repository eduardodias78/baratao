<?php
/**
 * BARATÃO ASSADOS - MEUS PEDIDOS
 * Versão: 20.8 - Sem Footer de Redes Sociais
 */

define('BASE_DIR', __DIR__);

require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/security.php';
require_once BASE_DIR . '/includes/auth.php';
require_once BASE_DIR . '/includes/config_empresa.php';

// Segurança
$nonce = bin2hex(random_bytes(16));
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-{$nonce}' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; img-src 'self' data: https:; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; connect-src 'self'; frame-ancestors 'none';");

// Autenticação
if (!estaAutenticado()) { header('Location: login.php'); exit; }
$usuario = obterUsuarioAutenticado($pdo);

// Dados para a View
$nomeUsuario = htmlspecialchars($usuario['nome']);
$idUsuario = $usuario['id'];
$csrfToken = gerarTokenCSRF();

// Dados da Empresa
$nomeEmpresa = !empty($empresaConfig['nome']) ? $empresaConfig['nome'] : 'Meus Pedidos';
$logoEmpresa = !empty($empresaConfig['logo']) ? $empresaConfig['logo'] : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Meus Pedidos - <?php echo htmlspecialchars($nomeEmpresa); ?></title>
    
    <link rel="stylesheet" href="css/style_dashboard.css">
    <link rel="stylesheet" href="css/style_pedidos.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  </head>
  <body class="page-centered">
    <div class="background-animation"></div>

    <section class="principal">
      <!-- Header -->
      <div class="header-section">
        <div class="logo-container">
            <?php if (!empty($logoEmpresa)): ?>
                <img src="<?php echo htmlspecialchars($logoEmpresa); ?>" alt="Logo" style="height:50px; width:50px; border-radius:50%; object-fit:cover; margin-right:10px;">
            <?php else: ?>
                <div class="logo-icon"><i class="fas fa-fire"></i></div>
            <?php endif; ?>
            <div class="logo-text">
                <h1>Meus Pedidos</h1>
                <p class="logo-subtitle"><?php echo htmlspecialchars($nomeEmpresa); ?></p>
            </div>
        </div>

        <div class="header-actions">
          <!-- BOTÃO VOLTAR PADRÃO -->
          <a href="index.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> <span>Voltar</span>
          </a>
        </div>
      </div>

      <!-- Card Usuário -->
      <div class="user-status-card">
        <div class="user-info">
          <div class="user-avatar"><div class="avatar-circle"><?php echo strtoupper(substr($nomeUsuario, 0, 1)); ?></div></div>
          <div class="user-details">
            <h3 id="userName"><?php echo $nomeUsuario; ?></h3>
            <p id="userID">Cliente #<?php echo $idUsuario; ?></p>
          </div>
        </div>
        <div class="user-stats">
          <div class="stat-item"><span class="stat-number" id="totalOrders">0</span><span class="stat-label">Pedidos</span></div>
          <div class="stat-item"><span class="stat-number" id="totalSpent">R$ 0,00</span><span class="stat-label">Total Gasto</span></div>
        </div>
      </div>

      <!-- Filtros -->
      <div class="orders-filter-section">
        <div class="filters-container">
            <div class="status-tabs">
                <button class="status-tab active" data-filter="all"><i class="fas fa-list"></i> Todos <span class="tab-count" id="countAll">0</span></button>
                <button class="status-tab" data-filter="pendente"><i class="fas fa-clock"></i> Pendentes <span class="tab-count" id="countPending">0</span></button>
                <button class="status-tab" data-filter="confirmado"><i class="fas fa-check-circle"></i> Confirmados <span class="tab-count" id="countConfirmed">0</span></button>
                <button class="status-tab" data-filter="entregue"><i class="fas fa-truck"></i> Entregues <span class="tab-count" id="countDelivered">0</span></button>
            </div>
            <div class="search-sort-container">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" class="search-input" placeholder="Buscar pedido...">
                </div>
            </div>
        </div>
      </div>

      <!-- Lista -->
      <div class="orders-container">
        <div class="orders-list" id="ordersList">
            <div class="empty-state"><i class="fas fa-spinner fa-spin"></i><h3>Carregando...</h3></div>
        </div>
        <div class="pagination-controls" id="paginationControls" style="display:none;">
            <button class="pagination-button" id="prevPage" disabled><i class="fas fa-chevron-left"></i></button>
            <span class="pagination-info" id="pageInfo">1 / 1</span>
            <button class="pagination-button" id="nextPage" disabled><i class="fas fa-chevron-right"></i></button>
        </div>
      </div>

      <!-- Modal Detalhes -->
      <div id="modalOrderDetails" class="modal" style="display:none;">
        <div class="modal-content modal-large">
          <div class="modal-header">
            <h2 id="modal-order-title">Detalhes do Pedido</h2>
            <button class="close-btn" data-action="close-order-modal">&times;</button>
          </div>
          <div class="modal-body">
            <div class="order-details-content" id="orderDetailsContent"></div>
          </div>
        </div>
      </div>

      <!-- FOOTER REMOVIDO -->
      
    </section>

    <div id="app-data" data-csrf-token="<?php echo $csrfToken; ?>"></div>
    <script src="js/logger.js" nonce="<?php echo $nonce; ?>"></script>
    <script src="js/historico_pedidos.js" nonce="<?php echo $nonce; ?>"></script>
  </body>
</html>