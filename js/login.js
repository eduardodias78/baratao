/**
 * LOGIN CONTROLLER & AUTH API
 * Versão: 20.0 - Consolidado
 */

// --- MÓDULO DE API (Encapsulado) ---
const AuthAPI = (() => {
    const API_URL = 'api/auth.php';

    const login = async (cpf, senha) => {
        const formData = new FormData();
        formData.append('acao', 'login');
        formData.append('cpf', cpf);
        formData.append('senha', senha);

        const res = await fetch(API_URL, { method: 'POST', body: formData });
        return await res.json();
    };

    return { login };
})();

// --- MÓDULO DE UI ---
const LoginUI = (() => {
    const el = {
        form: document.getElementById('loginForm'),
        cpf: document.getElementById('cpf'),
        senha: document.getElementById('senha'),
        btn: document.getElementById('loginBtn'),
        toggle: document.getElementById('togglePassword')
    };

    const init = () => {
        setupMasks();
        setupListeners();
    };

    const setupMasks = () => {
        el.cpf.addEventListener('input', (e) => {
            let v = e.target.value.replace(/\D/g, "");
            if (v.length > 11) v = v.slice(0, 11);
            v = v.replace(/(\d{3})(\d)/, "$1.$2");
            v = v.replace(/(\d{3})(\d)/, "$1.$2");
            v = v.replace(/(\d{3})(\d{1,2})$/, "$1-$2");
            e.target.value = v;
        });
    };

    const setupListeners = () => {
        // Toggle Senha
        el.toggle.addEventListener('click', () => {
            const type = el.senha.type === 'password' ? 'text' : 'password';
            el.senha.type = type;
            el.toggle.classList.toggle('fa-eye');
            el.toggle.classList.toggle('fa-eye-slash');
        });

        // Submit Login
        el.form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const cpf = el.cpf.value.replace(/\D/g, '');
            const senha = el.senha.value;

            if (cpf.length !== 11) return Swal.fire('Erro', 'CPF inválido', 'warning');
            if (senha.length < 1) return Swal.fire('Erro', 'Digite a senha', 'warning');

            el.btn.disabled = true;
            el.btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Entrando...';

            try {
                const res = await AuthAPI.login(cpf, senha);
                
                if (res.sucesso) {
                    window.location.href = res.redirect;
                } else {
                    Swal.fire('Erro', res.mensagem, 'error');
                    el.btn.disabled = false;
                    el.btn.innerHTML = '<span>Entrar</span> <i class="fas fa-arrow-right"></i>';
                }
            } catch (err) {
                console.error(err);
                Swal.fire('Erro', 'Falha na conexão', 'error');
                el.btn.disabled = false;
                el.btn.innerHTML = '<span>Entrar</span> <i class="fas fa-arrow-right"></i>';
            }
        });

        // Link Esqueci Senha (Pré-preenche CPF)
        const linkEsqueci = document.getElementById('linkEsqueceuSenha');
        if(linkEsqueci) {
            linkEsqueci.addEventListener('click', (e) => {
                const cpfVal = el.cpf.value;
                if(cpfVal) e.currentTarget.href = `esqueci-senha.php?cpf=${encodeURIComponent(cpfVal)}`;
            });
        }
    };

    return { init };
})();

document.addEventListener('DOMContentLoaded', LoginUI.init);