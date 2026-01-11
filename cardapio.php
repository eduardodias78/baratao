<?php
/**
 * BARATÃO ASSADOS - PÁGINA DE CARDÁPIO E PEDIDOS
 *
 * Este arquivo exibe o cardápio de produtos e permite ao usuário montar seu pedido.
 * Inclui verificação de autenticação, dados do usuário e funcionalidade de logout seguro.
 *
 * Corrigido para usar as variáveis de sessão: $_SESSION['usuario_id'], $_SESSION['usuario_nome'], $_SESSION['usuario_cpf'].
 */

// Define o diretório base para includes.
define('BASE_DIR', __DIR__);

// Incluir arquivos de configuração e funções na ordem correta
// config/database.php deve iniciar session_start(), DEV_MODE, Logger e $pdo
require_once BASE_DIR . '/config/database.php';

// --- VERIFICAÇÃO CRÍTICA DO PDO ---
// Se a conexão com o banco de dados falhou em database.php, $pdo será null.
// Precisamos verificar isso antes de usar $pdo em qualquer função.
if (!isset($pdo) || !($pdo instanceof PDO)) {
    // Logger::log() pode não estar disponível se database.php falhou antes de inicializar o Logger.
    // Usamos error_log como fallback.
    error_log("[CARDAPIO] CRITICAL: Conexão PDO não estabelecida após incluir database.php. Redirecionando para login.");
    header('Location: login.php');
    exit;
}

// Agora que $pdo está garantido, podemos incluir os outros arquivos.
require_once BASE_DIR . '/includes/security.php';
require_once BASE_DIR . '/includes/auth.php';

// --- Geração de Nonce para CSP ---
// Um nonce (number once) é um valor criptográfico aleatório usado para permitir scripts específicos
// em um Content Security Policy (CSP), prevenindo ataques XSS.
$nonce = bin2hex(random_bytes(16));

// --- Content Security Policy (CSP) ---
// Define uma política de segurança de conteúdo para mitigar ataques XSS e injeção de dados.
// 'self' permite recursos da mesma origem.
// 'unsafe-inline' é usado para estilos inline, mas deve ser evitado se possível.
// 'nonce-{$nonce}' permite scripts com o atributo nonce correspondente.
header("Content-Security-Policy: default-src 'self'; " .
       "script-src 'self' 'nonce-{$nonce}' https://cdnjs.cloudflare.com; " .
       "style-src 'self' https://fonts.googleapis.com https://cdnjs.cloudflare.com 'unsafe-inline'; " . // 'unsafe-inline' para estilos dinâmicos ou de componentes
       "img-src 'self' data:; " . // Permite imagens de 'self' e data URIs
       "font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; " .
       "connect-src 'self'; " . // Permite conexões (fetch/XHR) para 'self'
       "frame-ancestors 'none'; " . // Previne clickjacking
       "form-action 'self'; " . // Permite envios de formulário apenas para 'self'
       "base-uri 'self';");

// --- Headers de Segurança Adicionais ---
header('X-Frame-Options: DENY'); // Previne clickjacking
header('X-Content-Type-Options: nosniff'); // Previne MIME-sniffing
header('X-XSS-Protection: 1; mode=block'); // Ativa proteção XSS no navegador

// Gera o token CSRF para esta requisição. Será usado no JavaScript para logout.
$csrf_token = gerarTokenCSRF(); // Usa a função do includes/security.php

// --- Verificação de Autenticação ---
// Se o usuário não estiver autenticado, redireciona para a página de login.
if (!estaAutenticado()) { // Usa a função do includes/auth.php
    Logger::log('WARNING', "[CARDAPIO] Usuário não autenticado. Redirecionando para login.php.");
    header('Location: login.php');
    exit;
}

// Obter dados do usuário autenticado do banco de dados.
$usuario = obterUsuarioAutenticado($pdo); // Usa a função do includes/auth.php com $pdo

// Se não conseguir obter os dados do usuário (ex: sessão inválida, usuário removido do BD),
// destrói a sessão e redireciona para a página de login.
if (!$usuario) {
    Logger::log('ERROR', "[CARDAPIO] Dados do usuário não encontrados no BD para ID " . ($_SESSION['usuario_id'] ?? 'N/A') . ". Destruindo sessão e redirecionando.");
    fazerLogout(); // Usa a função do includes/auth.php
    header('Location: login.php');
    exit;
}

// --- Processamento de Logout Seguro (via POST) ---
// Verifica se a requisição é POST, se a ação é 'logout' e se o token CSRF é válido.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'logout') {
    // Valida o token CSRF para prevenir ataques de Cross-Site Request Forgery
    if (!verificarTokenCSRF($_POST['csrf_token'] ?? '')) { // Usa a função do includes/security.php
        Logger::log('WARNING', "[CARDAPIO] Tentativa de CSRF detectada no logout.");
        header('Location: cardapio.php?error=csrf_invalid'); // Redireciona para a mesma página com um erro
        exit;
    }

    fazerLogout(); // Usa a função do includes/auth.php
    Logger::log('INFO', "[CARDAPIO] Usuário " . $usuario['nome'] . " (ID: " . $usuario['id'] . ") deslogado com sucesso.");
    // Redireciona para a página de login após o logout
    header('Location: login.php');
    exit;
}

// Preparar dados do usuário para serem usados no JavaScript.
// Usamos htmlspecialchars para prevenir ataques XSS (Cross-Site Scripting)
// e json_encode para passar os dados como um objeto JavaScript válido.
$nomeUsuario = htmlspecialchars($usuario['nome'], ENT_QUOTES, 'UTF-8');
$usuarioId = htmlspecialchars($usuario['id'], ENT_QUOTES, 'UTF-8');
$usuarioCpf = htmlspecialchars($usuario['cpf'], ENT_QUOTES, 'UTF-8');
$usuarioTipo = htmlspecialchars($_SESSION['usuario_tipo'] ?? 'Cliente', ENT_QUOTES, 'UTF-8'); // Adicionado tipo de usuário
$csrfTokenJs = json_encode($csrf_token); // O token CSRF também é passado para o JS

Logger::log('INFO', "[CARDAPIO] Usuário {$nomeUsuario} (ID: {$usuarioId}, Tipo: {$usuarioTipo}) acessou a página do cardápio.");
?>
<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Cardápio & Pedidos - Baratão Assados</title>
    <link rel="stylesheet" href="css/style_cardapio.css" />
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
      <header class="header-section">
        <div class="logo-container">
          <div class="logo-icon">
            <i class="fas fa-fire"></i>
          </div>
          <div class="logo-text">
            <h1>Cardápio & Pedidos</h1>
            <p class="logo-subtitle">Escolha seus sabores e faça seu pedido!</p>
          </div>
        </div>
        <div class="header-actions">
          <button
            class="btn-cart"
            data-action="toggle-cart"
            aria-label="Abrir carrinho"
          >
            <i class="fas fa-shopping-cart"></i>
            <span class="cart-count" id="cartCount">0</span>
          </button>
          <button
            class="btn-back"
            data-action="navigate-home"
            aria-label="Voltar à página inicial"
          >
            <i class="fas fa-arrow-left"></i>
            <span>Voltar</span>
          </button>
        </div>
      </header>

      <div class="status-card">
        <div class="status-info">
          <div class="status-indicator">
            <div class="status-dot status-open"></div>
            <span class="status-text">Aberto agora</span>
          </div>
          <div class="current-time" id="currentTime"></div>
        </div>
        <div class="available-services" id="availableServices"></div>
      </div>

      <div class="main-container">
        <main class="menu-section">
          <div class="time-filters">
            <h3><i class="fas fa-utensils"></i> Nosso Cardápio</h3>
            <div class="filters-buttons" id="categoryFilters">
              <!-- Botão "Todos" é estático, outros filtros serão gerados dinamicamente -->
              <button class="filter-btn active" data-filter="all">
                <i class="fas fa-list"></i> Todos
              </button>
            </div>
          </div>
          <div class="categories-menu" id="categoriesMenu">
            <!-- Categorias e produtos serão gerados dinamicamente aqui -->
          </div>
        </main>

        <aside class="cart-section" id="cartSection">
          <div class="cart-header">
            <h3><i class="fas fa-shopping-cart"></i> Meu Pedido</h3>
            <div class="cart-summary">
              <span class="items-count" id="itemsCount">0 itens</span>
              <button
                class="btn-clear-cart"
                data-action="clear-cart"
                aria-label="Limpar carrinho"
              >
                <i class="fas fa-trash"></i>
              </button>
            </div>
          </div>
          <div class="cart-content">
            <div class="cart-items" id="cartItems">
              <div class="empty-cart">
                <i class="fas fa-cart-plus"></i>
                <p>Seu carrinho está vazio</p>
                <span>Adicione itens do cardápio</span>
              </div>
            </div>
            <div class="cart-footer">
              <div class="cart-total">
                <div class="total-line">
                  <span>Subtotal:</span
                  ><span class="subtotal" id="subtotal">R$ 0,00</span>
                </div>
                <div class="total-line delivery">
                  <span>Taxa de entrega:</span
                  ><span class="delivery-fee" id="deliveryFee">A calcular</span>
                </div>
                <div class="total-line total">
                  <span>Total:</span
                  ><span class="total-price" id="totalPrice">R$ 0,00</span>
                </div>
              </div>
              <div class="cart-actions">
                <button class="btn-schedule" data-action="show-schedule-modal">
                  <i class="fas fa-calendar-alt"></i> Agendar Pedido
                </button>
                <button class="btn-finalize" data-action="finalize-order">
                  <i class="fas fa-check"></i> Finalizar Pedido
                </button>
              </div>
            </div>
          </div>
        </aside>
      </div>

      <div
        id="modalAgendamento"
        class="modal"
        role="dialog"
        aria-labelledby="modal-title"
        aria-hidden="true"
      >
        <div class="modal-content">
          <div class="modal-header">
            <h2 id="modal-title">Agendar Pedido</h2>
            <button
              class="close-btn"
              data-action="close-schedule-modal"
              aria-label="Fechar modal"
            >
              &times;
            </button>
          </div>
          <div class="modal-body">
            <form class="schedule-form" id="scheduleForm">
              <div class="form-group">
                <label for="agendData">Data do Pedido:</label>
                <input type="date" id="agendData" required />
              </div>
              <div class="form-group">
                <label for="agendHorario">Horário:</label>
                <select id="agendHorario" required>
                  <option value="">Selecione o horário</option>
                  <option value="11:00">11:00 - Retirada</option>
                  <option value="12:00">12:00 - Retirada</option>
                  <option value="13:00">13:00 - Retirada</option>
                  <option value="14:00">14:00 - Retirada</option>
                  <option value="14:30">14:30 - Retirada (último)</option>
                  <option value="delivery">Delivery</option>
                </select>
              </div>
              <div class="payment-info">
                <div class="info-box">
                  <i class="fas fa-info-circle"></i>
                  <p>
                    Para agendamento é necessário pagar
                    <strong>40-50% do valor via PIX</strong>
                  </p>
                </div>
              </div>
              <button type="submit" class="btn-schedule-confirm">
                <i class="fas fa-calendar-check"></i> Confirmar Agendamento
              </button>
            </form>
          </div>
        </div>
      </div>

      <footer class="contatos-section">
        <p class="contatos-title">Onde nos encontrar</p>
        <div class="contatos">
          <a
            href="https://www.instagram.com/barataoassados/"
            target="_blank"
            rel="noopener"
            class="social-link instagram"
            ><i class="fab fa-instagram"></i><span>Instagram</span></a
          >
          <a
            href="https://wa.me/5500000000000"
            target="_blank"
            rel="noopener"
            class="social-link whatsapp"
            ><i class="fab fa-whatsapp"></i><span>WhatsApp</span></a
          >
          <a
            href="https://www.google.com/maps/dir//Esquina+com+-+Rua+Argentina,+Av.+Palestina+-+Boa+Vista,+An%C3%A1polis+-+GO,+75083-265/@-16.2866407,-48.9505168,15z/data=!4m8!4m7!1m0!1m5!1m1!1s0x935ea58d3281efbb:0xc0032903d5f4b994!2m2!1d-48.9447717!2d-16.3046717?entry=ttu&g_ep=EgoyMDI1MTIwMi4wIKXMDSoASAFQAw%3D%3D"
            target="_blank"
            rel="noopener"
            class="social-link location"
            ><i class="fas fa-map-marker-alt"></i><span>Localização</span></a
          >
        </div>
      </footer>
    </section>

    <div
      id="notificationArea"
      class="notification-area"
      aria-live="polite"
    ></div>

    <!-- Elemento para passar dados do PHP para o JavaScript -->
    <div id="app-data"
         data-user-name="<?php echo $nomeUsuario; ?>"
         data-user-id="<?php echo $usuarioId; ?>"
         data-user-cpf="<?php echo $usuarioCpf; ?>"
         data-user-type="<?php echo $usuarioTipo; ?>"
         data-csrf-token="<?php echo $csrfTokenJs; ?>"
         data-dev-mode="<?php echo (DEV_MODE ? 'true' : 'false'); ?>">
    </div>

    <!-- Inclusão dos scripts JavaScript com o atributo nonce para CSP -->
    <script src="js/logger.js" defer nonce="<?php echo $nonce; ?>"></script>
    <script src="js/cardapio.js" defer nonce="<?php echo $nonce; ?>"></script>
  </body>
</html>