/**
 * SISTEMA DE GESTÃO - SERVIÇOS JS
 * Versão: 20.2 (Com Horários)
 */

const GestaoServicos = (() => {
    "use strict";
    
    const API_URL = 'api/servicos.php';
    let searchTimeout = null;

    const AppData = {
        csrfToken: document.getElementById('app-data')?.dataset.csrfToken || ''
    };

    const el = {
        listaServicos: document.getElementById('lista-servicos'),
        modalServico: document.getElementById('modal-servico'),
        modalRecesso: document.getElementById('modal-recesso'),
        formServico: document.getElementById('form-servico'),
        formRecesso: document.getElementById('form-recesso'),
        alertaRecesso: document.getElementById('alerta-recesso'),
        textoAlertaRecesso: document.getElementById('texto-alerta-recesso'),
        inputBusca: document.getElementById('input-busca'),
        btnLimparBusca: document.getElementById('btn-limpar-busca'),
        btnNovoServico: document.getElementById('btn-novo-servico'),
        btnConfigRecesso: document.getElementById('btn-config-recesso'),
        btnFecharJanela: document.getElementById('btn-fechar-janela'),
        btnCloseModalServico: document.getElementById('btn-close-modal-servico'),
        btnCancelModalServico: document.getElementById('btn-cancel-modal-servico'),
        btnCloseModalRecesso: document.getElementById('btn-close-modal-recesso'),
        btnCancelModalRecesso: document.getElementById('btn-cancel-modal-recesso')
    };

    const init = () => {
        carregarServicos();
        verificarRecesso();
        setupListeners();
        setupEventDelegation();
    };

    const fetchAPI = async (formData) => {
        formData.append('csrf_token', AppData.csrfToken);
        try {
            const res = await fetch(API_URL, { method: 'POST', body: formData });
            return await res.json();
        } catch (e) {
            console.error("Erro API:", e);
            return { sucesso: false, mensagem: "Erro de conexão." };
        }
    };

    const carregarServicos = async (termoBusca = '') => {
        if (!el.listaServicos) return;
        el.listaServicos.innerHTML = '<tr><td colspan="4" style="text-align:center; padding:20px"><i class="fas fa-spinner fa-spin"></i> Carregando...</td></tr>';
        
        if (el.btnLimparBusca) el.btnLimparBusca.style.display = termoBusca.length > 0 ? 'block' : 'none';

        const formData = new FormData();
        formData.append('action', 'listar');
        if (termoBusca) formData.append('busca', termoBusca);

        const json = await fetchAPI(formData);
        
        if (json.sucesso) {
            renderizarTabela(json.dados);
        } else {
            el.listaServicos.innerHTML = `<tr><td colspan="4" style="text-align:center; color:red">${json.mensagem}</td></tr>`;
        }
    };

    const renderizarTabela = (servicos) => {
        if (!servicos || servicos.length === 0) {
            el.listaServicos.innerHTML = '<tr><td colspan="4" style="text-align:center; padding:20px; color:#999">Nenhum serviço encontrado.</td></tr>';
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

            // Formatação do Horário
            const inicio = s.hora_inicio ? s.hora_inicio.substring(0, 5) : '--:--';
            const termino = s.hora_termino ? s.hora_termino.substring(0, 5) : '--:--';
            const horarioHtml = `<span style="font-weight:500; color:#555"><i class="far fa-clock"></i> ${inicio} às ${termino}</span>`;

            const dataPayload = btoa(JSON.stringify(s));

            return `
                <tr>
                    <td><strong>${s.nome}</strong></td>
                    <td>${horarioHtml}</td>
                    <td>${diasHtml}</td>
                    <td>
                        <div style="display:flex; gap:5px;">
                            <button class="action-btn btn-edit" data-action="editar-servico" data-payload="${dataPayload}" title="Editar">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="action-btn btn-delete" data-action="excluir-servico" data-id="${s.id}" data-nome="${s.nome}" title="Excluir">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
    };

    const verificarRecesso = async () => {
        const formData = new FormData();
        formData.append('action', 'obter_recesso');
        const json = await fetchAPI(formData);
        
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
    };

    const formatDate = (dateStr) => {
        if(!dateStr) return '';
        const [y, m, d] = dateStr.split('-');
        return `${d}/${m}/${y}`;
    }

    const openModal = () => {
        el.formServico.reset();
        document.getElementById('serv-id').value = '';
        document.getElementById('modal-title').textContent = 'Novo Serviço';
        el.modalServico.classList.add('active');
    };

    const editarServico = (s) => {
        document.getElementById('serv-id').value = s.id;
        document.getElementById('serv-nome').value = s.nome;
        
        // Preenche Horários
        document.getElementById('serv-inicio').value = s.hora_inicio || '';
        document.getElementById('serv-termino').value = s.hora_termino || '';
        
        const dias = ['segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado', 'domingo', 'feriado'];
        dias.forEach(dia => {
            const chk = document.querySelector(`input[name="dias[]"][value="${dia}"]`);
            if(chk) chk.checked = s[dia] == 1;
        });

        document.getElementById('modal-title').textContent = 'Editar Serviço';
        el.modalServico.classList.add('active');
    };

    const excluirServico = async (id, nome) => {
        const result = await Swal.fire({
            title: 'Excluir Serviço?',
            text: `Deseja excluir o serviço "${nome}"?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sim, excluir!',
            cancelButtonText: 'Cancelar'
        });

        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'excluir');
            formData.append('id', id);
            const json = await fetchAPI(formData);

            if(json.sucesso) { 
                Swal.fire('Excluído!', 'Serviço excluído.', 'success');
                carregarServicos(); 
            } else { 
                Swal.fire('Erro', json.mensagem, 'error'); 
            }
        }
    };

    const openModalRecesso = () => el.modalRecesso.classList.add('active');
    const closeModalRecesso = () => el.modalRecesso.classList.remove('active');
    const closeModal = () => el.modalServico.classList.remove('active');

    const setupEventDelegation = () => {
        el.listaServicos.addEventListener('click', (e) => {
            const btn = e.target.closest('button');
            if (!btn) return;

            const action = btn.dataset.action;
            if (action === 'editar-servico') {
                const servico = JSON.parse(atob(btn.dataset.payload));
                editarServico(servico);
            } else if (action === 'excluir-servico') {
                excluirServico(btn.dataset.id, btn.dataset.nome);
            }
        });
    };

    const setupListeners = () => {
        if (el.inputBusca) {
            el.inputBusca.addEventListener('input', (e) => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => { carregarServicos(e.target.value); }, 300);
            });
        }

        if (el.btnLimparBusca) {
            el.btnLimparBusca.addEventListener('click', () => {
                el.inputBusca.value = ''; el.inputBusca.focus(); carregarServicos('');
            });
        }

        if (el.btnNovoServico) el.btnNovoServico.addEventListener('click', openModal);
        if (el.btnConfigRecesso) el.btnConfigRecesso.addEventListener('click', openModalRecesso);
        if (el.btnFecharJanela) el.btnFecharJanela.addEventListener('click', () => window.close());

        if (el.btnCloseModalServico) el.btnCloseModalServico.addEventListener('click', closeModal);
        if (el.btnCancelModalServico) el.btnCancelModalServico.addEventListener('click', closeModal);
        if (el.btnCloseModalRecesso) el.btnCloseModalRecesso.addEventListener('click', closeModalRecesso);
        if (el.btnCancelModalRecesso) el.btnCancelModalRecesso.addEventListener('click', closeModalRecesso);

        if (el.formServico) {
            el.formServico.addEventListener('submit', async (e) => {
                e.preventDefault();
                const formData = new FormData(e.target);
                const json = await fetchAPI(formData);
                if (json.sucesso) { 
                    closeModal(); 
                    carregarServicos(); 
                    Swal.fire({ icon: 'success', title: 'Salvo!', timer: 1500, showConfirmButton: false });
                } else { 
                    Swal.fire('Erro', json.mensagem, 'error'); 
                }
            });
        }

        if (el.formRecesso) {
            el.formRecesso.addEventListener('submit', async (e) => {
                e.preventDefault();
                const formData = new FormData(e.target);
                if(!document.getElementById('rec-ativo').checked) {
                    formData.set('recesso_ativo', '0');
                } else {
                    formData.set('recesso_ativo', '1');
                }

                const json = await fetchAPI(formData);
                if (json.sucesso) { 
                    Swal.fire('Configuração salva!', '', 'success'); 
                    closeModalRecesso(); 
                    verificarRecesso(); 
                } else { 
                    Swal.fire('Erro', json.mensagem, 'error'); 
                }
            });
        }
    };

    return { init };
})();

document.addEventListener('DOMContentLoaded', GestaoServicos.init);