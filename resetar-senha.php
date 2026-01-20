<?php
/**
 * BARATÃO ASSADOS - NOVA SENHA
 * Versão: 22.2 - Fix JSON Response (Output Buffering)
 */

// 1. Inicia o Buffer de Saída (Segura qualquer HTML/Espaço acidental)
ob_start();

if (session_status() === PHP_SESSION_NONE) { session_start(); }

define('BASE_DIR', __DIR__);

// Includes
require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/logger.php';
require_once BASE_DIR . '/includes/security.php';
require_once BASE_DIR . '/includes/config_empresa.php';
require_once BASE_DIR . '/includes/reset-senha-functions.php';

// Configuração de Erros
if (!defined('DEV_MODE')) define('DEV_MODE', true);

// --- VERIFICAÇÃO DE SEGURANÇA ---
if (empty($_SESSION['reset_token_valido']) || empty($_SESSION['reset_usuario_id'])) {
    // Se for requisição AJAX, retorna JSON de erro em vez de redirecionar HTML
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        ob_clean(); // Limpa buffer
        header('Content-Type: application/json');
        echo json_encode(['sucesso' => false, 'mensagem' => 'Sessão expirada. Recomece o processo.']);
        exit;
    }
    header('Location: validar-token.php');
    exit;
}

$csrfToken = gerarTokenCSRF();
$nonce = bin2hex(random_bytes(16));

// --- API BACKEND (AJAX) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // 2. Limpa qualquer lixo que tenha sido gerado antes (HTML, Warnings, Espaços)
    ob_clean(); 
    header('Content-Type: application/json');
    
    $response = ['sucesso' => false, 'mensagem' => 'Erro desconhecido.'];

    // Validação CSRF
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Sessão expirada. Atualize a página.']);
        exit;
    }

    try {
        if ($_POST['action'] === 'redefinir_senha') {
            $novaSenha = $_POST['nova_senha'] ?? '';
            $confirmaSenha = $_POST['confirmar_senha'] ?? '';
            $token = $_SESSION['reset_token_valido'];

            if (strlen($novaSenha) < 6) throw new Exception("A senha deve ter no mínimo 6 caracteres.");
            if ($novaSenha !== $confirmaSenha) throw new Exception("As senhas não coincidem.");

            // Chama a função de reset
            $resultado = resetarSenha($pdo, $token, $novaSenha);

            if ($resultado['sucesso']) {
                // Limpa as sessões de recuperação
                unset($_SESSION['reset_token_valido']);
                unset($_SESSION['reset_usuario_id']);
                
                $response = [
                    'sucesso' => true, 
                    'mensagem' => 'Senha alterada com sucesso!',
                    'redirect' => 'index.php'
                ];
            } else {
                throw new Exception($resultado['mensagem']);
            }
        }
    } catch (Exception $e) {
        $response['mensagem'] = $e->getMessage();
    }

    // Envia o JSON limpo
    echo json_encode($response);
    exit; // 3. Mata o script aqui para não imprimir o HTML abaixo
}

// Se chegou aqui, libera o buffer para mostrar o HTML
ob_end_flush();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Nova Senha - <?php echo htmlspecialchars($empresaConfig['nome']); ?></title>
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
                <div class="logo-icon"><i class="fas fa-key"></i></div>
            <?php endif; ?>
            <h1 class="brand-name"><?php echo htmlspecialchars($empresaConfig['nome']); ?></h1>
        </div>

        <div class="login-card">
          <h2>Nova Senha</h2>
          <p class="subtitle">Crie uma nova senha para sua conta</p>

          <form class="formulario" id="formSenha" novalidate>
            <div class="input-group">
              <div class="input-wrapper">
                <i class="fas fa-lock icon-input"></i>
                <input type="password" id="nova_senha" name="nova_senha" placeholder="Digite sua nova senha" required minlength="6"/>
                <i class="fas fa-eye toggle-password" id="togglePassword1"></i>
              </div>
            </div>

            <div class="input-group">
              <div class="input-wrapper">
                <i class="fas fa-lock icon-input"></i>
                <input type="password" id="confirmar_senha" name="confirmar_senha" placeholder="Confirme sua senha" required minlength="6"/>
                <i class="fas fa-eye toggle-password" id="togglePassword2"></i>
              </div>
            </div>

            <button type="submit" id="btnResetar" class="btn-login">
              <span>Resetar Senha</span>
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
      const UIModule = (() => {
        "use strict";
        const setupPasswordToggle = () => {
          const toggle = (btn, input) => {
             const type = input.getAttribute("type") === "password" ? "text" : "password";
             input.setAttribute("type", type);
             btn.classList.toggle("fa-eye");
             btn.classList.toggle("fa-eye-slash");
          };
          const t1 = document.getElementById("togglePassword1");
          const i1 = document.getElementById("nova_senha");
          if(t1 && i1) t1.addEventListener("click", () => toggle(t1, i1));

          const t2 = document.getElementById("togglePassword2");
          const i2 = document.getElementById("confirmar_senha");
          if(t2 && i2) t2.addEventListener("click", () => toggle(t2, i2));
        };
        return { setupPasswordToggle };
      })();

      const App = (() => {
          "use strict";
          const handleReset = async (e) => {
              e.preventDefault();
              const senhaInput = document.getElementById("nova_senha");
              const confirmarInput = document.getElementById("confirmar_senha");
              const btnResetar = document.getElementById("btnResetar");
              const csrf = document.getElementById('app-data').dataset.csrfToken;

              const senha = senhaInput.value;
              const confirma = confirmarInput.value;

              if (senha.length < 6) {
                  Swal.fire('Atenção', 'A senha deve ter no mínimo 6 caracteres.', 'warning');
                  return;
              }
              if (senha !== confirma) {
                  Swal.fire('Erro', 'As senhas não coincidem.', 'error');
                  return;
              }

              try {
                  btnResetar.disabled = true;
                  btnResetar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Salvando...';

                  const formData = new FormData();
                  formData.append('action', 'redefinir_senha');
                  formData.append('nova_senha', senha);
                  formData.append('confirmar_senha', confirma);
                  formData.append('csrf_token', csrf);

                  const response = await fetch('resetar-senha.php', {
                      method: 'POST',
                      body: formData
                  });

                  // Tenta converter para texto primeiro para debug se falhar o JSON
                  const text = await response.text();
                  let data;
                  try {
                      data = JSON.parse(text);
                  } catch (e) {
                      console.error("Erro JSON:", text); // Mostra o erro no console
                      throw new Error("Erro no servidor. Verifique o console.");
                  }

                  if (data.sucesso) {
                      Swal.fire({
                          icon: 'success',
                          title: 'Sucesso!',
                          text: data.mensagem,
                          showConfirmButton: false,
                          timer: 2000
                      }).then(() => {
                          window.location.href = data.redirect;
                      });
                  } else {
                      throw new Error(data.mensagem);
                  }

              } catch (error) {
                  Swal.fire('Erro', error.message, 'error');
                  btnResetar.disabled = false;
                  btnResetar.innerHTML = '<span>Resetar Senha</span><i class="fas fa-arrow-right"></i>';
              }
          };

          const init = () => {
              UIModule.setupPasswordToggle();
              const form = document.getElementById('formSenha');
              if(form) form.addEventListener('submit', handleReset);
              const btnVoltar = document.getElementById('btnVoltar');
              if(btnVoltar) btnVoltar.addEventListener('click', () => window.location.href = 'index.php');
          };
          return { init };
      })();
      document.addEventListener("DOMContentLoaded", App.init);
    </script>
</body>
</html>