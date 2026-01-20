/**
 * INDEX JS - VERSÃO 20.18
 * Ajuste: Lógica simplificada para Card Único + Histórico
 */
(function(window, document) {
    'use strict';

    const appDataEl = document.getElementById('appData');
    
    const APP_STATE = appDataEl ? {
        user: { nome: appDataEl.dataset.userName, id: appDataEl.dataset.userId },
        status: {
            isOpen: appDataEl.dataset.lojaAberta === 'true'
        },
        companyName: appDataEl.dataset.empresaNome || 'App'
    } : { user: {}, status: { isOpen: false }, companyName: 'App' };

    const Logger = { 
        info: (msg) => console.info(`[${APP_STATE.companyName}] ${msg}`),
        error: (msg) => console.error(`[${APP_STATE.companyName}] ${msg}`)
    };

    const UIModule = (() => {
        const els = {
            time: document.getElementById('currentTime'),
            dot: document.getElementById('statusDot'),
            text: document.getElementById('statusText'),
            modal: document.getElementById('modalEstabelecimentoFechado'),
            statusInfo: document.getElementById('currentStatusInfo'),
            btnRedirect: document.getElementById('btnRedirectCardapio')
        };

        const updateClock = () => {
            if (els.time) {
                const now = new Date();
                els.time.textContent = now.toLocaleTimeString('pt-BR', {hour:'2-digit', minute:'2-digit'});
            }
        };

        const renderStatus = () => {
            const { isOpen } = APP_STATE.status;

            if (els.dot) {
                els.dot.className = `status-dot ${isOpen ? 'status-open' : ''}`;
                els.dot.style.background = isOpen ? 'var(--color-secondary)' : 'var(--color-error)';
            }
            if (els.text) {
                els.text.textContent = isOpen ? "Aberto agora" : "Fechado no momento";
            }
            
            // Atualiza o botão do card principal
            const mainBtn = document.querySelector('.btn-card[data-action="open-menu"]');
            if (mainBtn) {
                if (isOpen) {
                    mainBtn.textContent = 'Fazer Pedido Agora';
                    mainBtn.classList.add('featured');
                } else {
                    mainBtn.textContent = 'Ver Cardápio (Agendar)';
                    mainBtn.classList.remove('featured');
                }
            }
        };

        const showModal = () => {
            if (els.modal) {
                const now = new Date().toLocaleTimeString('pt-BR', {hour:'2-digit', minute:'2-digit'});
                els.statusInfo.innerHTML = `
                    <div class="info-box">
                        <i class="fas fa-info-circle"></i>
                        <div>
                            <p><strong>Horário Atual:</strong> ${now}</p>
                            <p>Estamos fechados para pedidos imediatos.</p>
                            <p>Deseja ver o cardápio para <strong>Agendar</strong>?</p>
                        </div>
                    </div>
                `;
                els.modal.style.display = 'flex';
            }
        };

        const closeModal = () => {
            if (els.modal) els.modal.style.display = 'none';
        };

        if (els.btnRedirect) {
            els.btnRedirect.addEventListener('click', () => {
                window.location.href = 'cardapio.php';
            });
        }

        return { updateClock, renderStatus, showModal, closeModal };
    })();

    const init = () => {
        Logger.info("Inicializado v20.18");
        
        UIModule.renderStatus();
        UIModule.updateClock();
        setInterval(UIModule.updateClock, 1000);

        document.addEventListener('click', (e) => {
            const target = e.target.closest('[data-action]');
            if (!target) return;

            const action = target.dataset.action;
            
            if (action === 'logout') {
                Swal.fire({
                    title: 'Sair?', text: "Deseja encerrar sua sessão?", icon: 'question',
                    showCancelButton: true, confirmButtonColor: '#ff5722', confirmButtonText: 'Sim, sair'
                }).then((result) => {
                    if (result.isConfirmed) window.location.href = 'logout.php';
                });
            }

            if (action === 'open-menu') {
                if (APP_STATE.status.isOpen) {
                    window.location.href = 'cardapio.php';
                } else {
                    UIModule.showModal();
                }
            }

            if (action === 'close-closed-modal') {
                UIModule.closeModal();
            }
        });

        if (APP_STATE.user.id > 0) {
            const Toast = Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3000 });
            Toast.fire({ icon: 'success', title: `Bem-vindo, ${APP_STATE.user.nome}!` });
        }
    };

    document.addEventListener('DOMContentLoaded', init);

})(window, document);