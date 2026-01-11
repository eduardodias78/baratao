/**
 * BARATÃO ASSADOS - PÁGINA DE MEUS PEDIDOS (JavaScript)
 *
 * Este arquivo JavaScript gerencia a lógica de interface do usuário,
 * exibição do histórico de pedidos, filtros, busca e notificações.
 * Utiliza um sistema de módulos para organização e um logger integrado
 * para depuração e monitoramento.
 *
 * IMPORTANTE: O arquivo `js/logger.js` DEVE ser incluído no HTML ANTES deste script.
 * Ele deve expor a classe Logger globalmente (ex: `window.Logger = Logger;`).
 *
 * Exemplo de inclusão no HTML:
 * <script src="js/logger.js" defer nonce="SEU_NONCE_AQUI"></script>
 * <script src="js/historico_pedidos.js" defer nonce="SEU_NONCE_AQUI"></script>
 *
 * Autor: Adapta ONE 26 (Cláudio)
 * Data: 2023-10-27 (Refatorado: 2024-01-10, Corrigido: 2024-07-30)
 * Versão: 1.2.0
 */

// ==================== CONFIGURAÇÃO DO LOGGER ====================
// A classe Logger é esperada para ser carregada de 'js/logger.js' e exposta como window.Logger.
// Se window.Logger não estiver disponível, um logger de fallback será usado.
// Usamos window.logger diretamente, que é a instância global.
const appLogger = window.logger || console; // Fallback para console se window.logger não existir

// ==================== MÓDULO DE DADOS ====================
const DataModule = (() => {
  "use strict";
  const logger = appLogger; // Usa o logger global

  // Configurações gerais da aplicação
  const CONFIG = {
    ITEMS_PER_PAGE: 5, // Quantidade de pedidos por página
    UPDATE_TIME_INTERVAL: 60000, // Intervalo para atualização do relógio (1 minuto)
    ANIMATION_DURATION: 300, // Duração de animações (ex: notificações)
  };
  logger.debug('DataModule: Configurações carregadas:', CONFIG);

  // Dados do usuário lidos do elemento #app-data no HTML
  const appDataElement = document.getElementById('app-data');
  const USER_DATA = {
    name: appDataElement ? appDataElement.dataset.userName : "Visitante",
    id: appDataElement ? appDataElement.dataset.userId : "0",
    cpf: appDataElement ? appDataElement.dataset.userCpf : "N/A",
    csrfToken: appDataElement ? appDataElement.dataset.csrfToken : "",
    devMode: appDataElement ? appDataElement.dataset.devMode === 'true' : false
  };
  logger.debug('DataModule: USER_DATA carregado:', USER_DATA);

  // Mapeamento de status de pedidos para exibição
  const ORDER_STATUSES = {
    pending: { label: 'Pendente', icon: 'fas fa-clock', class: 'status-pending' },
    confirmed: { label: 'Confirmado', icon: 'fas fa-check-circle', class: 'status-confirmed' },
    delivered: { label: 'Entregue', icon: 'fas fa-truck', class: 'status-delivered' },
    cancelled: { label: 'Cancelado', icon: 'fas fa-times-circle', class: 'status-cancelled' },
  };

  /**
   * Simula a busca de pedidos do usuário. Em um ambiente real, faria uma requisição AJAX.
   * @param {string} userId - O ID do usuário.
   * @returns {Promise<Array<Object>>} Uma promessa que resolve com um array de pedidos.
   */
  const fetchOrders = async (userId) => {
    logger.info(`DataModule: Simulando busca de pedidos para o usuário ID: ${userId}`);
    // Simulação de atraso de rede
    await new Promise(resolve => setTimeout(resolve, 500));

    // Dados mockados para demonstração
    const mockOrders = [
      {
        id: 'ORD001', date: '2023-10-25 14:30', total: 120.50, status: 'delivered',
        items: [
          { name: 'Frango Simples', quantity: 1, price: 52.99, option: 'Único' },
          { name: 'Arroz', quantity: 1, price: 10.00, option: 'G' },
          { name: 'Coca Cola', quantity: 2, price: 8.50, option: '1L' },
        ],
        deliveryAddress: 'Rua Exemplo, 123 - Bairro Teste', paymentMethod: 'PIX'
      },
      {
        id: 'ORD002', date: '2023-10-26 18:00', total: 85.00, status: 'confirmed',
        items: [
          { name: 'Panceta', quantity: 1, price: 47.99, option: '500g' },
          { name: 'Feijão Tropeiro', quantity: 1, price: 15.00, option: 'Único' },
          { name: 'Pepsi', quantity: 1, price: 5.50, option: '2L' },
        ],
        deliveryAddress: 'Av. Principal, 456 - Centro', paymentMethod: 'Cartão'
      },
      {
        id: 'ORD003', date: '2023-10-27 11:00', total: 250.00, status: 'pending',
        items: [
          { name: 'Contra-Filé', quantity: 2, price: 39.99, option: 'Único' },
          { name: 'Maminha', quantity: 1, price: 114.99, option: '1kg' },
        ],
        deliveryAddress: 'Rua da Paz, 789 - Vila Nova', paymentMethod: 'Dinheiro'
      },
      {
        id: 'ORD004', date: '2023-10-28 12:00', total: 60.00, status: 'cancelled',
        items: [
          { name: 'Bomba de Frango', quantity: 1, price: 26.99, option: 'Único' },
          { name: 'Salpicão', quantity: 1, price: 8.00, option: 'Único' },
        ],
        deliveryAddress: 'Rua Cancelada, 101 - Bairro Ruim', paymentMethod: 'PIX'
      },
      {
        id: 'ORD005', date: '2023-10-29 19:00', total: 150.00, status: 'delivered',
        items: [
          { name: 'Frango Combo Família', quantity: 1, price: 94.99, option: 'Único' },
          { name: 'Arroz', quantity: 2, price: 10.00, option: 'G' },
        ],
        deliveryAddress: 'Rua Feliz, 202 - Bairro Bom', paymentMethod: 'Cartão'
      },
      {
        id: 'ORD006', date: '2023-11-01 10:00', total: 75.00, status: 'pending',
        items: [
          { name: 'Coxa e Sobrecoxa Desossada e Recheada', quantity: 2, price: 26.99, option: 'Único' },
          { name: 'Maionese', quantity: 1, price: 6.00, option: 'Único' },
        ],
        deliveryAddress: 'Av. Nova, 303 - Centro', paymentMethod: 'Dinheiro'
      },
      {
        id: 'ORD007', date: '2023-11-02 16:00', total: 99.99, status: 'confirmed',
        items: [
          { name: 'Peixe Recheado Caranha', quantity: 1, price: 84.99, option: 'Único' },
          { name: 'Fanta', quantity: 1, price: 8.50, option: '1L' },
        ],
        deliveryAddress: 'Rua do Peixe, 404 - Praia', paymentMethod: 'PIX'
      },
      {
        id: 'ORD008', date: '2023-11-03 13:00', total: 180.00, status: 'delivered',
        items: [
          { name: 'Lombo de Porco Recheado', quantity: 1, price: 84.99, option: 'Único' },
          { name: 'Costelinha de Porco', quantity: 1, price: 89.99, option: '1kg' },
        ],
        deliveryAddress: 'Rua do Porco, 505 - Fazenda', paymentMethod: 'Cartão'
      },
    ].sort((a, b) => new Date(b.date) - new Date(a.date)); // Ordena por data mais recente

    return mockOrders;
  };

  // API pública do módulo de dados
  return {
    CONFIG,
    USER_DATA,
    ORDER_STATUSES,
    fetchOrders,
  };
})();

// ==================== MÓDULO DE UTILITÁRIOS ====================
const UtilsModule = (() => {
  "use strict";
  const logger = appLogger; // Usa o logger global

  /**
   * Formata um valor numérico para o formato de moeda brasileira.
   * @param {number} value - O valor a ser formatado.
   * @returns {string} O valor formatado (ex: "R$ 10,50").
   */
  const formatCurrency = (value) => {
    try {
      return `R$ ${parseFloat(value).toFixed(2).replace(".", ",")}`;
    } catch (error) {
      logger.error('UtilsModule: Erro ao formatar moeda:', error);
      return `R$ 0,00`;
    }
  };

  /**
   * Formata a data e hora para o padrão brasileiro.
   * @param {string} dateTimeString - String de data e hora (ex: '2023-10-25 14:30').
   * @returns {string} A data e hora formatada (ex: "25/10/2023 às 14:30").
   */
  const formatDateTime = (dateTimeString) => {
    try {
      const date = new Date(dateTimeString);
      if (isNaN(date.getTime())) {
        throw new Error('Data inválida.');
      }
      const options = {
        year: 'numeric', month: '2-digit', day: '2-digit',
        hour: '2-digit', minute: '2-digit'
      };
      return date.toLocaleDateString('pt-BR', options).replace(',', ' às');
    } catch (error) {
      logger.error('UtilsModule: Erro ao formatar data/hora:', error);
      return 'Data Inválida';
    }
  };

  /**
   * Sanitiza uma string para prevenir ataques XSS (Cross-Site Scripting).
   * @param {string} text - O texto a ser sanitizado.
   * @returns {string} O texto sanitizado.
   */
  const sanitizeText = (text) => {
    try {
      const div = document.createElement("div");
      div.textContent = text;
      return div.innerHTML;
    } catch (error) {
      logger.error('UtilsModule: Erro ao sanitizar texto:', error);
      return '';
    }
  };

  /**
   * Retorna o primeiro elemento do DOM que corresponde ao seletor CSS.
   * @param {string} selector - O seletor CSS.
   * @returns {Element|null} O elemento encontrado ou null.
   */
  const getElement = (selector) => {
    try {
      const element = document.querySelector(selector);
      if (!element && DataModule.USER_DATA.devMode) { // Loga apenas em modo dev
        logger.debug(`UtilsModule: Elemento não encontrado: ${selector}`);
      }
      return element;
    } catch (error) {
      logger.error(`UtilsModule: Erro ao obter elemento com seletor ${selector}:`, error);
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
      logger.error(`UtilsModule: Erro ao obter todos os elementos com seletor ${selector}:`, error);
      return [];
    }
  };

  /**
   * Cria uma função com debounce, que atrasa a execução da função até que um certo tempo
   * tenha passado sem que ela seja chamada novamente. Útil para eventos como redimensionamento ou busca.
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
      logger.error(`UtilsModule: Erro ao criar elemento <${tag}>:`, error);
      return document.createElement(tag); // Retorna um elemento básico como fallback
    }
  };

  // API pública do módulo de utilitários
  return {
    formatCurrency,
    formatDateTime,
    sanitizeText,
    getElement,
    getAllElements,
    debounce,
    createElement,
  };
})();

// ==================== MÓDULO DE NOTIFICAÇÕES ====================
const NotificationModule = (() => {
  "use strict";
  const logger = appLogger; // Usa o logger global

  // Tipos de notificação para estilização e ícones
  const NOTIFICATION_TYPES = {
    SUCCESS: "success",
    ERROR: "error",
    INFO: "info",
    WARNING: "warning",
  };

  let notificationQueue = [];
  let isProcessingQueue = false;

  /**
   * Processa a fila de notificações para exibir uma por vez.
   */
  const processQueue = () => {
    if (notificationQueue.length === 0 || isProcessingQueue) {
      return;
    }

    isProcessingQueue = true;
    const { message, type, duration } = notificationQueue.shift();
    showNotification(message, type, duration);
  };

  /**
   * Exibe uma notificação na tela.
   * @param {string} message - A mensagem da notificação.
   * @param {string} type - O tipo da notificação (success, error, info, warning).
   * @param {number} duration - Duração em milissegundos.
   */
  const showNotification = (message, type = NOTIFICATION_TYPES.INFO, duration = DataModule.CONFIG.ANIMATION_DURATION * 10) => {
    try {
      const notificationArea = UtilsModule.getElement("#notificationArea");
      if (!notificationArea) {
        logger.warn('NotificationModule: Área de notificação #notificationArea não encontrada. Não é possível exibir a notificação.');
        isProcessingQueue = false;
        processQueue();
        return;
      }

      logger.debug(`NotificationModule: Exibindo notificação: Tipo=${type}, Mensagem="${message}"`);

      const notification = UtilsModule.createElement(
        "div", {
          className: `notification notification--${type}`,
          "aria-live": "polite",
          role: "status"
        },
        `<div class="notification__content"><i class="notification__icon ${getIconForType(type)}"></i><span class="notification__message">${UtilsModule.sanitizeText(message)}</span></div>`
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
          processQueue(); // Processa a próxima notificação na fila
        }, DataModule.CONFIG.ANIMATION_DURATION); // Corresponde à duração da transição CSS
      }, duration);
    } catch (error) {
      logger.error('NotificationModule: Erro ao exibir notificação:', error);
      isProcessingQueue = false;
      processQueue();
    }
  };

  /**
   * Adiciona uma notificação à fila.
   * @param {string} message - A mensagem da notificação.
   * @param {string} type - O tipo da notificação.
   * @param {number} duration - Duração em milissegundos.
   */
  const queueNotification = (message, type, duration) => {
    notificationQueue.push({ message, type, duration });
    processQueue();
  };

  /**
   * Retorna o ícone Font Awesome correspondente ao tipo de notificação.
   * @param {string} type - O tipo da notificação.
   * @returns {string} A classe CSS do ícone.
   */
  const getIconForType = (type) => {
    const icons = {
      [NOTIFICATION_TYPES.SUCCESS]: "fas fa-check-circle",
      [NOTIFICATION_TYPES.ERROR]: "fas fa-exclamation-circle",
      [NOTIFICATION_TYPES.INFO]: "fas fa-info-circle",
      [NOTIFICATION_TYPES.WARNING]: "fas fa-exclamation-triangle",
    };
    return icons[type] || icons[NOTIFICATION_TYPES.INFO];
  };

  // API pública do módulo de notificações, com métodos de conveniência
  return {
    show: queueNotification, // Usa queueNotification como o método público show
    success: (message, duration) => queueNotification(message, NOTIFICATION_TYPES.SUCCESS, duration),
    error: (message, duration) => queueNotification(message, NOTIFICATION_TYPES.ERROR, duration),
    info: (message, duration) => queueNotification(message, NOTIFICATION_TYPES.INFO, duration),
    warning: (message, duration) => queueNotification(message, NOTIFICATION_TYPES.WARNING, duration),
    TYPES: NOTIFICATION_TYPES,
  };
})();

// ==================== MÓDULO DE PEDIDOS ====================
const OrderModule = (() => {
  "use strict";
  const logger = appLogger; // Usa o logger global

  let allOrders = []; // Todos os pedidos brutos do usuário
  let filteredOrders = []; // Pedidos após aplicação de filtros e ordenação
  let currentFilters = {
    status: 'all',
    search: '',
    sort: 'recent',
    page: 1,
  };
  const observers = []; // Para notificar a UI sobre mudanças

  /**
   * Adiciona um observador que será notificado quando os pedidos forem atualizados.
   * @param {Function} callback - A função a ser chamada.
   */
  const addObserver = (callback) => {
    try {
      observers.push(callback);
      logger.debug('OrderModule: Observador adicionado.');
    } catch (error) {
      logger.error('OrderModule: Erro ao adicionar observador:', error);
    }
  };

  /**
   * Notifica todos os observadores sobre uma mudança nos pedidos.
   */
  const notifyObservers = () => {
    try {
      observers.forEach((callback) => callback(filteredOrders, currentFilters));
      logger.debug('OrderModule: Observadores notificados sobre mudança nos pedidos.');
    } catch (error) {
      logger.error('OrderModule: Erro ao notificar observadores:', error);
    }
  };

  /**
   * Carrega os pedidos do usuário e os armazena.
   */
  const loadOrders = async () => {
    try {
      NotificationModule.info('Carregando seus pedidos...');
      allOrders = await DataModule.fetchOrders(DataModule.USER_DATA.id);
      logger.info(`OrderModule: ${allOrders.length} pedidos carregados para o usuário ${DataModule.USER_DATA.id}.`);
      applyFiltersAndSort(); // Aplica filtros iniciais
      NotificationModule.success('Pedidos carregados com sucesso!');
    } catch (error) {
      logger.error('OrderModule: Erro ao carregar pedidos:', error);
      NotificationModule.error('Erro ao carregar seus pedidos. Tente novamente.');
    }
  };

  /**
   * Aplica os filtros e ordenação aos pedidos e atualiza a lista filtrada.
   */
  const applyFiltersAndSort = () => {
    try {
      let tempOrders = [...allOrders];

      // 1. Filtrar por status
      if (currentFilters.status !== 'all') {
        tempOrders = tempOrders.filter(order => order.status === currentFilters.status);
      }

      // 2. Filtrar por busca (ID do pedido)
      if (currentFilters.search) {
        const searchTerm = currentFilters.search.toLowerCase();
        tempOrders = tempOrders.filter(order =>
          order.id.toLowerCase().includes(searchTerm)
        );
      }

      // 3. Ordenar
      tempOrders.sort((a, b) => {
        switch (currentFilters.sort) {
          case 'recent':
            return new Date(b.date) - new Date(a.date);
          case 'oldest':
            return new Date(a.date) - new Date(b.date);
          case 'highest':
            return b.total - a.total;
          case 'lowest':
            return a.total - b.total;
          default:
            return 0;
        }
      });

      filteredOrders = tempOrders;
      currentFilters.page = 1; // Reseta para a primeira página após filtrar/ordenar
      notifyObservers();
      logger.debug('OrderModule: Filtros e ordenação aplicados. Pedidos filtrados:', filteredOrders.length);
    } catch (error) {
      logger.error('OrderModule: Erro ao aplicar filtros e ordenação:', error);
    }
  };

  /**
   * Define um novo filtro de status e reaplica os filtros.
   * @param {string} status - O status para filtrar ('all', 'pending', etc.).
   */
  const setStatusFilter = (status) => {
    currentFilters.status = status;
    applyFiltersAndSort();
    logger.info(`OrderModule: Filtro de status definido para: ${status}.`);
  };

  /**
   * Define um novo termo de busca e reaplica os filtros.
   * @param {string} searchTerm - O termo de busca.
   */
  const setSearchTerm = (searchTerm) => {
    currentFilters.search = searchTerm;
    applyFiltersAndSort();
    logger.info(`OrderModule: Termo de busca definido para: "${searchTerm}".`);
  };

  /**
   * Define um novo tipo de ordenação e reaplica os filtros.
   * @param {string} sortType - O tipo de ordenação ('recent', 'oldest', etc.).
   */
  const setSortType = (sortType) => {
    currentFilters.sort = sortType;
    applyFiltersAndSort();
    logger.info(`OrderModule: Tipo de ordenação definido para: ${sortType}.`);
  };

  /**
   * Define a página atual para exibição.
   * @param {number} pageNum - O número da página.
   */
  const setPage = (pageNum) => {
    const totalPages = Math.ceil(filteredOrders.length / DataModule.CONFIG.ITEMS_PER_PAGE);
    if (pageNum >= 1 && pageNum <= totalPages) {
      currentFilters.page = pageNum;
      notifyObservers();
      logger.info(`OrderModule: Página definida para: ${pageNum}.`);
    } else {
      logger.warn(`OrderModule: Tentativa de definir página inválida: ${pageNum}. Total de páginas: ${totalPages}.`);
    }
  };

  /**
   * Calcula estatísticas gerais dos pedidos do usuário.
   * @returns {Object} Objeto com totalOrders, totalSpent, averageOrder.
   */
  const calculateStats = () => {
    try {
      const totalOrders = allOrders.length;
      const totalSpent = allOrders.reduce((sum, order) => sum + order.total, 0);
      const averageOrder = totalOrders > 0 ? totalSpent / totalOrders : 0;

      logger.debug('OrderModule: Estatísticas calculadas:', { totalOrders, totalSpent, averageOrder });
      return { totalOrders, totalSpent, averageOrder };
    } catch (error) {
      logger.error('OrderModule: Erro ao calcular estatísticas:', error);
      return { totalOrders: 0, totalSpent: 0, averageOrder: 0 };
    }
  };

  /**
   * Retorna um pedido pelo seu ID.
   * @param {string} orderId - O ID do pedido.
   * @returns {Object|undefined} O objeto do pedido ou undefined se não encontrado.
   */
  const getOrderById = (orderId) => {
    return allOrders.find(order => order.id === orderId);
  };

  /**
   * Retorna a contagem de pedidos por status.
   * @returns {Object} Objeto com contagens por status (all, pending, confirmed, delivered, cancelled).
   */
  const getStatusCounts = () => {
    const counts = { all: allOrders.length, pending: 0, confirmed: 0, delivered: 0, cancelled: 0 };
    allOrders.forEach(order => {
      if (counts[order.status] !== undefined) {
        counts[order.status]++;
      }
    });
    return counts;
  };

  // API pública do módulo de pedidos
  return {
    loadOrders,
    setStatusFilter,
    setSearchTerm,
    setSortType,
    setPage,
    addObserver,
    calculateStats,
    getOrderById,
    getStatusCounts,
    get orders() { return filteredOrders; },
    get filters() { return currentFilters; },
    get totalPages() { return Math.ceil(filteredOrders.length / DataModule.CONFIG.ITEMS_PER_PAGE); }
  };
})();

// ==================== MÓDULO DE UI (INTERFACE) ====================
const UIModule = (() => {
  "use strict";
  const logger = appLogger; // Usa o logger global

  /**
   * Renderiza a lista de pedidos na UI.
   * @param {Array<Object>} orders - Array de pedidos a serem exibidos.
   * @param {Object} filters - Filtros atuais, incluindo a página.
   */
  const renderOrders = (orders, filters) => {
    try {
      const ordersListContainer = UtilsModule.getElement("#ordersList");
      if (!ordersListContainer) {
        logger.warn('UIModule: Elemento #ordersList não encontrado para renderizar pedidos.');
        return;
      }

      const startIndex = (filters.page - 1) * DataModule.CONFIG.ITEMS_PER_PAGE;
      const endIndex = startIndex + DataModule.CONFIG.ITEMS_PER_PAGE;
      const ordersToDisplay = orders.slice(startIndex, endIndex);

      if (ordersToDisplay.length === 0) {
        ordersListContainer.innerHTML = `
          <div class="empty-state">
            <i class="fas fa-inbox"></i>
            <h3>Nenhum pedido encontrado</h3>
            <p>Ajuste seus filtros ou faça um novo pedido.</p>
            <button class="btn-card" data-action="go-to-menu">
              <i class="fas fa-utensils"></i>
              Ver Cardápio
            </button>
          </div>
        `;
      } else {
        ordersListContainer.innerHTML = ordersToDisplay.map(createOrderCardHTML).join('');
      }
      updatePaginationControls(orders.length, filters.page);
      updateFilterCounts(OrderModule.getStatusCounts());
      logger.debug(`UIModule: ${ordersToDisplay.length} pedidos renderizados para a página ${filters.page}.`);
    } catch (error) {
      logger.error('UIModule: Erro ao renderizar pedidos:', error);
    }
  };

  /**
   * Cria o HTML para um card de pedido individual.
   * @param {Object} order - O objeto do pedido.
   * @returns {string} O HTML do card do pedido.
   */
  const createOrderCardHTML = (order) => {
    try {
      const statusInfo = DataModule.ORDER_STATUSES[order.status] || { label: 'Desconhecido', icon: 'fas fa-question-circle', class: 'status-unknown' };
      return `
        <div class="order-card" data-order-id="${UtilsModule.sanitizeText(order.id)}">
          <div class="order-header">
            <span class="order-id">#${UtilsModule.sanitizeText(order.id)}</span>
            <span class="order-date">${UtilsModule.formatDateTime(order.date)}</span>
          </div>
          <div class="order-body">
            <div class="order-status ${statusInfo.class}">
              <i class="${statusInfo.icon}"></i>
              <span>${statusInfo.label}</span>
            </div>
            <div class="order-summary">
              <p>Total: <strong>${UtilsModule.formatCurrency(order.total)}</strong></p>
              <p>${order.items.length} itens</p>
            </div>
          </div>
          <div class="order-actions">
            <button class="btn-details" data-action="show-order-details" data-order-id="${UtilsModule.sanitizeText(order.id)}">
              <i class="fas fa-info-circle"></i> Detalhes
            </button>
          </div>
        </div>
      `;
    } catch (error) {
      logger.error(`UIModule: Erro ao criar HTML para card do pedido ${order.id}:`, error);
      return '';
    }
  };

  /**
   * Renderiza os detalhes de um pedido no modal.
   * @param {Object} order - O objeto do pedido.
   */
  const renderOrderDetails = (order) => {
    try {
      const detailsContent = UtilsModule.getElement("#orderDetailsContent");
      if (!detailsContent) {
        logger.warn('UIModule: Elemento #orderDetailsContent não encontrado para renderizar detalhes.');
        return;
      }

      if (!order) {
        detailsContent.innerHTML = '<p>Detalhes do pedido não encontrados.</p>';
        return;
      }

      const statusInfo = DataModule.ORDER_STATUSES[order.status] || { label: 'Desconhecido', icon: 'fas fa-question-circle', class: 'status-unknown' };

      detailsContent.innerHTML = `
        <div class="detail-group">
          <span class="detail-label">Pedido ID:</span>
          <span class="detail-value">#${UtilsModule.sanitizeText(order.id)}</span>
        </div>
        <div class="detail-group">
          <span class="detail-label">Data:</span>
          <span class="detail-value">${UtilsModule.formatDateTime(order.date)}</span>
        </div>
        <div class="detail-group">
          <span class="detail-label">Status:</span>
          <span class="detail-value ${statusInfo.class}"><i class="${statusInfo.icon}"></i> ${statusInfo.label}</span>
        </div>
        <div class="detail-group">
          <span class="detail-label">Endereço de Entrega:</span>
          <span class="detail-value">${UtilsModule.sanitizeText(order.deliveryAddress || 'Não informado')}</span>
        </div>
        <div class="detail-group">
          <span class="detail-label">Método de Pagamento:</span>
          <span class="detail-value">${UtilsModule.sanitizeText(order.paymentMethod || 'Não informado')}</span>
        </div>
        <div class="detail-group">
          <span class="detail-label">Total:</span>
          <span class="detail-value"><strong>${UtilsModule.formatCurrency(order.total)}</strong></span>
        </div>

        <h4>Itens do Pedido:</h4>
        <ul class="order-items-list">
          ${order.items.map(item => `
            <li>
              <span>${UtilsModule.sanitizeText(item.quantity)}x ${UtilsModule.sanitizeText(item.name)} (${UtilsModule.sanitizeText(item.option)})</span>
              <span>${UtilsModule.formatCurrency(item.price * item.quantity)}</span>
            </li>
          `).join('')}
        </ul>
      `;
      logger.debug(`UIModule: Detalhes do pedido ${order.id} renderizados no modal.`);
    } catch (error) {
      logger.error(`UIModule: Erro ao renderizar detalhes do pedido ${order?.id}:`, error);
    }
  };

  /**
   * Atualiza as estatísticas do usuário na UI.
   * @param {Object} stats - Objeto com totalOrders, totalSpent, averageOrder.
   */
  const updateStats = (stats) => {
    try {
      const totalOrdersElement = UtilsModule.getElement("#totalOrders");
      const totalSpentElement = UtilsModule.getElement("#totalSpent");
      const averageOrderElement = UtilsModule.getElement("#averageOrder");

      if (totalOrdersElement) totalOrdersElement.textContent = stats.totalOrders.toString();
      if (totalSpentElement) totalSpentElement.textContent = UtilsModule.formatCurrency(stats.totalSpent);
      if (averageOrderElement) averageOrderElement.textContent = UtilsModule.formatCurrency(stats.averageOrder);

      logger.debug('UIModule: Estatísticas do usuário atualizadas:', stats);
    } catch (error) {
      logger.error('UIModule: Erro ao atualizar estatísticas do usuário:', error);
    }
  };

  /**
   * Atualiza as contagens de pedidos nos botões de filtro de status.
   * @param {Object} counts - Objeto com contagens por status.
   */
  const updateFilterCounts = (counts) => {
    try {
      UtilsModule.getElement("#countAll").textContent = counts.all;
      UtilsModule.getElement("#countPending").textContent = counts.pending;
      UtilsModule.getElement("#countConfirmed").textContent = counts.confirmed;
      UtilsModule.getElement("#countDelivered").textContent = counts.delivered;
      UtilsModule.getElement("#countCancelled").textContent = counts.cancelled;
      logger.debug('UIModule: Contagens de filtros de status atualizadas:', counts);
    } catch (error) {
      logger.error('UIModule: Erro ao atualizar contagens de filtros:', error);
    }
  };

  /**
   * Atualiza os controles de paginação.
   * @param {number} totalItems - Número total de itens filtrados.
   * @param {number} currentPage - Página atual.
   */
  const updatePaginationControls = (totalItems, currentPage) => {
    try {
      const totalPages = Math.ceil(totalItems / DataModule.CONFIG.ITEMS_PER_PAGE);
      const prevPageBtn = UtilsModule.getElement("#prevPage");
      const nextPageBtn = UtilsModule.getElement("#nextPage");
      const pageInfoSpan = UtilsModule.getElement("#pageInfo");

      if (pageInfoSpan) pageInfoSpan.textContent = `Página ${currentPage} de ${totalPages}`;
      if (prevPageBtn) prevPageBtn.disabled = currentPage <= 1;
      if (nextPageBtn) nextPageBtn.disabled = currentPage >= totalPages;

      // Esconde os controles de paginação se houver apenas 1 página
      const paginationControls = UtilsModule.getElement("#paginationControls");
      if (paginationControls) {
        paginationControls.style.display = totalPages <= 1 ? 'none' : 'flex';
      }
      logger.debug(`UIModule: Paginação atualizada. Total de itens: ${totalItems}, Página atual: ${currentPage}, Total de páginas: ${totalPages}.`);
    } catch (error) {
      logger.error('UIModule: Erro ao atualizar controles de paginação:', error);
    }
  };

  /**
   * Alterna a visibilidade de um modal.
   * @param {string} modalSelector - Seletor CSS do modal.
   * @param {boolean} show - True para mostrar, false para esconder.
   */
  const toggleModal = (modalSelector, show) => {
    try {
      const modal = UtilsModule.getElement(modalSelector);
      if (modal) {
        modal.style.display = show ? "flex" : "none";
        modal.setAttribute("aria-hidden", !show);
        logger.info(`UIModule: Modal ${modalSelector} ${show ? 'exibido' : 'oculto'}.`);
      } else {
        logger.warn(`UIModule: Modal ${modalSelector} não encontrado para alternar visibilidade.`);
      }
    } catch (error) {
      logger.error(`UIModule: Erro ao alternar visibilidade do modal ${modalSelector}:`, error);
    }
  };

  // API pública do módulo de UI
  return {
    renderOrders,
    renderOrderDetails,
    updateStats,
    updateFilterCounts,
    updatePaginationControls,
    toggleModal,
  };
})();

// ==================== MÓDULO PRINCIPAL (APP) ====================
const App = (() => {
  "use strict";
  const logger = appLogger; // Usa o logger global

  /**
   * Gerenciador central de ações globais via delegação de eventos.
   * @param {Event} event - O evento de clique.
   */
  const handleGlobalActions = (event) => {
    try {
      const target = event.target.closest("[data-action]");
      if (!target) {
        logger.debug('App: Evento de clique em elemento sem data-action.');
        return;
      }

      const { action, orderId, filter } = target.dataset;
      logger.debug(`App: Ação disparada: ${action}`);

      // Previne o comportamento padrão de botões para evitar recarregamento da página
      if (target.tagName === "BUTTON") {
        event.preventDefault();
      }

      switch (action) {
        case "navigate-back":
          window.history.back(); // Volta para a página anterior
          logger.info('App: Navegando de volta.');
          break;
        case "logout":
          const logoutForm = UtilsModule.getElement("#logoutForm");
          if (logoutForm) {
            logoutForm.submit(); // Submete o formulário de logout com CSRF
            logger.info('App: Formulário de logout submetido.');
          } else {
            logger.error('App: Formulário de logout #logoutForm não encontrado.');
            NotificationModule.error('Erro ao tentar fazer logout.');
          }
          break;
        case "go-to-menu":
          window.location.href = 'cardapio.php'; // Redireciona para o cardápio
          logger.info('App: Redirecionando para cardapio.php.');
          break;
        case "filter-status":
          // Remove a classe 'active' de todos os botões de filtro de status
          UtilsModule.getAllElements(".status-tab.active").forEach((b) =>
            b.classList.remove("active")
          );
          target.classList.add("active"); // Adiciona 'active' ao botão clicado
          OrderModule.setStatusFilter(filter);
          break;
        case "show-order-details":
          const order = OrderModule.getOrderById(orderId);
          if (order) {
            UIModule.renderOrderDetails(order);
            UIModule.toggleModal("#modalOrderDetails", true);
          } else {
            NotificationModule.error('Detalhes do pedido não encontrados.');
            logger.warn(`App: Tentativa de mostrar detalhes para orderId ${orderId} não encontrado.`);
          }
          break;
        case "close-order-modal":
          UIModule.toggleModal("#modalOrderDetails", false);
          break;
        default:
          logger.warn(`App: Ação não reconhecida: ${action}`);
      }
    } catch (error) {
      logger.error('App: Erro em handleGlobalActions:', error);
      NotificationModule.error('Ocorreu um erro na ação. Tente novamente.');
    }
  };

  /**
   * Inicializa a aplicação, configurando a UI, eventos e observadores.
   */
  const init = () => {
    // Garante que o DOM esteja completamente carregado antes de inicializar
    document.addEventListener("DOMContentLoaded", async () => {
      try {
        logger.info("🚀 Página de Histórico de Pedidos inicializando...");

        // Carrega os pedidos
        await OrderModule.loadOrders();

        // Atualiza as estatísticas do usuário
        UIModule.updateStats(OrderModule.calculateStats());

        // Configura os listeners de eventos globais e específicos
        document.addEventListener("click", handleGlobalActions);

        // Listener para filtros de status
        UtilsModule.getElement(".status-tabs")?.addEventListener("click", (event) => {
          const tab = event.target.closest(".status-tab");
          if (tab && tab.dataset.filter) {
            // Remove a classe 'active' de todos os botões de filtro de status
            UtilsModule.getAllElements(".status-tab.active").forEach((b) =>
              b.classList.remove("active")
            );
            tab.classList.add("active"); // Adiciona 'active' ao botão clicado
            OrderModule.setStatusFilter(tab.dataset.filter);
          }
        });

        // Listener para busca
        const searchInput = UtilsModule.getElement("#searchInput");
        if (searchInput) {
          searchInput.addEventListener("input", UtilsModule.debounce((event) => {
            OrderModule.setSearchTerm(event.target.value);
          }, 300));
        }

        // Listener para ordenação
        const sortSelect = UtilsModule.getElement("#sortSelect");
        if (sortSelect) {
          sortSelect.addEventListener("change", (event) => {
            OrderModule.setSortType(event.target.value);
          });
        }

        // Listeners para paginação
        UtilsModule.getElement("#prevPage")?.addEventListener("click", () => OrderModule.setPage(OrderModule.filters.page - 1));
        UtilsModule.getElement("#nextPage")?.addEventListener("click", () => OrderModule.setPage(OrderModule.filters.page + 1));

        // Adiciona o observador para renderizar os pedidos quando eles mudam
        OrderModule.addObserver(UIModule.renderOrders);

        NotificationModule.success("Histórico de pedidos carregado!");
        logger.info("✅ Página de Histórico de Pedidos inicializada com sucesso!");

      } catch (error) {
        logger.error("❌ Erro na inicialização da aplicação:", error);
        NotificationModule.error(
          "Não foi possível carregar o histórico de pedidos. Tente recarregar a página."
        );
      }
    });
  };

  // API pública do módulo principal
  return { init };
})();

// ==================== INICIALIZAÇÃO ====================
// Inicia a aplicação
App.init();

// Exportar módulos para debug (apenas em desenvolvimento)
if (DataModule.USER_DATA.devMode) {
  window.DebugModules = {
    Data: DataModule,
    Utils: UtilsModule,
    Notification: NotificationModule,
    Order: OrderModule,
    UI: UIModule,
    App: App,
    appLogger: appLogger
  };
  appLogger.info("DebugModules estão disponíveis em `window.DebugModules` para depuração local.");
}