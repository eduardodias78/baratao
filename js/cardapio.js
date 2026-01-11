/**
 * BARATÃO ASSADOS - PÁGINA DE CARDÁPIO E PEDIDOS (JavaScript)
 *
 * Este arquivo gerencia a lógica de interface do usuário, carrinho de compras,
 * agendamento de pedidos e interações gerais na página de cardápio.
 *
 * Utiliza o padrão de módulos para organização, um logger global para depuração
 * e monitoramento, e lê dados essenciais diretamente do HTML para segurança e flexibilidade.
 *
 * Autor: Adapta ONE 26 (Cláudio)
 * Data: 2023-10-27 (Base) / 2024-01-10 (Refatorado)
 * Versão: 2.0.0
 *
 * IMPORTANTE: O arquivo `js/logger.js` DEVE ser incluído no HTML ANTES deste script.
 * Exemplo no HTML:
 * <script src="js/logger.js" defer nonce="SEU_NONCE_AQUI"></script>
 * <script src="js/cardapio.js" defer nonce="SEU_NONCE_AQUI"></script>
 */

// ==================== CONFIGURAÇÃO DO LOGGER GLOBAL ====================
// Usa o logger global (window.logger) que deve ser carregado via js/logger.js.
// Se window.logger não estiver disponível, um fallback simples é criado.
const logger = window.logger || {
  _log: (level, message, ...args) => {
    const timestamp = new Date().toISOString();
    console.log(`%c[${timestamp}] [${level.toUpperCase()}] (Fallback Logger) ${message}`, `color: gray;`, ...args);
  },
  debug: function(message, ...args) { this._log('DEBUG', message, ...args); },
  info: function(message, ...args) { this._log('INFO', message, ...args); },
  warn: function(message, ...args) { this._log('WARN', message, ...args); },
  error: function(message, ...args) { this._log('ERROR', message, ...args); },
  exportLogs: () => ['Fallback logger: No logs available.'],
  clearLogs: () => {}
};
logger.info('Logger inicializado em cardapio.js.');

// Variável para armazenar dados do usuário e configurações lidas do HTML
let userData = {};

// ==================== MÓDULO DE DADOS ====================
const DataModule = (() => {
  "use strict";

  /**
   * @property {object} CONFIG - Configurações gerais da aplicação.
   * @property {number} CONFIG.SCHEDULE_ADVANCE_PERCENTAGE - Percentual de pagamento antecipado para agendamento.
   * @property {number} CONFIG.UPDATE_TIME_INTERVAL - Intervalo para atualização do relógio (em milissegundos).
   * @property {number} CONFIG.MIN_QUANTITY - Quantidade mínima de um item no card.
   * @property {number} CONFIG.MAX_QUANTITY - Quantidade máxima de um item no card.
   */
  const CONFIG = {
    SCHEDULE_ADVANCE_PERCENTAGE: 0.45, // Percentual de pagamento antecipado para agendamento
    UPDATE_TIME_INTERVAL: 60000, // Intervalo para atualização do relógio (1 minuto)
    MIN_QUANTITY: 1, // Quantidade mínima de um item no card
    MAX_QUANTITY: 99, // Quantidade máxima de um item no card
  };
  logger.debug('DataModule: Configurações carregadas.', CONFIG);

  // Dados brutos da planilha fornecidos pelo usuário
  const rawData = [
    ["Contra-Filé", "Bovinos", "", "39.99"],
    ["Fraldinha", "Bovinos", "300g", "37.99"],
    ["Fraldinha", "Bovinos", "500g", "59.99"],
    ["Fraldinha", "Bovinos", "1kg", "114.99"],
    ["Maminha", "Bovinos", "300g", "37.99"],
    ["Maminha", "Bovinos", "500g", "59.99"],
    ["Maminha", "Bovinos", "1kg", "114.99"],
    ["Maça do Peito", "Bovinos", "300g", "34.99"],
    ["Maça do Peito", "Bovinos", "500g", "54.99"],
    ["Maça do Peito", "Bovinos", "1kg", "104.99"],
    ["Costela Desossada", "Bovinos", "300g", "34.99"],
    ["Costela Desossada", "Bovinos", "500g", "54.99"],
    ["Costela Desossada", "Bovinos", "1kg", "104.99"],
    ["Cupim Prensado", "Bovinos", "300g", "38.99"],
    ["Cupim Prensado", "Bovinos", "500g", "63.99"],
    ["Cupim Prensado", "Bovinos", "1kg", "109.99"],
    ["Frango Simples", "Frango", "", "52.99"],
    ["Coxa e Sobrecoxa", "Frango", "", "11.99"],
    ["Frango Combo Família", "Frango", "", "94.99"],
    ["Combo Casal", "Frango", "", "58.99"],
    ["Bomba de Frango", "Frango", "", "26.99"],
    ["Coxa e Sobrecoxa Desossada e Recheada", "Frango", "", "26.99"],
    ["Frango Desossado e Recheado", "Frango", "", "89.99"],
    ["Peixe Recheado Caranha", "Peixe", "", "84.99"],
    ["Lombo de Porco Recheado", "Suíno", "", "84.99"],
    ["Linguiça Toscana", "Suíno", "", "3.99"],
    ["Costelinha de Porco", "Suíno", "300g", "29.99"],
    ["Costelinha de Porco", "Suíno", "500g", "47.99"],
    ["Costelinha de Porco", "Suíno", "1kg", "89.99"],
    ["Panceta", "Suíno", "300g", "29.99"],
    ["Panceta", "Suíno", "500g", "47.99"],
    ["Panceta", "Suíno", "1kg", "89.99"],
    ["Arroz", "Acompanhamento", "G", "10"],
    ["Arroz", "Acompanhamento", "M", "6"],
    ["Feijão Tropeiro", "Acompanhamento", "", "15"],
    ["Salpicão", "Acompanhamento", "", "8"],
    ["Maionese", "Acompanhamento", "", "6"],
    ["Coca Cola", "Bebida", "1L", "8.5"],
    ["Coca Cola", "Bebida", "2L", "13.5"],
    ["Fanta", "Bebida", "1L", "8.5"],
    ["Fanta", "Bebida", "2L", "13.5"],
    ["Mineirinho", "Bebida", "1L", "8.5"],
    ["Mineirinho", "Bebida", "2L", "2.5"],
    ["Pepsi", "Bebida", "1L", "8.5"],
    ["Pepsi", "Bebida", "2L", "5.5"],
    ["Contra-Filé", "Espetos", "", "15"],
    ["Medalhão", "Espetos", "", "22"],
    ["Kafta", "Espetos", "", "20"],
    ["Linguiça Toscana", "Espetos", "", "20"],
    ["Picanha", "Espetos", "", "53"],
    ["Queijo Coalho", "Espetos", "", "53"],
    ["Pão de Alho", "Espetos", "", "53"],
    ["Camarão", "Espetos", "", "53"],
  ];

  /**
   * Processa os dados brutos para uma estrutura de menu organizada por categoria e produto.
   * Agrupa opções de peso/preço para o mesmo produto.
   * @param {Array<Array<string>>} data - Array de arrays com [nome, categoria, tamanho, preço].
   * @returns {Object<string, Array<Object>>} Objeto com categorias como chaves e arrays de produtos.
   */
  const processRawData = (data) => {
    const productsMap = new Map(); // Mapa temporário para agrupar produtos pelo nome
    let productIdCounter = 100; // Contador para IDs únicos de produtos

    data.forEach(([name, category, size, price]) => {
      const productName = name.trim();
      const productCategory = category.trim();
      const productPrice = parseFloat(price.replace(",", "."));

      // Validação básica dos dados
      if (!productName || !productCategory || isNaN(productPrice)) {
        logger.warn(
          `DataModule: Pulando entrada de dados brutos inválida: ${[
            name,
            category,
            size,
            price,
          ]}`
        );
        return;
      }

      // Cria a opção de peso/preço
      const option = {
        description: size.trim() || "Único", // 'Único' se o tamanho for vazio
        price: productPrice,
      };

      if (productsMap.has(productName)) {
        // Se o produto já existe, adiciona a nova opção
        productsMap.get(productName).options.push(option);
      } else {
        // Se é um novo produto, cria o objeto completo
        productsMap.set(productName, {
          id: productIdCounter++, // Atribui um ID único
          name: productName,
          category: productCategory,
          options: [option],
        });
      }
    });

    // Agrupa os produtos processados por categoria
    const menuByCategory = {};
    productsMap.forEach((product) => {
      // Normaliza a chave da categoria (ex: "Bovinos" -> "bovinos")
      const categoryKey = product.category
        .toLowerCase()
        .replace(/\s+/g, "-");
      if (!menuByCategory[categoryKey]) {
        menuByCategory[categoryKey] = [];
      }
      menuByCategory[categoryKey].push(product);
    });

    logger.debug('DataModule: Dados do menu processados.', menuByCategory);
    return menuByCategory;
  };

  // O MENU_DATA final, processado a partir dos dados brutos
  const MENU_DATA = processRawData(rawData);

  /**
   * Busca um produto pelo seu ID em todas as categorias.
   * @param {number} id - ID do produto.
   * @returns {Object|null} O objeto do produto ou null se não encontrado.
   */
  const findProductById = (id) => {
    try {
      for (const categoryKey in MENU_DATA) {
        const product = MENU_DATA[categoryKey].find((p) => p.id === id);
        if (product) return product;
      }
      logger.warn(`DataModule: Produto com ID ${id} não encontrado.`);
      return null;
    } catch (error) {
      logger.error('DataModule: Erro ao buscar produto por ID:', error);
      return null;
    }
  };

  // API pública do módulo de dados
  return {
    CONFIG,
    MENU_DATA,
    findProductById,
  };
})();

// ==================== MÓDULO DE UTILITÁRIOS ====================
const UtilsModule = (() => {
  "use strict";

  /**
   * Formata um valor numérico para o formato de moeda brasileira.
   * @param {number} value - O valor a ser formatado.
   * @returns {string} O valor formatado (ex: "R$ 10,50").
   */
  const formatCurrency = (value) => {
    try {
      return `R$ ${value.toFixed(2).replace(".", ",")}`;
    } catch (error) {
      logger.error('UtilsModule: Erro ao formatar moeda:', error);
      return `R$ 0,00`;
    }
  };

  /**
   * Formata a hora atual para o padrão brasileiro.
   * @param {Date} [date=new Date()] - Objeto Date a ser formatado.
   * @returns {string} A hora formatada (ex: "14:30").
   */
  const formatTime = (date = new Date()) => {
    try {
      return date.toLocaleTimeString("pt-BR", {
        hour: "2-digit",
        minute: "2-digit",
      });
    } catch (error) {
      logger.error('UtilsModule: Erro ao formatar hora:', error);
      return `--:--`;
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
      if (!element && userData.devMode) { // Apenas loga em modo dev para evitar spam em produção
        logger.warn(`UtilsModule: Elemento não encontrado: ${selector}`);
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
   * tenha passado sem que ela seja chamada novamente. Útil para eventos como redimensionamento.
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
          // Propriedade especial para 'class'
          element.className = value;
        } else if (key === "dataset") {
          // Propriedade especial para data-attributes
          Object.entries(value).forEach(([dataKey, dataValue]) => {
            element.dataset[dataKey] = dataValue;
          });
        } else if (key === "innerHTML") {
          // Propriedade especial para innerHTML
          element.innerHTML = value;
        } else {
          element.setAttribute(key, value);
        }
      });

      if (content && !attributes.innerHTML) { // Evita duplicidade se innerHTML já foi definido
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
    formatTime,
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

  /**
   * @property {object} NOTIFICATION_TYPES - Tipos de notificação para estilização e ícones.
   */
  const NOTIFICATION_TYPES = {
    SUCCESS: "success",
    ERROR: "error",
    INFO: "info",
    WARNING: "warning"
  };

  const NOTIFICATION_DURATION = 3000; // Duração padrão para notificações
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
  const showNotification = (message, type = NOTIFICATION_TYPES.INFO, duration = NOTIFICATION_DURATION) => {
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
        }, 300); // Corresponde à duração da transição CSS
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

// ==================== MÓDULO DO CARRINHO ====================
const CartModule = (() => {
  "use strict";

  let cartItems = []; // Array para armazenar os itens do carrinho
  const observers = []; // Array de callbacks para o padrão Observer

  /**
   * Adiciona um observador que será notificado quando o carrinho for atualizado.
   * @param {Function} callback - A função a ser chamada.
   */
  const addObserver = (callback) => {
    observers.push(callback);
    logger.debug('CartModule: Observador adicionado.');
  };

  /**
   * Notifica todos os observadores sobre uma mudança no carrinho.
   */
  const notifyObservers = () => {
    logger.debug('CartModule: Notificando observadores sobre mudança no carrinho.');
    observers.forEach((callback) => callback(cartItems));
  };

  /**
   * Adiciona um produto com uma opção de peso/preço específica ao carrinho.
   * @param {number} productId - O ID do produto.
   * @param {number} selectedOptionIndex - O índice da opção de peso/preço selecionada.
   * @param {number} quantity - A quantidade a ser adicionada.
   * @returns {boolean} True se o item foi adicionado/atualizado, false caso contrário.
   */
  const addItem = (productId, selectedOptionIndex, quantity) => {
    try {
      const product = DataModule.findProductById(productId);
      // Verifica se o produto e a opção são válidos
      if (!product || !product.options[selectedOptionIndex]) {
        NotificationModule.error(
          "Produto ou opção de peso/preço inválida."
        );
        logger.warn(`CartModule: Tentativa de adicionar item inválido. Product ID: ${productId}, Option Index: ${selectedOptionIndex}`);
        return false;
      }

      if (quantity <= 0) {
        NotificationModule.warning("A quantidade deve ser maior que zero.");
        logger.warn(`CartModule: Tentativa de adicionar quantidade zero ou negativa. Quantity: ${quantity}`);
        return false;
      }

      const selectedOption = product.options[selectedOptionIndex];
      // Cria um ID único para o item no carrinho (produto + opção)
      const cartItemId = `${productId}-${selectedOptionIndex}`;

      const existingItem = cartItems.find(
        (item) => item.cartId === cartItemId
      );

      if (existingItem) {
        // Se o item já existe, apenas atualiza a quantidade
        existingItem.quantity += quantity;
        logger.info(`CartModule: Quantidade do item "${product.name} (${selectedOption.description})" atualizada para ${existingItem.quantity}.`);
      } else {
        // Se é um novo item, adiciona ao carrinho
        cartItems.push({
          cartId: cartItemId,
          id: product.id,
          name: product.name,
          quantity: quantity,
          selectedOption: selectedOption, // Armazena a opção completa
        });
        logger.info(`CartModule: Item "${product.name} (${selectedOption.description})" adicionado ao carrinho.`);
      }

      notifyObservers(); // Notifica os observadores sobre a mudança
      NotificationModule.success(
        `${quantity}x ${product.name} (${selectedOption.description}) adicionado ao carrinho!`
      );
      return true;
    } catch (error) {
      logger.error('CartModule: Erro ao adicionar item ao carrinho:', error);
      NotificationModule.error('Erro ao adicionar item ao carrinho.');
      return false;
    }
  };

  /**
   * Remove um item do carrinho com base no seu ID de carrinho.
   * @param {string} cartId - O ID único do item no carrinho.
   */
  const removeItem = (cartId) => {
    try {
      const initialLength = cartItems.length;
      cartItems = cartItems.filter((item) => item.cartId !== cartId); // Filtra o item a ser removido

      if (cartItems.length < initialLength) {
        notifyObservers(); // Notifica se houve remoção
        NotificationModule.info("Item removido do carrinho.");
        logger.info(`CartModule: Item com cartId "${cartId}" removido do carrinho.`);
      } else {
        logger.warn(`CartModule: Tentativa de remover item com cartId "${cartId}" que não existe.`);
      }
    } catch (error) {
      logger.error('CartModule: Erro ao remover item do carrinho:', error);
      NotificationModule.error('Erro ao remover item do carrinho.');
    }
  };

  /**
   * Atualiza a quantidade de um item existente no carrinho.
   * @param {string} cartId - O ID único do item no carrinho.
   * @param {number} change - A mudança na quantidade (ex: +1, -1).
   */
  const updateItemQuantity = (cartId, change) => {
    try {
      const item = cartItems.find((item) => item.cartId === cartId);
      if (!item) {
        logger.warn(`CartModule: Tentativa de atualizar item com cartId "${cartId}" que não existe.`);
        return;
      }

      const newQuantity = item.quantity + change;

      if (newQuantity <= 0) {
        removeItem(cartId); // Remove o item se a quantidade for zero ou negativa
        logger.info(`CartModule: Item "${item.name}" removido pois a quantidade chegou a zero.`);
      } else if (newQuantity > DataModule.CONFIG.MAX_QUANTITY) {
        NotificationModule.warning(`Quantidade máxima de ${DataModule.CONFIG.MAX_QUANTITY} atingida para ${item.name}.`);
        logger.warn(`CartModule: Tentativa de exceder quantidade máxima para item "${item.name}".`);
      } else {
        item.quantity = newQuantity;
        notifyObservers(); // Notifica sobre a atualização
        logger.info(`CartModule: Quantidade do item "${item.name}" atualizada para ${item.quantity}.`);
      }
    } catch (error) {
      logger.error('CartModule: Erro ao atualizar quantidade do item no carrinho:', error);
      NotificationModule.error('Erro ao atualizar quantidade do item no carrinho.');
    }
  };

  /**
   * Limpa todos os itens do carrinho.
   */
  const clearCart = () => {
    try {
      if (cartItems.length === 0) {
        NotificationModule.info("O carrinho já está vazio.");
        logger.info('CartModule: Tentativa de limpar carrinho já vazio.');
        return;
      }

      if (confirm("Tem certeza que deseja limpar o carrinho?")) {
        cartItems = [];
        notifyObservers(); // Notifica que o carrinho foi limpo
        NotificationModule.success("Carrinho limpo com sucesso.");
        logger.info('CartModule: Carrinho limpo.');
      }
    } catch (error) {
      logger.error('CartModule: Erro ao limpar carrinho:', error);
      NotificationModule.error('Erro ao limpar carrinho.');
    }
  };

  /**
   * Calcula os totais do carrinho (número de itens, subtotal, total).
   * @returns {Object} Um objeto com totalItems, subtotal e total.
   */
  const calculateTotals = () => {
    try {
      const totalItems = cartItems.reduce(
        (sum, item) => sum + item.quantity,
        0
      );
      // Calcula o subtotal usando o preço da opção selecionada
      const subtotal = cartItems.reduce(
        (sum, item) => sum + item.selectedOption.price * item.quantity,
        0
      );
      const deliveryFee = 0; // Lógica para taxa de entrega pode ser implementada aqui
      const total = subtotal + deliveryFee;

      logger.debug('CartModule: Totais do carrinho calculados.', { totalItems, subtotal, deliveryFee, total });
      return { totalItems, subtotal, deliveryFee, total };
    } catch (error) {
      logger.error('CartModule: Erro ao calcular totais do carrinho:', error);
      return { totalItems: 0, subtotal: 0, deliveryFee: 0, total: 0 };
    }
  };

  // API pública do módulo do carrinho
  return {
    addItem,
    removeItem,
    updateItemQuantity,
    clearCart,
    calculateTotals,
    addObserver,

    // Getters para acessar o estado do carrinho
    get items() {
      return [...cartItems];
    },
    get isEmpty() {
      return cartItems.length === 0;
    },
  };
})();

// ==================== MÓDULO DE UI (INTERFACE) ====================
const UIModule = (() => {
  "use strict";

  let isCartVisible = window.innerWidth > 1024; // Estado inicial da visibilidade do carrinho

  /**
   * Renderiza todas as categorias do menu e seus produtos.
   * Também gera os botões de filtro de categoria.
   */
  const renderMenu = () => {
    try {
      const menuContainer = UtilsModule.getElement("#categoriesMenu");
      const filtersContainer = UtilsModule.getElement("#categoryFilters");
      if (!menuContainer || !filtersContainer) {
        logger.warn('UIModule: Elementos de menu ou filtro não encontrados para renderização.');
        return;
      }

      menuContainer.innerHTML = "";
      // Remove botões de filtro dinâmicos existentes (mantém o "Todos")
      UtilsModule.getAllElements('.filter-btn:not([data-filter="all"])').forEach((btn) => btn.remove());

      const categories = Object.keys(DataModule.MENU_DATA);

      categories.forEach((categoryKey) => {
        // Formata o nome da categoria para exibição (ex: "bovinos" -> "Bovinos")
        const categoryName =
          categoryKey.charAt(0).toUpperCase() +
          categoryKey.slice(1).replace(/-/g, " ");

        // Cria e adiciona o botão de filtro para a categoria
        const filterBtn = UtilsModule.createElement(
          "button",
          {
            className: "filter-btn",
            dataset: { filter: categoryKey },
            innerHTML: `<i class="fas fa-tag"></i> ${categoryName}`
          }
        );
        filtersContainer.appendChild(filterBtn);

        // Cria a seção da categoria no menu
        const section = UtilsModule.createElement(
          "div",
          {
            className: "category-section",
            dataset: { category: categoryKey },
            innerHTML: `<div class="category-header"><h3>${categoryName}</h3></div>`
          }
        );

        const grid = UtilsModule.createElement("div", {
          className: "products-grid",
        });
        DataModule.MENU_DATA[categoryKey].forEach((product) => {
          grid.innerHTML += createProductCard(product); // Adiciona os cards de produto
        });
        section.appendChild(grid);
        menuContainer.appendChild(section);
      });
      logger.info('UIModule: Menu renderizado com sucesso.');
    } catch (error) {
      logger.error('UIModule: Erro ao renderizar menu:', error);
      NotificationModule.error('Erro ao carregar o cardápio.');
    }
  };

  /**
   * Cria o HTML para um card de produto, incluindo o seletor de peso/preço se necessário.
   * @param {Object} product - O objeto do produto.
   * @returns {string} O HTML do card do produto.
   */
  const createProductCard = (product) => {
    try {
      // Verifica se o produto tem múltiplas opções de peso/preço
      const needsWeightSelector = product.options.length > 1;

      const optionsHTML = needsWeightSelector
        ? `<div class="product-options">
             <select class="weight-selector" data-product-id="${
               product.id
             }" aria-label="Selecione o peso para ${UtilsModule.sanitizeText(product.name)}">
               ${product.options
                 .map(
                   (opt, index) =>
                     `<option value="${index}">${UtilsModule.sanitizeText(
                       opt.description
                     )}</option>`
                 )
                 .join("")}
             </select>
           </div>`
        : "";

      // O preço inicial exibido é sempre o da primeira opção
      const initialPrice = UtilsModule.formatCurrency(
        product.options[0].price
      );
      // A quantidade inicial para adicionar ao carrinho é 1
      const initialQuantity = DataModule.CONFIG.MIN_QUANTITY;

      return `
        <div class="product-card" data-id="${product.id}" role="group" aria-labelledby="product-name-${product.id}">
            <div class="product-info">
                <h4 class="product-name" id="product-name-${product.id}">${UtilsModule.sanitizeText(
                  product.name
                )}</h4>
            </div>
            ${optionsHTML}
            <div class="product-price" id="price-${
              product.id
            }">${initialPrice}</div>
            <div class="product-actions">
                <div class="quantity-controls">
                    <button class="qty-btn" data-action="change-quantity" data-product-id="${
                      product.id
                    }" data-change="-1" aria-label="Diminuir quantidade de ${
        UtilsModule.sanitizeText(product.name)
      }">
                        <i class="fas fa-minus"></i>
                    </button>
                    <span class="quantity" id="qty-${
                      product.id
                    }">${initialQuantity}</span>
                    <button class="qty-btn" data-action="change-quantity" data-product-id="${
                      product.id
                    }" data-change="1" aria-label="Aumentar quantidade de ${
        UtilsModule.sanitizeText(product.name)
      }">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>
                <button class="btn-add-to-cart" data-action="add-to-cart" data-product-id="${
                  product.id
                }" aria-label="Adicionar ${UtilsModule.sanitizeText(product.name)} ao carrinho">
                    <i class="fas fa-cart-plus"></i>
                    <span>Adicionar</span>
                </button>
            </div>
        </div>`;
    } catch (error) {
      logger.error(`UIModule: Erro ao criar card de produto para ${product.name}:`, error);
      return '';
    }
  };

  /**
   * Atualiza o preço exibido em um card de produto quando a opção de peso é alterada.
   * @param {number} productId - O ID do produto.
   * @param {number} optionIndex - O índice da nova opção selecionada.
   */
  const updateProductPrice = (productId, optionIndex) => {
    try {
      const product = DataModule.findProductById(productId);
      const priceElement = UtilsModule.getElement(`#price-${productId}`);
      if (product && priceElement && product.options[optionIndex]) {
        const newPrice = product.options[optionIndex].price;
        priceElement.textContent = UtilsModule.formatCurrency(newPrice);
        logger.debug(`UIModule: Preço do produto ${productId} atualizado para a opção ${optionIndex}.`);
      } else {
        logger.warn(`UIModule: Não foi possível atualizar preço para produto ${productId}, opção ${optionIndex}.`);
      }
    } catch (error) {
      logger.error('UIModule: Erro ao atualizar preço do produto:', error);
    }
  };

  /**
   * Cria o HTML para um item individual no carrinho.
   * @param {Object} item - O objeto do item do carrinho.
   * @returns {string} O HTML do item do carrinho.
   */
  const createCartItemHTML = (item) => {
    try {
      return `
        <div class="cart-item" data-cart-id="${item.cartId}" role="listitem">
            <div class="item-details">
                <h5 class="item-name">${UtilsModule.sanitizeText(
                  item.name
                )}</h5>
                <p class="item-description">${UtilsModule.sanitizeText(
                  item.selectedOption.description
                )}</p>
                <p class="item-price">${UtilsModule.formatCurrency(
                  item.selectedOption.price
                )}</p>
            </div>
            <div class="item-controls">
                <button class="qty-btn" data-action="update-cart-item" data-cart-id="${
                  item.cartId
                }" data-change="-1" aria-label="Diminuir quantidade de ${
        UtilsModule.sanitizeText(item.name)
      } ${UtilsModule.sanitizeText(item.selectedOption.description)}">
                    <i class="fas fa-minus"></i>
                </button>
                <span class="quantity">${item.quantity}</span>
                <button class="qty-btn" data-action="update-cart-item" data-cart-id="${
                  item.cartId
                }" data-change="1" aria-label="Aumentar quantidade de ${
        UtilsModule.sanitizeText(item.name)
      } ${UtilsModule.sanitizeText(item.selectedOption.description)}">
                    <i class="fas fa-plus"></i>
                </button>
                <button class="btn-remove" data-action="remove-from-cart" data-cart-id="${
                  item.cartId
                }" aria-label="Remover ${UtilsModule.sanitizeText(item.name)} ${
        UtilsModule.sanitizeText(item.selectedOption.description)
      } do carrinho">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        </div>`;
    } catch (error) {
      logger.error(`UIModule: Erro ao criar HTML para item do carrinho ${item.name}:`, error);
      return '';
    }
  };

  /**
   * Renderiza o conteúdo do carrinho com base nos itens atuais.
   * @param {Array<Object>} cartItems - O array de itens do carrinho.
   */
  const renderCart = (cartItems) => {
    try {
      const cartItemsContainer = UtilsModule.getElement("#cartItems");
      if (!cartItemsContainer) {
        logger.warn('UIModule: Container de itens do carrinho não encontrado para renderização.');
        return;
      }

      if (cartItems.length === 0) {
        cartItemsContainer.innerHTML = `
            <div class="empty-cart">
                <i class="fas fa-cart-plus"></i>
                <p>Seu carrinho está vazio</p>
                <span>Adicione itens do cardápio</span>
            </div>
        `;
      } else {
        cartItemsContainer.innerHTML = cartItems
          .map(createCartItemHTML)
          .join("");
      }
      updateCartSummary(); // Atualiza o resumo do carrinho
      logger.debug('UIModule: Carrinho renderizado.');
    } catch (error) {
      logger.error('UIModule: Erro ao renderizar carrinho:', error);
    }
  };

  /**
   * Atualiza os elementos de resumo do carrinho (contagem de itens, subtotal, total).
   */
  const updateCartSummary = () => {
    try {
      const totals = CartModule.calculateTotals();

      // Atualiza os elementos do DOM com os totais calculados
      const cartCountElement = UtilsModule.getElement("#cartCount");
      if (cartCountElement) cartCountElement.textContent = totals.totalItems.toString();

      const itemsCountElement = UtilsModule.getElement("#itemsCount");
      if (itemsCountElement) itemsCountElement.textContent = `${totals.totalItems} ${totals.totalItems === 1 ? "item" : "itens"}`;

      const subtotalElement = UtilsModule.getElement("#subtotal");
      if (subtotalElement) subtotalElement.textContent = UtilsModule.formatCurrency(totals.subtotal);

      const totalPriceElement = UtilsModule.getElement("#totalPrice");
      if (totalPriceElement) totalPriceElement.textContent = UtilsModule.formatCurrency(totals.total);

      logger.debug('UIModule: Resumo do carrinho atualizado.', totals);
    } catch (error) {
      logger.error('UIModule: Erro ao atualizar resumo do carrinho:', error);
    }
  };

  /**
   * Atualiza o horário atual exibido no status card.
   */
  const updateCurrentTime = () => {
    try {
      const timeElement = UtilsModule.getElement("#currentTime");
      if (timeElement) {
        timeElement.textContent = UtilsModule.formatTime();
        logger.debug('UIModule: Hora atual da UI atualizada.');
      }
    } catch (error) {
      logger.error('UIModule: Erro ao atualizar hora atual da UI:', error);
    }
  };

  /**
   * Atualiza os serviços disponíveis exibidos no status card.
   * (Atualmente em modo demonstração, sempre disponíveis).
   */
  const updateAvailableServices = () => {
    try {
      const servicesContainer =
        UtilsModule.getElement("#availableServices");
      if (!servicesContainer) {
        logger.warn('UIModule: Container de serviços disponíveis não encontrado para atualização.');
        return;
      }

      // Esta lógica deve vir de um módulo de disponibilidade real, mas para demonstração:
      const availableServices = [
        { name: "Almoço", icon: "fas fa-sun" },
        { name: "Assados Completos", icon: "fas fa-star" },
        { name: "Jantinha", icon: "fas fa-moon" },
      ];

      servicesContainer.innerHTML = availableServices
        .map(
          (service) => `
                <span class="service-tag available">
                    <i class="${service.icon}"></i>
                    ${service.name}
                </span>
            `
        )
        .join("");
      logger.debug('UIModule: Serviços disponíveis atualizados (modo demonstração).');
    } catch (error) {
      logger.error('UIModule: Erro ao atualizar serviços disponíveis:', error);
    }
  };

  /**
   * Alterna a visibilidade da seção do carrinho.
   */
  const toggleCart = () => {
    try {
      const cartSection = UtilsModule.getElement("#cartSection");
      if (cartSection) {
        cartSection.classList.toggle("visible"); // Adiciona/remove classe para controlar visibilidade
        isCartVisible = cartSection.classList.contains("visible");
        logger.info(`UIModule: Carrinho ${isCartVisible ? 'visível' : 'oculto'}.`);
      } else {
        logger.warn('UIModule: Seção do carrinho #cartSection não encontrada para alternar visibilidade.');
      }
    } catch (error) {
      logger.error('UIModule: Erro ao alternar visibilidade do carrinho:', error);
    }
  };

  /**
   * Configura a responsividade do layout, especialmente a visibilidade do carrinho.
   */
  const setupResponsive = () => {
    try {
      const handleResize = UtilsModule.debounce(() => {
        const cartSection = UtilsModule.getElement("#cartSection");
        if (!cartSection) return;

        // Em telas maiores (desktop), o carrinho deve estar visível por padrão
        if (window.innerWidth > 1024) {
          cartSection.classList.add("visible");
          isCartVisible = true;
        } else {
          // Em telas menores, se o carrinho estava aberto, fecha-o
          if (isCartVisible && window.innerWidth <= 1024) {
            cartSection.classList.remove("visible");
            isCartVisible = false;
          }
        }
        logger.debug('UIModule: Ajuste de responsividade do carrinho executado.');
      }, 250); // Usa debounce para otimizar o evento de redimensionamento

      window.addEventListener("resize", handleResize);
      handleResize(); // Executa a verificação inicial ao carregar a página
      logger.info('UIModule: Listener de redimensionamento configurado.');
    } catch (error) {
      logger.error('UIModule: Erro ao configurar responsividade:', error);
    }
  };

  // API pública do módulo de UI
  return {
    renderMenu,
    renderCart,
    updateProductPrice,
    updateCurrentTime,
    updateAvailableServices,
    toggleCart,
    setupResponsive,
  };
})();

// ==================== MÓDULO DE AGENDAMENTO ====================
const ScheduleModule = (() => {
  "use strict";

  /**
   * Exibe o modal de agendamento de pedido.
   */
  const showModal = () => {
    try {
      if (CartModule.isEmpty) {
        NotificationModule.warning(
          "Adicione itens ao carrinho antes de agendar!"
        );
        logger.warn('ScheduleModule: Tentativa de abrir modal de agendamento com carrinho vazio.');
        return;
      }

      const modal = UtilsModule.getElement("#modalAgendamento");
      if (modal) {
        modal.style.display = "flex";
        modal.setAttribute("aria-hidden", "false"); // Torna o modal visível para leitores de tela
        modal.setAttribute("aria-modal", "true"); // Indica que é um modal

        // Define a data mínima do input de data como o dia atual
        const dateInput = UtilsModule.getElement("#agendData");
        if (dateInput) {
          dateInput.min = new Date().toISOString().split("T")[0];
        }

        // Foca no primeiro campo do formulário para acessibilidade
        setTimeout(() => {
          if (dateInput) dateInput.focus();
        }, 100);
        logger.info('ScheduleModule: Modal de agendamento exibido.');
      } else {
        logger.warn('ScheduleModule: Modal #modalAgendamento não encontrado.');
      }
    } catch (error) {
      logger.error('ScheduleModule: Erro ao exibir modal de agendamento:', error);
      NotificationModule.error('Erro ao abrir agendamento.');
    }
  };

  /**
   * Fecha o modal de agendamento de pedido.
   */
  const closeModal = () => {
    try {
      const modal = UtilsModule.getElement("#modalAgendamento");
      if (modal) {
        modal.style.display = "none";
        modal.setAttribute("aria-hidden", "true"); // Oculta o modal para leitores de tela
        modal.removeAttribute("aria-modal"); // Remove atributo de modal
        logger.info('ScheduleModule: Modal de agendamento fechado.');
      } else {
        logger.warn('ScheduleModule: Modal #modalAgendamento não encontrado para fechar.');
      }
    } catch (error) {
      logger.error('ScheduleModule: Erro ao fechar modal de agendamento:', error);
    }
  };

  /**
   * Confirma o agendamento do pedido, exibe um resumo e fecha o modal.
   * @param {Event} event - O evento de submissão do formulário.
   */
  const confirmSchedule = (event) => {
    try {
      event.preventDefault(); // Previne o comportamento padrão de submissão do formulário

      const data = UtilsModule.getElement("#agendData")?.value;
      const horario = UtilsModule.getElement("#agendHorario")?.value;

      if (!data || !horario) {
        NotificationModule.error("Preencha todos os campos para agendar!");
        logger.warn('ScheduleModule: Tentativa de confirmar agendamento com campos vazios.');
        return;
      }

      const totals = CartModule.calculateTotals();
      // Calcula o valor antecipado com base na porcentagem configurada
      const valorAntecipado = (
        totals.total * DataModule.CONFIG.SCHEDULE_ADVANCE_PERCENTAGE
      ).toFixed(2);

      const message = `Agendamento confirmado!
Data: ${new Date(data).toLocaleDateString("pt-BR")}
Horário: ${horario}

Valor total: ${UtilsModule.formatCurrency(totals.total)}
Valor antecipado (PIX): ${UtilsModule.formatCurrency(
        parseFloat(valorAntecipado)
      )}

Você receberá o PIX em breve para pagamento antecipado.`;

      alert(message); // Exibe um alerta com o resumo do agendamento
      closeModal(); // Fecha o modal

      NotificationModule.success("Agendamento confirmado com sucesso!");
      logger.info('ScheduleModule: Agendamento confirmado.', { data, horario, totals });
    } catch (error) {
      logger.error('ScheduleModule: Erro ao confirmar agendamento:', error);
      NotificationModule.error('Erro ao confirmar agendamento.');
    }
  };

  // API pública do módulo de agendamento
  return {
    showModal,
    closeModal,
    confirmSchedule,
  };
})();

// ==================== MÓDULO PRINCIPAL (APP) ====================
const App = (() => {
  "use strict";

  /**
   * Manipula cliques globais baseados no atributo data-action.
   * @param {Event} event - O evento de clique.
   */
  const handleGlobalActions = (event) => {
    try {
      const target = event.target.closest("[data-action]"); // Encontra o elemento com data-action
      if (!target) {
        logger.debug('App: Evento de clique em elemento sem data-action.');
        return;
      }

      const { action, productId, cartId, change } = target.dataset;
      const parsedProductId = parseInt(productId);
      const parsedChange = parseInt(change);

      // Previne o comportamento padrão de botões para evitar recarregamento da página
      if (target.tagName === "BUTTON") {
        event.preventDefault();
      }

      logger.info(`App: Ação disparada: ${action}`);

      // Roteamento das ações com base no atributo data-action
      switch (action) {
        case "toggle-cart":
          UIModule.toggleCart();
          break;
        case "navigate-home":
          // Redireciona para a página inicial (index.php)
          window.location.href = "index.php";
          break;
        case "clear-cart":
          CartModule.clearCart();
          break;
        case "change-quantity": {
          // Ação para mudar a quantidade no card do produto
          if (isNaN(parsedProductId) || isNaN(parsedChange)) {
            logger.warn('App: change-quantity com productId ou change inválido.');
            return;
          }
          const qtyElement = UtilsModule.getElement(
            `#qty-${parsedProductId}`
          );
          if (qtyElement) {
            let currentQty = parseInt(qtyElement.textContent);
            // Garante que a quantidade não seja menor que a mínima configurada
            currentQty = Math.max(
              DataModule.CONFIG.MIN_QUANTITY,
              currentQty + parsedChange
            );
            // Garante que a quantidade não exceda a máxima configurada
            currentQty = Math.min(
              DataModule.CONFIG.MAX_QUANTITY,
              currentQty
            );
            qtyElement.textContent = currentQty.toString();
            logger.debug(`App: Quantidade do produto ${parsedProductId} alterada para ${currentQty}.`);
          }
          break;
        }
        case "add-to-cart": {
          // Ação para adicionar o produto ao carrinho
          if (isNaN(parsedProductId)) {
            logger.warn('App: add-to-cart com productId inválido.');
            return;
          }
          const qtyElement = UtilsModule.getElement(
            `#qty-${parsedProductId}`
          );
          // Obtém a quantidade atual exibida no card, ou 1 como padrão
          const quantity = qtyElement
            ? parseInt(qtyElement.textContent)
            : DataModule.CONFIG.MIN_QUANTITY;

          // Obtém o índice da opção de peso/preço selecionada
          const selector = UtilsModule.getElement(
            `.weight-selector[data-product-id="${parsedProductId}"]`
          );
          const selectedOptionIndex = selector
            ? parseInt(selector.value)
            : 0; // Padrão: primeira opção

          if (
            CartModule.addItem(
              parsedProductId,
              selectedOptionIndex,
              quantity
            )
          ) {
            // Após adicionar ao carrinho, reseta a quantidade no card para a mínima
            if (qtyElement)
              qtyElement.textContent =
                DataModule.CONFIG.MIN_QUANTITY.toString();
          }
          break;
        }
        case "update-cart-item": // Ação para atualizar a quantidade de um item no carrinho
          if (cartId && !isNaN(parsedChange)) {
            CartModule.updateItemQuantity(cartId, parsedChange);
          } else {
            logger.warn('App: update-cart-item com cartId ou change inválido.');
          }
          break;
        case "remove-from-cart": // Ação para remover um item do carrinho
          if (cartId) {
            CartModule.removeItem(cartId);
          } else {
            logger.warn('App: remove-from-cart com cartId inválido.');
          }
          break;
        case "show-schedule-modal":
          ScheduleModule.showModal();
          break;
        case "close-schedule-modal":
          ScheduleModule.closeModal();
          break;
        case "finalize-order":
          finalizeOrder(); // Chama a função de finalização de pedido
          break;
        default:
          logger.warn(`App: Ação não reconhecida: ${action}`);
      }
    } catch (error) {
      logger.error('App: Erro em handleGlobalActions:', error);
      NotificationModule.error('Ocorreu um erro inesperado.');
    }
  };

  /**
   * Gerencia a filtragem de produtos por categoria.
   * @param {Event} event - O evento de clique no botão de filtro.
   */
  const handleFilter = (event) => {
    try {
      const target = event.target.closest("[data-filter]");
      if (!target) {
        logger.debug('App: Evento de filtro em elemento sem data-filter.');
        return;
      }

      // Remove a classe 'active' de todos os botões de filtro
      UtilsModule.getAllElements(".filter-btn.active").forEach((b) =>
        b.classList.remove("active")
      );
      target.classList.add("active"); // Adiciona 'active' ao botão clicado

      const filter = target.dataset.filter;
      // Exibe ou oculta as seções de categoria com base no filtro
      UtilsModule.getAllElements(".category-section").forEach((sec) => {
        sec.style.display =
          filter === "all" || sec.dataset.category === filter
            ? "block"
            : "none";
      });
      logger.info(`App: Filtro de categoria aplicado: ${filter}.`);
    } catch (error) {
      logger.error('App: Erro em handleFilter:', error);
    }
  };

  /**
   * Gerencia a mudança de opção nos seletores de peso/preço.
   * @param {Event} event - O evento de 'change' no seletor.
   */
  const handleOptionChange = (event) => {
    try {
      if (event.target.matches(".weight-selector")) {
        const productId = parseInt(event.target.dataset.productId);
        const optionIndex = parseInt(event.target.value);
        if (!isNaN(productId) && !isNaN(optionIndex)) {
          UIModule.updateProductPrice(productId, optionIndex); // Atualiza o preço exibido
          logger.debug(`App: Opção de peso/preço alterada para produto ${productId}, opção ${optionIndex}.`);
        } else {
          logger.warn('App: handleOptionChange com productId ou optionIndex inválido.');
        }
      }
    } catch (error) {
      logger.error('App: Erro em handleOptionChange:', error);
    }
  };

  /**
   * Finaliza o pedido, exibe um resumo e notifica o usuário.
   * Esta função deve ser expandida para enviar dados ao servidor.
   */
  const finalizeOrder = () => {
    try {
      if (CartModule.isEmpty) {
        NotificationModule.warning("Adicione itens ao carrinho primeiro!");
        logger.warn('App: Tentativa de finalizar pedido com carrinho vazio.');
        return;
      }

      const totals = CartModule.calculateTotals();

      const message = `Pedido finalizado com sucesso!

Itens: ${totals.totalItems} produtos
Total: ${UtilsModule.formatCurrency(totals.total)}

Você será redirecionado para finalização do pagamento e dados de entrega.`;

      alert(message); // Alerta simples para demonstração

      // TODO: Implementar envio de dados do carrinho para o servidor via AJAX
      // Exemplo:
      /*
      fetch('/api/finalize-order', {
          method: 'POST',
          headers: {
              'Content-Type': 'application/json',
              'X-CSRF-Token': userData.csrfToken // Envia o token CSRF
          },
          body: JSON.stringify({
              userId: userData.id,
              cart: CartModule.items,
              totals: totals,
              // ... outros dados
          })
      })
      .then(response => response.json())
      .then(data => {
          if (data.success) {
              NotificationModule.success("Pedido enviado com sucesso!");
              CartModule.clearCart(); // Limpa o carrinho após o envio
              // Redirecionar para página de confirmação ou pagamento
              window.location.href = "order_confirmation.php?orderId=" + data.orderId;
          } else {
              NotificationModule.error(data.message || "Erro ao finalizar pedido.");
          }
      })
      .catch(error => {
          logger.error('App: Erro ao enviar pedido:', error);
          NotificationModule.error("Erro de comunicação ao finalizar pedido.");
      });
      */

      NotificationModule.success("Pedido enviado com sucesso!");
      logger.info('App: Pedido finalizado (simulação).', { userId: userData.id, totals });
    } catch (error) {
      logger.error('App: Erro ao finalizar pedido:', error);
      NotificationModule.error('Erro ao finalizar pedido.');
    }
  };

  /**
   * Inicializa a aplicação, configurando a UI, eventos e observadores.
   */
  const init = () => {
    try {
      logger.info("App: 🚀 Página de Cardápio inicializando...");

      // 1. Ler dados do HTML
      const appDataElement = UtilsModule.getElement('#app-data');
      if (appDataElement) {
        userData.name = appDataElement.dataset.userName;
        userData.id = appDataElement.dataset.userId;
        userData.csrfToken = appDataElement.dataset.csrfToken;
        userData.devMode = appDataElement.dataset.devMode === 'true';
        logger.debug('App: Dados do usuário lidos do HTML.', userData);
      } else {
        logger.warn('App: Elemento #app-data não encontrado. Usando dados de usuário padrão/vazios.');
        userData = { name: "Visitante", id: "0", csrfToken: "", devMode: false };
      }

      // 2. Renderiza a interface inicial
      UIModule.renderMenu();
      UIModule.updateCurrentTime();
      UIModule.updateAvailableServices();
      UIModule.setupResponsive();
      CartModule.addObserver(UIModule.renderCart); // O carrinho observará as mudanças na UI

      // 3. Configura os listeners de eventos globais e específicos
      document.addEventListener("click", handleGlobalActions);
      const categoryFiltersElement = UtilsModule.getElement("#categoryFilters");
      if (categoryFiltersElement) {
        categoryFiltersElement.addEventListener("click", handleFilter);
      } else {
        logger.warn('App: Elemento #categoryFilters não encontrado para listener.');
      }

      const categoriesMenuElement = UtilsModule.getElement("#categoriesMenu");
      if (categoriesMenuElement) {
        // Delegação de evento para mudanças nos seletores de peso
        categoriesMenuElement.addEventListener("change", handleOptionChange);
      } else {
        logger.warn('App: Elemento #categoriesMenu não encontrado para listener.');
      }

      // Listener para o formulário de agendamento
      const scheduleForm = UtilsModule.getElement("#scheduleForm");
      if (scheduleForm) {
        scheduleForm.addEventListener("submit", ScheduleModule.confirmSchedule);
      } else {
        logger.warn('App: Formulário #scheduleForm não encontrado para listener.');
      }


      // 4. Configura a atualização periódica do relógio
      setInterval(
        UIModule.updateCurrentTime,
        DataModule.CONFIG.UPDATE_TIME_INTERVAL
      );

      logger.info("App: ✅ Página de Cardápio inicializada com sucesso!");

      // 5. Exibe mensagem de boas-vindas ao usuário
      if (userData && userData.name && userData.name !== "Visitante") {
        NotificationModule.success(`Bem-vindo(a) ${userData.name}!`, 2000);
        logger.info(`App: Usuário ${userData.name} saudado.`);
      } else {
        logger.info('App: Usuário Visitante saudado.');
      }

    } catch (error) {
      logger.error("App: ❌ Erro na inicialização da aplicação:", error);
      NotificationModule.error(
        "Erro ao carregar o cardápio. Tente recarregar a página."
      );
    }
  };

  return {
    init
  };
})();

// ==================== INICIALIZAÇÃO ====================
// Inicia a aplicação quando o DOM estiver completamente carregado
document.addEventListener("DOMContentLoaded", App.init);

// Exportar módulos para debug (apenas em desenvolvimento)
if (userData.devMode) { // Usa a flag devMode lida do HTML
  window.DebugModules = {
    Data: DataModule,
    Utils: UtilsModule,
    Notification: NotificationModule,
    Cart: CartModule,
    UI: UIModule,
    Schedule: ScheduleModule,
    App: App,
    userData: userData // Exporta os dados do usuário para debug
  };
  logger.info("App: DebugModules estão disponíveis em `window.DebugModules` para depuração local.");
}