/**
 * SISTEMA DE GESTÃO - GESTÃO DE PRODUTOS JS
 * Versão: 20.3 (Edição Categoria + Fix Filtro Visual)
 */

const GestaoProdutos = (() => {
    "use strict";
    
    const API_URL = 'api/produtos.php';
    let categoriaAtiva = 'all';

    const AppData = {
        csrfToken: document.getElementById('app-data')?.dataset.csrfToken || ''
    };

    const el = {
        listaProdutos: document.getElementById('lista-produtos'),
        modalProduto: document.getElementById('modal-produto'),
        modalGrupo: document.getElementById('modal-grupo'),
        formProduto: document.getElementById('form-produto'),
        formGrupo: document.getElementById('form-grupo'),
        selectCategoria: document.getElementById('prod-categoria'),
        containerServicos: document.getElementById('container-servicos'),
        containerVariacoes: document.getElementById('container-variacoes'),
        listaGruposModal: document.getElementById('lista-grupos-modal'),
        inputBusca: document.getElementById('input-busca'),
        btnLimparBusca: document.getElementById('btn-limpar-busca'),
        modalLoading: document.getElementById('modal-loading'),
        // Elementos Grupo
        inputIdGrupo: document.getElementById('input-id-grupo'),
        inputNomeGrupo: document.getElementById('input-nome-grupo'),
        btnSalvarGrupo: document.getElementById('btn-salvar-grupo'),
        btnCancelarEdicaoGrupo: document.getElementById('btn-cancelar-edicao-grupo'),
        // Botões
        btnNovoProduto: document.getElementById('btn-novo-produto'),
        btnGerenciarCategorias: document.getElementById('btn-gerenciar-categorias'),
        btnAddVariacao: document.getElementById('btn-add-variacao'),
        btnFecharJanela: document.getElementById('btn-fechar-janela'),
        // Modais Close
        btnCloseModalProduto: document.getElementById('btn-close-modal-produto'),
        btnCancelModalProduto: document.getElementById('btn-cancel-modal-produto'),
        btnCloseModalGrupo: document.getElementById('btn-close-modal-grupo')
    };

    const init = () => {
        carregarProdutos();
        carregarServicosParaCheckbox();
        setupListeners();
        setupEventDelegation();
    };

    // --- Helpers ---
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

    const toggleModalLoading = (show) => {
        if(el.modalLoading) el.modalLoading.style.display = show ? 'flex' : 'none';
    };

    // --- CORREÇÃO: Reset Visual dos Filtros ---
    const resetFiltros = () => {
        categoriaAtiva = 'all';
        el.inputBusca.value = '';
        
        // Reseta visual dos botões
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
        const btnTodos = document.querySelector('.filter-btn[data-filter="all"]');
        if(btnTodos) btnTodos.classList.add('active');
        
        // Recarrega lista completa
        carregarProdutos('');
    };

    // --- CARREGAMENTO ---
    const carregarProdutos = async (termoBusca = '') => {
        if (!el.listaProdutos) return;
        el.listaProdutos.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:20px"><i class="fas fa-spinner fa-spin"></i> Carregando...</td></tr>';
        if (el.btnLimparBusca) el.btnLimparBusca.style.display = termoBusca.length > 0 ? 'block' : 'none';

        const formData = new FormData();
        formData.append('action', 'listar');
        if (termoBusca) formData.append('busca', termoBusca);

        const json = await fetchAPI(formData);
        if (json.sucesso) renderizarTabela(json.dados);
        else el.listaProdutos.innerHTML = `<tr><td colspan="7" style="text-align:center; color:red">${json.mensagem}</td></tr>`;
    };

    const carregarGrupos = async () => {
        const formData = new FormData();
        formData.append('action', 'listar_grupos');
        const json = await fetchAPI(formData);
        
        if (json.sucesso) {
            // Atualiza Select
            if (el.selectCategoria) {
                const valorAtual = el.selectCategoria.value;
                el.selectCategoria.innerHTML = '<option value="">Selecione...</option>' + 
                    json.dados.map(g => `<option value="${g.nome.trim()}">${g.nome.trim()}</option>`).join('');
                if(valorAtual) el.selectCategoria.value = valorAtual;
            }

            // Atualiza Lista no Modal (COM BOTÃO EDITAR)
            if (el.listaGruposModal) {
                if (json.dados.length === 0) {
                    el.listaGruposModal.innerHTML = '<div style="padding:10px; text-align:center; color:#999">Nenhuma categoria cadastrada.</div>';
                } else {
                    el.listaGruposModal.innerHTML = json.dados.map(g => `
                        <div style="display:flex; justify-content:space-between; align-items:center; padding:10px; border-bottom:1px solid #f0f0f0; background:#fff;">
                            <span style="font-weight:500; color:#444;">${g.nome}</span>
                            <div style="display:flex; gap:5px;">
                                <button type="button" class="action-btn btn-edit" data-action="editar-grupo" data-id="${g.id}" data-nome="${g.nome}" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button type="button" class="action-btn btn-delete" data-action="excluir-grupo" data-id="${g.id}" data-nome="${g.nome}" title="Excluir">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </div>
                        </div>
                    `).join('');
                }
            }
        }
    };

    const carregarServicosParaCheckbox = async () => {
        if (!el.containerServicos) return;
        const formData = new FormData();
        formData.append('action', 'listar_servicos_disponiveis');
        const json = await fetchAPI(formData);
        
        if (json.sucesso && json.dados.length > 0) {
            el.containerServicos.innerHTML = json.dados.map(s => `
                <label style="display:flex; align-items:center; gap:5px; font-size:13px; cursor:pointer; background:white; padding:5px 10px; border:1px solid #ddd; border-radius:15px;">
                    <input type="checkbox" name="servicos[]" value="${s.id}" class="chk-servico"> ${s.nome}
                </label>
            `).join('');
        } else { el.containerServicos.innerHTML = '<small>Nenhum serviço.</small>'; }
    };

    // --- RENDERIZAÇÃO ---
    const renderizarTabela = (produtos) => {
        if (!produtos || produtos.length === 0) {
            el.listaProdutos.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:30px; color:#999">Nenhum produto encontrado.</td></tr>';
            return;
        }

        el.listaProdutos.innerHTML = produtos.map(p => {
            const preco = parseFloat(p.preco_venda).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
            const statusClass = p.ativo == 1 ? 'badge-success' : 'badge-danger';
            const statusText = p.ativo == 1 ? 'Ativo' : 'Inativo';
            
            let servicosHtml = '<span style="color:#999; font-size:11px;">Nenhum</span>';
            if (p.servicos_nomes) {
                servicosHtml = p.servicos_nomes.split(', ').map(s => 
                    `<span style="background:#e3f2fd; color:#1565c0; padding:2px 6px; border-radius:4px; font-size:10px; margin-right:2px;">${s}</span>`
                ).join('');
            }

            const qtdVar = parseInt(p.qtd_variacoes) || 0;
            const varHtml = qtdVar > 0 ? `<span class="badge" style="background:#fff3e0; color:#ef6c00">${qtdVar} var.</span>` : '<span style="color:#ccc">-</span>';
            const dataPayload = btoa(JSON.stringify(p));

            return `
                <tr data-categoria="${p.categoria}" data-payload="${dataPayload}">
                    <td><strong>${p.nome}</strong></td>
                    <td>${p.categoria}</td>
                    <td>${preco}</td>
                    <td>${varHtml}</td>
                    <td>${servicosHtml}</td>
                    <td><span class="badge ${statusClass}">${statusText}</span></td>
                    <td>
                        <div style="display:flex; gap:5px;">
                            <button class="action-btn btn-edit" data-action="editar-produto" title="Editar">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="action-btn btn-delete" data-action="excluir-produto" data-id="${p.id}" data-nome="${p.nome}" title="Excluir">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
    };

    // --- AÇÕES DE PRODUTO ---
    const openModal = () => {
        if(el.formProduto) el.formProduto.reset();
        document.getElementById('prod-id').value = '';
        document.getElementById('modal-title').textContent = 'Novo Produto';
        document.querySelectorAll('.chk-servico').forEach(chk => chk.checked = false);
        el.containerVariacoes.innerHTML = ''; 
        addVariacaoRow('Unidade', '1.000', 1);
        carregarGrupos();
        el.modalProduto.classList.add('active');
    };

    const editarProduto = async (produto) => {
        document.getElementById('modal-title').textContent = 'Editar Produto';
        el.modalProduto.classList.add('active');
        toggleModalLoading(true);

        document.getElementById('prod-id').value = produto.id;
        document.getElementById('prod-nome').value = produto.nome;
        document.getElementById('prod-preco').value = produto.preco_venda;
        document.getElementById('prod-unidade').value = produto.unidade_medida;
        document.getElementById('prod-ativo').value = produto.ativo;
        
        el.containerVariacoes.innerHTML = '';
        document.querySelectorAll('.chk-servico').forEach(chk => chk.checked = false);

        try {
            const formDataDetalhes = new FormData();
            formDataDetalhes.append('action', 'obter_detalhes');
            formDataDetalhes.append('id', produto.id);

            const [gruposRes, detalhesRes] = await Promise.all([
                (async () => { 
                    await carregarGrupos(); 
                    if (produto.categoria) document.getElementById('prod-categoria').value = produto.categoria.trim();
                })(),
                fetchAPI(formDataDetalhes)
            ]);

            if (detalhesRes.sucesso) {
                detalhesRes.dados.servicos.forEach(id => {
                    const chk = document.querySelector(`.chk-servico[value="${id}"]`);
                    if (chk) chk.checked = true;
                });
                
                if (detalhesRes.dados.variacoes.length > 0) {
                    detalhesRes.dados.variacoes.forEach(v => addVariacaoRow(v.nome_variacao, v.fator_multiplicador, v.ordem));
                } else {
                    addVariacaoRow('Unidade', '1.000', 1);
                }
            }
        } catch (e) {
            console.error(e);
            Swal.fire('Erro', 'Falha ao carregar detalhes.', 'error');
        } finally {
            toggleModalLoading(false);
        }
    };

    const excluirProduto = async (id, nome) => {
        const result = await Swal.fire({
            title: 'Tem certeza?',
            text: `Excluir "${nome}"?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Sim, excluir!'
        });

        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'excluir');
            formData.append('id', id);
            const json = await fetchAPI(formData);
            
            if (json.sucesso) { 
                Swal.fire('Excluído!', '', 'success');
                carregarProdutos(el.inputBusca ? el.inputBusca.value : ''); 
            } else { 
                Swal.fire('Erro', json.mensagem, 'error'); 
            }
        }
    };

    // --- AÇÕES DE CATEGORIA (GRUPO) ---
    const openModalGrupo = () => {
        resetFormGrupo();
        carregarGrupos(); 
        el.modalGrupo.classList.add('active');
    };

    const resetFormGrupo = () => {
        el.inputIdGrupo.value = '';
        el.inputNomeGrupo.value = '';
        el.btnSalvarGrupo.innerHTML = '<i class="fas fa-plus"></i> Salvar';
        el.btnCancelarEdicaoGrupo.style.display = 'none';
    };

    const editarGrupo = (id, nome) => {
        el.inputIdGrupo.value = id;
        el.inputNomeGrupo.value = nome;
        el.inputNomeGrupo.focus();
        el.btnSalvarGrupo.innerHTML = '<i class="fas fa-sync"></i> Atualizar';
        el.btnCancelarEdicaoGrupo.style.display = 'block';
    };

    const excluirGrupo = async (id, nome) => {
        const result = await Swal.fire({
            title: 'Excluir Categoria?',
            text: `Deseja excluir "${nome}"?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Sim, excluir!'
        });

        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'excluir_grupo');
            formData.append('id', id);
            formData.append('nome', nome); // Envia nome para validar produtos
            const json = await fetchAPI(formData);

            if (json.sucesso) {
                Swal.fire('Sucesso!', 'Categoria excluída.', 'success');
                resetFormGrupo();
                carregarGrupos(); 
            } else {
                Swal.fire('Atenção', json.mensagem, 'warning'); // Mensagem de bloqueio
            }
        }
    };

    // --- UTILS ---
    const addVariacaoRow = (nome = '', fator = '1.000', ordem = '') => {
        if(ordem === '') ordem = el.containerVariacoes.children.length + 1;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><input type="number" class="form-control input-var-ordem" value="${ordem}" style="padding:5px; text-align:center;"></td>
            <td><input type="text" class="form-control input-var-nome" value="${nome}" placeholder="Ex: 500g" style="padding:5px;"></td>
            <td><input type="number" step="0.001" class="form-control input-var-fator" value="${fator}" placeholder="1.0" style="padding:5px;"></td>
            <td><button type="button" class="action-btn btn-delete"><i class="fas fa-trash"></i></button></td>
        `;
        el.containerVariacoes.appendChild(tr);
    };

    const coletarVariacoes = () => {
        const rows = el.containerVariacoes.querySelectorAll('tr');
        const dados = [];
        rows.forEach(row => {
            const nome = row.querySelector('.input-var-nome').value.trim();
            const fator = row.querySelector('.input-var-fator').value;
            const ordem = row.querySelector('.input-var-ordem').value;
            if (nome) dados.push({ nome, fator, ordem });
        });
        return JSON.stringify(dados);
    };

    const filtrarPorCategoria = (categoria, btn) => {
        categoriaAtiva = categoria;
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        btn.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
        aplicarFiltrosCombinados();
    };

    const filtrarTabelaGlobal = () => aplicarFiltrosCombinados();
    const limparBusca = () => {
        el.inputBusca.value = '';
        aplicarFiltrosCombinados();
    };

    const aplicarFiltrosCombinados = () => {
        const termo = el.inputBusca.value.toLowerCase();
        const linhas = el.listaProdutos.querySelectorAll('tr');

        linhas.forEach(linha => {
            let catLinha = linha.dataset.categoria;
            if (!catLinha && linha.cells.length > 1) catLinha = linha.cells[1].innerText.trim();
            const textoLinha = linha.innerText.toLowerCase();
            const matchCategoria = (categoriaAtiva === 'all') || (catLinha === categoriaAtiva);
            const matchBusca = (termo === '') || textoLinha.includes(termo);
            linha.style.display = (matchCategoria && matchBusca) ? '' : 'none';
        });
    };

    // --- EVENT DELEGATION ---
    const setupEventDelegation = () => {
        el.listaProdutos.addEventListener('click', (e) => {
            const btn = e.target.closest('button');
            if (!btn) return;
            const action = btn.dataset.action;
            if (action === 'editar-produto') {
                const tr = btn.closest('tr');
                const produto = JSON.parse(atob(tr.dataset.payload));
                editarProduto(produto);
            } else if (action === 'excluir-produto') {
                excluirProduto(btn.dataset.id, btn.dataset.nome);
            }
        });

        document.getElementById('lista-categorias-filtro')?.addEventListener('click', (e) => {
            const btn = e.target.closest('.filter-btn');
            if (btn) filtrarPorCategoria(btn.dataset.filter, btn);
        });

        el.listaGruposModal?.addEventListener('click', (e) => {
            const btn = e.target.closest('button');
            if (!btn) return;
            
            if (btn.dataset.action === 'excluir-grupo') {
                excluirGrupo(btn.dataset.id, btn.dataset.nome);
            } else if (btn.dataset.action === 'editar-grupo') {
                editarGrupo(btn.dataset.id, btn.dataset.nome);
            }
        });
        
        el.containerVariacoes?.addEventListener('click', (e) => {
            if (e.target.closest('.btn-delete')) e.target.closest('tr').remove();
        });
    };

    // --- LISTENERS ---
    const setupListeners = () => {
        let timeout = null;
        if (el.inputBusca) {
            el.inputBusca.addEventListener('input', (e) => {
                clearTimeout(timeout);
                timeout = setTimeout(() => filtrarTabelaGlobal(), 300);
            });
        }
        if (el.btnLimparBusca) el.btnLimparBusca.addEventListener('click', limparBusca);
        
        if (el.btnNovoProduto) el.btnNovoProduto.addEventListener('click', openModal);
        if (el.btnGerenciarCategorias) el.btnGerenciarCategorias.addEventListener('click', openModalGrupo);
        if (el.btnAddVariacao) el.btnAddVariacao.addEventListener('click', () => addVariacaoRow());
        if (el.btnFecharJanela) el.btnFecharJanela.addEventListener('click', () => window.close());

        const closeModal = () => el.modalProduto.classList.remove('active');
        const closeModalGrupo = () => el.modalGrupo.classList.remove('active');

        if (el.btnCloseModalProduto) el.btnCloseModalProduto.addEventListener('click', closeModal);
        if (el.btnCancelModalProduto) el.btnCancelModalProduto.addEventListener('click', closeModal);
        if (el.btnCloseModalGrupo) el.btnCloseModalGrupo.addEventListener('click', closeModalGrupo);

        if (el.btnCancelarEdicaoGrupo) {
            el.btnCancelarEdicaoGrupo.addEventListener('click', resetFormGrupo);
        }

        if (el.formProduto) {
            el.formProduto.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = e.target.querySelector('button[type="submit"]');
                const originalText = btn.textContent;
                btn.textContent = 'Salvando...'; btn.disabled = true;
                
                try {
                    const formData = new FormData(e.target);
                    formData.append('variacoes_json', coletarVariacoes());
                    const json = await fetchAPI(formData);
                    
                    if (json.sucesso) { 
                        closeModal(); 
                        resetFiltros(); // CORREÇÃO: Reseta visual e dados
                        Swal.fire({ icon: 'success', title: 'Sucesso!', text: 'Produto salvo.', timer: 1500, showConfirmButton: false });
                    } else { 
                        Swal.fire('Erro', json.mensagem, 'error'); 
                    }
                } finally { 
                    btn.textContent = originalText; btn.disabled = false; 
                }
            });
        }
        if (el.formGrupo) {
            el.formGrupo.addEventListener('submit', async (e) => {
                e.preventDefault();
                const formData = new FormData(e.target);
                const json = await fetchAPI(formData);
                if (json.sucesso) { 
                    Swal.fire('Sucesso!', json.mensagem, 'success');
                    resetFormGrupo();
                    carregarGrupos(); 
                } else { 
                    Swal.fire('Erro', json.mensagem, 'error'); 
                }
            });
        }
    };

    return { init };
})();

document.addEventListener('DOMContentLoaded', GestaoProdutos.init);