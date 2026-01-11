<?php
/**
 * BARATÃO ASSADOS - PÁGINA DE REGISTRO
 * 
 * Sistema de cadastro de novos clientes
 * Integrado com banco de dados e APIs backend
 */

// Incluir arquivos de configuração e funções
require_once 'config/database.php'; // Inclui session_start() e $pdo
require_once 'includes/security.php'; // Este arquivo deve gerar $cspNonce se usado para nonce
require_once 'includes/auth.php';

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
    <link rel="stylesheet" href="css/style_registro.css" />
    <link
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
      rel="stylesheet"
    />
    <link
      href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
      rel="stylesheet"
    />
    <title>Cadastro de Cliente - Baratão Assados</title>
</head>
<body>
    <div class="background-animation"></div>

    <section class="principal">
      <div class="container">
        <!-- Logo/Branding Area -->
        <div class="logo-area">
          <div class="logo-icon">
            <i class="fas fa-user-plus"></i>
          </div>
          <h1 class="brand-name">Baratão Assados</h1>
        </div>

        <div class="login-card">
          <h2>Criar Conta</h2>
          <p class="subtitle">Preencha seus dados para criar sua conta</p>

          <div id="notificacao"></div>

          <form class="formulario" id="registerForm" novalidate>
            <!-- Nome Completo -->
            <div class="input-group">
              <label for="nomeCompleto" class="form-label">Nome Completo</label>
              <div class="input-wrapper">
                <i class="fas fa-user icon-input"></i>
                <input
                  type="text"
                  id="nomeCompleto"
                  name="nomeCompleto"
                  class="form-input"
                  placeholder="Digite seu nome completo"
                  required
                />
              </div>
              <span class="form-error" id="nomeCompletoError"></span>
            </div>

            <!-- CPF -->
            <div class="input-group">
              <label for="cpf" class="form-label">CPF</label>
              <div class="input-wrapper">
                <i class="fas fa-id-card icon-input"></i>
                <input
                  type="text"
                  id="cpf"
                  name="cpf"
                  class="form-input"
                  placeholder="000.000.000-00"
                  maxlength="14"
                  inputmode="numeric"
                  required
                />
              </div>
              <span class="form-error" id="cpfError"></span>
            </div>

            <!-- Data de Nascimento -->
            <div class="input-group">
              <label for="dataNascimento" class="form-label">Data de Nascimento</label>
              <div class="input-wrapper">
                <i class="fas fa-calendar-alt icon-input"></i>
                <input
                  type="date"
                  id="dataNascimento"
                  name="dataNascimento"
                  class="form-input"
                  placeholder="Selecione sua data de nascimento"
                  required
                />
              </div>
              <span class="form-error" id="dataNascimentoError"></span>
            </div>

            <!-- Telefone -->
            <div class="input-group">
              <label for="telefone" class="form-label">Telefone</label>
              <div class="input-wrapper">
                <i class="fas fa-phone icon-input"></i>
                <input
                  type="text"
                  id="telefone"
                  name="telefone"
                  class="form-input"
                  placeholder="(11) 98765-4321"
                  maxlength="15"
                  inputmode="tel"
                  required
                />
              </div>
              <span class="form-error" id="telefoneError"></span>
            </div>

            <!-- Endereço -->
            <div class="input-group">
              <label for="endereco" class="form-label">Endereço Completo</label>
              <div class="input-wrapper">
                <i class="fas fa-map-marker-alt icon-input"></i>
                <input
                  type="text"
                  id="endereco"
                  name="endereco"
                  class="form-input"
                  placeholder="Digite seu endereço completo"
                  required
                />
              </div>
              <span class="form-error" id="enderecoError"></span>
            </div>

            <!-- Referência -->
            <div class="input-group">
              <label for="referencia" class="form-label">Ponto de Referência</label>
              <div class="input-wrapper">
                <i class="fas fa-map-marker-alt icon-input"></i>
                <input
                  type="text"
                  id="referencia"
                  name="referencia"
                  class="form-input"
                  placeholder="Ex: Próximo ao mercado, perto da escola"
                  required
                />
              </div>
              <span class="form-error" id="referenciaError"></span>
            </div>

            <!-- Senha -->
            <div class="input-group">
              <label for="senha" class="form-label">Senha</label>
              <div class="input-wrapper">
                <i class="fas fa-lock icon-input"></i>
                <input
                  type="password"
                  id="senha"
                  name="senha"
                  class="form-input"
                  placeholder="Crie uma senha (mín 6 caracteres)"
                  required
                />
                <i class="fas fa-eye toggle-password" id="togglePassword1"></i>
              </div>
              <span class="form-error" id="senhaError"></span>
            </div>

            <!-- Confirmar Senha -->
            <div class="input-group">
              <label for="confirmaSenha" class="form-label">Confirme sua Senha</label>
              <div class="input-wrapper">
                <i class="fas fa-lock icon-input"></i>
                <input
                  type="password"
                  id="confirmaSenha"
                  name="confirmaSenha"
                  class="form-input"
                  placeholder="Confirme sua senha"
                  required
                />
                <i class="fas fa-eye toggle-password" id="togglePassword2"></i>
              </div>
              <span class="form-error" id="confirmaSenhaError"></span>
            </div>

            <button
              type="button"
              id="btnRegistrar"
              class="btn-login"
              onclick="App.registrarUsuario()"
            >
              <span>Criar Conta</span>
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

        const validateEmail = (email) => { // Kept as per module request, but not used in validateForm for this page
          const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
          return regex.test(email);
        };

        const validatePassword = (password) => {
          return password.length >= 6;
        };

        const showError = (inputId, message) => {
          const errorElement = document.getElementById(inputId + 'Error');
          const inputElement = document.getElementById(inputId);
          if (errorElement) {
            errorElement.textContent = message;
            inputElement.classList.add('input-error');
          }
        };

        const clearError = (inputId) => {
          const errorElement = document.getElementById(inputId + 'Error');
          const inputElement = document.getElementById(inputId);
          if (errorElement) {
            errorElement.textContent = '';
            inputElement.classList.remove('input-error');
          }
        };

        return {
          validateCPF,
          validateEmail,
          validatePassword,
          showError,
          clearError,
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
              ValidationModule.clearError('cpf');
            });
          }
        };

        const setupTelefoneFormatting = () => {
          const telefoneInput = document.getElementById("telefone");

          if (telefoneInput) {
            telefoneInput.addEventListener("input", function (e) {
              let value = e.target.value.replace(/\D/g, "");
              if (value.length > 11) value = value.slice(0, 11);
              
              // Formatar corretamente: (XX) 9XXXX-XXXX
              if (value.length <= 2) {
                value = value;
              } else if (value.length <= 7) {
                value = value.replace(/(\d{2})(\d+)/, "($1) $2");
              } else {
                value = value.replace(/(\d{2})(\d{5})(\d{4})/, "($1) $2-$3");
              }
              
              e.target.value = value;
              ValidationModule.clearError('telefone');
            });
          }
        };

        const setupPasswordToggle = () => {
          const toggleButton1 = document.getElementById("togglePassword1");
          const toggleButton2 = document.getElementById("togglePassword2");
          const passwordInput1 = document.getElementById("senha");
          const passwordInput2 = document.getElementById("confirmaSenha");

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
          let isValid = true;

          const nomeCompleto = document.getElementById("nomeCompleto").value.trim();
          const cpf = document.getElementById("cpf").value.trim();
          const telefone = document.getElementById("telefone").value.trim();
          const endereco = document.getElementById("endereco").value.trim();
          const dataNascimento = document.getElementById("dataNascimento").value;
          const senha = document.getElementById("senha").value;
          const confirmaSenha = document.getElementById("confirmaSenha").value;
          const referencia = document.getElementById("referencia").value.trim();


          // Validar Nome
          if (!nomeCompleto || nomeCompleto.length < 3) {
            ValidationModule.showError('nomeCompleto', 'Nome deve ter no mínimo 3 caracteres');
            isValid = false;
          } else {
            ValidationModule.clearError('nomeCompleto');
          }
          
          // Validar CPF
          if (!cpf || !ValidationModule.validateCPF(cpf)) {
            ValidationModule.showError('cpf', 'CPF inválido');
            isValid = false;
          } else {
            ValidationModule.clearError('cpf');
          }

          // Validar Telefone
          if (!telefone || telefone.replace(/\D/g, '').length < 10) {
            ValidationModule.showError('telefone', 'Telefone inválido');
            isValid = false;
          } else {
            ValidationModule.clearError('telefone');
          }

          // Validar Endereço
          if (!endereco || endereco.length < 5) {
            ValidationModule.showError('endereco', 'Endereço deve ter no mínimo 5 caracteres');
            isValid = false;
          } else {
            ValidationModule.clearError('endereco');
          }

          // Validar Referência
          if (!referencia || referencia.length < 3) {
            ValidationModule.showError('referencia', 'Referência deve ter no mínimo 3 caracteres');
            isValid = false;
          } else {
            ValidationModule.clearError('referencia');
          }

          // Validar Data de Nascimento
          if (!dataNascimento) {
            ValidationModule.showError('dataNascimento', 'Data de nascimento é obrigatória');
            isValid = false;
          } else {
            const birthDate = new Date(dataNascimento + "T00:00:00");
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            if (birthDate > today) {
              ValidationModule.showError('dataNascimento', 'Data de nascimento não pode ser no futuro');
              isValid = false;
            } else {
              ValidationModule.clearError('dataNascimento');
            }
          }

          // Validar Senha
          if (!senha || !ValidationModule.validatePassword(senha)) {
            ValidationModule.showError('senha', 'Senha deve ter no mínimo 6 caracteres');
            isValid = false;
          } else {
            ValidationModule.clearError('senha');
          }

          // Validar Confirmação de Senha
          if (senha !== confirmaSenha) {
            ValidationModule.showError('confirmaSenha', 'As senhas não conferem');
            isValid = false;
          } else {
            ValidationModule.clearError('confirmaSenha');
          }

          return isValid;
        };

        return {
          setupCPFFormatting,
          setupTelefoneFormatting,
          setupPasswordToggle,
          setupInputAnimations,
          validateForm,
        };
      })();

      // ==================== MÓDULO PRINCIPAL ====================
      const App = (() => {
          "use strict";

          const registrarUsuario = async () => {
              const btnRegistrar = document.getElementById("btnRegistrar");

              if (!UIModule.validateForm()) {
                  return;
              }

              try {
                  btnRegistrar.disabled = true;
                  btnRegistrar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Aguarde...';

                  
                  const formData = new FormData();
                  formData.append('origem', 'registro');
                  formData.append('nomeCompleto', document.getElementById("nomeCompleto").value);
                  formData.append('cpf', document.getElementById("cpf").value);
                  formData.append('telefone', document.getElementById("telefone").value);
                  formData.append('endereco', document.getElementById("endereco").value);
                  formData.append('dataNascimento', document.getElementById("dataNascimento").value);
                  formData.append('senha', document.getElementById("senha").value);
                  formData.append('referencia', document.getElementById("referencia").value);

                  const response = await fetch('api/auth.php?acao=registrar', {
                      method: 'POST',
                      body: formData
                  });

                  const data = await response.json();

                  if (data.sucesso) {
                      NotificationModule.success('✅ ' + data.mensagem);
                      
                      setTimeout(() => {
                          window.location.href = 'login.php';
                      }, 2000);

                  } else {
                      NotificationModule.error('❌ ' + data.mensagem);
                      btnRegistrar.disabled = false;
                      btnRegistrar.innerHTML = '<span>Criar Conta</span><i class="fas fa-arrow-right"></i>';
                  }

              } catch (error) {
                  console.error('Erro:', error);
                  NotificationModule.error('❌ Erro ao registrar. Tente novamente!');
                  btnRegistrar.disabled = false;
                  btnRegistrar.innerHTML = '<span>Criar Conta</span><i class="fas fa-arrow-right"></i>';
              }
          };

          const init = () => {
              try {
                  UIModule.setupCPFFormatting();
                  UIModule.setupTelefoneFormatting();
                  UIModule.setupPasswordToggle();
                  UIModule.setupInputAnimations();
                  console.log("🚀 Página de Registro inicializada!");
              } catch (error) {
                  console.error("❌ Erro:", error);
                  NotificationModule.error("Erro ao carregar a página.");
              }
          };

          return {
              init,
              registrarUsuario,
          };
      })();

      // ==================== INICIALIZAÇÃO ====================
      document.addEventListener("DOMContentLoaded", () => {
          App.init();
      });
    </script>
</body>
</html>