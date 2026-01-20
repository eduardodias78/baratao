<?php
/**
 * BARATÃO ASSADOS - VALIDAR TOKEN
 * Versão: 22.2 - Correção de Redirecionamento & Modularização
 */

if (session_status() === PHP_SESSION_NONE) { session_start(); }

define('BASE_DIR', __DIR__);

require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/logger.php';
require_once BASE_DIR . '/includes/security.php';
require_once BASE_DIR . '/includes/config_empresa.php';
// IMPORTANTE: Incluindo as funções padronizadas
require_once BASE_DIR . '/includes/reset-senha-functions.php'; 

// Configuração de Erros
if (!defined('DEV_MODE')) define('DEV_MODE', true);
if (DEV_MODE) { error_reporting(E_ALL); ini_set('display_errors', 1); } 
else { error_reporting(0); ini_set('display_errors', 0); }

Logger::setLogFile(BASE_DIR . '/logs/auth.log');

// --- REDIRECIONAMENTO INTELIGENTE ---
if (isset($_SESSION['usuario_id'])) {
    $tipoUsuario = $_SESSION['usuario_tipo'] ?? 'Cliente';
    if (in_array($tipoUsuario, ['Admin', 'Funcionario'])) { header('Location: dashboard.php'); } 
    else { header('Location: index.php'); }
    exit;
}

$csrfToken = gerarTokenCSRF();
$nonce = bin2hex(random_bytes(16));

// --- API BACKEND (AJAX) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $response = ['sucesso' => false, 'mensagem' => 'Erro desconhecido.'];

    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Sessão expirada.']);
        exit;
    }

    try {
        if ($_POST['action'] === 'validar_token') {
            $token = preg_replace('/[^0-9]/', '', $_POST['token'] ?? '');
            
            if (strlen($token) !== 6) throw new Exception("O código deve ter 6 dígitos.");

            // USA A FUNÇÃO PADRONIZADA (Mais seguro e limpo)
            $tokenData = validarToken($pdo, $token);

            if ($tokenData) {
                // SUCESSO!
                $_SESSION['reset_token_valido'] = $token;
                $_SESSION['reset_usuario_id'] = $tokenData['usuario_id'];
                
                $response = [
                    'sucesso' => true, 
                    'mensagem' => 'Código validado com sucesso!',
                    'redirect' => 'resetar-senha.php' 
                ];
            } else {
                throw new Exception("Código inválido ou expirado.");
            }
        }
    } catch (Exception $e) {
        $response['mensagem'] = $e->getMessage();
    }
    echo json_encode($response);
    exit;
}

// CSP Header
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-{$nonce}' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; img-src 'self' data: https:; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; connect-src 'self';");
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Validar Código - <?php echo htmlspecialchars($empresaConfig['nome']); ?></title>
    <link rel="stylesheet" href="css/style_login.css" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <div id="app-data" data-csrf-token="<?php echo $csrfToken; ?>"></div>
    <div class="background-animation"></div>

    <section class="principal">
      <div class="container">
        <div class="logo-area">
            <?php if (!empty($empresaConfig['logo']) && file_exists($empresaConfig['logo'])): ?>
                <img src="<?php echo htmlspecialchars($empresaConfig['logo']); ?>" alt="Logo" class="logo-img" style="max-width: 150px; margin-bottom: 15px; border-radius: 50%; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
            <?php else: ?>
                <div class="logo-icon"><i class="fas fa-check-circle"></i></div>
            <?php endif; ?>
            <h1 class="brand-name"><?php echo htmlspecialchars($empresaConfig['nome']); ?></h1>
        </div>

        <div class="login-card">
          <h2>Validar Código</h2>
          <p class="subtitle">Digite o código de 6 dígitos recebido no WhatsApp</p>

          <form class="formulario" id="formValidacao" novalidate>
            <div class="input-group">
              <div class="input-wrapper">
                <i class="fas fa-mobile-alt icon-input"></i>
                <input type="text" id="token" name="token" placeholder="000000" inputmode="numeric" maxlength="6" required style="letter-spacing: 5px; font-weight: bold; text-align: center;" />
              </div>
            </div>

            <button type="submit" id="btnValidar" class="btn-login">
              <span>Validar Código</span>
              <i class="fas fa-arrow-right"></i>
            </button>

            <div class="divider"><span>ou</span></div>

            <button type="button" class="btn-register" id="btnVoltar">
              <i class="fas fa-arrow-left"></i> Solicitar Novo Código
            </button>
          </form>
        </div>
      </div>

      <div class="contatos-section">
        <p class="contatos-title">Onde nos encontrar</p>
        <div class="contatos">
          <?php if (!empty($empresaConfig['instagram'])): ?>
          <a href="<?php echo htmlspecialchars($empresaConfig['instagram']); ?>" target="_blank" class="social-link instagram"><i class="fab fa-instagram"></i><span>Instagram</span></a>
          <?php endif; ?>
          <?php if (!empty($empresaConfig['whatsapp'])): ?>
          <a href="<?php echo getWhatsappLink($empresaConfig['whatsapp']); ?>" target="_blank" class="social-link whatsapp"><i class="fab fa-whatsapp"></i><span>WhatsApp</span></a>
          <?php endif; ?>
          <?php if (!empty($empresaConfig['facebook'])): ?>
          <a href="<?php echo htmlspecialchars($empresaConfig['facebook']); ?>" target="_blank" class="social-link facebook"><i class="fab fa-facebook"></i><span>Facebook</span></a>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <script nonce="<?php echo $nonce; ?>">
        if(typeof window.logger === 'undefined') { window.logger = { debug: console.log, info: console.info, warn: console.warn, error: console.error }; }
    </script>
    <script src="js/validar-token.js" nonce="<?php echo $nonce; ?>"></script>
</body>
</html>