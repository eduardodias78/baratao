<?php
/**
 * BARATÃO ASSADOS - PÁGINA DE MEUS PEDIDOS
 *
 * Este arquivo exibe o histórico de pedidos do usuário autenticado.
 * Inclui verificação de autenticação, dados do usuário e funcionalidade de logout.
 * Utiliza funções de segurança e autenticação de arquivos externos.
 */

// ==================== 1. TRATAMENTO DE ERROS CRÍTICO & CAPTURA DE OUTPUT ====================
// Inicia a captura de output para evitar que erros PHP ou warnings quebrem o HTML/JSON.
ob_start();

// Configuração de erros para não exibir no output, mas logar em arquivo.
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
// O arquivo de log será gerenciado pela classe Logger.

// ==================== 2. INCLUIR ARQUIVOS ESSENCIAIS E DEFINIR BASE_DIR ====================
// Define o diretório base para inclusões
define('BASE_DIR', __DIR__);

require_once BASE_DIR . '/config/database.php'; // Inclui a conexão com o banco de dados e session_start()
require_once BASE_DIR . '/includes/logger.php'; // Inclui o sistema de logging
require_once BASE_DIR . '/includes/security.php'; // Inclui funções de segurança (CSRF, sanitização, hash)
require_once BASE_DIR . '/includes/auth.php'; // Inclui funções de autenticação (login, registro, token reset)

// Configura o logger para esta página
Logger::setLogFile(BASE_DIR . '/logs/app.log'); // Log geral da aplicação
Logger::setMinLogLevel('INFO'); // Em produção, use 'INFO' ou 'WARNING'

// Inicia a sessão PHP para gerenciar o estado do usuário.
// session_start() já deve ter sido chamado em database.php, mas é bom garantir.
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Define o modo de desenvolvimento. Em produção, deve ser 'false'.
const DEV_MODE = true;

// ==================== 3. HEADERS HTTP & CSP ====================
// Headers de segurança adicionais
header('X-Frame-Options: DENY'); // Protege contra clickjacking
header('X-Content-Type-Options: nosniff'); // Previne MIME-sniffing
header('X-XSS-Protection: 1; mode=block'); // Proteção contra XSS

// Gera um nonce para Content Security Policy (CSP)
$nonce = base64_encode(random_bytes(16));

// --- Content Security Policy (CSP) Header ---
// Protege contra ataques XSS e injeção de conteúdo malicioso.
// 'self' permite recursos da mesma origem.
// 'unsafe-inline' para style-src é necessário se houver estilos inline ou de bibliotecas que os utilizem.
// 'nonce-{$nonce}' para script-src permite apenas scripts com o nonce correspondente.
header("Content-Security-Policy: default-src 'self'; " .
       "style-src 'self' https://fonts.googleapis.com https://cdnjs.cloudflare.com 'unsafe-inline'; " .
       "font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; " .
       "script-src 'self' 'nonce-{$nonce}'; " .
       "img-src 'self' data:; " . // Permite imagens de 'self' e data URIs
       "connect-src 'self'; " . // Permite conexões AJAX para 'self'
       "frame-ancestors 'none';"); // Protege contra clickjacking

// ==================== 4. VERIFICAÇÃO DE CONEXÃO PDO GLOBAL ====================
// Garante que $pdo esteja disponível e seja uma instância válida de PDO.
// A função conectarBanco() de database.php já lida com a criação e reutilização.
global $pdo;
if (!isset($pdo) || !$pdo instanceof PDO) {
    try {
        $pdo = conectarBanco(); // Tenta reconectar se $pdo não estiver válido
        Logger::log('INFO', "[HISTORICO_PEDIDOS] Conexão PDO restabelecida.");
    } catch (Exception $e) {
        Logger::log('CRITICAL', "[HISTORICO_PEDIDOS] Erro crítico ao conectar ao banco de dados: " . $e->getMessage());
        // Em modo de desenvolvimento, exibe o erro. Em produção, mostra uma mensagem genérica.
        if (DEV_MODE) {
            die("Erro interno do servidor: " . $e->getMessage());
        } else {
            die("Erro interno do servidor. Por favor, tente novamente mais tarde.");
        }
    }
}

// ==================== 5. PROCESSAMENTO DE LOGOUT SEGURO (via POST) ====================
// Verifica se a requisição é POST, se a ação é 'logout' e se o token CSRF é válido.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'logout') {
    // Valida o token CSRF para prevenir ataques de Cross-Site Request Forgery
    if (!isset($_POST['csrf_token']) || !verificarTokenCSRF($_POST['csrf_token'])) { // Usa função de security.php
        Logger::log('WARNING', "[HISTORICO_PEDIDOS] Tentativa de CSRF detectada no logout. IP: " . obterIPCliente());
        header('Location: login.php?error=csrf_invalid'); // Redireciona para login com erro
        exit;
    }

    $userId = $_SESSION['usuario_id'] ?? 'N/A';
    $userName = $_SESSION['usuario_nome'] ?? 'N/A';

    fazerLogout(); // Função de auth.php que destrói a sessão de forma segura

    Logger::log('INFO', "[HISTORICO_PEDIDOS] Usuário ID: {$userId} ({$userName}) deslogado com sucesso.");
    // Redireciona para a página de login após o logout
    header('Location: login.php');
    exit;
}

// ==================== 6. VERIFICAÇÃO DE AUTENTICAÇÃO E DADOS DO USUÁRIO ====================
// Se o usuário não estiver autenticado, redireciona para a página de login.
if (!estaAutenticado()) { // Usa função de auth.php
    Logger::log('INFO', "[HISTORICO_PEDIDOS] Usuário não autenticado. Redirecionando para login.php.");
    header('Location: login.php');
    exit;
}

// Obter dados do usuário autenticado.
$usuario = obterUsuarioAutenticado($pdo); // Usa função de auth.php

// Se não conseguir obter os dados do usuário (ex: sessão inválida, usuário removido do BD),
// destrói a sessão e redireciona para a página de login.
if (!$usuario) {
    Logger::log('WARNING', "[HISTORICO_PEDIDOS] Dados do usuário não encontrados ou inválidos para ID " . ($_SESSION['usuario_id'] ?? 'N/A') . ". Destruindo sessão e redirecionando.");
    fazerLogout(); // Função de auth.php que destrói a sessão de forma segura
    header('Location: login.php');
    exit;
}

// Preparar dados do usuário para serem usados no JavaScript.
// Usamos htmlspecialchars para prevenir ataques XSS (Cross-Site Scripting)
// e json_encode para passar o token CSRF como um objeto JavaScript válido.
$nomeUsuario = htmlspecialchars($usuario['nome'] ?? 'Usuário', ENT_QUOTES, 'UTF-8');
$idUsuario = htmlspecialchars($usuario['id'] ?? 'N/A', ENT_QUOTES, 'UTF-8');
$usuarioCpf = htmlspecialchars($usuario['cpf'] ?? 'N/A', ENT_QUOTES, 'UTF-8');
$usuarioTipo = htmlspecialchars($usuario['tipo'] ?? 'Cliente', ENT_QUOTES, 'UTF-8'); // Adicionado tipo de usuário
$csrfToken = gerarTokenCSRF(); // Usa função de security.php
$csrfTokenJs = json_encode($csrfToken); // O token CSRF também é passado para o JS

Logger::log('INFO', "[HISTORICO_PEDIDOS] Usuário {$nomeUsuario} (ID: {$idUsuario}, Tipo: {$usuarioTipo}) acessou a página de histórico de pedidos.");

// Limpa qualquer output capturado antes de enviar o HTML
ob_end_clean();
?>
<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Meus Pedidos - Baratão Assados</title>
    <link rel="stylesheet" href="css/style_pedidos.css" />
    <link
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
      rel="stylesheet"
    />
    <link
      href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
      rel="stylesheet"
    />
  </head>
  <body>
    <div class="background-animation"></div>

    <section class="principal">
      <!-- Header com Logo e Navegação -->
      <div class="header-section">
        <div class="logo-container">
          <div class="logo-icon">
            <i class="fas fa-fire"></i>
          </div>
          <div class="logo-text">
            <h1>Meus Pedidos</h1>
            <p class="logo-subtitle">Acompanhe seu histórico</p>
          </div>
        </div>

        <div class="header-actions">
          <button
            class="btn-back"
            data-action="navigate-back"
            aria-label="Voltar à página inicial"
          >
            <i class="fas fa-arrow-left"></i>
            <span>Voltar</span>
          </button>
          <!-- Formulário de Logout (oculto, acionado via JS) -->
          <form id="logoutForm" action="historico_pedidos.php" method="POST" style="display:none;">
              <input type="hidden" name="action" value="logout">
              <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
          </form>
          <button
            class="btn-logout"
            data-action="logout"
            aria-label="Sair da conta"
          >
            <i class="fas fa-sign-out-alt"></i>
            <span>Sair</span>
          </button>
        </div>
      </div>

      <!-- Card de status do usuário -->
      <div class="user-status-card">
        <div class="user-info">
          <div class="user-avatar">
            <i class="fas fa-user"></i>
          </div>
          <div class="user-details">
            <h3 id="userName"><?php echo $nomeUsuario; ?></h3>
            <p id="userID">ID: <?php echo $idUsuario; ?></p>
          </div>
        </div>
        <div class="user-stats">
          <div class="stat-item">
            <span class="stat-number" id="totalOrders">0</span>
            <span class="stat-label">Pedidos</span>
          </div>
          <div class="stat-item">
            <span class="stat-number" id="totalSpent">R$ 0,00</span>
            <span class="stat-label">Gasto Total</span>
          </div>
          <div class="stat-item">
            <span class="stat-number" id="averageOrder">R$ 0,00</span>
            <span class="stat-label">Ticket Médio</span>
          </div>
        </div>
      </div>

      <!-- Seção de Filtros e Busca -->
      <div class="orders-filter-section">
        <div class="filter-header">
          <h3><i class="fas fa-filter"></i> Filtrar Pedidos</h3>
        </div>

        <div class="filters-container">
          <!-- Abas de Status -->
          <div class="status-tabs">
            <button class="status-tab active" data-filter="all">
              <i class="fas fa-list"></i>
              <span>Todos</span>
              <span class="tab-count" id="countAll">0</span>
            </button>
            <button class="status-tab" data-filter="pending">
              <i class="fas fa-clock"></i>
              <span>Pendentes</span>
              <span class="tab-count" id="countPending">0</span>
            </button>
            <button class="status-tab" data-filter="confirmed">
              <i class="fas fa-check-circle"></i>
              <span>Confirmados</span>
              <span class="tab-count" id="countConfirmed">0</span>
            </button>
            <button class="status-tab" data-filter="delivered">
              <i class="fas fa-truck"></i>
              <span>Entregues</span>
              <span class="tab-count" id="countDelivered">0</span>
            </button>
            <button class="status-tab" data-filter="cancelled">
              <i class="fas fa-times-circle"></i>
              <span>Cancelados</span>
              <span class="tab-count" id="countCancelled">0</span>
            </button>
          </div>

          <!-- Busca e Ordenação -->
          <div class="search-sort-container">
            <div class="search-box">
              <i class="fas fa-search"></i>
              <input
                type="text"
                id="searchInput"
                class="search-input"
                placeholder="Buscar por número do pedido..."
                aria-label="Buscar pedidos"
              />
            </div>

            <select
              id="sortSelect"
              class="sort-select"
              aria-label="Ordenar pedidos"
            >
              <option value="recent">Mais Recentes</option>
              <option value="oldest">Mais Antigos</option>
              <option value="highest">Maior Valor</option>
              <option value="lowest">Menor Valor</option>
            </select>
          </div>
        </div>
      </div>

      <!-- Lista de Pedidos -->
      <div class="orders-container">
        <div class="orders-list" id="ordersList">
          <!-- Pedidos serão carregados dinamicamente pelo JavaScript -->
          <div class="empty-state">
            <i class="fas fa-inbox"></i>
            <h3>Nenhum pedido encontrado</h3>
            <p>Você ainda não fez nenhum pedido. Que tal começar agora?</p>
            <button class="btn-card" data-action="go-to-menu">
              <i class="fas fa-utensils"></i>
              Ver Cardápio
            </button>
          </div>
        </div>
        <!-- Controles de Paginação -->
        <div class="pagination-controls" id="paginationControls">
            <button class="pagination-button" id="prevPage" disabled><i class="fas fa-chevron-left"></i> Anterior</button>
            <span class="pagination-info" id="pageInfo">Página 1 de 1</span>
            <button class="pagination-button" id="nextPage" disabled>Próxima <i class="fas fa-chevron-right"></i></button>
        </div>
      </div>

      <!-- Modal de Detalhes do Pedido -->
      <div
        id="modalOrderDetails"
        class="modal"
        role="dialog"
        aria-labelledby="modal-order-title"
        aria-hidden="true"
      >
        <div class="modal-content modal-large">
          <div class="modal-header">
            <h2 id="modal-order-title">Detalhes do Pedido</h2>
            <button
              class="close-btn"
              data-action="close-order-modal"
              aria-label="Fechar modal"
            >
              &times;
            </button>
          </div>
          <div class="modal-body">
            <div class="order-details-content" id="orderDetailsContent">
              <!-- Conteúdo será preenchido dinamicamente pelo JavaScript -->
            </div>
          </div>
        </div>
      </div>

      <!-- Seção de Contatos -->
      <div class="contatos-section">
        <p class="contatos-title">Onde nos encontrar</p>
        <div class="contatos">
          <a
            href="https://www.instagram.com/barataoassados/"
            target="_blank"
            rel="noopener"
            class="social-link instagram"
            aria-label="Instagram"
          >
            <i class="fab fa-instagram"></i>
            <span>Instagram</span>
          </a>
          <a
            href="https://wa.me/5500000000000"
            target="_blank"
            rel="noopener"
            class="social-link whatsapp"
            aria-label="WhatsApp"
          >
            <i class="fab fa-whatsapp"></i>
            <span>WhatsApp</span>
          </a>
          <a
            href="https://www.google.com/maps/dir//Esquina+com+-+Rua+Argentina,+Av.+Palestina+-+Boa+Vista,+An%C3%Aápolis+-+GO,+75083-265/@-16.2866407,-48.9505168,15z/data=!4m8!4m7!1m0!1m5!1m1!1s0x935ea58d3281efbb:0xc0032903d5f4b994!2m2!1d-48.9447717!2d-16.3046717?entry=ttu&g_ep=EgoyMDI1MTIwMi4wIKXMDSoASAFQAw%3D%3D"
            target="_blank"
            rel="noopener"
            class="social-link location"
            aria-label="Localização"
          >
            <i class="fas fa-map-marker-alt"></i>
            <span>Localização</span>
          </a>
        </div>
      </div>
    </section>

    <!-- Área de notificações -->
    <div
      id="notificationArea"
      class="notification-area"
      aria-live="polite"
    ></div>

    <!-- Elemento para passar dados do PHP para o JavaScript -->
    <div id="app-data"
         data-user-name="<?php echo $nomeUsuario; ?>"
         data-user-id="<?php echo $idUsuario; ?>"
         data-user-cpf="<?php echo $usuarioCpf; ?>"
         data-user-type="<?php echo $usuarioTipo; ?>"
         data-csrf-token="<?php echo $csrfTokenJs; ?>"
         data-dev-mode="<?php echo (DEV_MODE ? 'true' : 'false'); ?>">
    </div>

    <!-- Inclusão dos scripts JavaScript com nonce para CSP -->
    <script src="js/logger.js" defer nonce="<?php echo $nonce; ?>"></script>
    <script src="js/historico_pedidos.js" defer nonce="<?php echo $nonce; ?>"></script>
  </body>
</html>