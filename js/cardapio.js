/**
 * BARATÃO ASSADOS - CARDÁPIO JS
 * Versão: 21.3 - Redirecionamento do Cliente para Index após Pedido
 */

"use strict";

const App = (() => {
    // 1. Estado da Aplicação
    const state = {
        cart: [],
        previousCartLength: 0,
        isCartOpen: false,
        menuData: window.APP_DATA.menu || {},
        userData: window.APP_DATA.user || {},
        status: window.APP_DATA.status || { isOpen: false, message: 'Fechado' },
        payment: { method: null, change: 0 }
    };

    // 2. Configurações
    const CONFIG = { 
        MIN_QTY: 1, 
        MAX_QTY: 50,
        STORE_PHONE: (window.APP_DATA.company && window.APP_DATA.company.phone) ? window.APP_DATA.company.phone : '5500000000000',
        COMPANY_NAME: (window.APP_DATA.company && window.APP_DATA.company.name) ? window.APP_DATA.company.name : 'Cardápio Digital'
    };

    // 3. Manipulação de Dados
    const Data = {
        findProductOption: (prodId, varId) => {
            for (const cat in state.menuData) {
                const product = state.menuData[cat].find(p => p.id == prodId);
                if (product) {
                    const option = product.options.find(o => o.id == varId);
                    if (option) return { product, option };
                }
            }
            return null;
        },
        getCartTotals: () => {
            return state.cart.reduce((acc, item) => {
                acc.total += item.price * item.qty;
                acc.count += item.qty;
                return acc;
            }, { total: 0, count: 0 });
        }
    };

    // 4. Interface de Usuário (UI)
    const UI = {
        els: {
            menuContainer: document.getElementById('categoriesMenu'),
            filtersContainer: document.getElementById('categoryFilters'),
            cartSection: document.getElementById('cartSection'),
            cartItems: document.getElementById('cartItems'),
            cartTotal: document.getElementById('cartTotal'),
            cartBottomBar: document.getElementById('cartBottomBar'),
            mobileItemCount: document.getElementById('mobileItemCount'),
            mobileTotal: document.getElementById('mobileTotal'),
            currentTime: document.getElementById('currentTime'),
            modalAgendamento: document.getElementById('modalAgendamento'),
            scheduleForm: document.getElementById('scheduleForm'),
            finalizeBtn: document.querySelector('.btn-finalize'),
            paymentSection: document.getElementById('paymentSection'),
            trocoContainer: document.getElementById('trocoContainer'),
            valorTrocoInput: document.getElementById('valorTroco')
        },

        formatCurrency: (val) => new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(val),

        formatCurrencyInput: (input) => {
            let value = input.value.replace(/\D/g, ''); 
            if (value === '') return;
            value = (parseFloat(value) / 100).toFixed(2); 
            input.value = value.replace('.', ','); 
        },

        updateTime: () => {
            const now = new Date();
            if(UI.els.currentTime) UI.els.currentTime.textContent = now.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
        },

        applyServiceStatus: () => {
            const { isOpen, message } = state.status;
            const color = isOpen ? '#4cd137' : '#e84118';
            document.querySelectorAll('.status-indicator').forEach(el => {
                el.innerHTML = `<div class="status-dot" style="background-color: ${color}"></div> ${message}`;
            });
            if (UI.els.finalizeBtn) UI.els.finalizeBtn.style.display = isOpen ? 'flex' : 'none';
        },

        updateProductPrice: (prodId, price) => {
            const el = document.getElementById(`price-display-${prodId}`);
            if(el) el.textContent = UI.formatCurrency(price);
        },

        renderFilters: () => {
            const categories = Object.keys(state.menuData);
            const iconMap = {
                'bovinos': 'fa-drumstick-bite', 'frango': 'fa-feather-pointed', 'suino': 'fa-bacon',
                'peixe': 'fa-fish', 'acompanhamento': 'fa-utensils', 'bebida': 'fa-glass-martini-alt',
                'espetos': 'fa-fire', 'sobremesas': 'fa-ice-cream', 'default': 'fa-tag'
            };
            let html = `<button class="filter-btn active" data-filter="all"><i class="fas fa-th-large"></i> Todos</button>`;
            categories.forEach(catKey => {
                const displayName = catKey.charAt(0).toUpperCase() + catKey.slice(1).replace(/-/g, ' ');
                let iconClass = iconMap['default'];
                for (const key in iconMap) { if (catKey.includes(key)) { iconClass = iconMap[key]; break; } }
                html += `<button class="filter-btn" data-filter="${catKey}"><i class="fas ${iconClass}"></i> ${displayName}</button>`;
            });
            UI.els.filtersContainer.innerHTML = html;
        },

        renderMenu: () => {
            const categories = Object.keys(state.menuData);
            let html = '';
            if (categories.length === 0) {
                const msg = state.status.isOpen ? 'Nenhum produto disponível neste horário.' : 'Cardápio de agendamento indisponível.';
                UI.els.menuContainer.innerHTML = `<div class="empty-cart">${msg}</div>`;
                return;
            }
            categories.forEach(catKey => {
                const catName = catKey.charAt(0).toUpperCase() + catKey.slice(1).replace(/-/g, ' ');
                const products = state.menuData[catKey];
                html += `<div class="category-section" data-category="${catKey}"><div class="category-header"><h3>${catName}</h3></div><div class="products-grid">`;
                products.forEach(prod => {
                    const firstOpt = prod.options[0];
                    const hasVariations = prod.options.length > 1;
                    let variationHtml = hasVariations ? 
                        `<select class="weight-selector" data-prod-id="${prod.id}">${prod.options.map((opt, idx) => `<option value="${opt.id}" data-price="${opt.price}" ${idx===0?'selected':''}>${opt.description} - ${UI.formatCurrency(opt.price)}</option>`).join('')}</select>` : 
                        `<input type="hidden" class="weight-selector" data-prod-id="${prod.id}" value="${firstOpt.id}" data-price="${firstOpt.price}"><div class="single-option-badge" style="font-size:12px; color:#666; margin-bottom:5px;">${firstOpt.description}</div>`;
                    html += `<div class="product-card" id="prod-${prod.id}"><div class="product-info"><div class="product-name">${prod.name}</div><div class="product-desc">${prod.category}</div><div class="product-price" id="price-display-${prod.id}">${UI.formatCurrency(firstOpt.price)}</div></div>${variationHtml}<div class="product-actions"><div class="quantity-controls"><button class="qty-btn" data-action="dec-qty" data-target="qty-${prod.id}">-</button><input type="text" class="quantity" id="qty-${prod.id}" value="1" readonly><button class="qty-btn" data-action="inc-qty" data-target="qty-${prod.id}">+</button></div><button class="btn-add-to-cart" data-action="add-cart" data-prod-id="${prod.id}">Adicionar</button></div></div>`;
                });
                html += `</div></div>`;
            });
            UI.els.menuContainer.innerHTML = html;
        },

        renderCart: () => {
            const items = state.cart;
            const totals = Data.getCartTotals();
            let html = '';
            
            if (items.length === 0) {
                html = `<div class="empty-cart" style="text-align:center; padding:20px; color:#999;"><i class="fas fa-shopping-basket" style="font-size:40px; margin-bottom:10px;"></i><p>Sua sacola está vazia</p></div>`;
            } else {
                items.forEach((item, index) => {
                    html += `<div class="cart-item"><div class="item-info"><h4>${item.name}</h4><span class="item-meta">${item.optionDesc}</span><div class="item-price">${UI.formatCurrency(item.price * item.qty)}</div></div><div class="item-actions"><button class="btn-remove-item" data-action="remove-item" data-index="${index}"><i class="fas fa-trash"></i></button><div class="quantity-controls" style="transform:scale(0.8);"><span class="quantity">x${item.qty}</span></div></div></div>`;
                });
            }
            
            UI.els.cartItems.innerHTML = html;
            UI.els.cartTotal.textContent = UI.formatCurrency(totals.total);
            UI.els.mobileItemCount.textContent = `${totals.count} itens`;
            UI.els.mobileTotal.textContent = UI.formatCurrency(totals.total);
            
            if (totals.count > 0) UI.els.cartBottomBar.classList.add('visible');
            else UI.els.cartBottomBar.classList.remove('visible');

            if (state.cart.length > state.previousCartLength) {
                setTimeout(() => {
                    UI.els.cartItems.scrollTop = UI.els.cartItems.scrollHeight;
                    const cartContent = document.querySelector('.cart-content');
                    if(cartContent) cartContent.scrollTop = cartContent.scrollHeight;
                }, 100);
            }
            state.previousCartLength = state.cart.length;
        },

        toggleCart: () => {
            state.isCartOpen = !state.isCartOpen;
            UI.els.cartSection.classList.toggle('visible', state.isCartOpen);
            document.body.style.overflow = state.isCartOpen ? 'hidden' : '';
            
            if(state.isCartOpen) {
                setTimeout(() => {
                    UI.els.cartItems.scrollTop = UI.els.cartItems.scrollHeight;
                    const cartContent = document.querySelector('.cart-content');
                    if(cartContent) cartContent.scrollTop = cartContent.scrollHeight;
                }, 150);
            }
        },

        toggleModal: (show) => {
            if(UI.els.modalAgendamento) {
                UI.els.modalAgendamento.style.display = show ? 'flex' : 'none';
                if(show) document.getElementById('agendData').min = new Date().toISOString().split('T')[0];
            }
        },

        showNotification: (msg, type = 'success') => {
            const area = document.getElementById('notificationArea');
            const notif = document.createElement('div');
            notif.className = `notification notification--${type}`;
            notif.innerHTML = `<i class="fas fa-${type === 'success' ? 'check' : 'exclamation'}-circle"></i> ${msg}`;
            area.appendChild(notif);
            setTimeout(() => { notif.classList.add('notification--removing'); setTimeout(() => notif.remove(), 300); }, 3000);
        },

        showAlert: (title, text, icon) => {
            if(document.activeElement) document.activeElement.blur();
            Swal.fire({
                title: title,
                text: text,
                icon: icon,
                confirmButtonColor: '#ff5722',
                customClass: { container: 'swal-mobile-container' },
                didOpen: () => {
                    const container = document.querySelector('.swal2-container');
                    if(container) container.style.zIndex = '999999';
                }
            });
        },

        sendToWhatsApp: (orderId, clientData, orderDetails) => {
            if (!clientData || !clientData.nome) return;
            const currentUrl = window.location.href;
            const baseUrl = currentUrl.substring(0, currentUrl.lastIndexOf('/'));
            const receiptLink = `${baseUrl}/comprovante.php?id=${orderId}`;

            let text = `*NOVO PEDIDO #${orderId}* 🍖\n\n`;
            text += `Olá! Acabei de fazer um pedido no *${CONFIG.COMPANY_NAME}*.\n`;
            text += `👤 Cliente: ${clientData.nome}\n\n`;
            text += `📄 *ACESSE O COMPROVANTE COMPLETO:* \n${receiptLink}\n\n`;
            text += `(O comprovante contém endereço, itens e detalhes)`;

            const encodedMsg = encodeURIComponent(text);
            const url = `https://wa.me/${CONFIG.STORE_PHONE}?text=${encodedMsg}`;

            if (/Android|iPhone|iPad|iPod/i.test(navigator.userAgent)) {
                window.location.href = url;
            } else {
                window.open(url, '_blank');
            }
        }
    };

    // 5. Módulo do Carrinho
    const CartModule = {
        updateQuantity: (index, change) => {
            const item = state.cart[index];
            if (!item) return;
            const newQty = item.qty + change;
            if (newQty <= 0) CartModule.removeItem(index);
            else if (newQty > CONFIG.MAX_QTY) UI.showNotification('Limite máximo atingido.', 'warning');
            else { item.qty = newQty; UI.renderCart(); }
        },
        removeItem: (index) => { state.cart.splice(index, 1); UI.renderCart(); },
        addItem: (prodId, varId, qty) => {
            const { product, option } = Data.findProductOption(prodId, varId);
            if (!product) return;
            const existingItem = state.cart.find(item => item.prodId == prodId && item.varId == varId);
            if (existingItem) existingItem.qty += qty;
            else state.cart.push({ prodId, varId, name: product.name, optionDesc: option.description, price: option.price, qty });
            UI.renderCart();
            UI.showNotification(`${qty}x ${product.name} adicionado!`);
        }
    };

    // 6. Ações e Eventos
    const Actions = {
        handleClick: (e) => {
            const btn = e.target.closest('[data-action]') || e.target.closest('.filter-btn');
            if (!btn) return;

            if (btn.classList.contains('filter-btn')) {
                document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                const filter = btn.dataset.filter;
                document.querySelectorAll('.category-section').forEach(sec => {
                    sec.style.display = (filter === 'all' || sec.dataset.category === filter) ? 'block' : 'none';
                });
                if(filter !== 'all') {
                    const first = document.querySelector(`.category-section[data-category="${filter}"]`);
                    if(first) window.scrollTo({top: first.offsetTop - 140, behavior: 'smooth'});
                }
                return;
            }

            const action = btn.dataset.action;
            if (action === 'toggle-cart') UI.toggleCart();
            else if (action === 'close-modal') UI.toggleModal(false);
            else if (action === 'open-schedule') {
                if (state.cart.length === 0) return UI.showNotification('Carrinho vazio!', 'warning');
                UI.toggleModal(true);
            }
            else if (action === 'finalize-order') {
                if (state.cart.length === 0) return UI.showNotification('Carrinho vazio!', 'warning');
                Actions.handleFinalizeNow();
            }
            else if (action === 'inc-qty' || action === 'dec-qty') {
                const input = document.getElementById(btn.dataset.target);
                let val = parseInt(input.value);
                input.value = action === 'inc-qty' ? Math.min(val + 1, CONFIG.MAX_QTY) : Math.max(val - 1, CONFIG.MIN_QTY);
            }
            else if (action === 'inc-cart' || action === 'dec-cart') CartModule.updateQuantity(parseInt(btn.dataset.index), action === 'inc-cart' ? 1 : -1);
            else if (action === 'add-cart') Actions.addToCart(btn.dataset.prodId);
            else if (action === 'remove-item') CartModule.removeItem(parseInt(btn.dataset.index));
        },

        handleChange: (e) => {
            if (e.target.classList.contains('weight-selector') && e.target.tagName === 'SELECT') {
                const opt = e.target.options[e.target.selectedIndex];
                UI.updateProductPrice(e.target.dataset.prodId, parseFloat(opt.dataset.price));
            }
        },

        handlePaymentChange: (e) => {
            state.payment.method = e.target.value;
            if (UI.els.trocoContainer) {
                UI.els.trocoContainer.style.display = (e.target.value === 'Dinheiro') ? 'block' : 'none';
                if (e.target.value !== 'Dinheiro') {
                    UI.els.valorTrocoInput.value = '';
                    state.payment.change = 0;
                } else {
                    if(window.innerWidth > 768) UI.els.valorTrocoInput.focus();
                }
            }
        },

        addToCart: (prodId) => {
            const qty = parseInt(document.getElementById(`qty-${prodId}`).value);
            const varId = document.querySelector(`.weight-selector[data-prod-id="${prodId}"]`).value;
            CartModule.addItem(prodId, varId, qty);
            document.getElementById(`qty-${prodId}`).value = 1;
        },

        handleScheduleSubmit: async (e) => {
            e.preventDefault();
            const date = document.getElementById('agendData').value;
            const time = document.getElementById('agendHorario').value;
            if(!date || !time) return UI.showNotification('Preencha data e horário', 'warning');
            Actions.sendOrderToBackend(date, time, true);
        },

        handleFinalizeNow: () => {
            if (state.status.isOpen && UI.els.paymentSection) {
                if (!state.payment.method) {
                    return UI.showAlert('Atenção', 'Selecione uma forma de pagamento!', 'warning');
                }
                
                if (state.payment.method === 'Dinheiro') {
                    let trocoVal = UI.els.valorTrocoInput.value;
                    trocoVal = trocoVal.replace('R$', '').trim();
                    trocoVal = trocoVal.replace(/\./g, ''); 
                    trocoVal = trocoVal.replace(',', '.');  
                    
                    const valorTrocoNumerico = parseFloat(trocoVal);
                    const totals = Data.getCartTotals();

                    if (trocoVal && !isNaN(valorTrocoNumerico) && valorTrocoNumerico > 0) {
                        if (valorTrocoNumerico < totals.total) {
                             return UI.showAlert('Atenção', `O valor para troco (R$ ${UI.formatCurrency(valorTrocoNumerico)}) é menor que o total do pedido (R$ ${UI.formatCurrency(totals.total)})!`, 'warning');
                        }
                        state.payment.change = valorTrocoNumerico;
                    } else {
                        state.payment.change = 0;
                    }
                }
            }

            const now = new Date();
            const year = now.getFullYear();
            const month = String(now.getMonth() + 1).padStart(2, '0');
            const day = String(now.getDate()).padStart(2, '0');
            const today = `${year}-${month}-${day}`;
            const time = now.toLocaleTimeString('pt-BR', {hour: '2-digit', minute:'2-digit'});
            
            Actions.sendOrderToBackend(today, time, false);
        },

        sendOrderToBackend: async (date, time, isScheduled) => {
            const totals = Data.getCartTotals();
            const payload = { 
                cart: state.cart, 
                totals, 
                date, 
                time, 
                is_scheduled: isScheduled, 
                csrf_token: state.userData.csrfToken,
                metodo_pagamento: state.payment.method || 'Não Informado',
                troco_para: state.payment.change
            };

            const btnSelector = isScheduled ? '.btn-schedule-confirm' : '.btn-finalize';
            const submitBtn = document.querySelector(btnSelector);
            const originalText = submitBtn ? submitBtn.innerHTML : '';
            
            try {
                if(submitBtn) { submitBtn.disabled = true; submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processando...'; }
                const response = await fetch('api/salvar_pedido.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
                const result = await response.json();
                
                if (result.success) {
                    Swal.fire({
                        title: 'Pedido Realizado!',
                        text: `Pedido #${result.orderId} confirmado com sucesso.`,
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false,
                        customClass: { container: 'swal-mobile-container' },
                        didOpen: () => {
                             const container = document.querySelector('.swal2-container');
                             if(container) container.style.zIndex = '999999';
                        }
                    }).then(() => {
                        const userType = state.userData.type || 'Cliente';
                        
                        if (userType === 'Funcionario' || userType === 'Admin') {
                            window.open(`comprovante.php?id=${result.orderId}`, '_blank');
                        } else {
                            if (!result.whatsappSent && result.clientData) {
                                UI.sendToWhatsApp(result.orderId, result.clientData, result.orderDetails);
                            } else if (result.whatsappSent) {
                                UI.showNotification('Pedido enviado para a loja!', 'success');
                            }
                        }

                        // Limpeza da UI
                        state.cart = []; 
                        state.payment = { method: null, change: 0 };
                        UI.renderCart();
                        
                        if(UI.els.paymentSection) {
                            document.querySelectorAll('.payment-radio').forEach(r => r.checked = false);
                            UI.els.trocoContainer.style.display = 'none';
                            UI.els.valorTrocoInput.value = '';
                        }

                        if(isScheduled) UI.toggleModal(false);
                        UI.toggleCart();

                        // --- REDIRECIONAMENTO NOVO ---
                        // Se for cliente, redireciona para index.php após 1.5s
                        if (userType !== 'Funcionario' && userType !== 'Admin') {
                            setTimeout(() => {
                                window.location.href = 'index.php';
                            }, 1500);
                        }
                    });

                } else throw new Error(result.message);
            } catch (error) {
                console.error('Erro:', error); 
                UI.showAlert('Erro', error.message, 'error');
            } finally {
                if(submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = originalText; }
            }
        }
    };

    const initApp = () => {
        UI.renderFilters();
        UI.renderMenu();
        UI.updateTime();
        UI.applyServiceStatus();
        setInterval(UI.updateTime, 60000);
        
        document.addEventListener('click', Actions.handleClick);
        document.addEventListener('change', Actions.handleChange);
        if(UI.els.scheduleForm) UI.els.scheduleForm.addEventListener('submit', Actions.handleScheduleSubmit);
        
        if (UI.els.cartSection) {
            UI.els.cartSection.addEventListener('change', (e) => {
                if (e.target.name === 'metodo_pagamento') {
                    Actions.handlePaymentChange(e);
                }
            });
        }

        if (UI.els.valorTrocoInput) {
            UI.els.valorTrocoInput.addEventListener('input', function(e) {
                UI.formatCurrencyInput(this);
            });
        }
    };

    return { init: initApp };
})();

document.addEventListener('DOMContentLoaded', App.init);