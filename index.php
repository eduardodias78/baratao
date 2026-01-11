<?php
/**
 * BARATÃO ASSADOS - PÁGINA HOME
 * 
 * Sistema principal após login
 * Verificação de autenticação e exibição de dados do usuário
 */

// ==================== 1. CONFIGURAÇÃO INICIAL E INCLUSÃO DE ARQUIVOS ====================
// Define o diretório base para inclusões usando __DIR__
define('BASE_DIR', __DIR__);

// Incluir arquivos de configuração e funções na ordem especificada
// config/database.php deve iniciar a sessão e criar a conexão $pdo
require_once BASE_DIR . '/config/database.php'; 
require_once BASE_DIR . '/includes/logger.php';
require_once BASE_DIR . '/includes/security.php';
require_once BASE_DIR . '/includes/auth.php';

// Configura o logger para esta aplicação
Logger::setLogFile(BASE_DIR . '/logs/app.log');
Logger::setMinLogLevel('INFO'); // Em produção, use 'INFO' ou 'WARNING'

// ==================== 2. VERIFICAÇÃO DE CONEXÃO PDO GLOBAL ====================
// Garante que $pdo esteja disponível e seja uma instância válida de PDO.
// A função conectarBanco() de database.php já lida com a criação e reutilização.
global $pdo;
if (!isset($pdo) || !$pdo instanceof PDO) {
    try {
        $pdo = conectarBanco(); // Tenta reconectar se $pdo não estiver válido
        Logger::log('INFO', '[APP] PDO reconectado com sucesso na página principal.');
    } catch (Exception $e) {
        Logger::log('CRITICAL', '[APP] Erro crítico: Falha ao conectar com o banco de dados na página principal. ' . $e->getMessage());
        // Em caso de falha crítica na conexão, redireciona para login
        session_destroy();
        header('Location: login.php?error=db_connection_failed');
        exit;
    }
}

// ==================== 3. VERIFICAÇÃO DE AUTENTICAÇÃO ====================
if (!estaAutenticado()) {
    Logger::log('WARNING', '[APP] Tentativa de acesso não autenticado à página principal. Redirecionando para login.');
    header('Location: login.php');
    exit;
}

// ==================== 4. OBTENÇÃO DE DADOS DO USUÁRIO ====================
// Obter dados do usuário autenticado
$usuario = obterUsuarioAutenticado($pdo);

// Se não conseguir obter dados do usuário, destruir sessão e redirecionar para login
if (!$usuario) {
    Logger::log('ERROR', '[APP] Dados do usuário autenticado não encontrados na sessão ou DB. Destruindo sessão e redirecionando.');
    session_destroy();
    header('Location: login.php?error=user_data_missing');
    exit;
}

// ==================== 5. PROCESSAMENTO DE LOGOUT ====================
if (isset($_GET['logout'])) {
    $userId = $_SESSION['usuario_id'] ?? 'N/A';
    $userName = $_SESSION['usuario_nome'] ?? 'N/A';
    fazerLogout(); // Função de auth.php que destrói a sessão
    Logger::log('INFO', "[APP] Usuário {$userName} (ID: {$userId}) realizou logout.");
    header('Location: login.php');
    exit;
}

// ==================== 6. GERAÇÃO DE CSRF TOKEN E SANITIZAÇÃO DE DADOS ====================
$csrfToken = gerarTokenCSRF(); // Gera ou recupera o token CSRF para o frontend
$nomeUsuario = htmlspecialchars($usuario['nome'], ENT_QUOTES, 'UTF-8');
$usuarioId = htmlspecialchars($usuario['id'], ENT_QUOTES, 'UTF-8');
$usuarioTipo = htmlspecialchars($usuario['tipo'], ENT_QUOTES, 'UTF-8'); // Adicionado tipo de usuário

Logger::log('INFO', "[APP] Acesso à página principal por usuário autenticado: {$nomeUsuario} (ID: {$usuarioId}, Tipo: {$usuarioTipo}).");

// ==================== 7. HEADERS DE SEGURANÇA ====================
// Gerar um nonce para o CSP para permitir scripts inline seguros
$cspNonce = bin2hex(random_bytes(16));

header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-{$cspNonce}'; style-src 'self' https://fonts.googleapis.com https://cdnjs.cloudflare.com 'unsafe-inline'; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; img-src 'self' data: https:; connect-src 'self' http://localhost:3000; frame-ancestors 'none'; base-uri 'self'; form-action 'self';");

?>
<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Baratão Assados - Home</title>
    <link rel="stylesheet" href="css/style_index.css" />
    <link
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
      rel="stylesheet"
    />
    <link
      href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
      rel="stylesheet"
    />
  </head>
  <body data-user-name="<?php echo $nomeUsuario; ?>" data-user-id="<?php echo $usuarioId; ?>" data-user-type="<?php echo $usuarioTipo; ?>" data-csrf-token="<?php echo $csrfToken; ?>">
    <div class="background-animation"></div>

    <section class="principal">
      <!-- Header com Logo e Saudação -->
      <div class="header-section">
        <div class="logo-container">
          <div class="logo-icon">
            <i class="fas fa-fire"></i>
          </div>
          <div class="logo-text">
            <h1>Baratão Assados</h1>
            <p class="logo-subtitle">Sabor que conquista!</p>
          </div>
        </div>

        <div class="user-welcome">
          <i class="fas fa-user-circle"></i>
          <span>Olá, <strong><?php echo $nomeUsuario; ?></strong>!</span>
          <button
            class="btn-logout"
            data-action="logout"
            aria-label="Sair da conta"
          >
            <i class="fas fa-sign-out-alt"></i>
          </button>
        </div>
      </div>

      <!-- Status do Estabelecimento -->
      <div class="status-card">
        <div class="status-info">
          <div class="status-indicator">
            <div class="status-dot" id="statusDot"></div>
            <span class="status-text" id="statusText">Verificando...</span>
          </div>
          <div class="current-time" id="currentTime"></div>
        </div>
        <div class="available-services" id="availableServices">
          <!-- Preenchido dinamicamente pelo JS -->
        </div>
      </div>

      <!-- Menu de Navegação Principal -->
      <div class="main-menu">
        <div class="menu-grid">
          <!-- CARD UNIFICADO: Cardápio & Pedidos -->
          <div class="menu-card primary featured">
            <div class="card-icon large">
              <i class="fas fa-utensils"></i>
            </div>
            <div class="card-content expanded">
              <h3>Cardápio & Pedidos</h3>
              <p class="card-description">
                Explore nossos pratos e faça seu pedido
              </p>

              <!-- Status dos menus disponíveis -->
              <div class="available-menus" id="availableMenus">
                <!-- Será preenchido dinamicamente pelo JS -->
              </div>

              <!-- Quick features -->
              <div class="quick-features">
                <div class="feature-item">
                  <i class="fas fa-eye"></i>
                  <span>Ver Cardápio</span>
                </div>
                <div class="feature-item">
                  <i class="fas fa-shopping-cart"></i>
                  <span>Fazer Pedido</span>
                </div>
                <div class="feature-item">
                  <i class="fas fa-clock"></i>
                  <span>Entrega Rápida</span>
                </div>
              </div>

              <!-- Categorias principais -->
              <div class="categories-preview">
                <div class="category-tag">
                  <i class="fas fa-fire"></i>
                  <span>Assados</span>
                </div>
                <div class="category-tag">
                  <i class="fas fa-cow"></i>
                  <span>Bovino</span>
                </div>
                <div class="category-tag">
                  <i class="fas fa-drumstick-bite"></i>
                  <span>Frango</span>
                </div>
                <div class="category-tag">
                  <i class="fas fa-glass-cheers"></i>
                  <span>Bebidas</span>
                </div>
              </div>
            </div>
            <button
              class="btn-card featured"
              data-action="open-menu"
              aria-label="Abrir Cardápio e Fazer Pedido"
              id="btnOpenMenu"
            >
              <span id="btnMenuText">Abrir Cardápio</span>
              <i class="fas fa-arrow-right"></i>
            </button>
          </div>

          <!-- Meus Pedidos -->
          <div class="menu-card info">
            <div class="card-icon">
              <i class="fas fa-list-alt"></i>
            </div>
            <div class="card-content">
              <h3>Meus Pedidos</h3>
              <p>Acompanhe o status dos seus pedidos</p>
              <div class="order-summary">
                <span class="summary-item">
                  <i class="fas fa-truck"></i>
                  Entregas ativas
                </span>
                <span class="summary-item">
                  <i class="fas fa-history"></i>
                  Histórico completo
                </span>
              </div>
            </div>
            <button
              class="btn-card"
              data-action="show-my-orders"
              aria-label="Consultar Meus Pedidos"
            >
              <span>Consultar Pedidos</span>
              <i class="fas fa-arrow-right"></i>
            </button>
          </div>
        </div>
      </div>

      <!-- Seção de Contatos Modernizada -->
      <div class="contatos-section">
        <p class="contatos-title">Onde nos encontrar</p>
        <div class="contatos">
          <a
            href="https://www.instagram.com/barataoassados/"
            target="_blank"
            rel="noopener"
            class="social-link instagram"
          >
            <i class="fab fa-instagram"></i>
            <span>Instagram</span>
          </a>
          <a
            href="https://wa.me/5500000000000"
            target="_blank"
            rel="noopener"
            class="social-link whatsapp"
          >
            <i class="fab fa-whatsapp"></i>
            <span>WhatsApp</span>
          </a>
          <a
            href="https://www.google.com/maps/dir//Esquina+com+-+Rua+Argentina,+Av.+Palestina+-+Boa+Vista,+An%C3%A1polis+-+GO,+75083-265/@-16.2866407,-48.9505168,15z/data=!4m8!4m7!1m0!1m5!1m1!1s0x935ea58d3281efbb:0xc0032903d5f4b994!2m2!1d-48.9447717!2d-16.3046717?entry=ttu&g_ep=EgoyMDI1MTIwMi4wIKXMDSoASAFQAw%3D%3D"
            target="_blank"
            rel="noopener"
            class="social-link location"
          >
            <i class="fas fa-map-marker-alt"></i>
            <span>Localização</span>
          </a>
        </div>
      </div>
    </section>

    <!-- Modal de Estabelecimento Fechado -->
    <div
      id="modalEstabelecimentoFechado"
      class="modal"
      role="dialog"
      aria-labelledby="modal-closed-title"
      aria-hidden="true"
    >
      <div class="modal-content">
        <div class="modal-header">
          <h2 id="modal-closed-title">
            <i class="fas fa-store-slash"></i>
            Serviço Indisponível para Finalização
            <p>
              <strong
                >Mas você pode navegar pelo cardápio e montar seu carrinho!</strong
              >
            </p>
          </h2>
          <button
            class="close-btn"
            data-action="close-closed-modal"
            aria-label="Fechar modal"
          >
            &times;
          </button>
        </div>
        <div class="modal-body">
          <div class="closed-info">
            <div class="closed-icon">
              <i class="fas fa-clock"></i>
            </div>
            <h3>Serviço indisponível no momento</h3>
            <p>Consulte nossos horários de funcionamento abaixo:</p>

            <div class="schedule-info">
              <h4><i class="fas fa-calendar-alt"></i> Nossos Horários:</h4>
              <div class="schedule-list">
                <div class="schedule-item">
                  <strong>Almoço:</strong>
                  <div class="schedule-details">
                    <span>Quinta-feira, Domingo e Feriados</span>
                    <span class="time-info">11:00 às 15:00</span>
                  </div>
                </div>
                <div class="schedule-item">
                  <strong>Assados Básicos:</strong>
                  <div class="schedule-details">
                    <span>Quinta e Sexta-feira</span>
                    <span class="time-info">18:00 às 22:00</span>
                  </div>
                </div>
                <div class="schedule-item">
                  <strong>Assados Completos:</strong>
                  <div class="schedule-details">
                    <span>Sábado, Domingo e Feriados</span>
                    <span class="time-info">18:00 às 22:00</span>
                  </div>
                </div>
                <div class="schedule-item">
                  <strong>Jantinha:</strong>
                  <div class="schedule-details">
                    <span>Quarta a Sexta-feira</span>
                    <span class="time-info">18:00 às 22:00</span>
                  </div>
                </div>
              </div>
            </div>

            <div class="current-status" id="currentStatusInfo">
              <!-- Será preenchido dinamicamente -->
            </div>

            <div class="contact-info">
              <p>
                <i class="fas fa-info-circle"></i> Para mais informações, entre
                em contato conosco através dos nossos canais!
              </p>
            </div>

            <div class="modal-actions">
              <button class="btn-close-modal" data-action="close-closed-modal">
                <i class="fas fa-times"></i>
                Fechar
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Área de notificações -->
    <div
      id="notificationArea"
      class="notification-area"
      aria-live="polite"
    ></div>

    <noscript>
      <div style="text-align: center; padding: 20px; background-color: #ffe0b2; color: #e65100; border-radius: 8px; margin: 20px auto; max-width: 600px;">
        <p>Seu navegador não suporta JavaScript ou ele está desabilitado.</p>
        <p>Para o funcionamento completo desta aplicação, por favor, habilite o JavaScript.</p>
      </div>
    </noscript>

    <!-- Script para passar dados PHP para JavaScript -->
    <script nonce="<?php echo $cspNonce; ?>">
        // Define um objeto global para dados da aplicação
        const APP_DATA = {
            userId: '<?php echo $usuarioId; ?>',
            userName: '<?php echo $nomeUsuario; ?>',
            userType: '<?php echo $usuarioTipo; ?>',
            csrfToken: '<?php echo $csrfToken; ?>'
        };
    </script>

    <!-- Carrega o script principal com defer para não bloquear a renderização -->
    <script src="js/logger.js" nonce="<?php echo $cspNonce; ?>"></script>
    <script src="js/index.js" nonce="<?php echo $cspNonce; ?>"></script>
  </body>
</html>