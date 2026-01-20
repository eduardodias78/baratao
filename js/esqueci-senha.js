/**
 * BARATÃO ASSADOS - ESQUECI SENHA JS
 * Versão: 20.0 - SweetAlert2 + IIFE + Security First
 */

// ==================== MÓDULO DE DADOS GLOBAIS ====================
const AppData = (() => {
    const el = document.getElementById('app-data');
    return {
        csrfToken: el ? el.dataset.csrfToken : ''
    };
})();

// ==================== MÓDULO DE VALIDAÇÃO ====================
const ValidationModule = (() => {
    "use strict";

    const validateCPF = (cpf) => {
        cpf = cpf.replace(/\D/g, "");
        if (cpf.length !== 11 || /^(\d)\1{10}$/.test(cpf)) return false;

        let sum = 0, remainder;
        for (let i = 1; i <= 9; i++) sum += parseInt(cpf.substring(i - 1, i)) * (11 - i);
        remainder = (sum * 10) % 11;
        if (remainder === 10 || remainder === 11) remainder = 0;
        if (remainder !== parseInt(cpf.substring(9, 10))) return false;

        sum = 0;
        for (let i = 1; i <= 10; i++) sum += parseInt(cpf.substring(i - 1, i)) * (12 - i);
        remainder = (sum * 10) % 11;
        if (remainder === 10 || remainder === 11) remainder = 0;
        if (remainder !== parseInt(cpf.substring(10, 11))) return false;

        return true;
    };

    return { validateCPF };
})();

// ==================== MÓDULO DE INTERFACE (UI) ====================
const UIModule = (() => {
    "use strict";

    const setupCPFMask = () => {
        const input = document.getElementById('cpf');
        if (!input) return;
        
        input.addEventListener('input', (e) => {
            let v = e.target.value.replace(/\D/g, "");
            if (v.length > 11) v = v.slice(0, 11);
            v = v.replace(/(\d{3})(\d)/, "$1.$2");
            v = v.replace(/(\d{3})(\d)/, "$1.$2");
            v = v.replace(/(\d{3})(\d{1,2})$/, "$1-$2");
            e.target.value = v;
        });
    };

    const toggleLoading = (isLoading) => {
        const btn = document.getElementById('btnSolicitar');
        if (!btn) return;
        
        if (isLoading) {
            btn.disabled = true;
            btn.dataset.originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processando...';
        } else {
            btn.disabled = false;
            btn.innerHTML = btn.dataset.originalText || '<span>Solicitar Código</span><i class="fas fa-arrow-right"></i>';
        }
    };

    return { setupCPFMask, toggleLoading };
})();

// ==================== APP CONTROLLER ====================
const App = (() => {
    "use strict";

    const handleSolicitacao = async (e) => {
        e.preventDefault();
        
        const cpfInput = document.getElementById('cpf');
        const cpf = cpfInput.value.replace(/\D/g, '');

        if (!ValidationModule.validateCPF(cpf)) {
            Swal.fire({
                icon: 'warning',
                title: 'CPF Inválido',
                text: 'Por favor, verifique o número digitado.',
                confirmButtonColor: '#ff5722'
            });
            return;
        }

        UIModule.toggleLoading(true);

        try {
            const formData = new FormData();
            formData.append('action', 'solicitar_token');
            formData.append('cpf', cpf);
            formData.append('csrf_token', AppData.csrfToken);

            const response = await fetch('esqueci-senha.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.sucesso) {
                Swal.fire({
                    icon: 'success',
                    title: 'Código Gerado!',
                    text: 'Você será redirecionado para o WhatsApp para enviar o código.',
                    confirmButtonColor: '#25d366',
                    confirmButtonText: 'Abrir WhatsApp'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.open(data.link_whatsapp, '_blank');
                        // Redireciona para a tela de validação do token
                        setTimeout(() => {
                            window.location.href = data.redirect;
                        }, 1000);
                    }
                });
            } else {
                throw new Error(data.mensagem);
            }

        } catch (error) {
            Swal.fire({
                icon: 'error',
                title: 'Erro',
                text: error.message || 'Erro ao conectar com o servidor.',
                confirmButtonColor: '#d33'
            });
        } finally {
            UIModule.toggleLoading(false);
        }
    };

    const init = () => {
        UIModule.setupCPFMask();
        
        const form = document.getElementById('formRecuperacao');
        if (form) form.addEventListener('submit', handleSolicitacao);

        const btnVoltar = document.getElementById('btnVoltar');
        if (btnVoltar) btnVoltar.addEventListener('click', () => window.location.href = 'login.php');

        // Pré-preencher CPF via URL se houver
        const urlParams = new URLSearchParams(window.location.search);
        const cpfParam = urlParams.get('cpf');
        if (cpfParam) {
            const input = document.getElementById('cpf');
            input.value = cpfParam;
            input.dispatchEvent(new Event('input')); // Aciona máscara
        }

        console.log('[App] Esqueci Senha inicializado v20.0');
    };

    return { init };
})();

document.addEventListener('DOMContentLoaded', App.init);