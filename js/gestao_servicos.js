/**
 * SISTEMA DE GESTÃO - SERVIÇOS JS
 * Versão: 1.1 (Refinado)
 */

const GestaoServicos = (() => {
    "use strict";
    
    const API_URL = 'api/servicos.php';

    const el = {
        listaServicos: document.getElementById('lista-servicos'),
        modalServico: document.getElementById('modal-servico'),
        modalRecesso: document.getElementById('modal-recesso'),
        formServico: document.getElementById('form-servico'),
        formRecesso: document.getElementById('form-recesso'),
        alertaRecesso: document.getElementById('alerta-recesso'),
        textoAlertaRecesso: document.getElementById('texto-alerta-recesso'),
        sidebar: document.getElementById('sidebar'),
        sidebarOverlay: document.getElementById('sidebar-overlay'),
        inputBusca: document.getElementById('input-busca'),
        btnLimparBusca: document.getElementById('btn-limpar-busca')
    };

    const init = () => {
        carregarServicos();
        verificarRecesso();
        setupListeners();
    };

    // --- SERVIÇOS ---
    const carregarServicos = async (termoBusca = '') => {
        if (!el.listaServicos) return;
        el.listaServicos.innerHTML = '<tr><td colspan="3" style="text-align:center; padding:20px"><i class="fas fa-spinner fa-spin"></i> Carregando...</td></tr>';
        
        // Controle do botão limpar
        if (el.btnLimparBusca) {
            el.btnLimparBusca.style.display = termoBusca.length > 0 ? 'block' : 'none';
        }

        try {
            const formData = new FormData();
            formData.append('action', 'listar');
            if (termoBusca) formData.append('busca', termoBusca);

            const res = await fetch(API_URL, { method: 'POST', body: formData });
            const json = await res.json();
            
            if (json.sucesso) {
                renderizarTabela(json.dados);
            }
        } catch (e) { console.error(e); }
    };

    const renderizarTabela = (servicos) => {
        if (!servicos || servicos.length === 0) {
            el.listaServicos.innerHTML = '<tr><td colspan="3" style="text-align:center; padding:20px; color:#999">Nenhum serviço encontrado.</td></tr>';
            return;
        }

        el.listaServicos.innerHTML = servicos.map(s => {
            const diasMap = [
                { key: 'segunda', label: 'Seg' }, { key: 'terça', label: 'Ter' },
                { key: 'quarta', label: 'Qua' }, { key: 'quinta', label: 'Qui' },
                { key: 'sexta', label: 'Sex' }, { key: 'sábado', label: 'Sáb' },
                { key: 'domingo', label: 'Dom' }, { key: 'feriado', label: 'Fer' }
            ];

            const diasHtml = diasMap.map(d => {
                const ativo = s[d.key] == 1;
                const style = ativo 
                    ? 'background:#e8f5e9; color:#2e7d32; border:1px solid #c8e6c9;' 
                    : 'background:#f5f5f5; color:#bdbdbd; text-decoration:line-through; opacity:0.6;';
                return `<span style="display:inline-block; padding:2px 6px; border-radius:4px; font-size:11px; margin-right:2px; ${style}">${d.label}</span>`;
            }).join('');

            const dataStr = JSON.stringify(s).replace(/"/g, '&quot;');

            return `
                <tr>
                    <td><strong>${s.nome}</strong></td>
                    <td>${diasHtml}</td>
                    <td>
                        <div style="display:flex; gap:5px;">
                            <button class="action-btn btn-edit" title="Editar" onclick="GestaoServicos.editarServico(${dataStr})">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="action-btn btn-delete" title="Excluir" onclick="GestaoServicos.excluirServico(${s.id}, '${s.nome}')">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
    };

    // --- RECESSO ---
    const verificarRecesso = async () => {
        try {
            const formData = new FormData();
            formData.append('action', 'obter_recesso');
            const res = await fetch(API_URL, { method: 'POST', body: formData });
            const json = await res.json();
            
            if (json.sucesso && json.dados) {
                const d = json.dados;
                if (d.recesso_ativo == '1') {
                    el.alertaRecesso.style.display = 'flex';
                    el.textoAlertaRecesso.innerHTML = `${d.recesso_mensagem} <br><small>(De ${formatDate(d.recesso_inicio)} até ${formatDate(d.recesso_fim)})</small>`;
                } else {
                    el.alertaRecesso.style.display = 'none';
                }

                document.getElementById('rec-ativo').checked = d.recesso_ativo == '1';
                document.getElementById('rec-inicio').value = d.recesso_inicio;
                document.getElementById('rec-fim').value = d.recesso_fim;
                document.getElementById('rec-msg').value = d.recesso_mensagem;
            }
        } catch (e) { console.error(e); }
    };

    const formatDate = (dateStr) => {
        if(!dateStr) return '';
        const [y, m, d] = dateStr.split('-');
        return `${d}/${m}/${y}`;
    }

    // --- AÇÕES ---
    const openModal = () => {
        el.formServico.reset();
        document.getElementById('serv-id').value = '';
        document.getElementById('modal-title').textContent = 'Novo Serviço';
        el.modalServico.classList.add('active');
    };

    const editarServico = (s) => {
        document.getElementById('serv-id').value = s.id;
        document.getElementById('serv-nome').value = s.nome;
        
        const dias = ['segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado', 'domingo', 'feriado'];
        dias.forEach(dia => {
            const chk = document.querySelector(`input[name="dias[]"][value="${dia}"]`);
            if(chk) chk.checked = s[dia] == 1;
        });

        document.getElementById('modal-title').textContent = 'Editar Serviço';
        el.modalServico.classList.add('active');
    };

    const excluirServico = async (id, nome) => {
        if(!confirm(`Excluir o serviço "${nome}"?`)) return;
        try {
            const formData = new FormData();
            formData.append('action', 'excluir');
            formData.append('id', id);
            const res = await fetch(API_URL, { method: 'POST', body: formData });
            const json = await res.json();
            if(json.sucesso) { alert('Excluído!'); carregarServicos(); }
            else { alert(json.mensagem); }
        } catch(e) { alert('Erro ao excluir'); }
    };

    const openModalRecesso = () => el.modalRecesso.classList.add('active');
    const closeModalRecesso = () => el.modalRecesso.classList.remove('active');
    const closeModal = () => el.modalServico.classList.remove('active');

    // --- LISTENERS ---
    const setupListeners = () => {
        let timeout = null;
        if (el.inputBusca) {
            el.inputBusca.addEventListener('input', (e) => {
                clearTimeout(timeout);
                timeout = setTimeout(() => { carregarServicos(e.target.value); }, 300);
            });
        }

        if (el.btnLimparBusca) {
            el.btnLimparBusca.addEventListener('click', () => {
                el.inputBusca.value = '';
                el.inputBusca.focus();
                carregarServicos('');
            });
        }

        if (el.formServico) {
            el.formServico.addEventListener('submit', async (e) => {
                e.preventDefault();
                try {
                    const formData = new FormData(e.target);
                    const res = await fetch(API_URL, { method: 'POST', body: formData });
                    const json = await res.json();
                    if (json.sucesso) { closeModal(); carregarServicos(); } 
                    else { alert('Erro: ' + json.mensagem); }
                } catch (err) { alert('Erro de conexão'); }
            });
        }

        if (el.formRecesso) {
            el.formRecesso.addEventListener('submit', async (e) => {
                e.preventDefault();
                try {
                    const formData = new FormData(e.target);
                    if(!document.getElementById('rec-ativo').checked) {
                        formData.set('recesso_ativo', '0');
                    } else {
                        formData.set('recesso_ativo', '1');
                    }

                    const res = await fetch(API_URL, { method: 'POST', body: formData });
                    const json = await res.json();
                    if (json.sucesso) { 
                        alert('Configuração salva!'); 
                        closeModalRecesso(); 
                        verificarRecesso(); 
                    } 
                    else { alert('Erro: ' + json.mensagem); }
                } catch (err) { alert('Erro de conexão'); }
            });
        }

        // Sidebar
        const toggleSidebar = (show) => {
            if (el.sidebar && el.sidebarOverlay) {
                if (show) { el.sidebar.classList.add('active'); el.sidebarOverlay.classList.add('active'); } 
                else { el.sidebar.classList.remove('active'); el.sidebarOverlay.classList.remove('active'); }
            }
        };
        const btnMenu = document.getElementById('menu-toggle');
        if (btnMenu) btnMenu.addEventListener('click', () => toggleSidebar(true));
        const btnCloseSidebar = document.getElementById('sidebar-close');
        if (btnCloseSidebar) btnCloseSidebar.addEventListener('click', () => toggleSidebar(false));
        if (el.sidebarOverlay) el.sidebarOverlay.addEventListener('click', () => toggleSidebar(false));
    };

    return { init, openModal, closeModal, editarServico, excluirServico, openModalRecesso, closeModalRecesso };
})();

document.addEventListener('DOMContentLoaded', GestaoServicos.init);