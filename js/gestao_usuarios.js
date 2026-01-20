/**
 * SISTEMA DE GESTÃO - USUÁRIOS JS
 * Versão: 20.0 (SweetAlert2 + CSRF + IIFE)
 */

const GestaoUsuarios = (() => {
    "use strict";

    const AppData = {
        csrfToken: document.getElementById('app-data')?.dataset.csrfToken || ''
    };

    // --- Elementos do DOM ---
    const el = {
        modal: document.getElementById('modal-usuario'),
        modalReset: document.getElementById('modal-reset'),
        form: document.getElementById('form-usuario'),
        formReset: document.getElementById('form-reset-senha'),
        tbody: document.getElementById('lista-usuarios'),
        inputBusca: document.getElementById('input-busca'),
        btnLimparBusca: document.getElementById('btn-limpar-busca'),
        // Botões
        btnNovo: document.getElementById('btn-novo-usuario'),
        btnFechar: document.getElementById('btn-fechar-janela'),
        btnCloseModal: document.getElementById('btn-close-modal'),
        btnCancelModal: document.getElementById('btn-cancel-modal'),
        btnOpenReset: document.getElementById('btn-open-reset'),
        btnCloseReset: document.getElementById('btn-close-reset'),
        btnCancelReset: document.getElementById('btn-cancel-reset')
    };
    
    let usuariosCache = [];
    let tipoAtivo = 'all';

    // --- Inicialização ---
    const init = () => {
        carregarUsuarios();
        setupListeners();
        setupInputMasks();
    };

    const setupListeners = () => {
        // Event Delegation para Tabela (Editar/Excluir)
        el.tbody.addEventListener('click', (e) => {
            const btn = e.target.closest('button');
            if (!btn) return;
            
            if (btn.classList.contains('btn-edit')) editar(btn.dataset.id);
            if (btn.classList.contains('btn-delete')) excluir(btn.dataset.id);
        });

        // Filtros de Tipo
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', (e) => filtrarPorTipo(e.currentTarget.dataset.filter, e.currentTarget));
        });

        // Busca
        el.inputBusca.addEventListener('keyup', filtrarTabelaGlobal);
        el.btnLimparBusca.addEventListener('click', limparBusca);

        // Modais e Forms
        el.form.addEventListener('submit', salvarUsuario);
        el.formReset.addEventListener('submit', salvarNovaSenha);
        
        if(el.btnNovo) el.btnNovo.addEventListener('click', openModal);
        if(el.btnFechar) el.btnFechar.addEventListener('click', () => window.close());
        
        if(el.btnCloseModal) el.btnCloseModal.addEventListener('click', closeModal);
        if(el.btnCancelModal) el.btnCancelModal.addEventListener('click', closeModal);
        
        if(el.btnOpenReset) el.btnOpenReset.addEventListener('click', openModalReset);
        if(el.btnCloseReset) el.btnCloseReset.addEventListener('click', closeModalReset);
        if(el.btnCancelReset) el.btnCancelReset.addEventListener('click', closeModalReset);

        // Toggle Password
        document.querySelectorAll('.btn-toggle-pass').forEach(icon => {
            icon.addEventListener('click', (e) => {
                const targetId = e.target.dataset.target;
                const input = document.getElementById(targetId);
                if (input.type === "password") {
                    input.type = "text";
                    e.target.classList.remove('fa-eye');
                    e.target.classList.add('fa-eye-slash');
                } else {
                    input.type = "password";
                    e.target.classList.remove('fa-eye-slash');
                    e.target.classList.add('fa-eye');
                }
            });
        });
    };

    // --- MÁSCARAS ---
    const setupInputMasks = () => {
        const cpfInput = document.getElementById('user-cpf');
        const telInput = document.getElementById('user-telefone');

        if(cpfInput) {
            cpfInput.addEventListener('input', (e) => {
                let v = e.target.value.replace(/\D/g, "");
                if (v.length > 11) v = v.slice(0, 11);
                v = v.replace(/(\d{3})(\d)/, "$1.$2");
                v = v.replace(/(\d{3})(\d)/, "$1.$2");
                v = v.replace(/(\d{3})(\d{1,2})$/, "$1-$2");
                e.target.value = v;
            });
        }

        if(telInput) {
            telInput.addEventListener('input', (e) => {
                let v = e.target.value.replace(/\D/g, "");
                if (v.length > 11) v = v.slice(0, 11);
                v = v.replace(/^(\d{2})(\d)/g, "($1) $2");
                v = v.replace(/(\d)(\d{4})$/, "$1-$2");
                e.target.value = v;
            });
        }
    };

    // --- HELPERS ---
    const limparTexto = (texto) => {
        return texto.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, "").replace(/[^a-z0-9]/g, "");
    };

    const formatarCPF = (cpf) => {
        if (!cpf) return '';
        const v = cpf.replace(/\D/g, '');
        if (v.length !== 11) return cpf;
        return v.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, "$1.$2.$3-$4");
    };

    const formatarTelefone = (tel) => {
        if (!tel) return '';
        const v = tel.replace(/\D/g, '');
        if (v.length === 11) return v.replace(/(\d{2})(\d{5})(\d{4})/, "($1) $2-$3");
        if (v.length === 10) return v.replace(/(\d{2})(\d{4})(\d{4})/, "($1) $2-$3");
        return tel;
    };

    // --- LÓGICA DE FILTRO ---
    const filtrarPorTipo = (tipo, btn) => {
        tipoAtivo = tipo;
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        filtrarTabelaGlobal();
    };

    const filtrarTabelaGlobal = () => {
        const termoLimpo = limparTexto(el.inputBusca.value);
        const linhas = el.tbody.querySelectorAll('tr');

        linhas.forEach(linha => {
            const tipoLinha = linha.dataset.tipo;
            const textoLinha = limparTexto(linha.innerText);
            
            const matchTipo = (tipoAtivo === 'all') || (tipoLinha === tipoAtivo);
            const matchBusca = (termoLimpo === '') || textoLinha.includes(termoLimpo);

            linha.style.display = (matchTipo && matchBusca) ? '' : 'none';
        });
        
        // Mostra/Esconde botão limpar
        el.btnLimparBusca.style.display = el.inputBusca.value.length > 0 ? 'block' : 'none';
    };

    const limparBusca = () => {
        el.inputBusca.value = '';
        filtrarTabelaGlobal();
    };

    // --- CARREGAMENTO DE DADOS ---
    const carregarUsuarios = async () => {
        el.tbody.innerHTML = '<tr><td colspan="6" style="text-align:center"><i class="fas fa-spinner fa-spin"></i> Carregando...</td></tr>';
        
        try {
            const response = await fetch('api/usuarios.php?action=listar');
            const json = await response.json();
            
            if (json.sucesso) {
                usuariosCache = json.dados;
                renderizarTabela(usuariosCache);
            } else {
                el.tbody.innerHTML = `<tr><td colspan="6" style="text-align:center; color:red">${json.mensagem}</td></tr>`;
            }

        } catch (error) {
            console.error('Erro ao carregar usuários:', error);
            el.tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; color:red">Erro de conexão com o servidor.</td></tr>';
        }
    };

    const renderizarTabela = (usuarios) => {
        if (!usuarios || usuarios.length === 0) {
            el.tbody.innerHTML = '<tr><td colspan="6" style="text-align:center">Nenhum usuário encontrado.</td></tr>';
            return;
        }

        el.tbody.innerHTML = usuarios.map(u => {
            let htmlTelefone = '';
            if (u.telefone) {
                const nums = u.telefone.replace(/\D/g, '');
                const linkZap = `https://wa.me/55${nums}`;
                htmlTelefone = `
                    <div style="margin-top:4px;">
                        <a href="${linkZap}" target="_blank" title="WhatsApp" style="text-decoration:none; color:#444; display:flex; align-items:center; gap:6px; width:fit-content; padding:2px 6px; border-radius:4px; transition:background 0.2s;">
                            <i class="fab fa-whatsapp" style="color:#25D366; font-size:16px;"></i> 
                            <span style="font-weight:500; font-size:13px;">${formatarTelefone(u.telefone)}</span>
                            <i class="fas fa-external-link-alt" style="font-size:10px; color:#999; margin-left:2px;"></i>
                        </a>
                    </div>`;
            }

            return `
            <tr data-tipo="${u.tipo}">
                <td>
                    <div class="user-info">
                        <div class="avatar-circle">${u.nome.charAt(0).toUpperCase()}</div>
                        <div>
                            <strong>${u.nome}</strong>
                            <span class="user-email">${u.email || 'Sem email'}</span>
                        </div>
                    </div>
                </td>
                <td style="font-size:13px;">
                    <div style="display:flex; align-items:center; gap:6px; margin-bottom:2px;">
                        <i class="fas fa-id-card" style="color:#ccc; width:14px;"></i> 
                        ${formatarCPF(u.cpf)}
                    </div>
                    ${htmlTelefone}
                </td>
                <td><span class="badge badge-${getBadgeColor(u.tipo)}">${u.tipo}</span></td>
                <td>${parseInt(u.ativo) === 1 ? '<span class="badge badge-success">Ativo</span>' : '<span class="badge badge-danger">Inativo</span>'}</td>
                <td style="font-size:13px; color:#666;">${u.ultimo_acesso_fmt}</td>
                <td>
                    <button class="action-btn btn-edit" data-id="${u.id}" title="Editar"><i class="fas fa-edit"></i></button>
                    <button class="action-btn btn-delete" data-id="${u.id}" title="Excluir"><i class="fas fa-trash-alt"></i></button>
                </td>
            </tr>`;
        }).join('');
        
        filtrarTabelaGlobal();
    };

    const getBadgeColor = (tipo) => {
        if (tipo === 'Admin') return 'warning'; 
        if (tipo === 'Funcionario') return 'info'; 
        return 'secondary'; 
    };

    // --- MODAIS ---
    const openModal = () => {
        el.form.reset();
        document.getElementById('user-id').value = '';
        document.getElementById('modal-title').textContent = 'Novo Usuário';
        
        document.getElementById('campos-senha-novo').style.display = 'block';
        document.getElementById('area-reset-senha').style.display = 'none';
        document.getElementById('user-senha').required = true;
        document.getElementById('user-confirma-senha').required = true;

        el.modal.classList.add('active');
    };

    const closeModal = () => el.modal.classList.remove('active');

    const editar = (id) => {
        const user = usuariosCache.find(u => u.id == id);
        if (!user) return;
        
        document.getElementById('user-id').value = user.id;
        document.getElementById('user-nome').value = user.nome;
        document.getElementById('user-email').value = user.email;
        document.getElementById('user-cpf').value = formatarCPF(user.cpf);
        document.getElementById('user-tipo').value = user.tipo;
        document.getElementById('user-ativo').value = user.ativo;
        document.getElementById('user-nascimento').value = user.data_nascimento;
        document.getElementById('user-telefone').value = formatarTelefone(user.telefone);
        document.getElementById('user-endereco').value = user.endereco;
        document.getElementById('user-referencia').value = user.ponto_referencia;

        document.getElementById('modal-title').textContent = 'Editar Usuário';
        document.getElementById('campos-senha-novo').style.display = 'none';
        document.getElementById('area-reset-senha').style.display = 'block';
        document.getElementById('user-senha').required = false;
        document.getElementById('user-confirma-senha').required = false;

        el.modal.classList.add('active');
    };

    // --- AÇÕES ---
    const salvarUsuario = async (e) => {
        e.preventDefault();
        const btn = el.form.querySelector('.btn-save');
        const originalText = btn.innerText;
        btn.disabled = true;
        btn.innerText = 'Salvando...';

        try {
            const formData = new FormData(el.form);
            formData.append('csrf_token', AppData.csrfToken); // CSRF

            const response = await fetch('api/usuarios.php?action=salvar', { method: 'POST', body: formData });
            const json = await response.json();

            if (json.sucesso) {
                Swal.fire('Sucesso!', json.mensagem, 'success');
                closeModal();
                carregarUsuarios();
            } else {
                Swal.fire('Erro', json.mensagem, 'error');
            }
        } catch (error) {
            Swal.fire('Erro', 'Erro de conexão.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerText = originalText;
        }
    };

    const excluir = async (id) => {
        const result = await Swal.fire({
            title: 'Tem certeza?',
            text: "Esta ação não pode ser desfeita.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sim, excluir!',
            cancelButtonText: 'Cancelar'
        });

        if (result.isConfirmed) {
            try {
                const formData = new FormData();
                formData.append('action', 'excluir');
                formData.append('id', id);
                formData.append('csrf_token', AppData.csrfToken);

                const response = await fetch('api/usuarios.php', { method: 'POST', body: formData });
                const json = await response.json();

                if (json.sucesso) {
                    Swal.fire('Excluído!', json.mensagem, 'success');
                    carregarUsuarios();
                } else {
                    Swal.fire('Erro', json.mensagem, 'error');
                }
            } catch (error) {
                Swal.fire('Erro', 'Erro de conexão.', 'error');
            }
        }
    };

    // --- RESET DE SENHA ---
    const openModalReset = () => {
        const userId = document.getElementById('user-id').value;
        const userName = document.getElementById('user-nome').value;
        document.getElementById('user-id-reset').value = userId;
        document.getElementById('nome-user-reset').textContent = userName;
        el.formReset.reset();
        el.modalReset.classList.add('active');
    };

    const closeModalReset = () => el.modalReset.classList.remove('active');

    const salvarNovaSenha = async (e) => {
        e.preventDefault();
        const s1 = document.getElementById('nova-senha-admin').value;
        const s2 = document.getElementById('confirma-senha-admin').value;

        if (s1 !== s2) { Swal.fire('Erro', 'As senhas não conferem!', 'warning'); return; }

        const btn = el.formReset.querySelector('.btn-save');
        btn.disabled = true;
        btn.innerText = 'Alterando...';

        try {
            const formData = new FormData();
            formData.append('action', 'reset_senha_admin');
            formData.append('user_id_reset', document.getElementById('user-id-reset').value);
            formData.append('nova_senha', s1);
            formData.append('csrf_token', AppData.csrfToken);

            const response = await fetch('api/usuarios.php', { method: 'POST', body: formData });
            const json = await response.json();

            if (json.sucesso) {
                Swal.fire('Sucesso!', json.mensagem, 'success');
                closeModalReset();
            } else {
                Swal.fire('Erro', json.mensagem, 'error');
            }
        } catch (error) {
            Swal.fire('Erro', 'Erro de conexão.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerText = 'Alterar Senha';
        }
    };

    return { init };
})();

document.addEventListener('DOMContentLoaded', GestaoUsuarios.init);