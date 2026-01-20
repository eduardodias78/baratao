<?php
/**
 * BARATÃO ASSADOS - RECUPERAÇÃO DE SENHA
 * Versão: 22.0 - Híbrido (API + Link Fallback)
 */

if (session_status() === PHP_SESSION_NONE) { session_start(); }

define('BASE_DIR', __DIR__);

require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/logger.php';
require_once BASE_DIR . '/includes/security.php';
require_once BASE_DIR . '/includes/config_empresa.php';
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
        if ($_POST['action'] === 'solicitar_token') {
            $cpf = preg_replace('/[^0-9]/', '', $_POST['cpf'] ?? '');
            if (strlen($cpf) !== 11) throw new Exception("CPF inválido.");

            // 1. Busca usuário
            $stmt = $pdo->prepare("SELECT id, nome, telefone FROM usuarios WHERE cpf = ? AND ativo = 1");
            $stmt->execute([$cpf]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                $token = gerarToken();
                $telFormatado = validarNumero($user['telefone']);
                
                if (!$telFormatado) throw new Exception("Telefone inválido no cadastro.");

                // 2. Salva Token
                if (criarTokenReset($pdo, $user['id'], $cpf, $token, $telFormatado)) {
                    
                    // 3. Envia (Tenta API -> Cai no Link)
                    $resultadoEnvio = enviarTokenRecuperacao($telFormatado, $token, $user['nome']);
                    
                    $response = [
                        'sucesso' => true,
                        'mensagem' => $resultadoEnvio['mensagem'],
                        'redirect' => 'validar-token.php?cpf=' . $cpf
                    ];

                    // Se foi manual (fallback), manda o link para o front abrir
                    if ($resultadoEnvio['tipo'] === 'manual') {
                        $response['link_whatsapp'] = $resultadoEnvio['link'];
                        $response['mensagem'] = 'Código gerado! Clique para enviar no WhatsApp.';
                    }

                } else {
                    throw new Exception("Erro ao salvar token.");
                }
            } else {
                throw new Exception("CPF não encontrado ou inativo.");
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
    <title>Recuperar Senha - <?php echo htmlspecialchars($empresaConfig['nome']); ?></title>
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
                <div class="logo-icon"><i class="fas fa-lock"></i></div>
            <?php endif; ?>
            <h1 class="brand-name"><?php echo htmlspecialchars($empresaConfig['nome']); ?></h1>
        </div>

        <div class="login-card">
          <h2>Recuperar Senha</h2>
          <p class="subtitle">Digite seu CPF para receber um código</p>

          <form class="formulario" id="formRecuperacao" novalidate>
            <div class="input-group">
              <div class="input-wrapper">
                <i class="fas fa-id-card icon-input"></i>
                <input type="text" id="cpf" name="cpf" placeholder="Digite seu CPF" inputmode="numeric" maxlength="14" required autocomplete="off" />
              </div>
            </div>

            <button type="submit" id="btnSolicitar" class="btn-login">
              <span>Solicitar Código</span>
              <i class="fas fa-arrow-right"></i>
            </button>

            <div class="divider"><span>ou</span></div>

            <button type="button" class="btn-register" id="btnVoltar">
              <i class="fas fa-arrow-left"></i> Voltar ao Login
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
    <script src="js/esqueci-senha.js" nonce="<?php echo $nonce; ?>"></script>
</body>
</html>