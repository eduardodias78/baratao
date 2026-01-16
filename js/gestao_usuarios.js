/**
 * SISTEMA DE GESTÃO - USUÁRIOS JS
 * Versão: 2.3 (Completo: API Real + Máscaras + WhatsApp Link)
 */

const GestaoUsuarios = (() => {
    "use strict";

    // --- Elementos do DOM ---
    const modal = document.getElementById('modal-usuario');
    const modalReset = document.getElementById('modal-reset');
    const form = document.getElementById('form-usuario');
    const formReset = document.getElementById('form-reset-senha');
    const tbody = document.getElementById('lista-usuarios');
    
    // Cache para evitar requisições desnecessárias na edição
    let usuariosCache = [];

    // --- Inicialização ---
    const init = () => {
        carregarUsuarios();
        setupListeners();
        setupInputMasks();
    };

    const setupListeners = () => {
        form.addEventListener('submit', salvarUsuario);
        formReset.addEventListener('submit', salvarNovaSenha);
    };

    // --- MÁSCARAS DE INPUT (Formatação ao digitar) ---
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

    // --- FUNÇÕES AUXILIARES DE FORMATAÇÃO (Visualização) ---
    const formatarCPF = (cpf) => {
        if (!cpf) return '';
        const v = cpf.replace(/\D/g, '');
        if (v.length !== 11) return cpf;
        return v.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, "$1.$2.$3-$4");
    };

    const formatarTelefone = (tel) => {
        if (!tel) return '';
        const v = tel.replace(/\D/g, '');
        if (v.length === 11) { // Celular
            return v.replace(/(\d{2})(\d{5})(\d{4})/, "($1) $2-$3");
        } else if (v.length === 10) { // Fixo
            return v.replace(/(\d{2})(\d{4})(\d{4})/, "($1) $2-$3");
        }
        return tel;
    };

    // --- CARREGAMENTO DE DADOS ---
    const carregarUsuarios = async () => {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center"><i class="fas fa-spinner fa-spin"></i> Carregando...</td></tr>';
        
        try {
            const response = await fetch('api/usuarios.php?action=listar');
            const json = await response.json();
            
            if (json.sucesso) {
                usuariosCache = json.dados;
                renderizarTabela(usuariosCache);
            } else {
                tbody.innerHTML = `<tr><td colspan="6" style="text-align:center; color:red">${json.mensagem}</td></tr>`;
            }

        } catch (error) {
            console.error('Erro ao carregar usuários:', error);
            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; color:red">Erro de conexão com o servidor.</td></tr>';
        }
    };

    const renderizarTabela = (usuarios) => {
        if (!usuarios || usuarios.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center">Nenhum usuário encontrado.</td></tr>';
            return;
        }

        tbody.innerHTML = usuarios.map(u => {
            // Lógica do Link WhatsApp
            let htmlTelefone = '';
            if (u.telefone) {
                const nums = u.telefone.replace(/\D/g, '');
                // Adiciona código do país 55 (Brasil)
                const linkZap = `https://wa.me/55${nums}`;
                
                htmlTelefone = `
                    <div style="margin-top:4px;">
                        <a href="${linkZap}" target="_blank" title="Conversar no WhatsApp" style="text-decoration:none; color:#444; display:flex; align-items:center; gap:6px; width:fit-content; padding:2px 6px; border-radius:4px; transition:background 0.2s;">
                            <i class="fab fa-whatsapp" style="color:#25D366; font-size:16px;"></i> 
                            <span style="font-weight:500; font-size:13px;">${formatarTelefone(u.telefone)}</span>
                            <i class="fas fa-external-link-alt" style="font-size:10px; color:#999; margin-left:2px;"></i>
                        </a>
                    </div>
                `;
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
                <td>
                    <span class="badge badge-${getBadgeColor(u.tipo)}">${u.tipo}</span>
                </td>
                <td>
                    ${parseInt(u.ativo) === 1 
                        ? '<span class="badge badge-success">Ativo</span>' 
                        : '<span class="badge badge-danger">Inativo</span>'}
                </td>
                <td style="font-size:13px; color:#666;">${u.ultimo_acesso_fmt}</td>
                <td>
                    <button class="action-btn btn-edit" onclick="GestaoUsuarios.editar(${u.id})" title="Editar">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="action-btn btn-delete" onclick="GestaoUsuarios.excluir(${u.id})" title="Excluir">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </td>
            </tr>
            `;
        }).join('');
        
        // Reaplica filtro se a função existir no escopo global
        if(typeof filtrarTabelaGlobal === 'function') filtrarTabelaGlobal();
    };

    const getBadgeColor = (tipo) => {
        if (tipo === 'Admin') return 'warning'; 
        if (tipo === 'Funcionario') return 'info'; 
        return 'secondary'; 
    };

    // --- MODAIS ---
    const openModal = () => {
        form.reset();
        document.getElementById('user-id').value = '';
        document.getElementById('modal-title').textContent = 'Novo Usuário';
        
        // Configuração para NOVO usuário
        document.getElementById('campos-senha-novo').style.display = 'block';
        document.getElementById('area-reset-senha').style.display = 'none';
        document.getElementById('user-senha').required = true;
        document.getElementById('user-confirma-senha').required = true;

        modal.classList.add('active');
    };

    const closeModal = () => {
        modal.classList.remove('active');
    };

    const editar = (id) => {
        const user = usuariosCache.find(u => u.id == id);
        
        if (!user) {
            alert('Erro: Usuário não encontrado localmente.');
            return;
        }
        
        // Preenche todos os campos
        document.getElementById('user-id').value = user.id;
        document.getElementById('user-nome').value = user.nome;
        document.getElementById('user-email').value = user.email;
        document.getElementById('user-cpf').value = formatarCPF(user.cpf); // Formata visualmente
        document.getElementById('user-tipo').value = user.tipo;
        document.getElementById('user-ativo').value = user.ativo;
        document.getElementById('user-nascimento').value = user.data_nascimento;
        document.getElementById('user-telefone').value = formatarTelefone(user.telefone); // Formata visualmente
        document.getElementById('user-endereco').value = user.endereco;
        document.getElementById('user-referencia').value = user.ponto_referencia;

        document.getElementById('modal-title').textContent = 'Editar Usuário';

        // Configuração para EDIÇÃO
        document.getElementById('campos-senha-novo').style.display = 'none';
        document.getElementById('area-reset-senha').style.display = 'block';
        document.getElementById('user-senha').required = false;
        document.getElementById('user-confirma-senha').required = false;

        modal.classList.add('active');
    };

    // --- AÇÕES DE SALVAR/EXCLUIR ---
    const salvarUsuario = async (e) => {
        e.preventDefault();
        
        const btn = form.querySelector('.btn-save');
        const originalText = btn.innerText;
        btn.disabled = true;
        btn.innerText = 'Salvando...';

        try {
            const formData = new FormData(form);
            
            const response = await fetch('api/usuarios.php?action=salvar', {
                method: 'POST',
                body: formData
            });
            
            const json = await response.json();

            if (json.sucesso) {
                alert(json.mensagem);
                closeModal();
                carregarUsuarios();
            } else {
                alert('Erro: ' + json.mensagem);
            }

        } catch (error) {
            console.error('Erro ao salvar:', error);
            alert('Erro ao conectar com o servidor.');
        } finally {
            btn.disabled = false;
            btn.innerText = originalText;
        }
    };

    const excluir = async (id) => {
        if(!confirm('Tem certeza que deseja excluir este usuário? Esta ação não pode ser desfeita.')) return;

        try {
            const formData = new FormData();
            formData.append('action', 'excluir');
            formData.append('id', id);

            const response = await fetch('api/usuarios.php', {
                method: 'POST',
                body: formData
            });

            const json = await response.json();

            if (json.sucesso) {
                alert(json.mensagem);
                carregarUsuarios();
            } else {
                alert('Erro: ' + json.mensagem);
            }

        } catch (error) {
            console.error('Erro ao excluir:', error);
            alert('Erro ao conectar com o servidor.');
        }
    };

    // --- RESET DE SENHA (ADMIN) ---
    const openModalReset = () => {
        const userId = document.getElementById('user-id').value;
        const userName = document.getElementById('user-nome').value;
        
        document.getElementById('user-id-reset').value = userId;
        document.getElementById('nome-user-reset').textContent = userName;
        formReset.reset();
        
        modalReset.classList.add('active');
    };

    const closeModalReset = () => {
        modalReset.classList.remove('active');
    };

    const salvarNovaSenha = async (e) => {
        e.preventDefault();
        const s1 = document.getElementById('nova-senha-admin').value;
        const s2 = document.getElementById('confirma-senha-admin').value;

        if (s1 !== s2) {
            alert('As senhas não conferem!');
            return;
        }

        const btn = formReset.querySelector('.btn-save');
        btn.disabled = true;
        btn.innerText = 'Alterando...';

        try {
            const formData = new FormData();
            formData.append('action', 'reset_senha_admin');
            formData.append('user_id_reset', document.getElementById('user-id-reset').value);
            formData.append('nova_senha', s1);

            const response = await fetch('api/usuarios.php', {
                method: 'POST',
                body: formData
            });

            const json = await response.json();

            if (json.sucesso) {
                alert(json.mensagem);
                closeModalReset();
            } else {
                alert('Erro: ' + json.mensagem);
            }

        } catch (error) {
            console.error('Erro ao resetar senha:', error);
            alert('Erro ao conectar com o servidor.');
        } finally {
            btn.disabled = false;
            btn.innerText = 'Alterar Senha';
        }
    };

    return {
        init,
        openModal,
        closeModal,
        editar,
        excluir,
        openModalReset,
        closeModalReset
    };
})();

document.addEventListener('DOMContentLoaded', GestaoUsuarios.init);