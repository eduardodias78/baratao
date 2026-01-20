/**
 * BARATÃO ASSADOS - HISTÓRICO DE PEDIDOS
 * Versão: 20.2 - Correção de Totais e Navegação
 */

const HistoricoPedidos = (() => {
    "use strict";

    const AppData = {
        csrfToken: document.getElementById('app-data')?.dataset.csrfToken || ''
    };

    const CONFIG = { ITEMS_PER_PAGE: 5 };
    
    let allOrders = [];
    let filteredOrders = [];
    let currentPage = 1;
    let currentFilter = 'all';
    let currentSearch = '';

    const el = {
        ordersList: document.getElementById('ordersList'),
        searchInput: document.getElementById('searchInput'),
        pagination: document.getElementById('paginationControls'),
        prevPage: document.getElementById('prevPage'),
        nextPage: document.getElementById('nextPage'),
        pageInfo: document.getElementById('pageInfo'),
        modalDetails: document.getElementById('modalOrderDetails'),
        modalContent: document.getElementById('orderDetailsContent'),
        totalOrders: document.getElementById('totalOrders'),
        totalSpent: document.getElementById('totalSpent'),
        countAll: document.getElementById('countAll'),
        countPending: document.getElementById('countPending'),
        countConfirmed: document.getElementById('countConfirmed'),
        countDelivered: document.getElementById('countDelivered')
    };

    const init = () => {
        loadOrders();
        setupListeners();
    };

    const setupListeners = () => {
        document.querySelectorAll('.status-tab').forEach(btn => {
            btn.addEventListener('click', (e) => {
                document.querySelectorAll('.status-tab').forEach(b => b.classList.remove('active'));
                e.currentTarget.classList.add('active');
                currentFilter = e.currentTarget.dataset.filter;
                currentPage = 1;
                filterOrders();
            });
        });

        if(el.searchInput) {
            el.searchInput.addEventListener('input', debounce((e) => {
                currentSearch = e.target.value.toLowerCase();
                currentPage = 1;
                filterOrders();
            }, 300));
        }

        if(el.prevPage) el.prevPage.addEventListener('click', () => changePage(-1));
        if(el.nextPage) el.nextPage.addEventListener('click', () => changePage(1));

        document.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-action]');
            if (!btn) return;
            const action = btn.dataset.action;
            
            if (action === 'show-order-details') showOrderDetails(btn.dataset.orderId);
            if (action === 'close-order-modal') closeModal();
            if (action === 'go-to-menu') window.location.href = 'cardapio.php';
            // Ação 'navigate-back' removida pois agora é um link direto no HTML
        });
    };

    const loadOrders = async () => {
        try {
            const response = await fetch('api/historico_pedidos.php');
            const json = await response.json();

            if (json.sucesso) {
                allOrders = json.dados;
                // CRÍTICO: Chama a atualização dos totais assim que os dados chegam
                updateStats(); 
                filterOrders();
            } else {
                el.ordersList.innerHTML = `<div class="empty-state"><i class="fas fa-exclamation-circle"></i><h3>${json.mensagem}</h3></div>`;
            }
        } catch (error) {
            console.error('Erro:', error);
            el.ordersList.innerHTML = `<div class="empty-state"><i class="fas fa-wifi"></i><h3>Erro de conexão</h3></div>`;
        }
    };

    const filterOrders = () => {
        filteredOrders = allOrders.filter(order => {
            const statusNormalizado = order.status.toLowerCase();
            const matchStatus = currentFilter === 'all' || statusNormalizado === currentFilter;
            const matchSearch = order.id.toString().includes(currentSearch);
            return matchStatus && matchSearch;
        });
        renderOrders();
        updatePagination();
    };

    const renderOrders = () => {
        const start = (currentPage - 1) * CONFIG.ITEMS_PER_PAGE;
        const end = start + CONFIG.ITEMS_PER_PAGE;
        const pageOrders = filteredOrders.slice(start, end);

        if (pageOrders.length === 0) {
            el.ordersList.innerHTML = `
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>Nenhum pedido encontrado</h3>
                    <button class="btn-card" data-action="go-to-menu">Ver Cardápio</button>
                </div>`;
            return;
        }

        el.ordersList.innerHTML = pageOrders.map(order => {
            const statusMap = {
                'pendente': { icon: 'fa-clock', text: 'Pendente', class: 'status-pending' },
                'confirmado': { icon: 'fa-check-circle', text: 'Confirmado', class: 'status-confirmed' },
                'entregue': { icon: 'fa-truck', text: 'Entregue', class: 'status-delivered' },
                'pronto': { icon: 'fa-box-open', text: 'Pronto', class: 'status-confirmed' },
                'cancelado': { icon: 'fa-times-circle', text: 'Cancelado', class: 'status-cancelled' }
            };
            const st = statusMap[order.status] || statusMap['pendente'];

            return `
            <div class="order-card">
                <div class="order-header">
                    <span class="order-id">#${order.id}</span>
                    <span class="order-date">${formatDateTime(order.date)}</span>
                </div>
                <div class="order-body">
                    <div class="order-status ${st.class}">
                        <i class="fas ${st.icon}"></i> ${st.text}
                    </div>
                    <div class="order-summary">
                        <p>Total: <strong>${formatCurrency(order.total)}</strong></p>
                        <p>${order.items.length} itens</p>
                    </div>
                </div>
                <div class="order-actions">
                    <button class="btn-details" data-action="show-order-details" data-order-id="${order.id}">
                        <i class="fas fa-info-circle"></i> Detalhes
                    </button>
                </div>
            </div>`;
        }).join('');
    };

    const showOrderDetails = (id) => {
        const order = allOrders.find(o => o.id.toString() === id.toString());
        if (!order) return;

        const itemsHtml = order.items.map(item => `
            <li>
                <span>${item.qtd}x ${item.name} <small style="color:#666">${item.obs ? '('+item.obs+')' : ''}</small></span>
                <span>${formatCurrency(item.price * item.qtd)}</span>
            </li>
        `).join('');

        el.modalContent.innerHTML = `
            <div class="detail-group"><span class="detail-label">Pedido:</span> <span class="detail-value">#${order.id}</span></div>
            <div class="detail-group"><span class="detail-label">Endereço:</span> <span class="detail-value">${order.address || 'Retirada'}</span></div>
            <div class="detail-group"><span class="detail-label">Pagamento:</span> <span class="detail-value">${order.payment}</span></div>
            <hr style="margin: 15px 0; border: 0; border-top: 1px solid #eee;">
            <h4>Itens:</h4>
            <ul class="order-items-list">${itemsHtml}</ul>
            <div class="detail-group" style="margin-top:15px; font-size:1.2em;">
                <span class="detail-label">Total:</span> 
                <span class="detail-value" style="color:var(--color-primary)">${formatCurrency(order.total)}</span>
            </div>
        `;
        el.modalDetails.style.display = 'flex';
    };

    const closeModal = () => el.modalDetails.style.display = 'none';

    // --- CÁLCULO DE TOTAIS ---
    const updateStats = () => {
        // Quantidade total de pedidos
        el.totalOrders.textContent = allOrders.length;
        
        // Soma do valor total de todos os pedidos (exceto cancelados, opcional)
        // Aqui estou somando TUDO. Se quiser excluir cancelados, adicione um filter antes do reduce.
        const total = allOrders.reduce((acc, o) => acc + parseFloat(o.total), 0);
        el.totalSpent.textContent = formatCurrency(total);

        // Contadores das abas
        el.countAll.textContent = allOrders.length;
        el.countPending.textContent = allOrders.filter(o => o.status === 'pendente').length;
        el.countConfirmed.textContent = allOrders.filter(o => o.status === 'confirmado' || o.status === 'pronto').length;
        el.countDelivered.textContent = allOrders.filter(o => o.status === 'entregue').length;
    };

    const updatePagination = () => {
        const totalPages = Math.ceil(filteredOrders.length / CONFIG.ITEMS_PER_PAGE);
        el.pagination.style.display = totalPages > 1 ? 'flex' : 'none';
        el.pageInfo.textContent = `Página ${currentPage} de ${totalPages}`;
        el.prevPage.disabled = currentPage === 1;
        el.nextPage.disabled = currentPage === totalPages;
    };

    const changePage = (delta) => {
        currentPage += delta;
        renderOrders();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    const formatCurrency = (val) => new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(val);
    
    const formatDateTime = (dateStr) => {
        const d = new Date(dateStr);
        return d.toLocaleDateString('pt-BR') + ' às ' + d.toLocaleTimeString('pt-BR', {hour: '2-digit', minute:'2-digit'});
    };

    const debounce = (func, wait) => {
        let timeout;
        return function(...args) {
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(this, args), wait);
        };
    };

    return { init };
})();

document.addEventListener('DOMContentLoaded', HistoricoPedidos.init);