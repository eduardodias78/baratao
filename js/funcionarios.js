/**
 * Painel de Funcionários - Baratão Assados
 *
 * Este arquivo JavaScript gerencia a interface do usuário, a comunicação com a API,
 * as notificações em tempo real e a lógica de negócios para o painel de funcionários.
 * Utiliza um sistema de módulos para organização e um logger integrado para depuração.
 *
 * IMPORTANTE: O arquivo `js/logger.js` DEVE ser incluído no HTML ANTES deste script.
 * Ele deve expor a classe Logger globalmente (ex: `window.Logger = Logger;`).
 *
 * Autor: Eduardo Dias Pereira
 * Data: 11/01/2026
 * Versão: 1.4.0
 */

"use strict";

// ==================== CLASSE LOGGER DE FALLBACK ====================
class LoggerFallback {
    constructor(prefix = '') {
        this.prefix = prefix;
    }

    _log(level, ...args) {
        const timestamp = new Date().toLocaleTimeString('pt-BR');
        const prefixedArgs = this.prefix 
            ? [`[${timestamp}] [${level.toUpperCase()}] [${this.prefix}]`, ...args] 
            : [`[${timestamp}] [${level.toUpperCase()}]`, ...args];
        
        if (console[level]) {
            console[level](...prefixedArgs);
        } else {
            console.log(...prefixedArgs);
        }
    }

    debug(...args) { this._log('debug', ...args); }
    info(...args) { this._log('info', ...args); }
    warn(...args) { this._log('warn', ...args); }
    error(...args) { this._log('error', ...args); }
    critical(...args) { this._log('critical', ...args); }

    extend(module) {
        const newPrefix = this.prefix ? `${this.prefix}.${module}` : module;
        return new LoggerFallback(newPrefix);
    }
}

// ==================== CONFIGURAÇÃO DO LOGGER ====================
const appLogger = window.Logger || new LoggerFallback();

// ==================== MÓDULO DE UTILITÁRIOS ====================
const UtilsModule = (() => {
    const logger = appLogger.extend('UtilsModule');
    let appData = {}; // Para armazenar os data-attributes

    /**
     * Inicializa os dados da aplicação lendo os data-attributes do elemento #app-data.
     */
    const initAppData = () => {
        try {
            const appDataElement = getElement('#app-data');
            if (appDataElement) {
                appData = {
                    userName: appDataElement.dataset.userName || 'Funcionário',
                    userId: appDataElement.dataset.userId || '0',
                    userTipo: appDataElement.dataset.userTipo || 'Funcionario',
                    csrfToken: appDataElement.dataset.csrfToken || '',
                    devMode: appDataElement.dataset.devMode === 'true'
                };
                logger.debug('Dados da aplicação carregados:', appData);
            } else {
                logger.warn('Elemento #app-data não encontrado. Dados da aplicação podem estar incompletos.');
            }
        } catch (error) {
            logger.error('Erro ao inicializar dados da aplicação:', error);
        }
    };

    /**
     * Retorna o token CSRF.
     * @returns {string} O token CSRF.
     */
    const getCsrfToken = () => appData.csrfToken;

    /**
     * Sanitiza uma string para prevenir ataques XSS.
     * @param {string} text - O texto a ser sanitizado.
     * @returns {string} O texto sanitizado.
     */
    const sanitizeText = (text) => {
        try {
            const div = document.createElement("div");
            div.textContent = text;
            return div.innerHTML;
        } catch (error) {
            logger.error('Erro ao sanitizar texto:', error);
            return '';
        }
    };

    /**
     * Formata um valor numérico para o formato de moeda brasileira.
     * @param {number} value - O valor a ser formatado.
     * @returns {string} O valor formatado (ex: "R$ 10,50").
     */
    const formatCurrency = (value) => {
        try {
            return new Intl.NumberFormat("pt-BR", {
                style: "currency",
                currency: "BRL",
            }).format(value);
        } catch (error) {
            logger.error('Erro ao formatar moeda:', error);
            return `R$ 0,00`;
        }
    };

    /**
     * Formata uma string de data/hora (YYYY-MM-DD HH:MM:SS) para DD/MM/YYYY HH:MM.
     * @param {string} isoDateTime - A string de data/hora no formato ISO.
     * @returns {string} A data/hora formatada.
     */
    const formatDateTime = (isoDateTime) => {
        try {
            if (!isoDateTime) return '';
            const date = new Date(isoDateTime);
            if (isNaN(date.getTime())) {
                logger.warn(`Data/hora inválida para formatação: ${isoDateTime}`);
                return isoDateTime;
            }
            return date.toLocaleDateString("pt-BR", {
                day: "2-digit",
                month: "2-digit",
                year: "numeric",
                hour: "2-digit",
                minute: "2-digit",
            });
        } catch (error) {
            logger.error('Erro ao formatar data/hora:', error);
            return isoDateTime;
        }
    };

    /**
     * Retorna o primeiro elemento do DOM que corresponde ao seletor CSS.
     * @param {string} selector - O seletor CSS.
     * @returns {Element|null} O elemento encontrado ou null.
     */
    const getElement = (selector) => {
        try {
            return document.querySelector(selector);
        } catch (error) {
            logger.error(`Erro ao obter elemento com seletor ${selector}:`, error);
            return null;
        }
    };

    /**
     * Retorna todos os elementos do DOM que correspondem ao seletor CSS.
     * @param {string} selector - O seletor CSS.
     * @returns {NodeListOf<Element>} Uma NodeList de elementos.
     */
    const getAllElements = (selector) => {
        try {
            return document.querySelectorAll(selector);
        } catch (error) {
            logger.error(`Erro ao obter todos os elementos com seletor ${selector}:`, error);
            return [];
        }
    };

    /**
     * Cria um elemento DOM com atributos e conteúdo.
     * @param {string} tag - A tag HTML do elemento (ex: 'div', 'button').
     * @param {Object} [attributes={}] - Um objeto com os atributos a serem definidos.
     * @param {string} [content=''] - O conteúdo HTML interno do elemento.
     * @returns {Element} O elemento DOM criado.
     */
    const createElement = (tag, attributes = {}, content = "") => {
        try {
            const element = document.createElement(tag);

            Object.entries(attributes).forEach(([key, value]) => {
                if (key === "className") {
                    element.className = value;
                } else if (key === "dataset") {
                    Object.entries(value).forEach(([dataKey, dataValue]) => {
                        element.dataset[dataKey] = dataValue;
                    });
                } else {
                    element.setAttribute(key, value);
                }
            });

            if (content) {
                element.innerHTML = content;
            }
            return element;
        } catch (error) {
            logger.error(`Erro ao criar elemento <${tag}>:`, error);
            return document.createElement(tag); // Retorna um elemento básico como fallback
        }
    };

    /**
     * Cria uma função com debounce, que atrasa a execução da função até que um certo tempo
     * tenha passado sem que ela seja chamada novamente.
     * @param {Function} func - A função a ser executada.
     * @param {number} wait - O tempo de espera em milissegundos.
     * @returns {Function} A função com debounce.
     */
    const debounce = (func, wait) => {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    };

    /**
     * Atualiza o relógio na interface.
     * @param {string} elementId - ID do elemento onde a hora será exibida.
     */
    const updateClock = (elementId) => {
        try {
            const timeElement = getElement(`#${elementId}`);
            if (timeElement) {
                const now = new Date();
                const hours = String(now.getHours()).padStart(2, "0");
                const minutes = String(now.getMinutes()).padStart(2, "0");
                timeElement.textContent = `${hours}:${minutes}`;
            }
        } catch (error) {
            logger.error('Erro ao atualizar relógio:', error);
        }
    };

    return {
        initAppData,
        getCsrfToken,
        sanitizeText,
        formatCurrency,
        formatDateTime,
        getElement,
        getAllElements,
        createElement,
        debounce,
        updateClock,
        appData // Expor para acesso direto se necessário
    };
})();

// ==================== MÓDULO DE DADOS ====================
const DataModule = (() => {
    const logger = appLogger.extend('DataModule');

    const CONFIG = {
        API_BASE_URL: "funcionarios.php", // Endpoint da API para pedidos (o próprio funcionarios.php)
        CACHE_EXPIRATION_SECONDS: 30, // Cache expira em 30 segundos
    };

    let _cache = {
        orders: null,
        stats: null,
        timestamp: null,
        lastTotalOrders: 0 // Para detectar novos pedidos
    };

    /**
     * Verifica se o cache está válido.
     * @param {string} cacheKey - Chave do cache a ser verificada ('orders', 'stats').
     * @returns {boolean} True se o cache estiver válido, false caso contrário.
     */
    const isCacheValid = (cacheKey) => {
        if (!_cache.timestamp || !_cache[cacheKey]) return false;
        const now = new Date().getTime();
        const cacheTime = new Date(_cache.timestamp).getTime();
        return (now - cacheTime) < (CONFIG.CACHE_EXPIRATION_SECONDS * 1000);
    };

    /**
     * Limpa o cache para uma chave específica ou todo o cache.
     * @param {string} [key] - Chave do cache a ser limpa ('orders', 'stats'). Se vazio, limpa tudo.
     */
    const clearCache = (key) => {
        if (key && _cache.hasOwnProperty(key)) {
            _cache[key] = null;
            logger.debug(`Cache '${key}' limpo.`);
        } else if (!key) {
            _cache.orders = null;
            _cache.stats = null;
            _cache.timestamp = null;
            logger.debug('Todo o cache limpo.');
        }
    };

    /**
     * Busca dados da API com cache.
     * @param {string} action - Ação da API (e.g., 'getPedidos', 'getStats').
     * @param {Object} params - Parâmetros da requisição.
     * @param {boolean} forceRefresh - Força a busca na API, ignorando o cache.
     * @returns {Promise<Object>} Dados da API.
     */
    const fetchData = async (action, params = {}, forceRefresh = false) => {
        const cacheKey = action === 'getPedidos' ? 'orders' : (action === 'getStats' ? 'stats' : null);

        if (cacheKey && !forceRefresh && isCacheValid(cacheKey)) {
            logger.debug(`Retornando dados de ${action} do cache.`);
            return { sucesso: true, dados: _cache[cacheKey] };
        }

        // Correção: Usar POST para todas as ações da API para consistência e segurança (CSRF)
        // O PHP espera 'action' no POST, não na query string.
        const formData = new FormData();
        formData.append('action', action);
        for (const key in params) {
            formData.append(key, params[key]);
        }
        formData.append('csrf_token', UtilsModule.getCsrfToken()); // Adiciona CSRF token

        try {
            const response = await fetch(CONFIG.API_BASE_URL, {
                method: 'POST',
                body: formData,
            });

            if (!response.ok) {
                throw new Error(`Erro HTTP: ${response.status} - ${response.statusText}`);
            }
            const result = await response.json();

            if (result.sucesso && cacheKey) {
                _cache[cacheKey] = result.dados;
                _cache.timestamp = new Date().toISOString();
                logger.debug(`Cache de ${action} atualizado.`);
            }
            return result;
        } catch (error) {
            logger.error(`Erro ao buscar dados da API (${action}):`, error);
            NotificationModule.show("Erro ao carregar dados. Tente novamente.", NotificationModule.TYPES.ERROR);
            return { sucesso: false, mensagem: "Erro de comunicação com o servidor." };
        }
    };

    /**
     * Envia dados para a API (POST).
     * @param {string} action - Ação da API.
     * @param {Object} data - Dados a serem enviados.
     * @param {string} csrfToken - Token CSRF para segurança.
     * @returns {Promise<Object>} Resposta da API.
     */
    const postData = async (action, data = {}, csrfToken) => {
        const formData = new FormData();
        formData.append('action', action);
        for (const key in data) {
            formData.append(key, data[key]);
        }
        formData.append('csrf_token', csrfToken);

        try {
            const response = await fetch(CONFIG.API_BASE_URL, {
                method: 'POST',
                body: formData,
            });

            if (!response.ok) {
                throw new Error(`Erro HTTP: ${response.status} - ${response.statusText}`);
            }
            const result = await response.json();
            if (result.sucesso) {
                clearCache(); // Limpa o cache após qualquer alteração de dados
            }
            return result;
        } catch (error) {
            logger.error(`Erro ao enviar dados para a API (${action}):`, error);
            NotificationModule.show("Erro de comunicação com o servidor.", NotificationModule.TYPES.ERROR);
            return { sucesso: false, mensagem: "Erro de comunicação com o servidor." };
        }
    };

    return {
        getPedidos: (params, forceRefresh = false) => fetchData('getPedidos', params, forceRefresh),
        getPedidoDetalhes: (id) => fetchData('getPedidoDetalhes', { id_pedido: id }), // Correção: Parâmetro esperado é id_pedido
        getStats: () => fetchData('getStats'),
        updateStatusPedido: (id, newStatus, csrfToken) => postData('updateStatusPedido', { id_pedido: id, new_status: newStatus }, csrfToken), // Correção: Parâmetros esperados
        logout: (csrfToken) => postData('logout', {}, csrfToken),
        clearCache,
        get lastTotalOrders() { return _cache.lastTotalOrders; },
        set lastTotalOrders(count) { _cache.lastTotalOrders = count; }
    };
})();

// ==================== MÓDULO DE NOTIFICAÇÕES ====================
const NotificationModule = (() => {
    const logger = appLogger.extend('NotificationModule');

    const NOTIFICATION_TYPES = {
        SUCCESS: "success",
        ERROR: "error",
        INFO: "info",
        WARNING: "warning",
    };

    let notificationQueue = [];
    let isProcessingQueue = false;

    const NEW_ORDER_SOUND_PATH = 'assets/new_order_alert.mp3'; // Caminho para o arquivo de áudio

    /**
     * Processa a fila de notificações para exibir uma por vez.
     */
    const _processQueue = () => {
        if (notificationQueue.length === 0 || isProcessingQueue) {
            return;
        }

        isProcessingQueue = true;
        const { message, type, duration } = notificationQueue.shift();
        _showNotification(message, type, duration);
    };

    /**
     * Exibe uma notificação na tela.
     * @param {string} message - A mensagem da notificação.
     * @param {string} type - O tipo da notificação (success, error, info, warning).
     * @param {number} duration - Duração em milissegundos.
     */
    const _showNotification = (message, type = NOTIFICATION_TYPES.INFO, duration = 5000) => {
        try {
            const notificationArea = UtilsModule.getElement("#notificationArea");
            if (!notificationArea) {
                logger.warn('Área de notificação #notificationArea não encontrada. Não é possível exibir a notificação.');
                isProcessingQueue = false;
                _processQueue();
                return;
            }

            logger.debug(`Exibindo notificação: Tipo=${type}, Mensagem="${message}"`);

            const notification = UtilsModule.createElement(
                "div", {
                    className: `notification notification--${type}`,
                    "aria-live": "polite",
                    role: "status"
                },
                `<div class="notification__content"><i class="notification__icon ${_getIconForType(type)}"></i><span class="notification__message">${UtilsModule.sanitizeText(message)}</span></div>`
            );

            notificationArea.appendChild(notification);

            // Força o reflow para garantir que a transição CSS funcione
            void notification.offsetWidth;

            notification.classList.add("notification--visible");

            setTimeout(() => {
                notification.classList.remove("notification--visible");
                notification.classList.add("notification--removing");
                setTimeout(() => {
                    notification.remove();
                    isProcessingQueue = false;
                    _processQueue(); // Processa a próxima notificação na fila
                }, 300); // Corresponde à duração da transição CSS
            }, duration);
        } catch (error) {
            logger.error('Erro ao exibir notificação:', error);
            isProcessingQueue = false;
            _processQueue();
        }
    };

    /**
     * Adiciona uma notificação à fila.
     * @param {string} message - A mensagem da notificação.
     * @param {string} type - O tipo da notificação.
     * @param {number} duration - Duração em milissegundos.
     */
    const show = (message, type, duration) => {
        notificationQueue.push({ message, type, duration });
        _processQueue();
    };

    /**
     * Retorna o ícone Font Awesome correspondente ao tipo de notificação.
     * @param {string} type - O tipo da notificação.
     * @returns {string} A classe CSS do ícone.
     */
    const _getIconForType = (type) => {
        const icons = {
            [NOTIFICATION_TYPES.SUCCESS]: "fas fa-check-circle",
            [NOTIFICATION_TYPES.ERROR]: "fas fa-exclamation-circle",
            [NOTIFICATION_TYPES.INFO]: "fas fa-info-circle",
            [NOTIFICATION_TYPES.WARNING]: "fas fa-exclamation-triangle",
        };
        return icons[type] || icons[NOTIFICATION_TYPES.INFO];
    };

    /**
     * Toca um som de alerta.
     * @param {string} path - Caminho para o arquivo de áudio.
     */
    const playSound = (path = NEW_ORDER_SOUND_PATH) => {
        try {
            const audio = new Audio(path);
            audio.play().catch(e => logger.warn('Erro ao tocar som (pode ser bloqueio do navegador):', e));
        } catch (error) {
            logger.error('Erro ao tentar tocar som:', error);
        }
    };

    /**
     * Notifica sobre um novo pedido com som e popup.
     * @param {string} orderId - ID do novo pedido.
     */
    const notifyNewOrder = (orderId) => {
        playSound();
        show(`Novo Pedido Recebido! ID: ${orderId}`, NOTIFICATION_TYPES.INFO, 8000);
        // Opcional: Adicionar um popup mais intrusivo aqui se necessário
        // alert(`NOVO PEDIDO! ID: ${orderId}`);
    };

    return {
        show,
        playSound,
        notifyNewOrder,
        TYPES: NOTIFICATION_TYPES,
    };
})();

// ==================== MÓDULO DE UI ====================
const UIModule = (() => {
    const logger = appLogger.extend('UIModule');

    const _state = {
        currentFilter: "todos",
        currentSort: "data_pedido_desc", // Correção: Valor inicial para o select de ordenação
        currentSearch: "",
        currentPage: 1,
        itemsPerPage: 10, // Correção: Ajustado para 10, conforme o PHP
        totalOrdersCount: 0,
        totalPages: 1,
    };

    const _elements = {
    // Estatísticas
    statPendente: UtilsModule.getElement("#stat-pendente"),
    statConfirmado: UtilsModule.getElement("#stat-confirmado"),
    statEmPreparo: UtilsModule.getElement("#stat-em_preparo"),
    statPronto: UtilsModule.getElement("#stat-pronto"),
    statEntregue: UtilsModule.getElement("#stat-entregue"),
    statCancelado: UtilsModule.getElement("#stat-cancelado"),

    // Grid e Modal
    pedidosGrid: UtilsModule.getElement("#pedidos-grid"),
    modalPedido: UtilsModule.getElement("#pedido-details-modal"),
    modalBody: UtilsModule.getElement("#modal-body-content"),
    modalPedidoId: UtilsModule.getElement("#modal-pedido-id"),
    closeModalBtn: UtilsModule.getElement("#close-modal-btn"),

    // Paginação - CORRIJA ESSES IDs CONFORME SEU HTML
    paginationControls: UtilsModule.getElement("#pagination-controls"),
    prevPageButton: UtilsModule.getElement("#prev-page"),
    nextPageButton: UtilsModule.getElement("#next-page"),
    pageInfo: UtilsModule.getElement("#page-info"),

    // Busca, Filtros e Logout
    searchInput: UtilsModule.getElement("#search-input"),
    sortSelect: UtilsModule.getElement("#sort-select"),
    filtroButtonsContainer: UtilsModule.getElement("#filtro-buttons"),
    btnLogOut: UtilsModule.getElement("#btn-logout"),
};

    /**
     * Atualiza os contadores de estatísticas no painel.
     * @param {Object} stats - Objeto com as contagens de pedidos por status.
     */
    const updateStats = (stats) => {
        try {
            // Correção: Atualiza os elementos de estatísticas com os IDs corretos
            if (_elements.statPendente) _elements.statPendente.textContent = stats.pendente || 0;
            if (_elements.statConfirmado) _elements.statConfirmado.textContent = stats.confirmado || 0;
            if (_elements.statEmPreparo) _elements.statEmPreparo.textContent = stats.em_preparo || 0;
            if (_elements.statPronto) _elements.statPronto.textContent = stats.pronto || 0;
            if (_elements.statEntregue) _elements.statEntregue.textContent = stats.entregue || 0;
            if (_elements.statCancelado) _elements.statCancelado.textContent = stats.cancelado || 0;

            logger.debug('Estatísticas atualizadas:', stats);
        } catch (error) {
            logger.error('Erro ao atualizar estatísticas:', error);
        }
    };

    /**
     * Renderiza a lista de pedidos no grid.
     * @param {Array<Object>} pedidos - Array de objetos de pedido.
     */
    const renderPedidos = (pedidos) => {
        try {
            if (!_elements.pedidosGrid) {
                logger.warn('Elemento #pedidos-grid não encontrado para renderizar pedidos.');
                return;
            }

            if (pedidos.length === 0) {
                _elements.pedidosGrid.innerHTML = `
                    <div class="empty-state-funcionarios" id="empty-state">
                        <i class="fas fa-box-open"></i>
                        <h3>Nenhum pedido encontrado</h3>
                        <p>Ajuste seus filtros ou aguarde novos pedidos.</p>
                    </div>
                `;
                return;
            }

            _elements.pedidosGrid.innerHTML = pedidos.map(pedido => _createOrderCard(pedido)).join("");
            logger.debug(`Pedidos renderizados: ${pedidos.length} itens.`);
        } catch (error) {
            logger.error('Erro ao renderizar pedidos:', error);
        }
    };

    /**
     * Cria o HTML para um card de pedido.
     * @param {Object} pedido - Objeto do pedido.
     * @returns {string} HTML do card.
     */
    const _createOrderCard = (pedido) => {
        const statusColors = {
            pendente: "warning",
            confirmado: "info",
            em_preparo: "info",
            pronto: "success",
            entregue: "completed",
            cancelado: "error",
        };

        const statusIcons = {
            pendente: "fas fa-clock",
            confirmado: "fas fa-check-circle",
            em_preparo: "fas fa-fire",
            pronto: "fas fa-box-open",
            entregue: "fas fa-truck",
            cancelado: "fas fa-times-circle",
        };

        const statusLabels = {
            pendente: "Pendente",
            confirmado: "Confirmado",
            em_preparo: "Em Preparo",
            pronto: "Pronto",
            entregue: "Entregue",
            cancelado: "Cancelado",
        };

        const statusColor = statusColors[pedido.status] || "info";
        const statusIcon = statusIcons[pedido.status] || "fas fa-info-circle";
        const displayStatusLabel = statusLabels[pedido.status] || pedido.status;

        const deliveryIcon = pedido.tipo_entrega === "Delivery" ? "fas fa-motorcycle" : "fas fa-store";

        return `
            <div class="card-pedido status-${statusColor}">
                <div class="card-header-pedido">
                    <div class="pedido-id-info">
                        <h3 class="pedido-id">#${UtilsModule.sanitizeText(pedido.id)}</h3>
                        <p class="pedido-cliente">${UtilsModule.sanitizeText(pedido.cliente_nome)}</p>
                    </div>
                    <div class="pedido-status">
                        <i class="${statusIcon}"></i>
                        <span>${UtilsModule.sanitizeText(displayStatusLabel)}</span>
                    </div>
                </div>

                <div class="card-body-pedido">
                    <div class="pedido-items">
                        ${pedido.itens.slice(0, 2).map(item => `
                            <div class="item-line">
                                <span class="item-qty">${item.quantidade}x</span>
                                <span class="item-name">${UtilsModule.sanitizeText(item.nome_produto)}</span>
                            </div>
                        `).join("")}
                        ${pedido.itens.length > 2 ? `<div class="items-more">+${pedido.itens.length - 2} item(ns)</div>` : ""}
                    </div>

                    <div class="pedido-meta">
                        <span class="delivery-type">
                            <i class="${deliveryIcon}"></i>
                            ${UtilsModule.sanitizeText(pedido.tipo_entrega)}
                        </span>
                        <span class="pedido-total">${UtilsModule.formatCurrency(pedido.valor_total)}</span>
                    </div>
                </div>

                <div class="card-footer-pedido">
                    <button class="btn-detalhes" data-action="view-details" data-pedido-id="${pedido.id}" aria-label="Ver detalhes do pedido ${pedido.id}">
                        <i class="fas fa-eye"></i>
                        Ver Detalhes
                    </button>
                </div>
            </div>
        `;
    };

    /**
     * Exibe o modal de detalhes do pedido.
     * @param {string} pedidoId - ID do pedido.
     */
    const showPedidoModal = async (pedidoId) => {
        try {
            if (!_elements.modalPedido || !_elements.modalBody || !_elements.modalPedidoId) {
                logger.warn('Elementos do modal não encontrados.');
                return;
            }

            _elements.modalPedidoId.textContent = pedidoId; // Atualiza o ID no título do modal
            _elements.modalBody.innerHTML = `
                <div class="spinner-container">
                    <div class="spinner"></div>
                    <p>Carregando detalhes do pedido ${pedidoId}...</p>
                </div>
            `;
            _elements.modalPedido.style.display = "flex";
            _elements.modalPedido.setAttribute("aria-hidden", "false");

            const response = await DataModule.getPedidoDetalhes(pedidoId);

            if (response.sucesso && response.dados) {
                const pedido = response.dados;
                _renderPedidoDetailsContent(pedido);
            } else {
                _elements.modalBody.innerHTML = `<p class="text-center">Erro ao carregar detalhes: ${UtilsModule.sanitizeText(response.mensagem || 'Desconhecido')}</p>`;
                NotificationModule.show(response.mensagem || "Erro ao carregar detalhes do pedido.", NotificationModule.TYPES.ERROR);
            }
        } catch (error) {
            logger.error('Erro ao abrir modal de pedido:', error);
            _elements.modalBody.innerHTML = `<p class="text-center">Ocorreu um erro inesperado.</p>`;
            NotificationModule.show("Ocorreu um erro inesperado ao abrir o modal.", NotificationModule.TYPES.ERROR);
        }
    };

    /**
     * Renderiza o conteúdo do modal de detalhes do pedido.
     * @param {Object} pedido - Objeto do pedido com detalhes completos.
     */
    const _renderPedidoDetailsContent = (pedido) => {
        const statusColors = {
            pendente: "warning",
            confirmado: "info",
            em_preparo: "info",
            pronto: "success",
            entregue: "completed",
            cancelado: "error",
        };

        const statusLabels = {
            pendente: "Pendente",
            confirmado: "Confirmado",
            em_preparo: "Em Preparo",
            pronto: "Pronto",
            entregue: "Entregue",
            cancelado: "Cancelado",
        };

        const statusColor = statusColors[pedido.status] || "info";
        const displayStatusLabel = statusLabels[pedido.status] || pedido.status;

        _elements.modalBody.innerHTML = `
            <div class="modal-details">
                <div class="detail-section">
                    <h4>Informações do Pedido</h4>
                    <div class="detail-row">
                        <span class="detail-label">Número:</span>
                        <span class="detail-value">#${UtilsModule.sanitizeText(pedido.id)}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Cliente:</span>
                        <span class="detail-value">${UtilsModule.sanitizeText(pedido.cliente_nome)}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Telefone:</span>
                        <span class="detail-value">${UtilsModule.sanitizeText(pedido.telefone_cliente || 'N/A')}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Data/Hora:</span>
                        <span class="detail-value">${UtilsModule.formatDateTime(`${pedido.data_pedido} ${pedido.hora_pedido}`)}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Status:</span>
                        <span class="detail-value status-badge status-${statusColor}">
                            ${UtilsModule.sanitizeText(displayStatusLabel)}
                        </span>
                    </div>
                </div>

                <div class="detail-section">
                    <h4>Itens do Pedido</h4>
                    <div class="items-table">
                        ${pedido.itens.map(item => `
                            <div class="item-row">
                                <div class="item-info">
                                    <span class="item-qty">${item.quantidade}x</span>
                                    <span class="item-name">${UtilsModule.sanitizeText(item.nome_produto)}</span>
                                    ${item.descricao_produto ? `<span class="item-desc">(${UtilsModule.sanitizeText(item.descricao_produto)})</span>` : ''}
                                </div>
                                <span class="item-price">${UtilsModule.formatCurrency(item.preco_total)}</span>
                            </div>
                            ${item.observacoes ? `<p class="item-notes">Obs: ${UtilsModule.sanitizeText(item.observacoes)}</p>` : ''}
                        `).join("")}
                    </div>
                </div>

                <div class="detail-section">
                    <h4>Entrega e Pagamento</h4>
                    <div class="detail-row">
                        <span class="detail-label">Tipo:</span>
                        <span class="detail-value">${UtilsModule.sanitizeText(pedido.tipo_entrega)}</span>
                    </div>
                    ${pedido.tipo_entrega === 'Delivery' ? `
                    <div class="detail-row">
                        <span class="detail-label">Endereço:</span>
                        <span class="detail-value">${UtilsModule.sanitizeText(pedido.endereco_entrega || 'Não informado')}</span>
                    </div>` : ''}
                    <div class="detail-row">
                        <span class="detail-label">Pagamento:</span>
                        <span class="detail-value">${UtilsModule.sanitizeText(pedido.metodo_pagamento || 'Não informado')}</span>
                    </div>
                </div>

                <div class="detail-section">
                    <h4>Resumo Financeiro</h4>
                    <div class="summary-row">
                        <span>Total:</span>
                        <span>${UtilsModule.formatCurrency(pedido.valor_total)}</span>
                    </div>
                </div>

                ${pedido.observacoes ? `
                <div class="detail-section">
                    <h4>Observações do Pedido</h4>
                    <p class="notas">${UtilsModule.sanitizeText(pedido.observacoes)}</p>
                </div>` : ''}

                <div class="detail-section actions">
                    ${_getStatusButtons(pedido)}
                </div>
            </div>
        `;
    };

    /**
     * Gera os botões de ação para o status do pedido.
     * @param {Object} pedido - Objeto do pedido.
     * @returns {string} HTML dos botões.
     */
    const _getStatusButtons = (pedido) => {
        const buttons = [];
        const currentStatus = pedido.status;

        const addBtn = (status, label, icon, className = '') => {
            const isDisabled = currentStatus === status || _isStatusTransitionInvalid(currentStatus, status);
            buttons.push(`
                <button class="btn-status ${className}" data-action="update-status" data-pedido-id="${pedido.id}" data-new-status="${status}" ${isDisabled ? 'disabled' : ''} aria-label="${label}">
                    <i class="${icon}"></i>
                    ${label}
                </button>
            `);
        };

        // Lógica de transição de status
        switch (currentStatus) {
            case 'pendente':
                addBtn('confirmado', 'Confirmar Pedido', 'fas fa-check-circle', 'btn-confirm');
                addBtn('cancelado', 'Cancelar Pedido', 'fas fa-times-circle', 'btn-cancel');
                break;
            case 'confirmado':
                addBtn('em_preparo', 'Iniciar Preparo', 'fas fa-fire', 'btn-prepare');
                addBtn('cancelado', 'Cancelar Pedido', 'fas fa-times-circle', 'btn-cancel');
                break;
            case 'em_preparo':
                addBtn('pronto', 'Marcar Pronto', 'fas fa-box-open', 'btn-ready');
                addBtn('cancelado', 'Cancelar Pedido', 'fas fa-times-circle', 'btn-cancel');
                break;
            case 'pronto':
                addBtn('entregue', 'Marcar Entregue', 'fas fa-truck', 'btn-deliver');
                addBtn('cancelado', 'Cancelar Pedido', 'fas fa-times-circle', 'btn-cancel');
                break;
            case 'entregue':
            case 'cancelado':
                // Nenhum botão de ação para status final
                break;
            default:
                break;
        }
        return buttons.join('');
    };

    /**
     * Verifica se uma transição de status é inválida.
     * @param {string} current - Status atual.
     * @param {string} next - Próximo status.
     * @returns {boolean} True se a transição for inválida.
     */
    const _isStatusTransitionInvalid = (current, next) => {
        const transitions = {
            'pendente': ['confirmado', 'cancelado'],
            'confirmado': ['em_preparo', 'cancelado'],
            'em_preparo': ['pronto', 'cancelado'],
            'pronto': ['entregue', 'cancelado'],
            'entregue': [],
            'cancelado': []
        };
        return !transitions[current] || !transitions[current].includes(next);
    };

    /**
     * Fecha o modal de detalhes do pedido.
     */
    const closePedidoModal = () => {
        if (_elements.modalPedido) {
            _elements.modalPedido.style.display = "none";
            _elements.modalPedido.setAttribute("aria-hidden", "true");
        }
    };

    /**
     * Atualiza os controles de paginação.
     * Correção 1 e 2: Corrigido erro de sintaxe (try sem catch/finally) e adicionada validação de elementos.
     */
   const updatePaginationControls = () => {
    try {
        // Validação silenciosa: Se elementos não existem, retorna sem aviso
        if (!_elements.paginationControls || !_elements.pageInfo || !_elements.prevPageButton || !_elements.nextPageButton) {
            logger.debug('Elementos de paginação não encontrados. Paginação desabilitada.');
            return;
        }

        _elements.pageInfo.textContent = `Página ${_state.currentPage} de ${_state.totalPages}`;
        _elements.prevPageButton.disabled = _state.currentPage <= 1;
        _elements.nextPageButton.disabled = _state.currentPage >= _state.totalPages;

        _elements.paginationControls.style.display = _state.totalPages > 1 ? 'flex' : 'none';
        logger.debug(`Paginação atualizada: Página ${_state.currentPage} de ${_state.totalPages}.`);
    } catch (error) {
        logger.error('Erro ao atualizar controles de paginação:', error);
        if (_elements.paginationControls) {
            _elements.paginationControls.style.display = 'none';
        }
    }
};

    /**
     * Aplica os filtros, busca e ordenação, e renderiza os pedidos.
     * @param {boolean} forceRefresh - Força a busca na API, ignorando o cache.
     */
    const applyFilters = async (forceRefresh = false) => {
        try {
            if (!_elements.pedidosGrid) {
                logger.warn('Elemento #pedidos-grid não encontrado para aplicar filtros.');
                return;
            }

            _elements.pedidosGrid.innerHTML = `
                <div class="empty-state-funcionarios">
                    <i class="fas fa-spinner fa-spin"></i>
                    <h3>Carregando pedidos...</h3>
                    <p>Por favor, aguarde enquanto buscamos os pedidos.</p>
                </div>
            `;
            if (_elements.paginationControls) _elements.paginationControls.style.display = 'none';

            const params = {
                filter: _state.currentFilter, // Correção: Parâmetro esperado é 'filter'
                search: _state.currentSearch,
                sort: _state.currentSort,
                page: _state.currentPage,
                limit: _state.itemsPerPage,
            };

            const response = await DataModule.getPedidos(params, forceRefresh);

            if (response.sucesso && response.dados) {
                const { pedidos, totalPedidos, statusCounts, currentPage, totalPages } = response.dados;
                _state.totalOrdersCount = totalPedidos;
                _state.totalPages = totalPages;
                _state.currentPage = currentPage;

                renderPedidos(pedidos);
                updateStats(statusCounts);
                updatePaginationControls();
                logger.info('Filtros aplicados e pedidos renderizados.');
            } else {
                renderPedidos([]); // Limpa a lista em caso de erro
                updateStats({}); // Limpa estatísticas
                updatePaginationControls(); // Esconde paginação
                NotificationModule.show(response.mensagem || "Erro ao carregar pedidos.", NotificationModule.TYPES.ERROR);
            }
        } catch (error) {
            logger.error('Erro em applyFilters:', error);
            renderPedidos([]);
            updateStats({});
            updatePaginationControls();
            NotificationModule.show("Ocorreu um erro ao aplicar filtros.", NotificationModule.TYPES.ERROR);
        }
    };

    // Getters e Setters para o estado
    const getState = () => ({ ..._state });
    const setFilter = (filter) => { _state.currentFilter = filter; _state.currentPage = 1; };
    const setSort = (sort) => { _state.currentSort = sort; _state.currentPage = 1; };
    const setSearch = (search) => { _state.currentSearch = search; _state.currentPage = 1; };
    const setCurrentPage = (page) => { _state.currentPage = page; };

    return {
        updateStats,
        renderPedidos,
        showPedidoModal,
        closePedidoModal,
        updatePaginationControls,
        applyFilters,
        getState,
        setFilter,
        setSort,
        setSearch,
        setCurrentPage,
        elements: _elements // Expor elementos para acesso direto em App
    };
})();

// ==================== MÓDULO DE POLLING ====================
const PollingModule = (() => {
    const logger = appLogger.extend('PollingModule');

    let _intervalId = null;
    const POLLING_INTERVAL_MS = 5000; // 5 segundos

    /**
     * Inicia o polling para verificar novos pedidos.
     */
    const startPolling = () => {
        if (_intervalId) {
            logger.warn('Polling já está ativo. Não será iniciado novamente.');
            return;
        }
        _intervalId = setInterval(_checkNewOrders, POLLING_INTERVAL_MS);
        logger.info(`Polling iniciado a cada ${POLLING_INTERVAL_MS / 1000} segundos.`);
    };

    /**
     * Para o polling.
     */
    const stopPolling = () => {
        if (_intervalId) {
            clearInterval(_intervalId);
            _intervalId = null;
            logger.info('Polling parado.');
        }
    };

    /**
     * Verifica se há novos pedidos e notifica.
     */
    const _checkNewOrders = async () => {
        try {
            // Correção: Passa o filtro 'todos' para obter a contagem total de pedidos
            const response = await DataModule.getPedidos({ filter: 'todos', page: 1, limit: 1 }, true); // Força refresh e pega apenas 1 para contagem
            if (response.sucesso && response.dados) {
                const currentTotalOrders = response.dados.totalPedidos;
                // Correção: Garante que DataModule.lastTotalOrders seja inicializado corretamente
                if (DataModule.lastTotalOrders === 0 && currentTotalOrders > 0) {
                    DataModule.lastTotalOrders = currentTotalOrders; // Inicializa na primeira verificação
                } else if (currentTotalOrders > DataModule.lastTotalOrders) {
                    NotificationModule.notifyNewOrder('Novo(s) Pedido(s)!');
                    logger.info(`Novo(s) pedido(s) detectado(s)! Total anterior: ${DataModule.lastTotalOrders}, Total atual: ${currentTotalOrders}`);
                    UIModule.applyFilters(true); // Força atualização da UI
                }
                DataModule.lastTotalOrders = currentTotalOrders;
            }
        } catch (error) {
            logger.error('Erro durante o polling:', error);
        }
    };

    return {
        startPolling,
        stopPolling,
    };
})();

// ==================== MÓDULO PRINCIPAL (APP) ====================
const App = (() => {
    const logger = appLogger.extend('App');

    /**
     * Inicializa a aplicação.
     */
    const init = async () => {
    try {
        UtilsModule.initAppData(); // Carrega os data-attributes
        UtilsModule.updateClock('current-time');
        setInterval(() => UtilsModule.updateClock('current-time'), 1000);

        // Aguarda um pouco para garantir que o DOM está pronto
        await new Promise(resolve => setTimeout(resolve, 100));

        await UIModule.applyFilters(true); // Carrega pedidos iniciais
        PollingModule.startPolling();
        _bindEvents();

        NotificationModule.show("Painel de funcionários carregado com sucesso!", NotificationModule.TYPES.SUCCESS, 3000);
        logger.info("🚀 Painel de Funcionários inicializado com sucesso!");
    } catch (error) {
        logger.error("❌ Erro na inicialização da aplicação:", error);
        NotificationModule.show("Erro ao carregar o painel. Tente recarregar a página.", NotificationModule.TYPES.ERROR);
    }
    };

    /**
     * Configura todos os event listeners da aplicação.
     */
    const _bindEvents = () => {
    // Delegação de eventos para cliques globais
    document.addEventListener("click", _handleGlobalClick);

    // Eventos de filtro
    const filtroButtonsContainer = UtilsModule.getElement("#filtro-buttons");
    if (filtroButtonsContainer) {
        filtroButtonsContainer.addEventListener("click", _handleFilterClick);
    }

    // Evento de busca com debounce
    const searchInput = UtilsModule.getElement("#search-input");
    if (searchInput) {
        searchInput.addEventListener("input", UtilsModule.debounce(_handleSearchInput, 300));
    }

    // Evento de ordenação
    const sortSelect = UtilsModule.getElement("#sort-select");
    if (sortSelect) {
        sortSelect.addEventListener("change", _handleSortChange);
    }

    // Fechar modal ao clicar no botão de fechar
    const closeModalBtn = UtilsModule.getElement("#close-modal-btn");
    if (closeModalBtn) {
        closeModalBtn.addEventListener("click", UIModule.closePedidoModal);
    }

    // Fechar modal ao clicar no backdrop
    const modalPedido = UtilsModule.getElement("#pedido-details-modal");
    if (modalPedido) {
        modalPedido.addEventListener("click", (e) => {
            if (e.target === modalPedido) {
                UIModule.closePedidoModal();
            }
        });
    }

    // Evento de logout
    const btnLogOut = UtilsModule.getElement("#btn-logout");
    if (btnLogOut) {
        btnLogOut.addEventListener("click", _handleLogout);
    }
};

    /**
     * Manipula cliques globais baseados no atributo data-action.
     * @param {Event} event - O evento de clique.
     */
    const _handleGlobalClick = async (event) => {
        const target = event.target.closest("[data-action]");
        if (!target) return;

        const action = target.dataset.action;
        const pedidoId = target.dataset.pedidoId;
        const newStatus = target.dataset.newStatus;

        logger.debug(`Ação disparada: ${action}, Pedido ID: ${pedidoId}, Novo Status: ${newStatus}`);

        // Previne o comportamento padrão de botões para evitar recarregamento da página
        if (target.tagName === "BUTTON") {
            event.preventDefault();
        }

        switch (action) {
            case "logout":
                _handleLogout();
                break;
            case "view-details":
                if (pedidoId) UIModule.showPedidoModal(pedidoId);
                break;
            case "close-modal": // Correção: Ação para fechar modal
                UIModule.closePedidoModal();
                break;
            case "update-status":
                if (pedidoId && newStatus) _handleStatusUpdate(pedidoId, newStatus, target);
                break;
            case "prev-page":
                if (UIModule.getState().currentPage > 1) {
                    UIModule.setCurrentPage(UIModule.getState().currentPage - 1);
                    UIModule.applyFilters();
                }
                break;
            case "next-page":
                if (UIModule.getState().currentPage < UIModule.getState().totalPages) {
                    UIModule.setCurrentPage(UIModule.getState().currentPage + 1);
                    UIModule.applyFilters();
                }
                break;
            default:
                logger.warn(`Ação não reconhecida: ${action}`);
        }
    };

    /**
     * Manipula o clique nos botões de filtro de status.
     * @param {Event} event - O evento de clique.
     */
    const _handleFilterClick = (event) => {
        const btn = event.target.closest(".filtro-btn"); // Correção: Usa closest para delegação
        if (!btn) return;

        UtilsModule.getAllElements(".filtro-btn").forEach(b => b.classList.remove("active"));
        btn.classList.add("active");

        UIModule.setFilter(btn.dataset.filter); // Correção: data-filter
        UIModule.applyFilters();
    };

    /**
     * Manipula a entrada no campo de busca.
     */
    const _handleSearchInput = () => {
        if (UIModule.elements.searchInput) {
            UIModule.setSearch(UIModule.elements.searchInput.value.trim());
            UIModule.applyFilters();
        }
    };

    /**
     * Manipula a mudança na seleção de ordenação.
     * @param {Event} event - O evento de mudança.
     */
    const _handleSortChange = (event) => {
        UIModule.setSort(event.target.value);
        UIModule.applyFilters();
    };

    /**
     * Atualiza o status de um pedido.
     * @param {string} pedidoId - ID do pedido.
     * @param {string} newStatus - Novo status.
     * @param {HTMLElement} button - Botão que disparou a ação.
     */
    const _handleStatusUpdate = async (pedidoId, newStatus, button) => {
        if (!confirm(`Tem certeza que deseja mudar o status do pedido #${pedidoId} para "${newStatus.replace('_', ' ')}"?`)) {
            return;
        }

        const originalButtonText = button.innerHTML;
        button.disabled = true;
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Atualizando...';

        try {
            const csrfToken = UtilsModule.getCsrfToken();
            if (!csrfToken) {
                NotificationModule.show("Erro de segurança: Token CSRF ausente.", NotificationModule.TYPES.ERROR);
                return; // Sai da função, o finally será executado
            }

            const response = await DataModule.updateStatusPedido(pedidoId, newStatus, csrfToken);

            if (response.sucesso) {
                NotificationModule.show(response.mensagem || `Status do pedido #${pedidoId} atualizado para "${newStatus.replace('_', ' ')}".`, NotificationModule.TYPES.SUCCESS);
                UIModule.closePedidoModal(); // Fecha o modal após a atualização
                UIModule.applyFilters(true); // Força a atualização da lista de pedidos
            } else {
                NotificationModule.show(response.mensagem || "Erro ao atualizar status do pedido.", NotificationModule.TYPES.ERROR);
            }
        } catch (error) {
            logger.error('Erro ao atualizar status do pedido:', error);
            NotificationModule.show("Ocorreu um erro inesperado ao atualizar o status.", NotificationModule.TYPES.ERROR);
        } finally {
            button.disabled = false;
            button.innerHTML = originalButtonText;
        }
    };

    /**
     * Realiza o logout do usuário.
     */
    const _handleLogout = async () => {
        if (!confirm("Tem certeza que deseja sair?")) {
            return;
        }

        const logoutBtn = _elements.btnLogOut; // Correção: Usa o elemento do _elements
        const originalButtonText = logoutBtn ? logoutBtn.innerHTML : '';
        if (logoutBtn) {
            logoutBtn.disabled = true;
            logoutBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saindo...';
        }

        try {
            const csrfToken = UtilsModule.getCsrfToken();
            if (!csrfToken) {
                NotificationModule.show("Erro de segurança: Token CSRF ausente.", NotificationModule.TYPES.ERROR);
                return; // Sai da função, o finally será executado
            }

            const response = await DataModule.logout(csrfToken);

            if (response.sucesso) {
                NotificationModule.show(response.mensagem || "Logout realizado com sucesso!", NotificationModule.TYPES.SUCCESS);
                PollingModule.stopPolling(); // Para o polling ao fazer logout
                setTimeout(() => {
                    window.location.href = "login.php"; // Redireciona para a página de login
                }, 1000);
            } else {
                NotificationModule.show(response.mensagem || "Erro ao fazer logout.", NotificationModule.TYPES.ERROR);
            }
        } catch (error) {
            logger.error('Erro durante o logout:', error);
            NotificationModule.show("Ocorreu um erro inesperado durante o logout.", NotificationModule.TYPES.ERROR);
        } finally {
            if (logoutBtn) {
                logoutBtn.disabled = false;
                logoutBtn.innerHTML = originalButtonText;
            }
        }
    };

    return {
        init,
    };
})();

// ==================== INICIALIZAÇÃO ====================
// Correção 4: Fechar modal automaticamente ao carregar a página.
// Garante que o modal de detalhes do pedido esteja fechado por padrão ao carregar a página,
// resolvendo o problema de ele aparecer aberto e vazio, bloqueando a UI.
document.addEventListener("DOMContentLoaded", () => {
    const pedidoDetailsModal = UtilsModule.getElement("#pedido-details-modal");
    if (pedidoDetailsModal) {
        pedidoDetailsModal.style.display = "none";
        pedidoDetailsModal.setAttribute("aria-hidden", "true");
        appLogger.debug('Modal de detalhes do pedido fechado ao carregar a página.');
    }

    App.init(); // Inicializa a aplicação principal
});


// Exportar módulos para debug (apenas em desenvolvimento)
if (UtilsModule.appData.devMode) {
    window.DebugModules = {
        Data: DataModule,
        Utils: UtilsModule,
        Notification: NotificationModule,
        UI: UIModule,
        Polling: PollingModule,
        App: App,
    };
    appLogger.info("DebugModules estão disponíveis em `window.DebugModules` para depuração local.");
}