/**
 * SISTEMA DE GESTÃO - ESTOQUE DO DIA JS
 * Versão: 20.0 (Event Delegation, SweetAlert2, CSRF)
 */

const EstoqueDia = (() => {
    "use strict";
    
    const API_URL = 'api/estoque.php';
    let categoriaAtual = null; 

    // Dados Globais (CSRF)
    const AppData = {
        csrfToken: document.getElementById('app-data')?.dataset.csrfToken || ''
    };

    const el = {
        container: document.getElementById('container-estoque'),
        listaCategorias: document.getElementById('lista-categorias'),
        inputBusca: document.getElementById('input-busca'),
        btnLimparBusca: document.getElementById('btn-limpar-busca'),
        btnFechar: document.getElementById('btn-fechar-janela')
    };

    const init = () => {
        carregarCategorias();
        setupListeners();
        setupEventDelegation(); // Novo: Gerencia cliques nos cards
    };

    // --- Helpers de Comunicação ---
    const falarTexto = (texto) => {
        if ('speechSynthesis' in window) {
            window.speechSynthesis.cancel(); 
            const utterance = new SpeechSynthesisUtterance(texto);
            utterance.lang = 'pt-BR';
            utterance.rate = 1.0; 
            window.speechSynthesis.speak(utterance);
        }
    };

    const analisarEstoqueFalar = (produtos) => {
        let temBaixo = false;
        let temEsgotado = false;
        produtos.forEach(p => {
            if (p.controlar_estoque == 1) {
                const qtd = parseFloat(p.estoque_atual);
                const min = parseFloat(p.estoque_minimo);
                if (qtd <= 0) temEsgotado = true;
                else if (qtd <= min) temBaixo = true;
            }
        });
        // Feedback sonoro sutil
        if (temBaixo && temEsgotado) falarTexto("Atenção!!!: Estoque crítico.");
        else if (temEsgotado) falarTexto("Atenção!!!: Existem produtos esgotados nesta categoria.");
        else if (temBaixo) falarTexto("Atenção!!!: Existem produtos com estoque baixo nesta categoria.");
    };

    // --- API Calls ---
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

    const carregarCategorias = async () => {
        const formData = new FormData();
        formData.append('action', 'listar_categorias');
        
        const json = await fetchAPI(formData);

        if (json.sucesso) {
            const categorias = json.dados;
            const catDefault = categorias.find(c => c.toLowerCase().includes('bovino')) || categorias[0];
            categoriaAtual = catDefault ? catDefault : 'all';
            renderizarCategorias(categorias);
            atualizarBotoesFiltro();
            carregarProdutos(); 
        }
    };

    const carregarProdutos = async (termoBusca = '') => {
        el.container.innerHTML = '<div style="text-align:center; padding:40px; color:#999; width:100%;"><i class="fas fa-spinner fa-spin fa-2x"></i></div>';
        if (el.btnLimparBusca) el.btnLimparBusca.style.display = termoBusca.length > 0 ? 'block' : 'none';

        const formData = new FormData();
        formData.append('action', 'listar_produtos');
        if (categoriaAtual && categoriaAtual !== 'all') formData.append('categoria', categoriaAtual);
        if (termoBusca) formData.append('busca', termoBusca);

        const json = await fetchAPI(formData);
        
        if (json.sucesso) {
            renderizarGrid(json.dados);
            analisarEstoqueFalar(json.dados);
        } else {
            el.container.innerHTML = `<div style="color:red; text-align:center;">${json.mensagem}</div>`;
        }
    };

    // --- Renderização ---
    const renderizarCategorias = (categorias) => {
        const iconMap = {
            'acompanhamentos': 'fa-utensils', 'bebidas': 'fa-glass-martini-alt',
            'bovinos': 'fa-drumstick-bite', 'frangos': 'fa-feather-pointed',
            'suinos': 'fa-bacon', 'peixes': 'fa-fish', 'espetos': 'fa-fire',
            'sobremesa': 'fa-ice-cream', 'default': 'fa-tag'
        };

        // Usa data-attributes para o click listener
        let html = `<button class="filter-btn" data-action="filter" data-filter="all">
                        <i class="fas fa-th-large"></i> Todos
                    </button>`;

        categorias.forEach(catKey => {
            const catLower = catKey.toLowerCase().trim();
            let iconClass = iconMap['default'];
            
            // Lógica simples de ícones
            for (const key in iconMap) { 
                if (key !== 'default' && catLower.includes(key)) { iconClass = iconMap[key]; break; } 
            }

            html += `<button class="filter-btn" data-action="filter" data-filter="${catKey}">
                        <i class="fas ${iconClass}"></i> ${catKey}
                     </button>`;
        });
        el.listaCategorias.innerHTML = html;
    };

    const renderizarGrid = (produtos) => {
        if (!produtos || produtos.length === 0) {
            el.container.innerHTML = '<div style="text-align:center; padding:40px; color:#999; width:100%">Nenhum produto encontrado.</div>';
            return;
        }
        el.container.innerHTML = produtos.map(p => {
            return (p.controlar_estoque == 1) ? renderCardQuantitativo(p) : renderCardSimples(p);
        }).join('');
    };

    const renderCardQuantitativo = (p) => {
        const uniqueId = p.id_variacao; 
        const estoque = parseFloat(p.estoque_atual);
        const minimo = parseFloat(p.estoque_minimo);
        
        const esgotado = estoque <= 0;
        const baixo = estoque <= minimo && !esgotado;
        
        let classeCard = esgotado ? 'esgotado' : (baixo ? 'alerta-baixo' : '');
        let statusTexto = esgotado ? 'Esgotado' : (baixo ? 'Estoque Baixo' : 'Disponível');
        let statusCor = esgotado ? '#999' : (baixo ? '#ffc107' : '#4caf50');
        let corBarra = statusCor;
        
        const maxVisual = p.nome_exibicao.toLowerCase().includes('frango') ? 30 : 20;
        let pct = (estoque / maxVisual) * 100; if(pct > 100) pct = 100;

        // REMOVIDO ONCLICK INLINE - Usando Data Attributes
        return `
            <div class="card-produto ${classeCard}" id="card-${uniqueId}" data-id-prod="${p.id_produto}" data-id-var="${p.id_variacao}" data-min="${minimo}">
                <div class="card-header">
                    <span class="card-title">${p.nome_exibicao}</span>
                    <span class="card-status" id="status-${uniqueId}" style="color:${statusCor}; border:1px solid ${statusCor}">${statusTexto}</span>
                </div>
                
                <div class="qtd-control">
                    <button class="btn-qtd" data-action="ajustar" data-delta="-1"><i class="fas fa-minus"></i></button>
                    
                    <span class="qtd-display" id="qtd-${uniqueId}" data-action="editar-manual" 
                          title="Clique para editar" style="cursor: pointer; border-bottom: 1px dashed #ccc;">${estoque}</span>
                    
                    <button class="btn-qtd add" data-action="ajustar" data-delta="1"><i class="fas fa-plus"></i></button>
                </div>
                
                <div class="barra-estoque"><div class="barra-fill" id="barra-${uniqueId}" style="width:${pct}%; background:${corBarra}"></div></div>
                
                <div style="display:flex; justify-content:flex-end; margin-top:5px;">
                    <button class="btn-config-min" data-action="config-min">
                        <i class="fas fa-cog"></i> Min: <span id="min-${uniqueId}">${minimo}</span>
                    </button>
                </div>
            </div>
        `;
    };

    const renderCardSimples = (p) => {
        const checked = p.disponivel == 1 ? 'checked' : '';
        return `
            <div class="card-produto" style="flex-direction:row; align-items:center; justify-content:space-between;">
                <span class="card-title">${p.nome_exibicao}</span>
                <label class="switch">
                    <input type="checkbox" ${checked} data-action="toggle-status" data-id="${p.id_produto}">
                    <span class="slider"></span>
                </label>
            </div>
        `;
    };

    // --- Lógica de Ações (Event Delegation) ---
    const setupEventDelegation = () => {
        // 1. Delegation para Categorias
        el.listaCategorias.addEventListener('click', (e) => {
            const btn = e.target.closest('.filter-btn');
            if (btn) {
                categoriaAtual = btn.dataset.filter;
                atualizarBotoesFiltro();
                carregarProdutos();
            }
        });

        // 2. Delegation para Cards de Estoque
        el.container.addEventListener('click', async (e) => {
            const target = e.target;
            const card = target.closest('.card-produto');
            if (!card) return;

            const idProd = card.dataset.idProd;
            const idVar = card.dataset.idVar; // Pode ser undefined se for card simples
            const minAtual = parseFloat(document.getElementById(`min-${idVar}`)?.textContent || 0);
            
            // Ação: Ajustar Quantidade (+ ou -)
            const btnAjuste = target.closest('[data-action="ajustar"]');
            if (btnAjuste) {
                const delta = parseInt(btnAjuste.dataset.delta);
                ajustarQtd(idProd, idVar, delta, minAtual);
                return;
            }

            // Ação: Editar Manualmente (Clique no número)
            if (target.closest('[data-action="editar-manual"]')) {
                editarQtdManual(idProd, idVar, minAtual);
                return;
            }

            // Ação: Configurar Mínimo
            if (target.closest('[data-action="config-min"]')) {
                definirMinimo(idVar, minAtual);
                return;
            }

            // Ação: Toggle Status (Checkbox)
            if (target.matches('[data-action="toggle-status"]')) {
                alternarStatus(target.dataset.id, target);
                return;
            }
        });
    };

    // --- Implementação das Ações ---
    
    const ajustarQtd = async (idProd, idVar, delta, minimo) => {
        const display = document.getElementById(`qtd-${idVar}`);
        let novaQtd = parseFloat(display.textContent) + delta;
        if (novaQtd < 0) novaQtd = 0;
        
        // Atualiza UI Otimista
        display.textContent = novaQtd;
        atualizarVisualCard(idVar, novaQtd, minimo, false);
        
        const formData = new FormData();
        formData.append('action', 'atualizar_qtd');
        formData.append('id_produto', idProd);
        formData.append('id_variacao', idVar);
        formData.append('qtd', novaQtd);
        await fetchAPI(formData);
    };

    const editarQtdManual = async (idProd, idVar, minimo) => {
        const display = document.getElementById(`qtd-${idVar}`);
        
        const { value: novoValorStr } = await Swal.fire({
            title: 'Ajuste Manual',
            input: 'number',
            inputValue: display.textContent,
            text: 'Digite a nova quantidade exata:',
            showCancelButton: true,
            confirmButtonText: 'Salvar',
            cancelButtonText: 'Cancelar',
            inputValidator: (value) => {
                if (!value || value < 0) return 'Digite um número válido!';
            }
        });

        if (novoValorStr) {
            const novoValor = parseFloat(novoValorStr);
            display.textContent = novoValor;
            atualizarVisualCard(idVar, novoValor, minimo, true);
            
            const formData = new FormData();
            formData.append('action', 'atualizar_qtd');
            formData.append('id_produto', idProd);
            formData.append('id_variacao', idVar);
            formData.append('qtd', novoValor);
            await fetchAPI(formData);
        }
    };

    const definirMinimo = async (idVar, minAtual) => {
        const displayQtd = document.getElementById(`qtd-${idVar}`);
        const estoqueAtual = parseFloat(displayQtd.textContent);

        const { value: novoMinStr } = await Swal.fire({
            title: 'Estoque Mínimo',
            input: 'number',
            inputValue: minAtual,
            text: 'Defina o ponto de alerta para este item:',
            showCancelButton: true,
            confirmButtonText: 'Salvar'
        });

        if (novoMinStr) {
            const novoMin = parseFloat(novoMinStr);
            document.getElementById(`min-${idVar}`).textContent = novoMin;
            atualizarVisualCard(idVar, estoqueAtual, novoMin, true);
            
            const formData = new FormData();
            formData.append('action', 'atualizar_minimo');
            formData.append('id_variacao', idVar);
            formData.append('minimo', novoMin);
            await fetchAPI(formData);
        }
    };

    const alternarStatus = async (id, checkbox) => {
        const status = checkbox.checked ? 1 : 0;
        const formData = new FormData();
        formData.append('action', 'alternar_status');
        formData.append('id', id);
        formData.append('status', status);
        
        const json = await fetchAPI(formData);
        if (!json.sucesso) {
            checkbox.checked = !checkbox.checked; // Reverte se falhar
            Swal.fire('Erro', 'Não foi possível alterar o status.', 'error');
        }
    };

    const atualizarVisualCard = (idVariacao, qtd, minimo, isManual = false) => {
        const card = document.getElementById(`card-${idVariacao}`);
        const barra = document.getElementById(`barra-${idVariacao}`);
        const statusLabel = document.getElementById(`status-${idVariacao}`);
        
        if (!card || !barra || !statusLabel) return;

        card.classList.remove('esgotado', 'alerta-baixo');
        const maxVisual = 30;
        let pct = (qtd / maxVisual) * 100; if(pct > 100) pct = 100;
        barra.style.width = `${pct}%`;

        if (qtd <= 0) {
            card.classList.add('esgotado');
            barra.style.background = '#ccc';
            statusLabel.textContent = 'Esgotado';
            statusLabel.style.color = '#999';
            statusLabel.style.borderColor = '#999';
            if (!isManual) falarTexto('Produto esgotado.');
        } else if (qtd <= minimo) {
            card.classList.add('alerta-baixo');
            barra.style.background = '#ffc107';
            statusLabel.textContent = 'Estoque Baixo';
            statusLabel.style.color = '#ffc107';
            statusLabel.style.borderColor = '#ffc107';
            if (!isManual) falarTexto('Atenção, estoque baixo.');
        } else {
            barra.style.background = '#4caf50';
            statusLabel.textContent = 'Disponível';
            statusLabel.style.color = '#4caf50';
            statusLabel.style.borderColor = '#4caf50';
        }
    };

    const atualizarBotoesFiltro = () => {
        const btns = el.listaCategorias.querySelectorAll('.filter-btn');
        btns.forEach(btn => {
            if (btn.dataset.filter === categoriaAtual) {
                btn.classList.add('active');
                btn.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
            } else {
                btn.classList.remove('active');
            }
        });
    };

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
        if (el.btnFechar) {
            el.btnFechar.addEventListener('click', () => window.close());
        }
    };

    return { init };
})();

document.addEventListener('DOMContentLoaded', EstoqueDia.init);