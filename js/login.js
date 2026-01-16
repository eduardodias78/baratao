// ==================== FALLBACK PARA LOGGER ====================
// Garante que window.logger esteja disponível mesmo se o logger.js falhar
if (typeof window.logger === 'undefined') {
    window.logger = {
        debug: (...args) => console.debug('[FALLBACK_LOGGER]', ...args),
        info: (...args) => console.info('[FALLBACK_LOGGER]', ...args),
        warn: (...args) => console.warn('[FALLBACK_LOGGER]', ...args),
        error: (...args) => console.error('[FALLBACK_LOGGER]', ...args),
    };
}

// ==================== MÓDULO DE NAVEGAÇÃO ====================
const NavigationModule = (() => {
    "use strict";

    /**
     * Redireciona para a página de registro
     */
    const goToRegister = () => {
        try {
            window.logger.info("[Navigation] Redirecionando para registro.php.");
            window.location.href = "registro.php";
        } catch (error) {
            window.logger.error("[Navigation] Erro ao navegar para registro:", error);
            // Fallback: tentar caminhos alternativos
            const possiblePaths = [
                "registro.php",
                "./registro.php",
                "../registro.php",
                "register.php",
            ];
            window.location.href = possiblePaths[0]; // Tenta o primeiro caminho alternativo
        }
    };

    /**
     * Redireciona para o dashboard (funcionário e admin) ou home (outros) após login.
     * @param {string} userType - Tipo de usuário ('Funcionario', 'Admin', 'Cliente', etc.)
     */
    const goToDashboardOrHome = (userType) => {
        try {
            if (userType === 'Funcionario' || userType === 'Admin') {
                window.logger.info(`[Navigation] Usuário do tipo '${userType}' redirecionado para dashboard.php.`);
                window.location.href = 'dashboard.php';
            } else {
                window.logger.info(`[Navigation] Usuário do tipo '${userType}' redirecionado para index.php.`);
                window.location.href = 'index.php';
            }
        } catch (error) {
            window.logger.error(`[Navigation] Erro ao redirecionar usuário do tipo '${userType}':`, error);
            // Fallback para garantir que o usuário não fique preso
            window.location.href = '/';
        }
    };

    // API pública
    return {
        goToRegister,
        goToDashboardOrHome,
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
                window.logger.debug("[UI] Toggle de senha acionado.");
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
            window.logger.debug("[UI] Formatação de CPF configurada.");
        }
    };

    /**
     * Configura as animações de foco dos inputs
     */
    const setupInputAnimations = () => {
        document.querySelectorAll(".input-wrapper input").forEach((input) => {
            input.addEventListener("focus", function () {
                this.parentElement.classList.add("focused");
                window.logger.debug(`[UI] Input focado: ${this.id}`);
            });

            input.addEventListener("blur", function () {
                if (!this.value) {
                    this.parentElement.classList.remove("focused");
                    window.logger.debug(`[UI] Input desfocado e vazio: ${this.id}`);
                }
            });
        });
        window.logger.debug("[UI] Animações de foco de input configuradas.");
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
                case "login": // NOVO: Ação para o botão de login
                    App.processLogin();
                    break;
                default:
                    window.logger.warn(`[UI] Ação não reconhecida: ${action}`);
            }
        });
        window.logger.debug("[UI] Event listeners globais configurados.");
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
            window.logger.error("[Validation] Campos do formulário de login não encontrados.");
            return false;
        }

        const cpf = cpfInput.value.trim();
        const senha = senhaInput.value.trim();

        // Validação básica de campos vazios
        if (!cpf || !senha) {
            NotificationModule.error("Por favor, preencha todos os campos");
            window.logger.warn("[Validation] Tentativa de login com campos vazios.");
            return false;
        }

        // Validação do CPF
        if (!ValidationModule.validateCPF(cpf)) {
            NotificationModule.error("CPF inválido");
            cpfInput.focus();
            window.logger.warn(`[Validation] CPF inválido fornecido: ${cpf}`);
            return false;
        }

        // Validação da senha
        const passwordValidation = ValidationModule.validatePassword(senha);
        if (!passwordValidation.valid) {
            NotificationModule.error(passwordValidation.message);
            senhaInput.focus();
            window.logger.warn(`[Validation] Senha inválida fornecida: ${passwordValidation.message}`);
            return false;
        }

        window.logger.debug("[Validation] Formulário de login validado com sucesso.");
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
        window.logger.info("[LOGIN] Tentativa de processar login.");

        // ✅ PRIMEIRO: Pegar os elementos
        const cpfInput = document.getElementById("cpf");
        const senhaInput = document.getElementById("senha");
        const loginBtn = document.getElementById("loginBtn");

        // ✅ SEGUNDO: Verificar se elementos existem
        if (!cpfInput || !senhaInput || !loginBtn) {
            NotificationModule.error("Erro ao acessar os campos do formulário");
            window.logger.error("❌ [LOGIN] Elementos do formulário não encontrados.");
            return;
        }

        // ✅ TERCEIRO: Validar o formulário
        if (!UIModule.validateLoginForm()) {
            window.logger.warn("[LOGIN] Validação do formulário falhou.");
            return;
        }

        try {
            // Mostrar loading
            loginBtn.disabled = true;
            loginBtn.innerHTML = '<span class="spinner"></span> Aguarde...';
            window.logger.debug("📤 [LOGIN] Enviando requisição de login...");

            // Chamar API de login
            const response = await fetch("api/auth.php?acao=login", {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded",
                },
                body: `cpf=${encodeURIComponent(cpfInput.value)}&senha=${encodeURIComponent(senhaInput.value)}`
            });

            window.logger.debug(`📥 [LOGIN] Resposta recebida com status: ${response.status}`);

            const data = await response.json();
            window.logger.debug("📋 [LOGIN] Dados da resposta:", data);

            if (data.sucesso) {
                NotificationModule.success(data.mensagem || "Login realizado com sucesso!");
                window.logger.info(`✅ [LOGIN] Login bem-sucedido para usuário: ${data.usuario.nome}`);

                // Armazenar dados do usuário na sessionStorage
                sessionStorage.setItem('usuario_id', data.usuario.id);
                sessionStorage.setItem('usuario_nome', data.usuario.nome);
                sessionStorage.setItem('usuario_cpf', data.usuario.cpf);
                sessionStorage.setItem('usuario_tipo', data.usuario.tipo);
                window.logger.debug("[LOGIN] Dados do usuário armazenados na sessionStorage.");

                setTimeout(() => {
                    NavigationModule.goToDashboardOrHome(data.usuario.tipo);
                }, 1500);
            } else {
                NotificationModule.error(data.mensagem || "Erro ao fazer login");
                window.logger.warn(`❌ [LOGIN] Falha no login: ${data.mensagem}`);
                loginBtn.disabled = false;
                loginBtn.innerHTML = '<span>Entrar</span><i class="fas fa-arrow-right"></i>';
            }

        } catch (error) {
            window.logger.error("❌ [LOGIN] Erro completo na requisição de login:", error);
            NotificationModule.error("Erro ao conectar com o servidor ou processar login.");
            loginBtn.disabled = false;
            loginBtn.innerHTML = '<span>Entrar</span><i class="fas fa-arrow-right"></i>';
        }
    };

    /**
     * Inicializa a aplicação
     */
    const init = () => {
        try {
            window.logger.info("[LOGIN] Inicializando página de Login...");
            // Configurar funcionalidades da interface
            UIModule.setupPasswordToggle();
            UIModule.setupCPFFormatting();
            UIModule.setupInputAnimations();
            UIModule.setupGlobalEventListeners();

            window.logger.info("🚀 [LOGIN] Página de Login inicializada com sucesso!");
        } catch (error) {
            window.logger.error("❌ [LOGIN] Erro na inicialização do Login:", error);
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

    // Pré-preencher CPF no link de esqueci senha
    const linkEsqueceuSenha = document.getElementById('linkEsqueceuSenha');
    const cpfInput = document.getElementById('cpf');

    if (linkEsqueceuSenha && cpfInput) {
        linkEsqueceuSenha.addEventListener('click', function(e) {
            const cpf = cpfInput.value;
            if (cpf.trim() === '') {
                this.href = 'esqueci-senha.php';
                window.logger.debug("[LOGIN] Link 'Esqueceu Senha' clicado sem CPF preenchido.");
            } else {
                this.href = 'esqueci-senha.php?cpf=' + encodeURIComponent(cpf);
                window.logger.debug(`[LOGIN] Link 'Esqueceu Senha' clicado com CPF: ${cpf}`);
            }
        });
    } else {
        window.logger.warn("[LOGIN] Elementos 'linkEsqueceuSenha' ou 'cpf' não encontrados para pré-preenchimento.");
    }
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
    window.logger.debug("[LOGIN] Módulos de debug exportados para localhost.");
}