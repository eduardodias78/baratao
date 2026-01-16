/**
 * SISTEMA DE GESTÃO - DASHBOARD JS
 * Versão: 15.6 - Navegação em Nova Aba (Padronizado)
 */

// ==================== FALLBACK PARA LOGGER ====================
if (typeof window.logger === 'undefined') {
    window.logger = {
        debug: console.log,
        info: console.info,
        warn: console.warn,
        error: console.error,
    };
}

// ==================== MÓDULO DE DADOS GLOBAIS (APP DATA) ====================
const AppData = (() => {
    const el = document.getElementById('app-data');
    const data = el ? { ...el.dataset } : {};
    
    return {
        csrfToken: data.csrfToken || '',
        userName: data.userName || 'Usuário',
        userId: data.userId || 0,
        companyName: data.empresaNome || 'Sistema de Gestão'
    };
})();

// ==================== MÓDULO DE NAVEGAÇÃO ====================
const NavigationModule = (() => {
    "use strict";

    // Agora todas as funções abrem em NOVA ABA (_blank)
    const goToPedidosWeb = () => window.open('pedidos_web.php', '_blank');
    const goToCardapio = () => window.open('cardapio.php', '_blank');
    const goToEstoqueDia = () => window.open('estoque_dia.php', '_blank');
    
    // Novos módulos adicionados
    const goToProdutos = () => window.open('gestao_produtos.php', '_blank');
    const goToServicos = () => window.open('gestao_servicos.php', '_blank');
    const goToUsuarios = () => window.open('gestao_usuarios.php', '_blank');

    // Login e Dashboard (mesma aba)
    const goToLogin = () => window.location.href = 'login.php';
    const reloadDashboard = () => window.location.href = 'dashboard.php';

    return { 
        goToPedidosWeb, 
        goToCardapio, 
        goToEstoqueDia, 
        goToProdutos,
        goToServicos,
        goToUsuarios,
        goToLogin,
        reloadDashboard
    };
})();

// ==================== MÓDULO DE NOTIFICAÇÕES ====================
const NotificationModule = (() => {
    "use strict";

    const show = (message, type = 'info', duration = 3000) => {
        const area = document.getElementById('notificationArea');
        if (!area) return;

        const notif = document.createElement('div');
        notif.className = `notification notification--${type}`;
        
        const icons = {
            'success': 'fa-check-circle',
            'error': 'fa-exclamation-circle',
            'warning': 'fa-exclamation-triangle',
            'info': 'fa-info-circle'
        };

        notif.innerHTML = `<i class="fas ${icons[type] || 'fa-info'}"></i> <span>${message}</span>`;
        area.appendChild(notif);

        requestAnimationFrame(() => notif.classList.add('show'));

        if (duration) {
            setTimeout(() => {
                notif.classList.remove('show');
                setTimeout(() => notif.remove(), 300);
            }, duration);
        }
    };

    return {
        success: (msg) => show(msg, 'success'),
        error: (msg) => show(msg, 'error'),
        warning: (msg) => show(msg, 'warning'),
        info: (msg) => show(msg, 'info')
    };
})();

// ==================== MÓDULO DE INTERFACE (UI) ====================
const UIModule = (() => {
    "use strict";

    // --- Lógica do Menu Lateral ---
    const toggleSidebar = (show) => {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        
        if (!sidebar || !overlay) return;

        if (show) {
            sidebar.classList.add('active');
            overlay.classList.add('active');
        } else {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
        }
    };

    const updateClock = () => {
        const el = document.getElementById('current-time-display');
        if (el) {
            const now = new Date();
            el.textContent = now.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
        }
    };

    const updateQuickStats = (stats) => {
        if (!stats) return;
        const setTxt = (id, val) => { const el = document.getElementById(id); if(el) el.textContent = val; };

        setTxt('stat-pedidos-hoje', stats.pedidosHoje || 0);
        setTxt('stat-faturamento-hoje', new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(stats.faturamento || 0));
        setTxt('stat-ticket-medio', new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(stats.ticketMedio || 0));
        setTxt('stat-taxa-conclusao', `${stats.taxaConclusao || 0}%`);
    };

    const updateTeamStatus = (members) => {
        const list = document.getElementById('team-status-list');
        if (!list) return;

        if (!members || members.length === 0) {
            list.innerHTML = '<div class="empty-state">Nenhum membro online.</div>';
            return;
        }

        list.innerHTML = members.map(m => `
            <div class="team-member-card status-${m.status.toLowerCase()}">
                <div class="member-avatar">
                    <div class="avatar-placeholder">${m.name.charAt(0)}</div>
                    <div class="member-status-dot"></div>
                </div>
                <div class="member-info">
                    <span class="name">${m.name}</span>
                    <span class="role">${m.station}</span>
                </div>
            </div>
        `).join('');
    };

    const updateSmartAlerts = (alerts) => {
        const list = document.getElementById('smart-alerts-list');
        if (!list) return;

        if (!alerts || alerts.length === 0) {
            list.innerHTML = '<div class="empty-state">Tudo tranquilo por aqui!</div>';
            return;
        }

        list.innerHTML = alerts.map(a => `
            <div class="alert-item type-${a.type}">
                <div class="alert-icon-wrapper"><i class="fas fa-${a.icon}"></i></div>
                <div class="alert-content">
                    <span class="message">${a.message}</span>
                    <span class="time">${a.time}</span>
                </div>
            </div>
        `).join('');
    };

    const updatePerformanceMetrics = (metrics) => {
        if (!metrics) return;
        const elVal = document.getElementById('gauge-value');
        const elStatus = document.getElementById('performance-status');
        
        const current = metrics.currentTime || 0;
        const target = metrics.targetTime || 45;

        if (elVal) elVal.textContent = current > 0 ? current : '--';
        
        if (elStatus) {
            let cls = 'good', icon = 'check-circle', txt = 'Dentro da Meta';
            
            if (current === 0) {
                cls = ''; icon = 'clock'; txt = 'Aguardando entregas...';
            } else if (current > target) {
                cls = 'bad'; icon = 'exclamation-circle'; txt = 'Atrasado';
            } else if (current > target * 0.8) {
                cls = 'warning'; icon = 'info-circle'; txt = 'Atenção';
            }

            elStatus.className = `performance-status ${cls}`;
            elStatus.innerHTML = `<i class="fas fa-${icon}"></i> Meta: ${target} min - ${txt}`;
        }
    };

    const setupEventListeners = () => {
        // 1. Botão Logout
        const btnLogout = document.getElementById('btn-logout');
        if (btnLogout) {
            btnLogout.addEventListener('click', (e) => {
                e.preventDefault();
                App.processLogout();
            });
        }

        // 2. Menu Lateral (Abrir/Fechar)
        const btnMenu = document.getElementById('menu-toggle');
        const btnCloseSidebar = document.getElementById('sidebar-close');
        const overlay = document.getElementById('sidebar-overlay');

        if (btnMenu) btnMenu.addEventListener('click', () => toggleSidebar(true));
        if (btnCloseSidebar) btnCloseSidebar.addEventListener('click', () => toggleSidebar(false));
        if (overlay) overlay.addEventListener('click', () => toggleSidebar(false));

        // 3. Navegação Unificada (Botões Coloridos + Links do Menu)
        const handleNavigation = (action) => {
            switch(action) {
                case 'go-to-pedidos-web': NavigationModule.goToPedidosWeb(); break;
                case 'go-to-cardapio': NavigationModule.goToCardapio(); break;
                case 'go-to-estoque-dia': NavigationModule.goToEstoqueDia(); break;
                case 'go-to-produtos': NavigationModule.goToProdutos(); break;
                case 'go-to-servicos': NavigationModule.goToServicos(); break;
                case 'go-to-usuarios': NavigationModule.goToUsuarios(); break;
                default: 
                    // Se não for uma ação de nova aba, pode ser navegação interna ou erro
                    if(action === 'go-to-dashboard') NavigationModule.reloadDashboard();
                    else NotificationModule.info('Funcionalidade em desenvolvimento!');
            }
            
            // Fecha o menu se o clique veio de lá
            toggleSidebar(false);
        };

        // Listeners para botões do dashboard (cards coloridos)
        document.querySelectorAll('.action-button').forEach(btn => {
            btn.addEventListener('click', (e) => handleNavigation(e.currentTarget.dataset.action));
        });

        // Listeners para links do menu lateral
        document.querySelectorAll('.menu-item[data-action]').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                handleNavigation(e.currentTarget.dataset.action);
            });
        });
    };

    return { 
        updateClock, 
        updateQuickStats, 
        updateTeamStatus, 
        updateSmartAlerts, 
        updatePerformanceMetrics, 
        setupEventListeners,
        toggleSidebar 
    };
})();

// ==================== MÓDULO DA DASHBOARD (DADOS) ====================
const DashboardModule = (() => {
    "use strict";

    const getMocks = () => ({
        quickStats: { pedidosHoje: 0, faturamento: 0, ticketMedio: 0, taxaConclusao: 0 },
        teamMembers: [{ name: AppData.userName, status: 'online', station: 'Gerente' }],
        smartAlerts: [],
        performanceMetrics: { currentTime: 0, targetTime: 45 }
    });

    const fetchDashboardData = async () => {
        try {
            const formData = new FormData();
            formData.append('action', 'getDashboardData');
            formData.append('csrf_token', AppData.csrfToken);

            const response = await fetch('dashboard.php', { method: 'POST', body: formData });
            
            if (!response.ok) throw new Error('Erro na API');
            
            const json = await response.json();
            if (json.sucesso) return json.dados;
            
            throw new Error(json.mensagem || 'Erro de dados');

        } catch (e) {
            window.logger.warn('[Dashboard] Usando dados locais (Mock) devido a erro:', e);
            return getMocks();
        }
    };

    const startAutoRefresh = () => {
        setInterval(async () => {
            const data = await fetchDashboardData();
            UIModule.updateQuickStats(data.quickStats);
            UIModule.updateTeamStatus(data.teamMembers);
            UIModule.updateSmartAlerts(data.smartAlerts);
            UIModule.updatePerformanceMetrics(data.performanceMetrics);
        }, 30000);
    };

    return { fetchDashboardData, startAutoRefresh };
})();

// ==================== APP CONTROLLER ====================
const App = (() => {
    "use strict";

    const processLogout = async () => {
        if(!confirm('Deseja realmente sair?')) return;
        
        try {
            const formData = new FormData();
            formData.append('action', 'logout');
            formData.append('csrf_token', AppData.csrfToken);
            
            await fetch('dashboard.php', { method: 'POST', body: formData });
            NavigationModule.goToLogin();
        } catch (e) {
            NavigationModule.goToLogin();
        }
    };

    const init = async () => {
        UIModule.updateClock();
        setInterval(UIModule.updateClock, 1000);
        UIModule.setupEventListeners();

        const data = await DashboardModule.fetchDashboardData();
        UIModule.updateQuickStats(data.quickStats);
        UIModule.updateTeamStatus(data.teamMembers);
        UIModule.updateSmartAlerts(data.smartAlerts);
        UIModule.updatePerformanceMetrics(data.performanceMetrics);

        DashboardModule.startAutoRefresh();
        
        console.log(`[App] Dashboard iniciada para: ${AppData.companyName}`);
    };

    return { init, processLogout };
})();

document.addEventListener('DOMContentLoaded', App.init);