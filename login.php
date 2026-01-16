<?php
/**
 * BARATÃO ASSADOS - PÁGINA DE LOGIN E REGISTRO
 *
 * Este arquivo combina a estrutura HTML original fornecida,
 * com as classes CSS exatas, e integra funcionalidades PHP e JavaScript
 * para autenticação, registro, validações e uma experiência de usuário aprimorada.
 *
 * Funcionalidades PHP:
 * - Verificação de sessão para redirecionar usuários já autenticados.
 * - Inclusão de arquivos de configuração e segurança.
 *
 * Funcionalidades JavaScript:
 * - Módulo AuthAPI para comunicação com o backend (login, registro).
 * - Módulo de Notificações para feedback ao usuário.
 * - Módulo de UI para manipulação da interface (loading states, alternância de seções).
 * - Validações de formulário (CPF, senha, etc.).
 * - Formatação automática de CPF e telefone.
 * - Alternância entre as seções de Login e Registro.
 * - Mostrar/ocultar senha.
 * - Armazenamento de dados do usuário em sessionStorage após login.
 */

// Define o diretório base para inclusões
define('BASE_DIR', __DIR__);

// Inclui os arquivos PHP necessários para o funcionamento do sistema
require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/security.php';
require_once BASE_DIR . '/includes/auth.php';
require_once BASE_DIR . '/includes/logger.php'; // Inclui o sistema de log

// Configura o logger para este arquivo
Logger::setLogFile(BASE_DIR . '/logs/app.log');
// DEV_MODE deve ser definido em config/database.php
if (!defined('DEV_MODE')) {
    define('DEV_MODE', false); // Fallback
}
Logger::setMinLogLevel(DEV_MODE ? 'DEBUG' : 'INFO'); // Nível de log dinâmico

// Verifica se o usuário já está autenticado.
// Se sim, redireciona para a página principal (dashboard.php) para evitar que acesse o login novamente.
if (estaAutenticado()) {
    Logger::info('[LOGIN] Usuário já autenticado. Redirecionando para dashboard.php.');
    header('Location: dashboard.php');
    exit; // Garante que o script pare de executar após o redirecionamento
}

// Gerar nonce para CSP
$nonce = bin2hex(random_bytes(16));
header("Content-Security-Policy: default-src 'self'; " .
       "script-src 'self' 'nonce-{$nonce}' https://cdnjs.cloudflare.com; " .
       "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; " .
       "img-src 'self' data:; " .
       "font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; " .
       "connect-src 'self'; " .
       "frame-ancestors 'none'; " .
       "form-action 'self'; " .
       "base-uri 'self';");
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");
?>
<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="css/style_login.css" />
    <link
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
      rel="stylesheet"
    />
    <link
      href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
      rel="stylesheet"
    />
    <title>Login - Baratão Assados</title>
  </head>
  <body>
    <div class="background-animation"></div>

    <section class="principal">
      <div class="container">
        <!-- Logo/Branding Area -->
        <div class="logo-area">
          <div class="logo-icon">
            <i class="fas fa-fire"></i>
          </div>
          <h1 class="brand-name">Baratão Assados</h1>
        </div>

        <div class="login-card">
          <h2>Bem-vindo de volta!</h2>
          <p class="subtitle">Faça seu login para continuar</p>

          <form 
                class="formulario" 
                action="#" 
                id="loginForm"
                method="post" novalidate>
            <div class="input-group">
              <div class="input-wrapper">
                <i class="fas fa-user icon-input"></i>
                <input
                  type="text"
                  id="cpf"
                  name="cpf"
                  placeholder="Digite seu CPF"
                  inputmode="numeric"
                  maxlength="14"
                  required
                />
              </div>
            </div>

            <div class="input-group">
              <div class="input-wrapper">
                <i class="fas fa-lock icon-input"></i>
                <input
                  type="password"
                  id="senha"
                  name="senha"
                  placeholder="Digite sua senha"
                  required
                />
                <i class="fas fa-eye toggle-password" id="togglePassword"></i>
              </div>
            </div>

            <div class="forgot-password">
              <a 
                href="esqueci-senha.php?cpf=" 
                id="linkEsqueceuSenha"
              >
                Esqueceu sua senha?</a>
            </div>

            <button
                type="button"
                id="loginBtn"
                class="btn-login"
                data-action="login" <!-- ALTERADO AQUI -->
            >
            <span>Entrar</span>
            <i class="fas fa-arrow-right"></i>
            </button>

            <div class="divider">
              <span>ou</span>
            </div>

            <button
              type="button"
              class="btn-register"
              data-action="go-to-register"
            >
              <i class="fas fa-user-plus"></i>
              Criar nova conta
            </button>
          </form>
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

    <script nonce="<?php echo $nonce; ?>" src="js/logger.js"></script>
    <script nonce="<?php echo $nonce; ?>" src="js/login.js"></script>
  </body>
</html>