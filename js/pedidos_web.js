/**
 * Painel de Pedidos WEB - Baratão Assados
 * Versão: 9.0 - White Label Ready
 */

"use strict";

// ==================== 1. LOGGER MODULE ====================
class LoggerFallback {
    constructor(prefix = '') { this.prefix = prefix; }
    _log(level, ...args) {
        const time = new Date().toLocaleTimeString('pt-BR');
        (console[level.toLowerCase()] || console.log)(`[${time}] [${level}] [${this.prefix}]`, ...args);
    }
    debug(...args) { this._log('DEBUG', ...args); }
    info(...args) { this._log('INFO', ...args); }
    warn(...args) { this._log('WARN', ...args); }
    error(...args) { this._log('ERROR', ...args); }
    extend(mod) { return new LoggerFallback(this.prefix ? `${this.prefix}.${mod}` : mod); }
}
const appLogger = window.Logger || new LoggerFallback();

// ==================== 2. UTILS MODULE ====================
const UtilsModule = (() => {
    let appData = {};
    const initAppData = () => {
        const el = document.querySelector('#app-data');
        if (el) {
            appData = { 
                ...el.dataset, 
                devMode: el.dataset.devMode === 'true',
                // Garante que o nome da empresa esteja disponível
                empresaNome: el.dataset.empresaNome || 'Sistema de Pedidos' 
            };
        }
    };

    return {
        initAppData,
        getCsrfToken: () => appData.csrfToken,
        getElement: (s) => document.querySelector(s),
        createElement: (tag, attr = {}, content = "") => {
            const el = document.createElement(tag);
            Object.entries(attr).forEach(([k, v]) => k === "className" ? el.className = v : el.setAttribute(k, v));
            if (content) el.innerHTML = content;
            return el;
        },
        sanitize: (txt) => {
            if (txt === null || txt === undefined) return '';
            const d = document.createElement('div');
            d.textContent = String(txt);
            return d.innerHTML;
        },
        formatCurrency: (val) => new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(val),
        formatDateTime: (iso) => {
            if (!iso) return '';
            const d = new Date(iso);
            return isNaN(d) ? iso : d.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
        },
        debounce: (func, wait) => {
            let timeout;
            return (...args) => { clearTimeout(timeout); timeout = setTimeout(() => func(...args), wait); };
        },
        updateClock: (id) => {
            const el = document.querySelector(`#${id}`);
            if (el) {
                const now = new Date();
                const time = `${String(now.getHours()).padStart(2,'0')}:${String(now.getMinutes()).padStart(2,'0')}`;
                const span = el.querySelector('span');
                if (span) span.textContent = time; else el.textContent = time;
            }
        },
        appData
    };
})();

// ==================== 3. DATA MODULE (API) ====================
const DataModule = (() => {
    const API_URL = "pedidos_web.php";
    let _cache = { lastTotal: 0 };

    const request = async (action, params = {}) => {
        const formData = new FormData();
        formData.append('action', action);
        Object.keys(params).forEach(key => {
            if (params[key] !== null && params[key] !== undefined) formData.append(key, String(params[key]));
        });
        const token = UtilsModule.getCsrfToken();
        if (token) formData.append('csrf_token', token);

        try {
            const resp = await fetch(API_URL, { method: 'POST', body: formData });
            if (!resp.ok) throw new Error(`HTTP ${resp.status}`);
            return await resp.json();
        } catch (e) {
            NotificationModule.show("Erro de conexão.", "error");
            return { sucesso: false, mensagem: e.message };
        }
    };

    return {
        getPedidos: (params) => request('getPedidos', params),
        getPedidoDetalhes: (id) => request('getPedidoDetalhes', { id_pedido: id }),
        getStats: () => request('getStats'),
        updateStatus: (id, status, motivo = null) => request('updateStatusPedido', { id_pedido: id, new_status: status, motivo: motivo }),
        logout: () => request('logout'),
        getListaProdutos: () => request('getListaProdutos'),
        salvarEdicao: (id, itens, obs) => request('salvarEdicaoPedido', { 
            id_pedido: id, 
            itens_json: JSON.stringify(itens), 
            observacoes: obs 
        }),
        getLastTotal: () => _cache.lastTotal,
        setLastTotal: (v) => _cache.lastTotal = v
    };
})();

// ==================== 4. NOTIFICATION MODULE ====================
const NotificationModule = (() => {
    let queue = [], processing = false;
    const process = () => {
        if (queue.length === 0 || processing) return;
        processing = true;
        const { msg, type, time } = queue.shift();
        showToast(msg, type, time);
    };
    const showToast = (msg, type, time) => {
        const area = UtilsModule.getElement("#notificationArea");
        if (!area) { processing = false; return; }
        const el = UtilsModule.createElement('div', { className: `notification notification--${type}` }, 
            `<div class="notification__content"><i class="fas fa-${getIcon(type)}"></i><span>${UtilsModule.sanitize(msg)}</span></div>`
        );
        area.appendChild(el);
        void el.offsetWidth; el.classList.add("notification--visible");
        setTimeout(() => {
            el.classList.remove("notification--visible");
            setTimeout(() => { el.remove(); processing = false; process(); }, 300);
        }, time);
    };
    const getIcon = (t) => ({ success: 'check-circle', error: 'exclamation-circle', info: 'info-circle', warning: 'exclamation-triangle' }[t] || 'info-circle');
    
    return {
        show: (msg, type = 'info', time = 5000) => { queue.push({ msg, type, time }); process(); },
        notifyNewOrder: () => { 
            tocarNotificacaoPedido();
            NotificationModule.show(`Novo Pedido Recebido!`, 'info', 8000); 
        }
    };
})();

// ==================== 5. UI MODULE ====================
const UIModule = (() => {
    const state = { filter: 'todos', search: '', sort: 'data_pedido_desc', page: 1, limit: 10, totalPages: 1 };
    const els = { grid: '#pedidos-grid', modal: '#pedido-details-modal', modalBody: '#modal-body-content', modalId: '#modal-pedido-id', pagination: '#pagination-controls', pageInfo: '#pageInfo', prev: '#prevPage', next: '#nextPage', search: '#search-input', clearSearch: '#btn-clear-search', filterContainer: '#filtro-buttons' };

    let currentEditingOrder = null;
    let editingItems = [];
    let pendingCancelId = null;

    // --- FUNÇÕES BÁSICAS ---
    const closeModal = () => {
        const modal = UtilsModule.getElement(els.modal);
        if(modal) { modal.style.setProperty("display", "none", "important"); modal.setAttribute("aria-hidden", "true"); }
    };

    const closeCancelModal = () => {
        pendingCancelId = null;
        document.getElementById('cancel-reason-modal').style.display = 'none';
    };

    const updateStats = (stats) => {
        if(!stats) return;
        ['pendente','confirmado','em_preparo','pronto','entregue','cancelado'].forEach(s => {
            const el = document.getElementById(`stat-${s}`);
            if(el) el.textContent = stats[s] || 0;
        });
    };

    const updatePagination = (curr, total) => {
        try {
            state.page = parseInt(curr); state.totalPages = parseInt(total);
            const info = UtilsModule.getElement(els.pageInfo);
            const prev = UtilsModule.getElement(els.prev);
            const next = UtilsModule.getElement(els.next);
            const cont = UtilsModule.getElement(els.pagination);
            if(!info) return;
            info.textContent = `Página ${curr} de ${total}`;
            prev.disabled = curr <= 1; next.disabled = curr >= total;
            cont.style.display = total > 1 ? 'flex' : 'none';
        } catch(e) { appLogger.error('Erro paginação:', e); }
    };

    const getStatusColor = (s) => ({ pendente:'warning', confirmado:'info', em_preparo:'primary', pronto:'success', entregue:'dark', cancelado:'danger' }[s] || 'secondary');
    const getStatusIcon = (s) => ({ pendente:'clock', confirmado:'check-circle', em_preparo:'fire', pronto:'box-open', entregue:'truck', cancelado:'times-circle' }[s] || 'circle');

    // --- RENDERIZAÇÃO ---
    const renderPedidos = (pedidos) => {
        const grid = UtilsModule.getElement(els.grid);
        if (!grid) return;
        if (!pedidos || pedidos.length === 0) {
            grid.innerHTML = `<div class="empty-state-pedidos_web"><i class="fas fa-box-open"></i><h3>Nenhum pedido encontrado</h3><p>Filtro atual: <strong>${state.filter}</strong></p></div>`;
            return;
        }
        grid.innerHTML = pedidos.map(p => {
            const statusColor = getStatusColor(p.status);
            const icon = getStatusIcon(p.status);
            const label = p.status.toUpperCase().replace('_', ' ');
            const deliveryIcon = p.tipo_entrega === 'Delivery' ? 'fa-motorcycle' : 'fa-store';
            return `
                <div class="card-pedido status-${statusColor}">
                    <div class="card-header-pedido">
                        <div class="pedido-id-info"><h3 class="pedido-id">#${p.id}</h3><p class="pedido-cliente">${UtilsModule.sanitize(p.cliente_nome)}</p></div>
                        <div class="pedido-status"><i class="fas ${icon}"></i> <span>${label}</span></div>
                    </div>
                    <div class="card-body-pedido">
                        <div class="pedido-items">
                            ${p.itens.slice(0, 2).map(i => `<div class="item-line"><span class="item-qty">${i.quantidade}x</span> <span class="item-name">${UtilsModule.sanitize(i.nome_produto || i.nome || 'Item')}</span></div>`).join('')}
                            ${p.itens.length > 2 ? `<div class="items-more">+${p.itens.length - 2} itens...</div>` : ''}
                        </div>
                        <div class="pedido-meta"><span class="delivery-type"><i class="fas ${deliveryIcon}"></i> ${p.tipo_entrega}</span><span class="pedido-total">${UtilsModule.formatCurrency(p.valor_total)}</span></div>
                    </div>
                    <div class="card-footer-pedido"><button class="btn-detalhes" data-action="details" data-id="${p.id}"><i class="fas fa-eye"></i> Ver Detalhes</button></div>
                </div>`;
        }).join('');
    };

    const getStatusButtons = (p) => {
        const createBtn = (newStatus, label, icon, cls) => `<button class="btn-status ${cls}" data-action="update-status" data-id="${p.id}" data-new-status="${newStatus}"><i class="fas fa-${icon}"></i> ${label}</button>`;
        const closeBtn = `<button class="btn-status btn-cancel" data-action="close-modal"><i class="fas fa-times"></i> Fechar</button>`;

        switch(p.status) {
            case 'pendente': return createBtn('confirmado', 'Confirmar', 'check', 'btn-confirm') + createBtn('cancelado', 'Cancelar', 'times', 'btn-cancel');
            case 'confirmado': return createBtn('pronto', 'Marcar Pronto', 'box-open', 'btn-ready') + createBtn('cancelado', 'Cancelar', 'times', 'btn-cancel');
            case 'em_preparo': return createBtn('pronto', 'Marcar Pronto', 'box-open', 'btn-ready') + createBtn('cancelado', 'Cancelar', 'times', 'btn-cancel');
            case 'pronto': return createBtn('entregue', 'Entregar', 'truck', 'btn-deliver') + createBtn('cancelado', 'Cancelar', 'times', 'btn-cancel');
            case 'entregue': 
            case 'cancelado': return closeBtn;
            default: return closeBtn;
        }
    };

    const renderModalDetails = (p) => {
        const body = UtilsModule.getElement(els.modalBody);
        if (!body) return;
        const statusColor = getStatusColor(p.status);
        currentEditingOrder = p;

        const canEdit = p.status !== 'entregue' && p.status !== 'cancelado';
        const editButtonHtml = canEdit ? `
            <button class="btn-edit-order" data-action="edit-order" 
                style="background: #ff5722; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; font-size: 15px; font-weight: 600; display: flex; align-items: center; gap: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.2);">
                <i class="fas fa-edit"></i> Editar Pedido
            </button>
        ` : '';

        let cancelReasonHtml = '';
        if (p.status === 'cancelado' && p.motivo_cancelamento) {
            cancelReasonHtml = `
                <div class="detail-section" style="background: #ffebee; border: 1px solid #ffcdd2; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <h4 style="color: #d32f2f; border-bottom: none; margin-bottom: 5px;"><i class="fas fa-exclamation-circle"></i> Pedido Cancelado</h4>
                    <p style="color: #b71c1c; margin: 0;"><strong>Motivo:</strong> ${UtilsModule.sanitize(p.motivo_cancelamento)}</p>
                </div>
            `;
        }

        body.innerHTML = `
            <div class="modal-details" id="view-mode-content">
                ${cancelReasonHtml}
                <div class="detail-header-actions" style="display:flex; justify-content:flex-end; margin-bottom:15px;">
                    ${editButtonHtml}
                </div>
                <div class="detail-section">
                    <h4><i class="fas fa-info-circle"></i> Informações</h4>
                    <div class="detail-grid">
                        <div><strong>Cliente:</strong> ${UtilsModule.sanitize(p.cliente_nome)}</div>
                        <div><strong>Telefone:</strong> ${UtilsModule.sanitize(p.telefone_cliente || 'N/A')}</div>
                        <div><strong>Data:</strong> ${UtilsModule.formatDateTime(p.data_pedido + ' ' + p.hora_pedido)}</div>
                        <div><strong>Status:</strong> <span class="badge status-${statusColor}">${p.status}</span></div>
                    </div>
                </div>
                <div class="detail-section">
                    <h4><i class="fas fa-utensils"></i> Itens</h4>
                    <div class="items-table-container">
                        <table class="items-table">
                            <thead><tr><th>Qtd</th><th>Item</th><th>Total</th></tr></thead>
                            <tbody>
                                ${p.itens.map(i => `
                                    <tr>
                                        <td style="width:50px; text-align:center;">${i.quantidade}x</td>
                                        <td>
                                            <strong>${UtilsModule.sanitize(i.nome_produto || i.nome)}</strong>
                                            ${i.descricao_produto ? `<br><small style="color:#666;">${UtilsModule.sanitize(i.descricao_produto)}</small>` : ''}
                                            ${i.observacoes ? `<br><small style="color:#d9534f;">Obs: ${UtilsModule.sanitize(i.observacoes)}</small>` : ''}
                                        </td>
                                        <td style="width:100px; text-align:right;">${UtilsModule.formatCurrency(i.subtotal)}</td>
                                    </tr>`).join('')}
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="detail-section">
                    <h4><i class="fas fa-map-marker-alt"></i> Entrega</h4>
                    <p><strong>Tipo:</strong> ${p.tipo_entrega}</p>
                    ${p.tipo_entrega === 'Delivery' ? `<p><strong>Endereço:</strong> ${UtilsModule.sanitize(p.endereco_entrega)}</p>` : ''}
                    <p><strong>Pagamento:</strong> ${p.metodo_pagamento}</p>
                </div>
                <div class="detail-section total-section"><h3>Total: ${UtilsModule.formatCurrency(p.valor_total)}</h3></div>
                ${p.observacoes ? `<div class="detail-section alert-obs"><i class="fas fa-comment"></i> ${UtilsModule.sanitize(p.observacoes)}</div>` : ''}
                
                <div class="modal-actions" style="display: flex; gap: 15px; justify-content: flex-end; margin-top: 20px;">
                    ${getStatusButtons(p)}
                </div>
            </div>
            <div id="edit-mode-content" style="display:none;"></div>
        `;
    };

    // --- AÇÕES PRINCIPAIS ---
    const loadPedidos = async () => {
        const grid = UtilsModule.getElement(els.grid);
        if(grid) grid.innerHTML = '<div class="loading"><i class="fas fa-spinner fa-spin"></i> Carregando...</div>';
        const res = await DataModule.getPedidos(state);
        if (res.sucesso) {
            renderPedidos(res.dados.pedidos);
            updateStats(res.dados.statusCounts);
            updatePagination(res.dados.currentPage, res.dados.totalPages);
        } else {
            renderPedidos([]);
            NotificationModule.show(res.mensagem, 'error');
        }
    };

    const openModal = async (id) => {
        const modal = UtilsModule.getElement(els.modal);
        const title = UtilsModule.getElement(els.modalId);
        const body = UtilsModule.getElement(els.modalBody);
        if(modal) {
            modal.classList.remove("show", "open", "active", "visible");
            modal.style.setProperty("display", "flex", "important");
            modal.setAttribute("aria-hidden", "false");
            if(title) title.textContent = id;
            if(body) body.innerHTML = '<div class="spinner">Carregando...</div>';
            const res = await DataModule.getPedidoDetalhes(id);
            if(res.sucesso) renderModalDetails(res.dados);
            else body.innerHTML = `<p class="error">${res.mensagem}</p>`;
        }
    };

    const openCancelModal = (id) => {
        pendingCancelId = id;
        document.getElementById('cancel-reason-text').value = ''; 
        document.getElementById('cancel-reason-modal').style.display = 'flex';
    };

    const confirmCancel = async () => {
        const reason = document.getElementById('cancel-reason-text').value.trim();
        if (!reason) {
            NotificationModule.show("Por favor, informe o motivo do cancelamento.", "warning");
            return;
        }
        if (!pendingCancelId) return;

        const btnConfirm = document.querySelector('button[data-action="confirm-cancel-submit"]');
        const originalText = btnConfirm.innerText;
        btnConfirm.innerText = "Processando...";
        btnConfirm.disabled = true;

        const res = await DataModule.updateStatus(pendingCancelId, 'cancelado', reason);
        
        btnConfirm.innerText = originalText;
        btnConfirm.disabled = false;

        if(res.sucesso) {
            NotificationModule.show("Pedido cancelado com sucesso!", "success");
            closeCancelModal();
            closeModal(); 
            loadPedidos(); 
        } else {
            NotificationModule.show(res.mensagem, "error");
        }
    };

    const updateStatus = async (id, status) => {
        if(!status || !confirm(`Mudar status para ${status.toUpperCase()}?`)) return;
        const res = await DataModule.updateStatus(id, status);
        if(res.sucesso) { 
            NotificationModule.show("Status atualizado!", "success"); 
            closeModal(); 
            loadPedidos(); 
        }
        else NotificationModule.show(res.mensagem, "error");
    };

    // --- EDIÇÃO ---
    const enableEditMode = async () => {
        const viewContent = document.getElementById('view-mode-content');
        const editContent = document.getElementById('edit-mode-content');
        if(!viewContent || !editContent || !currentEditingOrder) return;

        editContent.innerHTML = '<div class="spinner">Carregando produtos...</div>';
        viewContent.style.display = 'none';
        editContent.style.display = 'block';

        const res = await DataModule.getListaProdutos();
        if(!res.sucesso) {
            NotificationModule.show("Erro ao carregar produtos.", "error");
            viewContent.style.display = 'block';
            editContent.style.display = 'none';
            return;
        }

        const produtos = res.dados;
        editingItems = JSON.parse(JSON.stringify(currentEditingOrder.itens));
        renderEditForm(produtos);
    };

    const renderEditForm = (produtos) => {
        const editContent = document.getElementById('edit-mode-content');
        const options = produtos.map(p => `<option value="${p.id}" data-price="${p.preco_venda}" data-name="${p.nome}">${p.nome} - ${UtilsModule.formatCurrency(p.preco_venda)}</option>`).join('');

        editContent.innerHTML = `
            <div class="edit-header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; border-bottom:1px solid #eee; padding-bottom:10px;">
                <h3 style="margin:0; color:#333;">✏️ Editando Pedido #${currentEditingOrder.id}</h3>
                <button class="btn-cancel-edit" data-action="cancel-edit" style="background:#e0e0e0; color:#333; border:none; padding:8px 15px; border-radius:4px; font-weight:500; cursor:pointer;">Cancelar</button>
            </div>
            <div class="edit-add-item" style="background:#f8f9fa; padding:15px; margin-bottom:15px; border-radius:6px; border:1px solid #e9ecef;">
                <h5 style="margin-top:0; margin-bottom:10px; color:#555;">Adicionar Produto</h5>
                <div style="display:flex; gap:10px;">
                    <select id="new-item-select" style="flex:1; padding:10px; border:1px solid #ced4da; border-radius:4px;">
                        <option value="">Selecione um produto...</option>
                        ${options}
                    </select>
                    <input type="number" id="new-item-qtd" value="1" min="0.5" step="0.5" style="width:80px; padding:10px; border:1px solid #ced4da; border-radius:4px; text-align:center;">
                    <button data-action="add-item-edit" style="background:#28a745; color:white; border:none; padding:10px 20px; border-radius:4px; cursor:pointer; font-weight:bold;">
                        <i class="fas fa-plus"></i> Adicionar
                    </button>
                </div>
            </div>
            <div class="edit-items-list" style="max-height:300px; overflow-y:auto; border:1px solid #eee; border-radius:4px;">
                <table class="items-table" style="width:100%; border-collapse:collapse;">
                    <thead style="background:#f1f1f1; position:sticky; top:0;">
                        <tr><th style="padding:10px; text-align:left;">Item</th><th style="padding:10px; text-align:center;">Qtd</th><th style="padding:10px; text-align:right;">Subtotal</th><th style="padding:10px; text-align:center;">Ação</th></tr>
                    </thead>
                    <tbody id="edit-items-tbody">
                        ${renderEditRows()}
                    </tbody>
                </table>
            </div>
            <div class="edit-obs" style="margin-top:15px;">
                <label style="font-weight:600; color:#555;">Observações do Pedido:</label>
                <textarea id="edit-order-obs" style="width:100%; height:80px; padding:10px; border:1px solid #ced4da; border-radius:4px; margin-top:5px; resize:vertical;">${currentEditingOrder.observacoes || ''}</textarea>
            </div>
            <div class="edit-footer" style="margin-top:20px; padding-top:15px; border-top:2px solid #eee; display:flex; justify-content:space-between; align-items:center;">
                <h3 id="edit-total-display" style="margin:0; color:#333; font-size:1.4em;">Total: ${UtilsModule.formatCurrency(calculateEditTotal())}</h3>
                <button data-action="save-edit" style="background:#ff5722; color:white; border:none; padding:12px 25px; border-radius:5px; font-size:16px; font-weight:600; cursor:pointer; box-shadow:0 2px 5px rgba(0,0,0,0.2);">
                    <i class="fas fa-save"></i> Salvar Alterações
                </button>
            </div>
        `;
    };

    const renderEditRows = () => {
        return editingItems.map((item, index) => `
            <tr style="border-bottom:1px solid #eee;">
                <td style="padding:10px;">${UtilsModule.sanitize(item.nome_produto || item.nome)}</td>
                <td style="padding:10px; text-align:center;">
                    <input type="number" value="${item.quantidade}" min="0.1" step="0.1" 
                        data-action="update-item-qtd" data-index="${index}"
                        style="width:60px; padding:5px; text-align:center; border:1px solid #ddd; border-radius:3px;">
                </td>
                <td style="padding:10px; text-align:right;">${UtilsModule.formatCurrency(item.preco_unitario * item.quantidade)}</td>
                <td style="padding:10px; text-align:center;">
                    <button data-action="remove-item-edit" data-index="${index}" style="color:#dc3545; border:none; background:none; cursor:pointer; font-size:1.1em;" title="Remover">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </td>
            </tr>
        `).join('');
    };

    const calculateEditTotal = () => {
        return editingItems.reduce((acc, item) => acc + (item.preco_unitario * item.quantidade), 0);
    };

    const _cancelEdit = () => {
        document.getElementById('view-mode-content').style.display = 'block';
        document.getElementById('edit-mode-content').style.display = 'none';
    };

    const _addItemToEdit = () => {
        const select = document.getElementById('new-item-select');
        const qtdInput = document.getElementById('new-item-qtd');
        const option = select.options[select.selectedIndex];
        if(!select.value) return alert("Selecione um produto!");
        const newItem = {
            id_produto: select.value,
            nome_produto: option.dataset.name,
            quantidade: parseFloat(qtdInput.value),
            preco_unitario: parseFloat(option.dataset.price),
            subtotal: parseFloat(qtdInput.value) * parseFloat(option.dataset.price)
        };
        editingItems.push(newItem);
        document.getElementById('edit-items-tbody').innerHTML = renderEditRows();
        document.getElementById('edit-total-display').textContent = `Total: ${UtilsModule.formatCurrency(calculateEditTotal())}`;
        select.value = ""; qtdInput.value = "1";
    };

    const _removeItemFromEdit = (index) => {
        editingItems.splice(index, 1);
        document.getElementById('edit-items-tbody').innerHTML = renderEditRows();
        document.getElementById('edit-total-display').textContent = `Total: ${UtilsModule.formatCurrency(calculateEditTotal())}`;
    };

    const _updateItemQtd = (index, newQtd) => {
        if(newQtd <= 0) return;
        editingItems[index].quantidade = parseFloat(newQtd);
        editingItems[index].subtotal = editingItems[index].quantidade * editingItems[index].preco_unitario;
        document.getElementById('edit-items-tbody').innerHTML = renderEditRows();
        document.getElementById('edit-total-display').textContent = `Total: ${UtilsModule.formatCurrency(calculateEditTotal())}`;
    };

    const _saveEdit = async () => {
        if(!confirm("Salvar alterações no pedido?")) return;
        const obs = document.getElementById('edit-order-obs').value;
        const res = await DataModule.salvarEdicao(currentEditingOrder.id, editingItems, obs);
        if(res.sucesso) {
            NotificationModule.show("Pedido atualizado!", "success");
            document.getElementById('pedido-details-modal').style.display = 'none';
            loadPedidos();
        } else {
            NotificationModule.show(res.mensagem, "error");
        }
    };

    const handleLogout = async () => { if(!confirm("Sair do sistema?")) return; await DataModule.logout(); window.location.href = 'login.php'; };

    return {
        state, els, loadPedidos, renderModalDetails,
        setFilter: (f) => { state.filter = f; state.page = 1; },
        setSearch: (s) => { state.search = s; state.page = 1; },
        setSort: (s) => { state.sort = s; },
        setPage: (p) => { state.page = p; },
        enableEditMode,
        _cancelEdit, _addItemToEdit, _removeItemFromEdit, _updateItemQtd, _saveEdit,
        openModal, closeModal, updateStatus, handleLogout,
        openCancelModal, closeCancelModal, confirmCancel
    };
})();

// ==================== 6. POLLING MODULE ====================
const PollingModule = (() => {
    let interval = null;
    const start = () => { if (interval) return; interval = setInterval(check, 5000); };
    const check = async () => {
        const res = await DataModule.getStats();
        if (res.sucesso && res.dados) {
            const total = Object.values(res.dados).reduce((a,b) => parseInt(a)+parseInt(b), 0);
            const last = DataModule.getLastTotal();
            if (last > 0 && total > last) { 
                NotificationModule.notifyNewOrder(); 
                UIModule.loadPedidos(); 
            }
            DataModule.setLastTotal(total);
        }
    };
    return { start, stop: () => clearInterval(interval) };
})();

// ==================== 7. APP CONTROLLER ====================
const App = (() => {
    const init = () => {
        UtilsModule.initAppData();
        UtilsModule.updateClock('current-time');
        setInterval(() => UtilsModule.updateClock('current-time'), 1000);
        bindEvents();
        UIModule.loadPedidos();
        PollingModule.start();
    };

    const bindEvents = () => {
        const filterContainer = UtilsModule.getElement(UIModule.els.filterContainer);
        if (filterContainer) {
            filterContainer.addEventListener('click', (e) => {
                const btn = e.target.closest('.filtro-btn');
                if (!btn) return;
                e.preventDefault();
                const filter = btn.dataset.filter;
                const allBtns = filterContainer.querySelectorAll('.filtro-btn');
                allBtns.forEach(b => { b.classList.remove('active'); b.setAttribute('aria-pressed', 'false'); });
                btn.classList.add('active'); btn.setAttribute('aria-pressed', 'true');
                UIModule.setFilter(filter); UIModule.loadPedidos();
            });
        }

        const searchInput = UtilsModule.getElement(UIModule.els.search);
        if(searchInput) {
            searchInput.addEventListener('input', UtilsModule.debounce((e) => {
                UIModule.setSearch(e.target.value.trim()); UIModule.loadPedidos();
                const clearBtn = UtilsModule.getElement(UIModule.els.clearSearch);
                if(clearBtn) clearBtn.style.display = e.target.value ? 'block' : 'none';
            }, 750));
        }

        const clearBtn = UtilsModule.getElement(UIModule.els.clearSearch);
        if(clearBtn) {
            clearBtn.addEventListener('click', () => {
                const input = UtilsModule.getElement(UIModule.els.search);
                if(input) input.value = ''; UIModule.setSearch(''); UIModule.loadPedidos(); clearBtn.style.display = 'none';
            });
        }

        const sortSel = document.querySelector('#sort-select');
        if(sortSel) { sortSel.addEventListener('change', (e) => { UIModule.setSort(e.target.value); UIModule.loadPedidos(); }); }

        const prev = UtilsModule.getElement(UIModule.els.prev);
        const next = UtilsModule.getElement(UIModule.els.next);
        if(prev) prev.addEventListener('click', () => { if(UIModule.state.page > 1) { UIModule.setPage(UIModule.state.page - 1); UIModule.loadPedidos(); } });
        if(next) next.addEventListener('click', () => { if(UIModule.state.page < UIModule.state.totalPages) { UIModule.setPage(UIModule.state.page + 1); UIModule.loadPedidos(); } });

        document.addEventListener('click', async (e) => {
            const btn = e.target.closest('button');
            if(!btn) return;
            const action = btn.dataset.action;
            const id = btn.dataset.id;

            if (action === 'details') UIModule.openModal(id);
            else if (action === 'close-modal') UIModule.closeModal();
            else if (action === 'update-status') {
                const newStatus = btn.dataset.newStatus;
                if (newStatus === 'cancelado') {
                    UIModule.openCancelModal(id);
                } else {
                    UIModule.updateStatus(id, newStatus);
                }
            }
            else if (action === 'logout') UIModule.handleLogout();
            else if (action === 'edit-order') UIModule.enableEditMode();
            else if (action === 'cancel-edit') UIModule._cancelEdit();
            else if (action === 'add-item-edit') UIModule._addItemToEdit();
            else if (action === 'save-edit') UIModule._saveEdit();
            else if (action === 'remove-item-edit') UIModule._removeItemFromEdit(btn.dataset.index);
            else if (action === 'close-cancel-modal') UIModule.closeCancelModal();
            else if (action === 'confirm-cancel-submit') UIModule.confirmCancel();
        });

        document.addEventListener('change', (e) => {
            if (e.target.matches('input[data-action="update-item-qtd"]')) {
                UIModule._updateItemQtd(e.target.dataset.index, e.target.value);
            }
        });

        const modal = UtilsModule.getElement(UIModule.els.modal);
        if(modal) { modal.addEventListener('click', (e) => { if(e.target === modal) UIModule.closeModal(); }); }
    };

    return { init };
})();

// ==================== 8. FUNÇÃO DE ÁUDIO (GLOBAL) ====================
function tocarNotificacaoPedido() {
    try {
        const AudioContext = window.AudioContext || window.webkitAudioContext;
        if (!AudioContext) return; 

        const audioCtx = new AudioContext();
        const playTone = (freq, type, startTime, duration) => {
            const osc = audioCtx.createOscillator();
            const gain = audioCtx.createGain();
            osc.type = type;
            osc.frequency.value = freq;
            osc.connect(gain);
            gain.connect(audioCtx.destination);
            osc.start(startTime);
            gain.gain.setValueAtTime(0, startTime);
            gain.gain.linearRampToValueAtTime(0.5, startTime + 0.05);
            gain.gain.exponentialRampToValueAtTime(0.001, startTime + duration);
            osc.stop(startTime + duration);
        };

        const now = audioCtx.currentTime;
        playTone(660, 'sine', now, 0.6);
        playTone(550, 'sine', now + 0.2, 0.8);

        setTimeout(() => {
            if ('speechSynthesis' in window) {
                const msg = new SpeechSynthesisUtterance();
                msg.text = "Atenção!!!: Novo pedido da Web";
                msg.lang = 'pt-BR';
                msg.rate = 1.1;
                const voices = window.speechSynthesis.getVoices();
                const voice = voices.find(v => v.lang === 'pt-BR' && v.name.includes('Google'));
                if (voice) msg.voice = voice;
                window.speechSynthesis.speak(msg);
            }
        }, 1000);
    } catch (e) {
        console.warn("Erro ao tocar som:", e);
    }
}

// ==================== 9. INICIALIZAÇÃO ====================
document.addEventListener("DOMContentLoaded", () => {
    const modal = document.querySelector("#pedido-details-modal");
    if (modal) {
        modal.classList.remove("show", "open", "active", "visible");
        modal.style.setProperty("display", "none", "important");
        modal.setAttribute("aria-hidden", "true");
    }
    App.init();
});