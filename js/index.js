/**
 * BARATÃO ASSADOS - PÁGINA HOME
 *
 * Este arquivo JavaScript gerencia a lógica de interface do usuário,
 * disponibilidade de serviços, navegação e notificações para a página Home.
 * Utiliza um sistema de módulos para organização e um logger integrado
 * para depuração e monitoramento.
 *
 * IMPORTANTE: O arquivo `js/logger.js` DEVE ser incluído no HTML ANTES deste script.
 * Exemplo no HTML:
 * <script src="js/logger.js" defer></script>
 * <script src="js/index.js" defer></script>
 *
 * Autor: Adapta ONE 26 (Cláudio)
 * Data: 2023-10-27
 * Versão: 1.0.0
 */

// Dados do usuário do PHP (assumindo que são injetados no HTML antes deste script)
// Exemplo: <script>const USER_DATA = { nome: "<?php echo htmlspecialchars($nomeUsuario, ENT_QUOTES, 'UTF-8'); ?>", id: "<?php echo htmlspecialchars($usuarioId, ENT_QUOTES, 'UTF-8'); ?>" };</script>
// Para este arquivo JS gerado, assumimos que USER_DATA é globalmente disponível.
const USER_DATA = typeof window.USER_DATA !== 'undefined' ? window.USER_DATA : { nome: "Visitante", id: "0" };

// O logger principal da aplicação agora é a instância global fornecida por logger.js
const appLogger = window.logger;

// ==================== MÓDULO DE DISPONIBILIDADE ====================
const AvailabilityModule = (() => {
  "use strict";
  // Usa a instância global do logger
  const logger = window.logger;

  /**
   * Verifica se uma data específica é um feriado fixo.
   * @param {Date} date - A data a ser verificada.
   * @returns {boolean} True se for feriado, false caso contrário.
   */
  const isHoliday = (date) => {
    try {
      const month = date.getMonth() + 1; // getMonth() retorna 0-11
      const day = date.getDate();

      const fixedHolidays = [
        { month: 1, day: 1 }, { month: 4, day: 21 }, { month: 5, day: 1 },
        { month: 9, day: 7 }, { month: 10, day: 12 }, { month: 11, day: 2 },
        { month: 11, day: 15 }, { month: 12, day: 25 },
      ];

      const isFixedHoliday = fixedHolidays.some(
        (holiday) => holiday.month === month && holiday.day === day
      );
      logger.debug(`Verificando se ${date.toDateString()} é feriado: ${isFixedHoliday}`);
      return isFixedHoliday;
    } catch (error) {
      logger.error('Erro em isHoliday:', error);
      return false;
    }
  };

  /**
   * Verifica se o horário atual está dentro de um intervalo de tempo.
   * @param {number} currentHour - Hora atual (0-23).
   * @param {number} currentMinute - Minuto atual (0-59).
   * @param {string} startTime - Hora de início no formato "HH:MM".
   * @param {string} endTime - Hora de término no formato "HH:MM".
   * @returns {boolean} True se estiver dentro do intervalo, false caso contrário.
   */
  const isWithinTimeRange = (
    currentHour, currentMinute, startTime, endTime
  ) => {
    try {
      const [startHour, startMin] = startTime.split(":").map(Number);
      const [endHour, endMin] = endTime.split(":").map(Number);

      const currentTotalMinutes = currentHour * 60 + currentMinute;
      const startTotalMinutes = startHour * 60 + startMin;
      const endTotalMinutes = endHour * 60 + endMin;

      const isWithin = (
        currentTotalMinutes >= startTotalMinutes &&
        currentTotalMinutes < endTotalMinutes
      );
      logger.debug(`Verificando intervalo de tempo ${startTime}-${endTime} para ${currentHour}:${currentMinute}: ${isWithin}`);
      return isWithin;
    } catch (error) {
      logger.error('Erro em isWithinTimeRange:', error);
      return false;
    }
  };

  /**
   * Retorna os serviços disponíveis com base na data e hora atuais.
   * @param {Date} date - A data e hora a serem verificadas (padrão: new Date()).
   * @returns {object} Um objeto contendo os serviços e sua disponibilidade.
   */
  const getAvailableServices = (date = new Date()) => {
    try {
      const dayOfWeek = date.getDay(); // 0 = Domingo, 1 = Segunda, ..., 6 = Sábado
      const currentHour = date.getHours();
      const currentMinute = date.getMinutes();
      const isHolidayToday = isHoliday(date);

      logger.debug(`Hora atual: ${currentHour}:${currentMinute}, Dia: ${dayOfWeek}, Feriado: ${isHolidayToday}`);

      const services = {
        almoco: { name: "Almoço", icon: "fas fa-sun", available: false, description: "Cardápio completo de almoço", schedule: "Quinta-feira, Domingo e Feriados (11:00 às 15:00)" },
        assados: { name: "Assados", icon: "fas fa-fire", available: false, type: null, description: "", schedule: "" },
        jantinha: { name: "Jantinha", icon: "fas fa-moon", available: false, description: "Opções para o final do dia", schedule: "Quarta a Sexta-feira (18:00 às 22:00)" },
      };

      // Lógica para Almoço
      if (
        (dayOfWeek === 4 || dayOfWeek === 0 || isHolidayToday) && // Quinta, Domingo ou Feriado
        isWithinTimeRange(currentHour, currentMinute, "11:00", "15:00")
      ) {
        services.almoco.available = true;
        logger.debug('Serviço de Almoço disponível.');
      }

      // Lógica para Assados
      if (
        (dayOfWeek === 4 || dayOfWeek === 5) && // Quinta ou Sexta
        isWithinTimeRange(currentHour, currentMinute, "18:00", "22:00")
      ) {
        services.assados.available = true;
        services.assados.type = "basico";
        services.assados.name = "Assados Básicos";
        services.assados.description = "Seleção básica de assados";
        services.assados.schedule = "Quinta e Sexta-feira (18:00 às 22:00)";
        logger.debug('Serviço de Assados Básicos disponível.');
      } else if (
        (dayOfWeek === 6 || dayOfWeek === 0 || isHolidayToday) && // Sábado, Domingo ou Feriado
        isWithinTimeRange(currentHour, currentMinute, "18:00", "22:00")
      ) {
        services.assados.available = true;
        services.assados.type = "completo";
        services.assados.name = "Assados Completos";
        services.assados.description = "Cardápio completo de assados";
        services.assados.schedule =
          "Sábado, Domingo e Feriados (18:00 às 22:00)";
        logger.debug('Serviço de Assados Completos disponível.');
      }

      // Lógica para Jantinha
      if (
        dayOfWeek >= 3 && dayOfWeek <= 5 && // Quarta, Quinta, Sexta
        isWithinTimeRange(currentHour, currentMinute, "18:00", "22:00")
      ) {
        services.jantinha.available = true;
        logger.debug('Serviço de Jantinha disponível.');
      }

      logger.debug('Serviços disponíveis calculados:', services);
      return services;
    } catch (error) {
      logger.error('Erro em getAvailableServices:', error);
      return {};
    }
  };

  /**
   * Retorna o status geral do estabelecimento (aberto/fechado) e os serviços disponíveis.
   * @param {Date} date - A data e hora a serem verificadas (padrão: new Date()).
   * @returns {object} Objeto com isOpen, message, services, currentTime e currentDay.
   */
  const getStatus = (date = new Date()) => {
    try {
      const services = getAvailableServices(date);
      const hasAnyService = Object.values(services).some(
        (service) => service.available
      );

      const status = {
        isOpen: hasAnyService,
        message: hasAnyService ? "Aberto agora" : "Fechado no momento",
        services: services,
        currentTime: date.toLocaleTimeString("pt-BR", { hour: "2-digit", minute: "2-digit" }),
        currentDay: date.toLocaleDateString("pt-BR", { weekday: "long" }),
      };
      logger.debug('Status do estabelecimento calculado:', status);
      return status;
    } catch (error) {
      logger.error('Erro em getStatus:', error);
      return { isOpen: false, message: "Erro ao verificar status", services: {}, currentTime: "", currentDay: "" };
    }
  };

  /**
   * Retorna uma string indicando o próximo horário de funcionamento disponível.
   * @param {Date} date - A data e hora atuais (padrão: new Date()).
   * @returns {string} Mensagem sobre o próximo horário.
   */
  const getNextAvailableTime = (date = new Date()) => {
    try {
      const currentDay = date.getDay();
      const currentHour = date.getHours();

      // Verifica disponibilidade para o mesmo dia
      if (currentHour < 22) { // Assumindo fechamento às 22:00
        if (currentDay === 4 && currentHour < 11) return "Almoço disponível hoje às 11:00"; // Quinta
        if (currentDay === 0 && currentHour < 11) return "Almoço disponível hoje às 11:00"; // Domingo
        if ((currentDay >= 3 && currentDay <= 5) && currentHour < 18) return "Serviços disponíveis hoje às 18:00"; // Quarta, Quinta, Sexta
        if ((currentDay === 6 || currentDay === 0) && currentHour < 18) return "Assados Completos disponíveis hoje às 18:00"; // Sábado, Domingo
      }

      // Verifica disponibilidade para os próximos dias
      if (currentDay === 0 && currentHour >= 18) return "Próximo funcionamento: Quarta-feira às 18:00"; // Domingo à noite
      if (currentDay === 1 || currentDay === 2) return "Próximo funcionamento: Quarta-feira às 18:00"; // Segunda ou Terça
      if (currentDay === 6 && currentHour >= 22) return "Próximo funcionamento: Domingo às 11:00"; // Sábado à noite
      if (currentDay === 5 && currentHour >= 22) return "Próximo funcionamento: Sábado às 18:00"; // Sexta à noite
      if (currentDay === 4 && currentHour >= 22) return "Próximo funcionamento: Sexta-feira às 18:00"; // Quinta à noite
      if (currentDay === 3 && currentHour >= 22) return "Próximo funcionamento: Quinta-feira às 11:00"; // Quarta à noite


      logger.debug('Próximo horário disponível calculado:', "Consulte nossos horários de funcionamento");
      return "Consulte nossos horários de funcionamento";
    } catch (error) {
      logger.error('Erro em getNextAvailableTime:', error);
      return "Erro ao calcular próximo horário";
    }
  };

  return {
    isHoliday,
    isWithinTimeRange, // Exportado para testes ou uso interno se necessário
    getAvailableServices,
    getStatus,
    getNextAvailableTime,
  };
})();

// ==================== MÓDULO DE NAVEGAÇÃO ====================
const NavigationModule = (() => {
  "use strict";
  // Usa a instância global do logger
  const logger = window.logger;

  /**
   * Redireciona para a página do cardápio.
   */
  const openCardapio = () => {
    try {
      logger.info('Redirecionando para cardapio.php');
      window.location.href = "cardapio.php";
    } catch (error) {
      logger.error('Erro ao abrir cardápio:', error);
    }
  };

  /**
   * Exibe o modal de estabelecimento fechado.
   */
  const showClosedModal = () => {
    try {
      const modal = UtilsModule.getElement("#modalEstabelecimentoFechado");
      if (modal) {
        logger.debug('Exibindo modal de estabelecimento fechado.');
        updateModalCurrentStatus();
        addSchedulingButtonToModal();
        modal.style.display = "flex";
        modal.setAttribute("aria-hidden", "false");
        document.body.style.overflow = "hidden"; // Previne scroll do body
      } else {
        logger.warn('Modal #modalEstabelecimentoFechado não encontrado.');
      }
    } catch (error) {
      logger.error('Erro ao exibir modal de fechado:', error);
    }
  };

  /**
   * Adiciona um botão de agendamento ao modal de estabelecimento fechado.
   */
  const addSchedulingButtonToModal = () => {
    try {
      const modalActions = UtilsModule.getElement(".modal-actions");
      if (!modalActions) {
        logger.warn('Container de ações do modal não encontrado para o botão de agendamento.');
        return;
      }

      // Evita adicionar o botão múltiplas vezes
      if (modalActions.querySelector(".btn-schedule-order")) {
        logger.debug('Botão de agendamento já existe no modal.');
        return;
      }

      const scheduleButton = UtilsModule.createElement("button", {
        className: "btn-schedule-order",
        dataset: { action: "open-scheduling" },
        ariaLabel: "Agendar Pedido",
        innerHTML: `<i class="fas fa-calendar-plus"></i> Agendar Pedido`
      });

      const closeButton = modalActions.querySelector(".btn-close-modal");
      if (closeButton) {
        modalActions.insertBefore(scheduleButton, closeButton);
        logger.debug('Botão de agendamento adicionado antes do botão de fechar.');
      } else {
        modalActions.appendChild(scheduleButton);
        logger.debug('Botão de agendamento adicionado às ações do modal.');
      }
    } catch (error) {
      logger.error('Erro ao adicionar botão de agendamento ao modal:', error);
    }
  };

  /**
   * Atualiza as informações de status e próximo horário no modal de estabelecimento fechado.
   */
  const updateModalCurrentStatus = () => {
    try {
      const statusInfoElement = UtilsModule.getElement("#currentStatusInfo");
      if (!statusInfoElement) {
        logger.warn('Elemento #currentStatusInfo não encontrado para atualização de status do modal.');
        return;
      }

      const status = AvailabilityModule.getStatus();
      const nextAvailable = AvailabilityModule.getNextAvailableTime();

      statusInfoElement.innerHTML = `
        <div class="current-info">
            <h4><i class="fas fa-info-circle"></i> Status Atual:</h4>
            <div class="status-details">
                <p><strong>Agora:</strong> ${status.currentTime} - ${status.currentDay}</p>
                <p><strong>Status:</strong> ${status.message}</p>
                <p><strong>Próximo funcionamento:</strong> ${nextAvailable}</p>
            </div>
            <div class="scheduling-info">
                <div class="info-highlight">
                    <i class="fas fa-calendar-check"></i>
                    <p><strong>Você pode navegar pelo cardápio e montar seu carrinho a qualquer momento!</strong></p>
                    <p>Para finalizar o pedido fora do horário, use o agendamento.</p>
                </div>
            </div>
        </div>
      `;
      logger.debug('Status atual do modal atualizado.');
    } catch (error) {
      logger.error('Erro ao atualizar status atual do modal:', error);
    }
  };

  /**
   * Abre o modo de agendamento no cardápio.
   */
  const openSchedulingMode = () => {
    try {
      closeClosedModal();
      logger.info('Redirecionando para cardapio.php no modo de agendamento.');
      window.location.href = "cardapio.php?mode=scheduling";
    } catch (error) {
      logger.error('Erro ao abrir modo de agendamento:', error);
    }
  };

  /**
   * Fecha o modal de estabelecimento fechado.
   */
  const closeClosedModal = () => {
    try {
      const modal = UtilsModule.getElement("#modalEstabelecimentoFechado");
      if (modal) {
        logger.debug('Fechando modal de estabelecimento fechado.');
        modal.style.display = "none";
        modal.setAttribute("aria-hidden", "true");
        document.body.style.overflow = "auto"; // Restaura scroll do body
      } else {
        logger.warn('Modal #modalEstabelecimentoFechado não encontrado para fechar.');
      }
    } catch (error) {
      logger.error('Erro ao fechar modal de fechado:', error);
    }
  };

  return {
    openCardapio,
    showClosedModal,
    closeClosedModal,
    openSchedulingMode,
  };
})();

// ==================== MÓDULO DE DADOS ====================
const DataModule = (() => {
  "use strict";
  // Usa a instância global do logger
  const logger = window.logger;

  const CONFIG = {
    UPDATE_TIME_INTERVAL: 60000, // 1 minuto
    SCHEDULE_ADVANCE_PERCENTAGE: 0.45, // Exemplo de configuração
  };
  logger.debug('Configurações do DataModule carregadas:', CONFIG);

  return {
    CONFIG
  };
})();

// ==================== MÓDULO DE UTILITÁRIOS ====================
const UtilsModule = (() => {
  "use strict";
  // Usa a instância global do logger
  const logger = window.logger;

  /**
   * Formata um valor numérico para o formato de moeda brasileira.
   * @param {number} value - O valor a ser formatado.
   * @returns {string} O valor formatado como "R$ X.YY".
   */
  const formatCurrency = (value) => {
    try {
      return `R$ ${value.toFixed(2).replace(".", ",")}`;
    } catch (error) {
      logger.error('Erro ao formatar moeda:', error);
      return `R$ 0,00`;
    }
  };

  /**
   * Formata uma data para o formato de hora e minuto.
   * @param {Date} date - A data a ser formatada (padrão: new Date()).
   * @returns {string} A hora formatada como "HH:MM".
   */
  const formatTime = (date = new Date()) => {
    try {
      return date.toLocaleTimeString("pt-BR", {
        hour: "2-digit",
        minute: "2-digit"
      });
    } catch (error) {
      logger.error('Erro ao formatar hora:', error);
      return `--:--`;
    }
  };

  /**
   * Sanitiza um texto para prevenir ataques XSS.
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
   * Retorna uma função debounced que atrasa a execução até que um certo tempo
   * tenha passado sem que a função seja chamada novamente.
   * @param {Function} func - A função a ser debounced.
   * @param {number} wait - O tempo de espera em milissegundos.
   * @returns {Function} A função debounced.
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
   * Obtém um elemento do DOM pelo seletor.
   * @param {string} selector - O seletor CSS do elemento.
   * @returns {Element|null} O elemento encontrado ou null se não for encontrado.
   */
  const getElement = (selector) => {
    try {
      const element = document.querySelector(selector);
      if (!element) {
        logger.warn(`Elemento não encontrado: ${selector}`);
      }
      return element;
    } catch (error) {
      logger.error(`Erro ao obter elemento com seletor ${selector}:`, error);
      return null;
    }
  };

  /**
   * Cria um novo elemento HTML com atributos e conteúdo opcionais.
   * @param {string} tag - A tag HTML do elemento a ser criado (ex: 'div', 'button').
   * @param {object} attributes - Um objeto de atributos a serem definidos no elemento.
   * @param {string} content - O conteúdo HTML interno do elemento.
   * @returns {HTMLElement} O elemento HTML criado.
   */
  const createElement = (tag, attributes = {}, content = "") => {
    try {
      const element = document.createElement(tag);
      Object.entries(attributes).forEach(([key, value]) => {
        if (key === "className") element.className = value;
        else if (key === "dataset") {
          Object.entries(value).forEach(([dataKey, dataValue]) => {
            element.dataset[dataKey] = dataValue;
          });
        } else {
          element.setAttribute(key, value);
        }
      });
      if (content) element.innerHTML = content;
      return element;
    } catch (error) {
      logger.error(`Erro ao criar elemento <${tag}>:`, error);
      return document.createElement(tag); // Retorna um elemento básico como fallback
    }
  };

  return {
    formatCurrency,
    formatTime,
    sanitizeText,
    debounce,
    getElement,
    createElement
  };
})();

// ==================== MÓDULO DE NOTIFICAÇÕES ====================
const NotificationModule = (() => {
  "use strict";
  // Usa a instância global do logger
  const logger = window.logger;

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
        logger.warn('Área de notificação #notificationArea não encontrada. Não é possível exibir a notificação.');
        isProcessingQueue = false;
        processQueue();
        return;
      }

      logger.debug(`Exibindo notificação: Tipo=${type}, Mensagem="${message}"`);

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
      logger.error('Erro ao exibir notificação:', error);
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

  return {
    show: queueNotification, // Usa queueNotification como o método público show
    success: (message, duration) => queueNotification(message, NOTIFICATION_TYPES.SUCCESS, duration),
    error: (message, duration) => queueNotification(message, NOTIFICATION_TYPES.ERROR, duration),
    info: (message, duration) => queueNotification(message, NOTIFICATION_TYPES.INFO, duration),
    warning: (message, duration) => queueNotification(message, NOTIFICATION_TYPES.WARNING, duration),
    TYPES: NOTIFICATION_TYPES,
  };
})();

// ==================== MÓDULO DE UI ====================
const UIModule = (() => {
  "use strict";
  // Usa a instância global do logger
  const logger = window.logger;

  /**
   * Atualiza o elemento de exibição da hora atual.
   */
  const updateCurrentTime = () => {
    try {
      const timeElement = UtilsModule.getElement("#currentTime");
      if (timeElement) {
        timeElement.textContent = UtilsModule.formatTime();
        logger.debug('Hora atual da UI atualizada.');
      }
    } catch (error) {
      logger.error('Erro ao atualizar hora atual da UI:', error);
    }
  };

  /**
   * Atualiza os indicadores de status e serviços disponíveis.
   */
  const updateAvailableServices = () => {
    try {
      const servicesContainer = UtilsModule.getElement("#availableServices");
      const statusDot = UtilsModule.getElement("#statusDot");
      const statusText = UtilsModule.getElement("#statusText");

      if (!servicesContainer || !statusDot || !statusText) {
        logger.warn('Elementos da UI ausentes para atualização de serviços disponíveis.');
        return;
      }

      const status = AvailabilityModule.getStatus();
      const availableServices = Object.values(status.services).filter((service) => service.available);

      statusDot.className = `status-dot ${status.isOpen ? "status-open" : "status-closed"}`;
      statusText.textContent = status.message;

      if (availableServices.length === 0) {
        servicesContainer.innerHTML = `<span class="service-tag unavailable"><i class="fas fa-times-circle"></i> Nenhum serviço disponível</span>`;
      } else {
        servicesContainer.innerHTML = availableServices.map((service) => `<span class="service-tag available"><i class="${service.icon}"></i> ${service.name}</span>`).join("");
      }
      logger.debug('UI de serviços disponíveis atualizada.');
    } catch (error) {
      logger.error('Erro ao atualizar UI de serviços disponíveis:', error);
    }
  };

  /**
   * Atualiza o status dos menus e o botão "Abrir Cardápio".
   */
  const updateAvailableMenus = () => {
    try {
      const menuContainer = UtilsModule.getElement("#availableMenus");
      const btnOpenMenu = UtilsModule.getElement("#btnOpenMenu");
      const btnMenuText = UtilsModule.getElement("#btnMenuText");

      if (!menuContainer || !btnOpenMenu || !btnMenuText) {
        logger.warn('Elementos da UI ausentes para atualização de menus disponíveis.');
        return;
      }

      const status = AvailabilityModule.getStatus();
      const availableServices = Object.values(status.services).filter((service) => service.available);

      if (availableServices.length === 0) {
        const nextAvailable = AvailabilityModule.getNextAvailableTime();
        menuContainer.innerHTML = `<span class="unavailable-tag"><i class="fas fa-clock"></i> Fora do horário de funcionamento</span><div class="next-available"><small><i class="fas fa-info-circle"></i> ${nextAvailable}</small></div>`;
        btnOpenMenu.classList.add("disabled");
        btnMenuText.textContent = "Indisponível";
        btnOpenMenu.setAttribute("aria-disabled", "true");
        logger.debug('Menu indisponível, botão desabilitado.');
      } else {
        menuContainer.innerHTML = availableServices.map((service) => `<span class="available-tag"><i class="fas fa-check"></i> ${service.name}</span>`).join("");
        btnOpenMenu.classList.remove("disabled");
        btnMenuText.textContent = "Abrir Cardápio";
        btnOpenMenu.setAttribute("aria-disabled", "false");
        logger.debug('Menu disponível, botão habilitado.');
      }
    } catch (error) {
      logger.error('Erro ao atualizar UI de menus disponíveis:', error);
    }
  };

  return {
    updateCurrentTime,
    updateAvailableServices,
    updateAvailableMenus,
  };
})();

// ==================== MÓDULO PRINCIPAL ====================
const App = (() => {
  "use strict";
  // Usa a instância global do logger
  const logger = window.logger;

  /**
   * Manipula cliques globais baseados no atributo data-action.
   * @param {Event} event - O evento de clique.
   */
  const handleGlobalClick = (event) => {
    try {
      const target = event.target.closest("[data-action]");
      if (!target) {
        logger.debug('Evento de clique em elemento sem data-action.');
        return;
      }

      const action = target.dataset.action;
      logger.debug(`Ação disparada: ${action}`);

      // Previne o comportamento padrão de botões (ex: submit de formulário)
      if (target.tagName === "BUTTON") {
        event.preventDefault();
      }

      switch (action) {
        case "logout":
          NotificationModule.info("Saindo da conta...");
          window.location.href = "index.php?logout=true";
          break;

        case "open-menu":
          const status = AvailabilityModule.getStatus();
          if (!status.isOpen) {
            // Se fechado, exibe o modal em vez de abrir diretamente o cardápio
            NavigationModule.showClosedModal();
            NotificationModule.info("Você pode montar seu carrinho! Para finalizar fora do horário, use o agendamento.");
            logger.info('Tentativa de abrir cardápio com estabelecimento fechado, exibindo modal.');
          } else {
            NavigationModule.openCardapio();
            logger.info('Abrindo cardápio pois o estabelecimento está aberto.');
          }
          break;

        case "show-my-orders":
          logger.info('Redirecionando para historico_pedidos.php');
          window.location.href = "historico_pedidos.php";
          break;

        case "close-closed-modal":
          NavigationModule.closeClosedModal();
          break;

        case "open-scheduling":
          NavigationModule.openSchedulingMode();
          break;

        default:
          logger.warn(`Ação não reconhecida: ${action}`);
      }
    } catch (error) {
      logger.error('Erro em handleGlobalClick:', error);
    }
  };

  /**
   * Configura listeners para responsividade (atualmente vazio, mas pode ser expandido).
   */
  const setupResponsive = () => {
    try {
      const handleResize = UtilsModule.debounce(() => {
        // Lógica de responsividade pode ser adicionada aqui
        logger.debug('Janela redimensionada (debounced).');
      }, 250);
      window.addEventListener("resize", handleResize);
      logger.debug('Listener de redimensionamento responsivo configurado.');
    } catch (error) {
      logger.error('Erro ao configurar listeners responsivos:', error);
    }
  };

  /**
   * Inicializa a aplicação.
   */
  const init = () => {
    try {
      logger.info("🚀 Página HOME inicializando...");

      // Atualizações iniciais da UI
      UIModule.updateCurrentTime();
      UIModule.updateAvailableServices();
      UIModule.updateAvailableMenus();

      // Listeners de eventos
      document.addEventListener("click", handleGlobalClick);
      setupResponsive();

      // Atualizações periódicas
      setInterval(() => {
        UIModule.updateCurrentTime();
        UIModule.updateAvailableServices();
        UIModule.updateAvailableMenus();
        logger.debug('Atualização periódica da UI disparada.');
      }, DataModule.CONFIG.UPDATE_TIME_INTERVAL);

      logger.info("✅ Página HOME inicializada com sucesso!");

      // Exibe mensagem de boas-vindas ao usuário
      if (USER_DATA && USER_DATA.nome) {
        NotificationModule.success(`Bem-vindo(a) ${USER_DATA.nome}!`, 2000);
        logger.info(`Usuário ${USER_DATA.nome} saudado.`);
      } else {
        logger.warn('USER_DATA não encontrado ou incompleto. Não foi possível exibir mensagem de boas-vindas.');
      }

      // Exemplo de como usar o logger para a última visita (se implementado)
      const lastVisit = localStorage.getItem('lastVisit');
      if (lastVisit) {
        logger.info(`Última visita registrada: ${lastVisit}`);
      }
      localStorage.setItem('lastVisit', new Date().toISOString());

    } catch (error) {
      logger.error("❌ Erro na inicialização da HOME:", error);
      NotificationModule.error("Erro ao carregar a página. Tente recarregar.");
    }
  };

  return {
    init
  };
})();

// ==================== INICIALIZAÇÃO ====================
document.addEventListener("DOMContentLoaded", App.init);

// Exportar módulos para debug (apenas em desenvolvimento)
if (typeof window !== "undefined" && window.location.hostname === "localhost") {
  window.DebugModules = {
    // A classe Logger não é mais exportada aqui, pois window.logger já é a instância global
    Availability: AvailabilityModule,
    Navigation: NavigationModule,
    Data: DataModule,
    Utils: UtilsModule,
    Notification: NotificationModule,
    UI: UIModule,
    App: App,
    appLogger: appLogger // Exporta a instância principal do logger da aplicação
  };
  appLogger.info("DebugModules estão disponíveis em `window.DebugModules` para depuração local.");
}