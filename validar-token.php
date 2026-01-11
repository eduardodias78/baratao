<?php
/**
 * BARATÃO ASSADOS - VALIDAR TOKEN
 * 
 * Página para validar o código recebido no WhatsApp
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
    <title>Validar Código - Baratão Assados</title>
</head>
<body>
    <div class="background-animation"></div>

    <section class="principal">
      <div class="container">
        <!-- Logo/Branding Area -->
        <div class="logo-area">
          <div class="logo-icon">
            <i class="fas fa-check-circle"></i>
          </div>
          <h1 class="brand-name">Baratão Assados</h1>
        </div>

        <div class="login-card">
          <h2>Validar Código</h2>
          <p class="subtitle">Digite o código que recebeu no WhatsApp</p>

          <div id="notificacao"></div>

          <form class="formulario" id="formToken" novalidate>
            <div class="input-group">
              <div class="input-wrapper">
                <i class="fas fa-mobile-alt icon-input"></i>
                <input
                  type="text"
                  id="token"
                  name="token"
                  placeholder="Digite o código (6 dígitos)"
                  inputmode="numeric"
                  maxlength="6"
                  required
                />
              </div>
            </div>

            <button
              type="button"
              id="btnValidar"
              class="btn-login"
              onclick="App.validarToken()"
            >
              <span>Validar Código</span>
              <i class="fas fa-arrow-right"></i>
            </button>

            <div class="divider">
              <span>ou</span>
            </div>

            <button
              type="button"
              class="btn-register"
              onclick="window.location.href='esqueci-senha.php'"
            >
              <i class="fas fa-arrow-left"></i>
              Solicitar Novo Código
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

      // ==================== MÓDULO DE INTERFACE ====================
      const UIModule = (() => {
        "use strict";

        const setupTokenFormatting = () => {
          const tokenInput = document.getElementById("token");

          if (tokenInput) {
            tokenInput.addEventListener("input", function (e) {
              let value = e.target.value.replace(/\D/g, "").toUpperCase();
              if (value.length > 6) value = value.slice(0, 6);
              e.target.value = value;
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
          const tokenInput = document.getElementById("token");

          if (!tokenInput) {
            NotificationModule.error("Campo de código não encontrado");
            return false;
          }

          const token = tokenInput.value.trim();

          if (!token || token.length < 6) {
            NotificationModule.error("Digite o código de 6 dígitos");
            return false;
          }

          return true;
        };

        return {
          setupTokenFormatting,
          setupInputAnimations,
          validateForm,
        };
      })();

      // ==================== MÓDULO PRINCIPAL ====================
      const App = (() => {
          "use strict";

          const validarToken = async () => {
              const tokenInput = document.getElementById("token");
              const btnValidar = document.getElementById("btnValidar");

              if (!UIModule.validateForm()) {
                  return;
              }

              try {
                  btnValidar.disabled = true;
                  btnValidar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Aguarde...';

                  const formData = new FormData();
                  formData.append('token', tokenInput.value);

                  const response = await fetch('api/reset-senha.php?acao=validar-token', {
                      method: 'POST',
                      body: formData
                  });

                  const data = await response.json();

                  if (data.sucesso) {
                      localStorage.setItem('reset_token_validado', tokenInput.value);
                      
                      NotificationModule.success('✅ Código validado com sucesso!');
                      
                      setTimeout(() => {
                          window.location.href = 'resetar-senha.php';
                      }, 2000);

                  } else {
                      NotificationModule.error('❌ ' + data.mensagem);
                      btnValidar.disabled = false;
                      btnValidar.innerHTML = '<span>Validar Código</span><i class="fas fa-arrow-right"></i>';
                  }

              } catch (error) {
                  console.error('Erro:', error);
                  NotificationModule.error('❌ Erro ao validar. Tente novamente!');
                  btnValidar.disabled = false;
                  btnValidar.innerHTML = '<span>Validar Código</span><i class="fas fa-arrow-right"></i>';
              }
          };

          const init = () => {
              try {
                  UIModule.setupTokenFormatting();
                  UIModule.setupInputAnimations();
                  console.log("🚀 Página de Validar Token inicializada!");
              } catch (error) {
                  console.error("❌ Erro:", error);
                  NotificationModule.error("Erro ao carregar a página.");
              }
          };

          return {
              init,
              validarToken,
          };
      })();

      // ==================== INICIALIZAÇÃO ====================
      document.addEventListener("DOMContentLoaded", () => {
          App.init();
      });
    </script>
</body>
</html>