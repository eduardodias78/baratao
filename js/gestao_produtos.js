/**
 * SISTEMA DE GESTÃO - GESTÃO DE PRODUTOS JS
 * Versão: 3.5 (Nomenclatura: Categorias)
 */

const GestaoProdutos = (() => {
    "use strict";
    
    const API_URL = 'api/produtos.php';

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
        sidebar: document.getElementById('sidebar'),
        sidebarOverlay: document.getElementById('sidebar-overlay'),
        inputBusca: document.getElementById('input-busca'),
        btnLimparBusca: document.getElementById('btn-limpar-busca')
    };

    const init = () => {
        carregarProdutos();
        carregarServicosParaCheckbox();
        setupListeners();
    };

    // --- CARREGAMENTO ---
    const carregarProdutos = async (termoBusca = '') => {
        if (!el.listaProdutos) return;
        el.listaProdutos.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:20px"><i class="fas fa-spinner fa-spin"></i> Carregando...</td></tr>';
        if (el.btnLimparBusca) el.btnLimparBusca.style.display = termoBusca.length > 0 ? 'block' : 'none';

        try {
            const formData = new FormData();
            formData.append('action', 'listar');
            if (termoBusca) formData.append('busca', termoBusca);

            const res = await fetch(API_URL, { method: 'POST', body: formData });
            const json = await res.json();
            if (json.sucesso) renderizarTabela(json.dados);
            else el.listaProdutos.innerHTML = `<tr><td colspan="7" style="text-align:center; color:red">${json.mensagem}</td></tr>`;
        } catch (e) { console.error(e); }
    };

    const carregarGrupos = async () => {
        try {
            const formData = new FormData();
            formData.append('action', 'listar_grupos');
            const res = await fetch(API_URL, { method: 'POST', body: formData });
            const json = await res.json();
            
            if (json.sucesso) {
                // 1. Atualiza o Select do Produto
                if (el.selectCategoria) {
                    const valorAtual = el.selectCategoria.value;
                    el.selectCategoria.innerHTML = '<option value="">Selecione...</option>' + 
                        json.dados.map(g => `<option value="${g.nome.trim()}">${g.nome.trim()}</option>`).join('');
                    if(valorAtual) el.selectCategoria.value = valorAtual;
                }

                // 2. Atualiza a Lista no Modal de Categorias
                if (el.listaGruposModal) {
                    if (json.dados.length === 0) {
                        el.listaGruposModal.innerHTML = '<div style="padding:10px; text-align:center; color:#999">Nenhuma categoria cadastrada.</div>';
                    } else {
                        el.listaGruposModal.innerHTML = json.dados.map(g => `
                            <div style="display:flex; justify-content:space-between; align-items:center; padding:10px; border-bottom:1px solid #f0f0f0; background:#fff;">
                                <span style="font-weight:500; color:#444;">${g.nome}</span>
                                <button type="button" class="action-btn btn-delete" onclick="GestaoProdutos.excluirGrupo(${g.id}, '${g.nome}')" title="Excluir Categoria">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </div>
                        `).join('');
                    }
                }
            }
        } catch (e) { console.error(e); }
    };

    const carregarServicosParaCheckbox = async () => {
        if (!el.containerServicos) return;
        try {
            const formData = new FormData();
            formData.append('action', 'listar_servicos_disponiveis');
            const res = await fetch(API_URL, { method: 'POST', body: formData });
            const json = await res.json();
            if (json.sucesso && json.dados.length > 0) {
                el.containerServicos.innerHTML = json.dados.map(s => `
                    <label style="display:flex; align-items:center; gap:5px; font-size:13px; cursor:pointer; background:white; padding:5px 10px; border:1px solid #ddd; border-radius:15px;">
                        <input type="checkbox" name="servicos[]" value="${s.id}" class="chk-servico"> ${s.nome}
                    </label>
                `).join('');
            } else { el.containerServicos.innerHTML = '<small>Nenhum serviço.</small>'; }
        } catch (e) { console.error(e); }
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
            const dataStr = JSON.stringify(p).replace(/"/g, '&quot;');

            return `
                <tr>
                    <td><strong>${p.nome}</strong></td>
                    <td>${p.categoria}</td>
                    <td>${preco}</td>
                    <td>${varHtml}</td>
                    <td>${servicosHtml}</td>
                    <td><span class="badge ${statusClass}">${statusText}</span></td>
                    <td>
                        <div style="display:flex; gap:5px;">
                            <button class="action-btn btn-edit" title="Editar" onclick="GestaoProdutos.editarProduto(${dataStr})">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="action-btn btn-delete" title="Excluir" onclick="GestaoProdutos.excluirProduto(${p.id}, '${p.nome}')">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
    };

    // --- AÇÕES ---
    const excluirProduto = async (id, nome) => {
        if (!confirm(`Tem certeza que deseja EXCLUIR permanentemente o produto:\n\n"${nome}"?\n\nEssa ação não pode ser desfeita.`)) return;
        try {
            const formData = new FormData();
            formData.append('action', 'excluir');
            formData.append('id', id);
            const res = await fetch(API_URL, { method: 'POST', body: formData });
            const json = await res.json();
            if (json.sucesso) { alert('Produto excluído com sucesso!'); carregarProdutos(el.inputBusca ? el.inputBusca.value : ''); } 
            else { alert('Erro: ' + json.mensagem); }
        } catch (e) { alert('Erro de conexão ao tentar excluir.'); }
    };

    const addVariacaoRow = (nome = '', fator = '1.000', ordem = '') => {
        if(ordem === '') ordem = el.containerVariacoes.children.length + 1;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><input type="number" class="form-control input-var-ordem" value="${ordem}" style="padding:5px; text-align:center;"></td>
            <td><input type="text" class="form-control input-var-nome" value="${nome}" placeholder="Ex: 500g" style="padding:5px;"></td>
            <td><input type="number" step="0.001" class="form-control input-var-fator" value="${fator}" placeholder="1.0" style="padding:5px;"></td>
            <td><button type="button" class="action-btn btn-delete" onclick="this.closest('tr').remove()"><i class="fas fa-trash"></i></button></td>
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
        await carregarGrupos();
        document.getElementById('prod-id').value = produto.id;
        document.getElementById('prod-nome').value = produto.nome;
        if (produto.categoria) document.getElementById('prod-categoria').value = produto.categoria.trim();
        document.getElementById('prod-preco').value = produto.preco_venda;
        document.getElementById('prod-unidade').value = produto.unidade_medida;
        document.getElementById('prod-ativo').value = produto.ativo;

        try {
            const formData = new FormData();
            formData.append('action', 'obter_detalhes');
            formData.append('id', produto.id);
            const res = await fetch(API_URL, { method: 'POST', body: formData });
            const json = await res.json();
            if (json.sucesso) {
                document.querySelectorAll('.chk-servico').forEach(chk => chk.checked = false);
                json.dados.servicos.forEach(id => {
                    const chk = document.querySelector(`.chk-servico[value="${id}"]`);
                    if (chk) chk.checked = true;
                });
                el.containerVariacoes.innerHTML = '';
                if (json.dados.variacoes.length > 0) {
                    json.dados.variacoes.forEach(v => addVariacaoRow(v.nome_variacao, v.fator_multiplicador, v.ordem));
                } else {
                    addVariacaoRow('Unidade', '1.000', 1);
                }
            }
        } catch (e) { console.error("Erro ao buscar detalhes", e); }
        document.getElementById('modal-title').textContent = 'Editar Produto';
        el.modalProduto.classList.add('active');
    };

    const closeModal = () => el.modalProduto.classList.remove('active');
    const closeModalGrupo = () => el.modalGrupo.classList.remove('active');

    // --- FUNÇÕES DE CATEGORIA (ANTIGO GRUPO) ---
    const openModalGrupo = () => {
        document.getElementById('input-nome-grupo').value = '';
        carregarGrupos(); 
        el.modalGrupo.classList.add('active');
    };

    const excluirGrupo = async (id, nome) => {
        if (!confirm(`Deseja excluir a categoria "${nome}"?\n\n(Só será possível se não houver produtos vinculados)`)) return;

        try {
            const formData = new FormData();
            formData.append('action', 'excluir_grupo');
            formData.append('id', id);

            const res = await fetch(API_URL, { method: 'POST', body: formData });
            const json = await res.json();

            if (json.sucesso) {
                alert('Categoria excluída!');
                carregarGrupos(); 
            } else {
                alert(json.mensagem); 
            }
        } catch (e) { alert('Erro de conexão.'); }
    };

    // --- LISTENERS ---
    const setupListeners = () => {
        let timeout = null;
        if (el.inputBusca) {
            el.inputBusca.addEventListener('input', (e) => {
                clearTimeout(timeout);
                timeout = setTimeout(() => { carregarProdutos(e.target.value); }, 300);
            });
        }
        if (el.btnLimparBusca) {
            el.btnLimparBusca.addEventListener('click', () => {
                el.inputBusca.value = ''; el.inputBusca.focus(); carregarProdutos('');
            });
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
                    const res = await fetch(API_URL, { method: 'POST', body: formData });
                    const json = await res.json();
                    if (json.sucesso) { closeModal(); carregarProdutos(el.inputBusca ? el.inputBusca.value : ''); } 
                    else { alert('Erro: ' + json.mensagem); }
                } catch (err) { alert('Erro de conexão'); } 
                finally { btn.textContent = originalText; btn.disabled = false; }
            });
        }
        if (el.formGrupo) {
            el.formGrupo.addEventListener('submit', async (e) => {
                e.preventDefault();
                try {
                    const formData = new FormData(e.target);
                    const res = await fetch(API_URL, { method: 'POST', body: formData });
                    const json = await res.json();
                    if (json.sucesso) { 
                        alert('Categoria criada!'); 
                        document.getElementById('input-nome-grupo').value = '';
                        carregarGrupos(); 
                    } 
                    else { alert(json.mensagem); }
                } catch (err) { alert('Erro ao criar categoria'); }
            });
        }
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

    return { init, openModal, closeModal, editarProduto, excluirProduto, openModalGrupo, closeModalGrupo, addVariacaoRow, excluirGrupo };
})();

document.addEventListener('DOMContentLoaded', GestaoProdutos.init);