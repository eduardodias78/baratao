<?php
/**
 * CARDÁPIO DIGITAL - VIEW
 * Versão: 20.8 - Botão Voltar para Index (Sem Logout)
 */

define('BASE_DIR', __DIR__);

// 1. CRÍTICO: O banco de dados deve ser o PRIMEIRO a ser incluído
require_once BASE_DIR . '/config/database.php';

require_once BASE_DIR . '/includes/security.php';
require_once BASE_DIR . '/includes/auth.php';

// Agora $pdo existe e pode ser passado para a função
if (!estaAutenticado()) { header('Location: login.php'); exit; }
$usuario = obterUsuarioAutenticado($pdo);

// Lógica de logout mantida apenas por segurança, mas não será acionada pelo botão novo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'logout') {
    fazerLogout();
    header('Location: login.php');
    exit;
}

// === CENTRALIZAÇÃO DE DADOS ===
$dadosCardapio = require BASE_DIR . '/api/cardapio.php';

$nomeEmpresa = $dadosCardapio['nomeEmpresa'];
$logoEmpresa = $dadosCardapio['logoEmpresa'];
$lojaAberta  = $dadosCardapio['lojaAberta'];
$nomeServico = $dadosCardapio['nomeServico'];

$nonce = bin2hex(random_bytes(16));
$appData = [
    'user' => [
        'name' => htmlspecialchars($usuario['nome']), 
        'id' => $usuario['id'], 
        'type' => $usuario['tipo'], 
        'csrfToken' => gerarTokenCSRF()
    ],
    'menu' => $dadosCardapio['menuData'],
    'status' => [
        'isOpen' => $lojaAberta, 
        'serviceName' => $nomeServico, 
        'message' => $lojaAberta ? "Aberto - $nomeServico" : "Fechado (Apenas Agendamento)"
    ],
    'company' => [
        'name' => $nomeEmpresa, 
        'phone' => $dadosCardapio['telefoneEmpresa']
    ]
];

header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-{$nonce}' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net; style-src 'self' https://fonts.googleapis.com https://cdnjs.cloudflare.com 'unsafe-inline'; img-src 'self' data:; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; connect-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self';");
?>
<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Cardápio - <?php echo htmlspecialchars($nomeEmpresa); ?></title>
    
    <link rel="stylesheet" href="css/style_dashboard.css">
    <link rel="stylesheet" href="css/style_cardapio.css" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  </head>
  <body class="page-centered"> 
    <div class="background-animation"></div>

    <div class="principal">
        
        <div class="unified-top-container">
            
            <header class="header-inner">
                <div class="logo-container">
                    <?php if (!empty($logoEmpresa)): ?>
                        <img src="<?php echo htmlspecialchars($logoEmpresa); ?>" 
                             alt="Logo" 
                             style="height: 50px; width: 50px; border-radius: 50%; object-fit: cover; margin-right: 15px;"
                             onerror="this.style.display='none'; document.getElementById('fallback-icon').style.display='block';">
                        
                        <div id="fallback-icon" class="logo-text" style="display:none;">
                            <h1><i class="fas fa-utensils logo-icon-page"></i></h1>
                        </div>
                    <?php else: ?>
                        <div class="logo-text">
                            <h1><i class="fas fa-utensils logo-icon-page"></i></h1>
                        </div>
                    <?php endif; ?>

                    <div class="logo-text">
                        <h1><?php echo htmlspecialchars($nomeEmpresa); ?></h1>
                        <p class="logo-subtitle">Cardápio Digital</p>
                    </div>
                </div>

                <!-- ALTERAÇÃO AQUI: Lógica do Botão -->
                <?php if ((isset($usuario['tipo']) && $usuario['tipo'] !== 'Cliente')): ?>
                    <!-- Se for Funcionário/Admin: Botão Fechar Aba -->
                    <button type="button" id="btnFecharAba" class="btn-logout" title="Fechar Janela"><i class="fas fa-times"></i> Fechar</button>
                <?php else: ?>
                    <!-- Se for Cliente: Botão Voltar para Index (Sem Logout) -->
                    <a href="index.php" class="btn-logout" style="text-decoration:none; display:inline-flex; align-items:center; gap:8px;">
                        <i class="fas fa-arrow-left"></i> Voltar
                    </a>
                <?php endif; ?>
            </header>

            <div class="status-card">
                <div class="status-indicator"></div>
                <div class="current-time" id="currentTime">--:--</div>
            </div>
            
            <div class="category-nav-container">
                <div class="filters-buttons" id="categoryFilters"></div>
            </div>
        </div>

        <div class="main-layout">
            <main class="menu-section">
                <div id="categoriesMenu">
                    <div class="loading-spinner"><i class="fas fa-spinner fa-spin"></i> Carregando...</div>
                </div>
                <div style="height: 100px;"></div>
            </main>

            <aside class="cart-section" id="cartSection">
                <div class="cart-overlay" data-action="toggle-cart"></div>
                <div class="cart-container">
                    <div class="cart-header">
                        <h3><i class="fas fa-shopping-cart"></i> Pedido</h3>
                        <button class="btn-close-cart" data-action="toggle-cart"><i class="fas fa-times"></i></button>
                    </div>
                    <div class="cart-content">
                        <div class="cart-items" id="cartItems"></div>
                    </div>
                    
                    <?php if ($lojaAberta): ?>
                    <div class="payment-section" id="paymentSection">
                        <h4 class="payment-title"><i class="fas fa-wallet"></i> Forma de Pagamento</h4>
                        <div class="payment-grid">
                            <label class="payment-option">
                                <input type="radio" name="metodo_pagamento" value="Dinheiro" class="payment-radio">
                                <div class="payment-card"><i class="fas fa-money-bill-wave"></i><span>Dinheiro</span></div>
                            </label>
                            <label class="payment-option">
                                <input type="radio" name="metodo_pagamento" value="Cartão Débito" class="payment-radio">
                                <div class="payment-card"><i class="fas fa-credit-card"></i><span>Débito</span></div>
                            </label>
                            <label class="payment-option">
                                <input type="radio" name="metodo_pagamento" value="Cartão Crédito" class="payment-radio">
                                <div class="payment-card"><i class="fas fa-file-invoice-dollar"></i><span>Crédito</span></div>
                            </label>
                            <label class="payment-option">
                                <input type="radio" name="metodo_pagamento" value="PIX" class="payment-radio">
                                <div class="payment-card"><i class="fab fa-pix"></i><span>PIX</span></div>
                            </label>
                        </div>
                        <div id="trocoContainer" class="troco-container" style="display: none;">
                            <label for="valorTroco">Troco para quanto?</label>
                            <div class="input-group-prefix">
                                <span class="prefix">R$</span>
                                <input type="text" id="valorTroco" class="form-input-money" placeholder="0,00" inputmode="numeric">
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="cart-footer">
                        <div class="total-row"><span>Total:</span><span id="cartTotal">R$ 0,00</span></div>
                        <div class="cart-actions">
                            <button class="btn-schedule" data-action="open-schedule"><i class="fas fa-calendar-alt"></i> Agendar</button>
                            <button class="btn-finalize" data-action="finalize-order"><i class="fas fa-check"></i> Finalizar</button>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </div>

    <div class="cart-bottom-bar" id="cartBottomBar" data-action="toggle-cart">
        <div class="cart-summary-text">
            <span class="cart-summary-info" id="mobileItemCount">0 itens</span>
            <span class="cart-summary-total" id="mobileTotal">R$ 0,00</span>
        </div>
        <button class="btn-view-cart">Ver Sacola</button>
    </div>

    <div id="modalAgendamento" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Agendar Pedido</h2>
                <button class="close-btn" data-action="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <form id="scheduleForm">
                    <div class="form-group"><label>Data:</label><input type="date" id="agendData" required></div>
                    <div class="form-group">
                        <label>Horário:</label>
                        <select id="agendHorario" required>
                            <option value="">Selecione...</option>
                            <option value="11:00">11:00</option>
                            <option value="12:00">12:00</option>
                            <option value="13:00">13:00</option>
                            <option value="14:00">14:00</option>
                            <option value="delivery">Delivery</option>
                        </select>
                    </div>
                    <button type="submit" class="btn-schedule-confirm">Confirmar</button>
                </form>
            </div>
        </div>
    </div>

    <div id="notificationArea" class="notificationArea"></div>

    <script nonce="<?php echo $nonce; ?>">window.APP_DATA = <?php echo json_encode($appData); ?>;</script>
    <script nonce="<?php echo $nonce; ?>" src="js/logger.js"></script>
    <script src="js/cardapio.js" defer nonce="<?php echo $nonce; ?>"></script>
    <script nonce="<?php echo $nonce; ?>">
        document.addEventListener('DOMContentLoaded', function() {
            const btnFechar = document.getElementById('btnFecharAba');
            if (btnFechar) { btnFechar.addEventListener('click', function() { window.close(); }); }
        });
    </script>
  </body>
</html>