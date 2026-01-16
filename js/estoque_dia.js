/**
 * SISTEMA DE GESTÃO - ESTOQUE DO DIA JS
 * Versão: 9.0 (Cards Híbridos: Variação ou Produto)
 */

const EstoqueDia = (() => {
    "use strict";
    
    const API_URL = 'api/estoque.php';
    let categoriaAtual = null; 

    const el = {
        container: document.getElementById('container-estoque'),
        listaCategorias: document.getElementById('lista-categorias'),
        inputBusca: document.getElementById('input-busca'),
        btnLimparBusca: document.getElementById('btn-limpar-busca'),
        sidebar: document.getElementById('sidebar'),
        sidebarOverlay: document.getElementById('sidebar-overlay')
    };

    const init = () => {
        carregarCategorias();
        setupListeners();
    };

    const falarTexto = (texto) => {
        if ('speechSynthesis' in window) {
            window.speechSynthesis.cancel(); 
            const utterance = new SpeechSynthesisUtterance(texto);
            utterance.lang = 'pt-BR';
            utterance.rate = 1.2; 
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
        if (temBaixo && temEsgotado) falarTexto("Atenção: Existem produtos com estoque baixo e esgotados.");
        else if (temEsgotado) falarTexto("Atenção: Existem produtos esgotados.");
        else if (temBaixo) falarTexto("Atenção: Existem produtos com estoque baixo.");
    };

    const carregarCategorias = async () => {
        try {
            const formData = new FormData();
            formData.append('action', 'listar_categorias');
            const res = await fetch(API_URL, { method: 'POST', body: formData });
            const json = await res.json();

            if (json.sucesso) {
                const categorias = json.dados;
                const catDefault = categorias.find(c => c.toLowerCase().includes('bovino')) || categorias[0];
                categoriaAtual = catDefault ? catDefault : 'all';
                renderizarCategorias(categorias);
                atualizarBotoesFiltro();
                carregarProdutos(); 
            }
        } catch (e) { console.error("Erro rede:", e); }
    };

    const renderizarCategorias = (categorias) => {
        const iconMap = {
            'acompanhamentos': 'fa-utensils', 'bebidas': 'fa-glass-martini-alt',
            'bovinos': 'fa-drumstick-bite', 'frangos': 'fa-feather-pointed',
            'suinos': 'fa-bacon', 'peixes': 'fa-fish', 'espetos': 'fa-fire',
            'acompanhamento': 'fa-utensils', 'bebida': 'fa-glass-martini-alt',
            'bovino': 'fa-drumstick-bite', 'frango': 'fa-feather-pointed',
            'suino': 'fa-bacon', 'peixe': 'fa-fish', 'espeto': 'fa-fire',
            'sobremesa': 'fa-ice-cream', 'default': 'fa-tag'
        };

        let html = `<button class="filter-btn" data-filter="all" onclick="EstoqueDia.mudarCategoria('all')">
                        <i class="fas fa-th-large"></i> Todos
                    </button>`;

        categorias.forEach(catKey => {
            const displayName = catKey;
            const catLower = catKey.toLowerCase().trim();
            let iconClass = iconMap['default'];
            if (iconMap[catLower]) iconClass = iconMap[catLower];
            else {
                for (const key in iconMap) { 
                    if (key === 'default') continue;
                    if (catLower.includes(key)) { iconClass = iconMap[key]; break; } 
                }
            }
            html += `<button class="filter-btn" data-filter="${catKey}" onclick="EstoqueDia.mudarCategoria('${catKey}')">
                        <i class="fas ${iconClass}"></i> ${displayName}
                     </button>`;
        });
        el.listaCategorias.innerHTML = html;
    };

    const mudarCategoria = (novaCat) => {
        categoriaAtual = novaCat;
        atualizarBotoesFiltro();
        carregarProdutos();
    };

    const atualizarBotoesFiltro = () => {
        const btns = el.listaCategorias.querySelectorAll('.filter-btn');
        btns.forEach(btn => {
            if (btn.getAttribute('data-filter') === categoriaAtual) {
                btn.classList.add('active');
                btn.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
            } else {
                btn.classList.remove('active');
            }
        });
    };

    const carregarProdutos = async (termoBusca = '') => {
        el.container.innerHTML = '<div style="text-align:center; padding:40px; color:#999; width:100%;"><i class="fas fa-spinner fa-spin fa-2x"></i></div>';
        if (el.btnLimparBusca) el.btnLimparBusca.style.display = termoBusca.length > 0 ? 'block' : 'none';

        try {
            const formData = new FormData();
            formData.append('action', 'listar_produtos');
            if (categoriaAtual && categoriaAtual !== 'all') formData.append('categoria', categoriaAtual);
            if (termoBusca) formData.append('busca', termoBusca);

            const res = await fetch(API_URL, { method: 'POST', body: formData });
            const json = await res.json();
            
            if (json.sucesso) {
                renderizarGrid(json.dados);
                analisarEstoqueFalar(json.dados);
            } else {
                el.container.innerHTML = `<div style="color:red; text-align:center;">${json.mensagem}</div>`;
            }
        } catch (e) { console.error(e); }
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
        // IMPORTANTE: Usamos id_variacao como chave única do DOM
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

        return `
            <div class="card-produto ${classeCard}" id="card-${uniqueId}">
                <div class="card-header">
                    <span class="card-title">${p.nome_exibicao}</span>
                    <span class="card-status" id="status-${uniqueId}" style="color:${statusCor}; border:1px solid ${statusCor}">${statusTexto}</span>
                </div>
                
                <div class="qtd-control">
                    <button class="btn-qtd" onclick="EstoqueDia.ajustarQtd(${p.id_produto}, ${p.id_variacao}, -1, ${minimo})"><i class="fas fa-minus"></i></button>
                    <span class="qtd-display" id="qtd-${uniqueId}" onclick="EstoqueDia.editarQtdManual(${p.id_produto}, ${p.id_variacao}, ${minimo})" title="Clique para editar" style="cursor: pointer; border-bottom: 1px dashed #ccc;">${estoque}</span>
                    <button class="btn-qtd add" onclick="EstoqueDia.ajustarQtd(${p.id_produto}, ${p.id_variacao}, 1, ${minimo})"><i class="fas fa-plus"></i></button>
                </div>
                
                <div class="barra-estoque"><div class="barra-fill" id="barra-${uniqueId}" style="width:${pct}%; background:${corBarra}"></div></div>
                
                <div style="display:flex; justify-content:flex-end; margin-top:5px;">
                    <button class="btn-config-min" onclick="EstoqueDia.definirMinimo(${uniqueId}, ${minimo}, ${estoque})">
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
                    <input type="checkbox" ${checked} onchange="EstoqueDia.alternarStatus(${p.id_produto}, this)">
                    <span class="slider"></span>
                </label>
            </div>
        `;
    };

    // Agora passamos o ID da VARIAÇÃO para definir o mínimo
    const definirMinimo = async (idVariacao, minAtual, estoqueAtual) => {
        const novoMinStr = prompt(`Definir estoque mínimo (alerta) para este item:`, minAtual);
        if (novoMinStr !== null) {
            let novoMin = parseFloat(novoMinStr.replace(',', '.'));
            if (isNaN(novoMin) || novoMin < 0) return alert("Número inválido.");
            
            document.getElementById(`min-${idVariacao}`).textContent = novoMin;
            atualizarVisualCard(idVariacao, estoqueAtual, novoMin, true);
            
            try {
                const formData = new FormData();
                formData.append('action', 'atualizar_minimo');
                formData.append('id_variacao', idVariacao); // Manda ID da variação
                formData.append('minimo', novoMin);
                await fetch(API_URL, { method: 'POST', body: formData });
            } catch (e) { console.error(e); }
        }
    };

    const editarQtdManual = async (idProd, idVar, minimo) => {
        const minTela = parseFloat(document.getElementById(`min-${idVar}`).textContent);
        const display = document.getElementById(`qtd-${idVar}`);
        const valorAtual = display.textContent;
        const novoValorStr = prompt(`Digite a nova quantidade:`, valorAtual);
        
        if (novoValorStr !== null) {
            let novoValor = parseFloat(novoValorStr.replace(',', '.'));
            if (isNaN(novoValor) || novoValor < 0) return alert("Número inválido.");
            
            display.textContent = novoValor;
            atualizarVisualCard(idVar, novoValor, minTela, true);
            
            try {
                const formData = new FormData();
                formData.append('action', 'atualizar_qtd');
                formData.append('id_produto', idProd);
                formData.append('id_variacao', idVar);
                formData.append('qtd', novoValor);
                await fetch(API_URL, { method: 'POST', body: formData });
            } catch (e) { console.error(e); }
        }
    };

    const ajustarQtd = async (idProd, idVar, delta, minimo) => {
        const minTela = parseFloat(document.getElementById(`min-${idVar}`).textContent);
        const display = document.getElementById(`qtd-${idVar}`);
        let novaQtd = parseFloat(display.textContent) + delta;
        if (novaQtd < 0) novaQtd = 0;
        
        display.textContent = novaQtd;
        atualizarVisualCard(idVar, novaQtd, minTela, false);
        
        try {
            const formData = new FormData();
            formData.append('action', 'atualizar_qtd');
            formData.append('id_produto', idProd);
            formData.append('id_variacao', idVar);
            formData.append('qtd', novaQtd);
            await fetch(API_URL, { method: 'POST', body: formData });
        } catch (e) { console.error(e); }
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

    const alternarStatus = async (id, checkbox) => {
        const status = checkbox.checked ? 1 : 0;
        try {
            const formData = new FormData();
            formData.append('action', 'alternar_status');
            formData.append('id', id);
            formData.append('status', status);
            await fetch(API_URL, { method: 'POST', body: formData });
        } catch (e) { checkbox.checked = !checkbox.checked; }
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

    return { init, mudarCategoria, ajustarQtd, alternarStatus, editarQtdManual, definirMinimo };
})();

document.addEventListener('DOMContentLoaded', EstoqueDia.init);