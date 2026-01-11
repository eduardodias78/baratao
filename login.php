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

// Inclui os arquivos PHP necessários para o funcionamento do sistema
require_once 'config/database.php';
require_once 'includes/security.php';
require_once 'includes/auth.php';

// Verifica se o usuário já está autenticado.
// Se sim, redireciona para a página principal (index.php) para evitar que acesse o login novamente.
if (estaAutenticado()) {
    header('Location: index.php');
    exit; // Garante que o script pare de executar após o redirecionamento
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
                onclick="App.processLogin()"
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

    <script>
      // ==================== MÓDULO DE NAVEGAÇÃO ====================
      const NavigationModule = (() => {
        "use strict";

        /**
         * Redireciona para a página de registro
         */
        const goToRegister = () => {
          try {
            window.location.href = "registro.php";
          } catch (error) {
            console.error("Erro ao navegar para registro:", error);
            // Fallback: tentar caminhos alternativos
            const possiblePaths = [
              "registro.php",
              "./registro.php",
              "../registro.php",
              "register.php",
            ];

            // Tenta o primeiro caminho alternativo
            window.location.href = possiblePaths[0];
          }
        };

        /**
         * Redireciona para a página inicial após login
         */
        const goToHome = () => {
          try {
            window.location.href = "index.php";
          } catch (error) {
            console.error("Erro ao navegar para home:", error);
            window.location.href = "/";
          }
        };

        // API pública
        return {
          goToRegister,
          goToHome,
        };
      })();

      // ==================== MÓDULO DE VALIDAÇÃO ====================
      const ValidationModule = (() => {
        "use strict";

        /**
         * Valida CPF usando algoritmo oficial
         * @param {string} cpf - CPF a ser validado
         * @returns {boolean} True se CPF for válido
         */
        const validateCPF = (cpf) => {
          // Remove caracteres não numéricos
          cpf = cpf.replace(/\D/g, "");

          // Verifica se tem 11 dígitos
          if (cpf.length !== 11) return false;

          // Verifica se todos os dígitos são iguais
          if (/^(\d)\1{10}$/.test(cpf)) return false;

          // Validação dos dígitos verificadores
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

        /**
         * Valida se a senha atende aos critérios mínimos
         * @param {string} password - Senha a ser validada
         * @returns {Object} Objeto com resultado e mensagem
         */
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

        // API pública
        return {
          validateCPF,
          validatePassword,
        };
      })();

      // ==================== MÓDULO DE NOTIFICAÇÕES ====================
      /**
      * MÓDULO DE NOTIFICAÇÕES
      * Gerencia mensagens de sucesso, erro, aviso e informação
      */
      const NotificationModule = (() => {
          const show = (message, type = 'info', duration = 3000) => {
              // Criar elemento de notificação
              const notification = document.createElement('div');
              notification.className = `notification notification-${type}`;
              notification.innerHTML = `
                  <div class="notification-content">
                      <span>${message}</span>
                      <button class="notification-close" onclick="this.parentElement.remove()">
                          <i class="fas fa-times"></i>
                      </button>
                  </div>
              `;
              
              // Adicionar ao body
              document.body.appendChild(notification);
              
              // Animar entrada
              setTimeout(() => {
                  notification.classList.add('show');
              }, 10);

              // Auto-remover após duração
              if (duration) {
                  setTimeout(() => {
                      notification.classList.remove('show');
                      setTimeout(() => notification.remove(), 300);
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

        /**
         * Configura a funcionalidade de toggle da senha
         */
        const setupPasswordToggle = () => {
          const toggleButton = document.getElementById("togglePassword");
          const passwordInput = document.getElementById("senha");

          if (toggleButton && passwordInput) {
            toggleButton.addEventListener("click", function () {
              const type =
                passwordInput.getAttribute("type") === "password"
                  ? "text"
                  : "password";
              passwordInput.setAttribute("type", type);
              this.classList.toggle("fa-eye");
              this.classList.toggle("fa-eye-slash");
            });
          }
        };

        /**
         * Configura a formatação do CPF
         */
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

        /**
         * Configura as animações de foco dos inputs
         */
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

        /**
         * Configura os event listeners globais
         */
        const setupGlobalEventListeners = () => {
          document.addEventListener("click", function (event) {
            const target = event.target.closest("[data-action]");
            if (!target) return;

            const action = target.dataset.action;

            // Prevenir comportamento padrão para botões
            if (target.tagName === "BUTTON") {
              event.preventDefault();
            }

            // Roteamento de ações
            switch (action) {
              case "go-to-register":
                NavigationModule.goToRegister();
                break;
              default:
                console.warn(`Ação não reconhecida: ${action}`);
            }
          });
        };

        /**
         * Valida o formulário de login
         * @returns {boolean} True se formulário for válido
         */
        const validateLoginForm = () => {
          const cpfInput = document.getElementById("cpf");
          const senhaInput = document.getElementById("senha");

          if (!cpfInput || !senhaInput) {
            NotificationModule.error("Campos do formulário não encontrados");
            return false;
          }

          const cpf = cpfInput.value.trim();
          const senha = senhaInput.value.trim();

          // Validação básica de campos vazios
          if (!cpf || !senha) {
            NotificationModule.error("Por favor, preencha todos os campos");
            return false;
          }

          // Validação do CPF
          if (!ValidationModule.validateCPF(cpf)) {
            NotificationModule.error("CPF inválido");
            cpfInput.focus();
            return false;
          }

          // Validação da senha
          const passwordValidation = ValidationModule.validatePassword(senha);
          if (!passwordValidation.valid) {
            NotificationModule.error(passwordValidation.message);
            senhaInput.focus();
            return false;
          }

          return true;
        };

        // API pública
        return {
          setupPasswordToggle,
          setupCPFFormatting,
          setupInputAnimations,
          setupGlobalEventListeners,
          validateLoginForm,
        };
      })();

      // ==================== MÓDULO PRINCIPAL ====================
      const App = (() => {
          "use strict";

          /**
           * Processa o login do usuário
           */
          const processLogin = async () => {
              // ✅ PRIMEIRO: Pegar os elementos
              const cpfInput = document.getElementById("cpf");
              const senhaInput = document.getElementById("senha");
              const loginBtn = document.getElementById("loginBtn");

              // ✅ SEGUNDO: Verificar se elementos existem
              if (!cpfInput || !senhaInput || !loginBtn) {
                  NotificationModule.error("Erro ao acessar os campos do formulário");
                  console.error("❌ Elementos não encontrados");
                  return;
              }

              // ✅ TERCEIRO: Validar o formulário
              if (!UIModule.validateLoginForm()) {
                  return;
              }

              try {
                  // Mostrar loading
                  loginBtn.disabled = true;
                  loginBtn.innerHTML = '<span class="spinner"></span> Aguarde...';

                  console.log("📤 Enviando login...");
                  console.log("CPF:", cpfInput.value);
                  console.log("URL:", "api/auth.php?acao=login");

                  // Chamar API de login
                  const response = await fetch("api/auth.php?acao=login", {
                      method: "POST",
                      headers: {
                          "Content-Type": "application/x-www-form-urlencoded",
                      },
                      body: `cpf=${encodeURIComponent(cpfInput.value)}&senha=${encodeURIComponent(senhaInput.value)}`
                  });

                  console.log("📥 Resposta recebida:", response.status);
                  
                  const data = await response.json();
                  console.log("📋 Dados:", data);

                  if (data.sucesso) {
                      NotificationModule.success(data.mensagem || "Login realizado com sucesso!");
                      setTimeout(() => {
                          NavigationModule.goToHome();
                      }, 1500);
                  } else {
                      NotificationModule.error(data.mensagem || "Erro ao fazer login");
                      loginBtn.disabled = false;
                      loginBtn.innerHTML = '<span>Entrar</span><i class="fas fa-arrow-right"></i>';
                  }

              } catch (error) {
                  console.error("❌ Erro completo:", error);
                  console.error("Mensagem:", error.message);
                  NotificationModule.error("Erro ao conectar com o servidor");
                  loginBtn.disabled = false;
                  loginBtn.innerHTML = '<span>Entrar</span><i class="fas fa-arrow-right"></i>';
              }
          };

          /**
           * Inicializa a aplicação
           */
          const init = () => {
              try {
                  // Configurar funcionalidades da interface
                  UIModule.setupPasswordToggle();
                  UIModule.setupCPFFormatting();
                  UIModule.setupInputAnimations();
                  UIModule.setupGlobalEventListeners();

                  console.log("🚀 Página de Login inicializada com sucesso!");
              } catch (error) {
                  console.error("❌ Erro na inicialização do Login:", error);
                  NotificationModule.error(
                      "Erro ao carregar a página. Tente recarregar."
                  );
              }
          };

          // API pública
          return {
              init,
              processLogin,
          };
          
      })();

      // ==================== INICIALIZAÇÃO FINAL ====================
      document.addEventListener("DOMContentLoaded", () => {
          App.init();
      });

      // Exportar módulos para debug (apenas em desenvolvimento)
      if (
          typeof window !== "undefined" &&
          window.location.hostname === "localhost"
      ) {
          window.DebugModules = {
              Navigation: NavigationModule,
              Validation: ValidationModule,
              Notification: NotificationModule,
              UI: UIModule,
              App,
          };
      }
    </script>
    <script>
        // Pré-preencher CPF no link de esqueci senha
        document.getElementById('linkEsqueceuSenha').addEventListener('click', function(e) {
          const cpf = document.getElementById('cpf').value;
          
          if (cpf.trim() === '') {
            // Se não tem CPF, vai para esqueci-senha.php sem parâmetro
            this.href = 'esqueci-senha.php';
          } else {
            // Se tem CPF, passa como parâmetro
            this.href = 'esqueci-senha.php?cpf=' + encodeURIComponent(cpf);
          }
        });
    </script>
  </body>
</html>