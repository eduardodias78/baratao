<?php
/**
 * BARATÃO ASSADOS - RESETAR SENHA
 * 
 * Página para resetar a senha
 * Usa o mesmo CSS e layout do login
 */

session_start();
require_once 'config/database.php';

if (isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}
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
    <title>Resetar Senha - Baratão Assados</title>
</head>
<body>
    <div class="background-animation"></div>

    <section class="principal">
      <div class="container">
        <!-- Logo/Branding Area -->
        <div class="logo-area">
          <div class="logo-icon">
            <i class="fas fa-key"></i>
          </div>
          <h1 class="brand-name">Baratão Assados</h1>
        </div>

        <div class="login-card">
          <h2>Nova Senha</h2>
          <p class="subtitle">Crie uma nova senha para sua conta</p>

          <div id="notificacao"></div>

          <form class="formulario" id="formSenha" novalidate>
            <div class="input-group">
              <div class="input-wrapper">
                <i class="fas fa-lock icon-input"></i>
                <input
                  type="password"
                  id="nova_senha"
                  name="nova_senha"
                  placeholder="Digite sua nova senha"
                  required
                />
                <i class="fas fa-eye toggle-password" id="togglePassword1"></i>
              </div>
            </div>

            <div class="input-group">
              <div class="input-wrapper">
                <i class="fas fa-lock icon-input"></i>
                <input
                  type="password"
                  id="confirmar_senha"
                  name="confirmar_senha"
                  placeholder="Confirme sua senha"
                  required
                />
                <i class="fas fa-eye toggle-password" id="togglePassword2"></i>
              </div>
            </div>

            <button
              type="button"
              id="btnResetar"
              class="btn-login"
              onclick="App.resetarSenha()"
            >
              <span>Resetar Senha</span>
              <i class="fas fa-arrow-right"></i>
            </button>

            <div class="divider">
              <span>ou</span>
            </div>

            <button
              type="button"
              class="btn-register"
              onclick="window.location.href='login.php'"
            >
              <i class="fas fa-arrow-left"></i>
              Voltar ao Login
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

    <script>
      // ==================== MÓDULO DE NOTIFICAÇÕES ====================
      const NotificationModule = (() => {
          const show = (message, type = 'info', duration = 3000) => {
              const notificacao = document.getElementById('notificacao');
              if (!notificacao) return;
              
              notificacao.innerHTML = `
                  <div class="alert alert-${type}">
                      <strong>${message}</strong>
                      <button type="button" class="btn-close" onclick="this.parentElement.parentElement.innerHTML = ''"></button>
                  </div>
              `;
              
              if (duration) {
                  setTimeout(() => {
                      notificacao.innerHTML = '';
                  }, duration);
              }
          };

          return {
              success: (msg, duration = 3000) => show(msg, 'success', duration),
              error: (msg, duration = 3000) => show(msg, 'error', duration),
              warning: (msg, duration = 3000) => show(msg, 'warning', duration),
              info: (msg, duration = 3000) => show(msg, 'info', duration)
          };
      })();

      // ==================== MÓDULO DE VALIDAÇÃO ====================
      const ValidationModule = (() => {
        "use strict";

        const validatePassword = (password) => {
          const minLength = 6;
          const hasNumber = /\d/.test(password);
          const hasLetter = /[a-zA-Z]/.test(password);

          if (password.length < minLength) {
            return {
              valid: false,
              message: `Senha deve ter pelo menos ${minLength} caracteres`,
            };
          }

          if (!hasNumber || !hasLetter) {
            return {
              valid: false,
              message: "Senha deve conter pelo menos uma letra e um número",
            };
          }

          return {
            valid: true,
            message: "Senha válida",
          };
        };

        return {
          validatePassword,
        };
      })();

      // ==================== MÓDULO DE INTERFACE ====================
      const UIModule = (() => {
        "use strict";

        const setupPasswordToggle = () => {
          const toggleButton1 = document.getElementById("togglePassword1");
          const toggleButton2 = document.getElementById("togglePassword2");
          const passwordInput1 = document.getElementById("nova_senha");
          const passwordInput2 = document.getElementById("confirmar_senha");

          if (toggleButton1 && passwordInput1) {
            toggleButton1.addEventListener("click", function () {
              const type = passwordInput1.getAttribute("type") === "password" ? "text" : "password";
              passwordInput1.setAttribute("type", type);
              this.classList.toggle("fa-eye");
              this.classList.toggle("fa-eye-slash");
            });
          }

          if (toggleButton2 && passwordInput2) {
            toggleButton2.addEventListener("click", function () {
              const type = passwordInput2.getAttribute("type") === "password" ? "text" : "password";
              passwordInput2.setAttribute("type", type);
              this.classList.toggle("fa-eye");
              this.classList.toggle("fa-eye-slash");
            });
          }
        };

        const setupInputAnimations = () => {
          document.querySelectorAll(".input-wrapper input").forEach((input) => {
            input.addEventListener("focus", function () {
              this.parentElement.classList.add("focused");
            });

            input.addEventListener("blur", function () {
              if (!this.value) {
                this.parentElement.classList.remove("focused");
              }
            });
          });
        };

        const validateForm = () => {
          const senhaInput = document.getElementById("nova_senha");
          const confirmarInput = document.getElementById("confirmar_senha");

          if (!senhaInput || !confirmarInput) {
            NotificationModule.error("Campos de senha não encontrados");
            return false;
          }

          const senha = senhaInput.value.trim();
          const confirmar = confirmarInput.value.trim();

          if (!senha || !confirmar) {
            NotificationModule.error("Por favor, preencha todos os campos");
            return false;
          }

          // Validação da senha
          const passwordValidation = ValidationModule.validatePassword(senha);
          if (!passwordValidation.valid) {
            NotificationModule.error(passwordValidation.message);
            senhaInput.focus();
            return false;
          }

          if (senha !== confirmar) {
            NotificationModule.error("As senhas não conferem");
            confirmarInput.focus();
            return false;
          }

          return true;
        };

        return {
          setupPasswordToggle,
          setupInputAnimations,
          validateForm,
        };
      })();

      // ==================== MÓDULO PRINCIPAL ====================
      const App = (() => {
          "use strict";

          const resetarSenha = async () => {
              const token = localStorage.getItem('reset_token_validado');
              const senhaInput = document.getElementById("nova_senha");
              const confirmarInput = document.getElementById("confirmar_senha");
              const btnResetar = document.getElementById("btnResetar");

              // Verificar se tem token
              if (!token) {
                  NotificationModule.error('❌ Token não encontrado. Comece novamente!');
                  setTimeout(() => {
                      window.location.href = 'esqueci-senha.php';
                  }, 2000);
                  return;
              }

              if (!UIModule.validateForm()) {
                  return;
              }

              try {
                  btnResetar.disabled = true;
                  btnResetar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Aguarde...';

                  const formData = new FormData();
                  formData.append('token', token);
                  formData.append('nova_senha', senhaInput.value);
                  formData.append('confirmar_senha', confirmarInput.value);

                  const response = await fetch('api/reset-senha.php?acao=resetar-senha', {
                      method: 'POST',
                      body: formData
                  });

                  const data = await response.json();

                  if (data.sucesso) {
                      // Limpar localStorage
                      localStorage.removeItem('reset_token');
                      localStorage.removeItem('reset_token_validado');

                      NotificationModule.success('✅ ' + data.mensagem);
                      
                      setTimeout(() => {
                          window.location.href = 'login.php';
                      }, 2000);

                  } else {
                      NotificationModule.error('❌ ' + data.mensagem);
                      btnResetar.disabled = false;
                      btnResetar.innerHTML = '<span>Resetar Senha</span><i class="fas fa-arrow-right"></i>';
                  }

              } catch (error) {
                  console.error('Erro:', error);
                  NotificationModule.error('❌ Erro ao processar. Tente novamente!');
                  btnResetar.disabled = false;
                  btnResetar.innerHTML = '<span>Resetar Senha</span><i class="fas fa-arrow-right"></i>';
              }
          };

          const init = () => {
              try {
                  // Verificar se tem token ao carregar
                  const token = localStorage.getItem('reset_token_validado');
                  if (!token) {
                      NotificationModule.warning('⚠️ Você precisa validar o código primeiro!');
                      setTimeout(() => {
                          window.location.href = 'validar-token.php';
                      }, 2000);
                      return;
                  }

                  UIModule.setupPasswordToggle();
                  UIModule.setupInputAnimations();
                  console.log("🚀 Página de Resetar Senha inicializada!");
              } catch (error) {
                  console.error("❌ Erro:", error);
                  NotificationModule.error("Erro ao carregar a página.");
              }
          };

          return {
              init,
              resetarSenha,
          };
      })();

      // ==================== INICIALIZAÇÃO ====================
      document.addEventListener("DOMContentLoaded", () => {
          App.init();
      });
    </script>
</body>
</html>