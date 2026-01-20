/**
 * BARATÃO ASSADOS - VALIDAR TOKEN JS
 * Versão: 20.0 - SweetAlert2 + IIFE + Security First
 */

// ==================== MÓDULO DE DADOS GLOBAIS ====================
const AppData = (() => {
    const el = document.getElementById('app-data');
    return {
        csrfToken: el ? el.dataset.csrfToken : ''
    };
})();

// ==================== MÓDULO DE INTERFACE (UI) ====================
const UIModule = (() => {
    "use strict";

    const setupTokenInput = () => {
        const input = document.getElementById('token');
        if (!input) return;
        
        // Permite apenas números e limita a 6
        input.addEventListener('input', (e) => {
            let v = e.target.value.replace(/\D/g, "");
            if (v.length > 6) v = v.slice(0, 6);
            e.target.value = v;
        });

        // Auto-focus ao carregar
        setTimeout(() => input.focus(), 500);
    };

    const toggleLoading = (isLoading) => {
        const btn = document.getElementById('btnValidar');
        if (!btn) return;
        
        if (isLoading) {
            btn.disabled = true;
            btn.dataset.originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verificando...';
        } else {
            btn.disabled = false;
            btn.innerHTML = btn.dataset.originalText || '<span>Validar Código</span><i class="fas fa-arrow-right"></i>';
        }
    };

    return { setupTokenInput, toggleLoading };
})();

// ==================== APP CONTROLLER ====================
const App = (() => {
    "use strict";

    const handleValidacao = async (e) => {
        e.preventDefault();
        
        const tokenInput = document.getElementById('token');
        const token = tokenInput.value.trim();

        if (token.length !== 6) {
            Swal.fire({
                icon: 'warning',
                title: 'Código Incompleto',
                text: 'O código deve ter 6 dígitos numéricos.',
                confirmButtonColor: '#ff5722'
            });
            return;
        }

        UIModule.toggleLoading(true);

        try {
            const formData = new FormData();
            formData.append('action', 'validar_token');
            formData.append('token', token);
            formData.append('csrf_token', AppData.csrfToken);

            const response = await fetch('validar-token.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.sucesso) {
                // Sucesso silencioso ou com toast rápido antes de redirecionar
                const Toast = Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 2000,
                    timerProgressBar: true,
                    didOpen: (toast) => {
                        toast.addEventListener('mouseenter', Swal.stopTimer)
                        toast.addEventListener('mouseleave', Swal.resumeTimer)
                    }
                });

                Toast.fire({
                    icon: 'success',
                    title: 'Código validado!'
                });

                setTimeout(() => {
                    window.location.href = data.redirect;
                }, 1000);
            } else {
                throw new Error(data.mensagem);
            }

        } catch (error) {
            Swal.fire({
                icon: 'error',
                title: 'Código Inválido',
                text: error.message || 'Verifique se digitou corretamente ou solicite um novo.',
                confirmButtonColor: '#d33'
            });
            // Limpa o campo para tentar de novo
            tokenInput.value = '';
            tokenInput.focus();
        } finally {
            UIModule.toggleLoading(false);
        }
    };

    const init = () => {
        UIModule.setupTokenInput();
        
        const form = document.getElementById('formValidacao');
        if (form) form.addEventListener('submit', handleValidacao);

        const btnVoltar = document.getElementById('btnVoltar');
        if (btnVoltar) btnVoltar.addEventListener('click', () => window.location.href = 'esqueci-senha.php');

        console.log('[App] Validar Token inicializado v20.0');
    };

    return { init };
})();

document.addEventListener('DOMContentLoaded', App.init);