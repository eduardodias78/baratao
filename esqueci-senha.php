<?php
/**
 * BARATÃO ASSADOS - ESQUECI MINHA SENHA
 * 
 * Página para solicitar recuperação de senha
 * Mantém o mesmo padrão visual do login
 */

session_start();
require_once 'config/database.php';

// Se já está autenticado, redireciona para home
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
    <title>Esqueci Minha Senha - Baratão Assados</title>
</head>
<body>
    <div class="background-animation"></div>

    <section class="principal">
      <div class="container">
        <!-- Logo/Branding Area -->
        <div class="logo-area">
          <div class="logo-icon">
            <i class="fas fa-lock"></i>
          </div>
          <h1 class="brand-name">Baratão Assados</h1>
        </div>

        <div class="login-card">
          <h2>Recuperar Senha</h2>
          <p class="subtitle">Digite seu CPF para receber um código</p>

          <div id="notificacao"></div>

          <form class="formulario" id="formCPF" novalidate>
            <div class="input-group">
              <div class="input-wrapper">
                <i class="fas fa-id-card icon-input"></i>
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

            <button
              type="button"
              id="btnSolicitar"
              class="btn-login"
              onclick="App.solicitarToken()"
            >
              <span>Solicitar Código</span>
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
                      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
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

        const validateCPF = (cpf) => {
          cpf = cpf.replace(/\D/g, "");

          if (cpf.length !== 11) return false;

          if (/^(\d)\1{10}$/.test(cpf)) return false;

          let sum = 0;
          for (let i = 0; i < 9; i++) {
            sum += parseInt(cpf.charAt(i)) * (10 - i);
          }

          let remainder = (sum * 10) % 11;
          if (remainder === 10 || remainder === 11) remainder = 0;
          if (remainder !== parseInt(cpf.charAt(9))) return false;

          sum = 0;
          for (let i = 0; i < 10; i++) {
            sum += parseInt(cpf.charAt(i)) * (11 - i);
          }

          remainder = (sum * 10) % 11;
          if (remainder === 10 || remainder === 11) remainder = 0;
          if (remainder !== parseInt(cpf.charAt(10))) return false;

          return true;
        };

        return {
          validateCPF,
        };
      })();

      // ==================== MÓDULO DE INTERFACE ====================
      const UIModule = (() => {
        "use strict";

        const setupCPFFormatting = () => {
          const cpfInput = document.getElementById("cpf");

          if (cpfInput) {
            cpfInput.addEventListener("input", function (e) {
              let value = e.target.value.replace(/\D/g, "");
              if (value.length > 11) value = value.slice(0, 11);
              value = value.replace(
                /(\d{3})(\d{3})(\d{3})(\d{2})/,
                "$1.$2.$3-$4"
              );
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
          const cpfInput = document.getElementById("cpf");

          if (!cpfInput) {
            NotificationModule.error("Campo CPF não encontrado");
            return false;
          }

          const cpf = cpfInput.value.trim();

          if (!cpf) {
            NotificationModule.error("Por favor, digite seu CPF");
            return false;
          }

          if (!ValidationModule.validateCPF(cpf)) {
            NotificationModule.error("CPF inválido");
            cpfInput.focus();
            return false;
          }

          return true;
        };

        return {
          setupCPFFormatting,
          setupInputAnimations,
          validateForm,
        };
      })();

      // ==================== MÓDULO PRINCIPAL ====================
      const App = (() => {
          "use strict";

          const solicitarToken = async () => {
              const cpfInput = document.getElementById("cpf");
              const btnSolicitar = document.getElementById("btnSolicitar");

              if (!UIModule.validateForm()) {
                  return;
              }

              try {
                  btnSolicitar.disabled = true;
                  btnSolicitar.innerHTML = '<span class="spinner"></span> Aguarde...';

                  const formData = new FormData();
                  formData.append('cpf', cpfInput.value);

                  const response = await fetch('api/reset-senha.php?acao=solicitar-token', {
                      method: 'POST',
                      body: formData
                  });

                  const data = await response.json();

                  if (data.sucesso) {
                      localStorage.setItem('reset_token', data.token);
                      
                      NotificationModule.success('✅ Código enviado! Abrindo WhatsApp...');
                      
                      // Clica automaticamente no botão do WhatsApp
                      setTimeout(() => {
                          window.open(data.link_whatsapp, '_blank');
                      }, 500);

                      // Redireciona após 3 segundos
                      setTimeout(() => {
                          window.location.href = 'validar-token.php';
                      }, 3000);

                  } else {
                      NotificationModule.error('❌ ' + data.mensagem);
                      btnSolicitar.disabled = false;
                      btnSolicitar.innerHTML = '<span>Solicitar Código</span><i class="fas fa-arrow-right"></i>';
                  }

              } catch (error) {
                  console.error('Erro:', error);
                  NotificationModule.error('❌ Erro ao processar. Tente novamente!');
                  btnSolicitar.disabled = false;
                  btnSolicitar.innerHTML = '<span>Solicitar Código</span><i class="fas fa-arrow-right"></i>';
              }
          };

          const init = () => {
              try {
                  UIModule.setupCPFFormatting();
                  UIModule.setupInputAnimations();
                  console.log("🚀 Página de Esqueci Senha inicializada!");
              } catch (error) {
                  console.error("❌ Erro:", error);
                  NotificationModule.error("Erro ao carregar a página.");
              }
          };

          return {
              init,
              solicitarToken,
          };
      })();

      // ==================== INICIALIZAÇÃO ====================
      document.addEventListener("DOMContentLoaded", () => {
          App.init();
      });
    </script>
    <script>
        // Pré-preencher CPF se vindo do login
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const cpfParam = urlParams.get('cpf');
            
            if (cpfParam) {
            const inputCPF = document.getElementById('cpf');
            inputCPF.value = cpfParam;
            
            // Disparar evento de input para formatar o CPF
            const event = new Event('input', { bubbles: true });
            inputCPF.dispatchEvent(event);
            
            // Focar no botão de envio
            setTimeout(() => {
                document.getElementById('btnSolicitarToken').focus();
            }, 100);
            }
        });
    </script>
</body>
</html>