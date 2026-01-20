<?php
/**
 * SISTEMA DE GESTÃO - ESTOQUE DO DIA
 * Versão: 20.0 - White Label & Security First
 */

// Inicia sessão se necessário
if (session_status() === PHP_SESSION_NONE) { session_start(); }

define('BASE_DIR', __DIR__);

require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/auth.php';
require_once BASE_DIR . '/includes/security.php';
require_once BASE_DIR . '/includes/config_empresa.php'; // Dados da Empresa

// Verificação de Acesso
if (!estaAutenticado()) { header('Location: login.php'); exit; }
$usuario = obterUsuarioAutenticado($pdo);
if (!in_array($usuario['tipo'], ['Funcionario', 'Admin'])) { header('Location: index.php'); exit; }

// Segurança
$csrfToken = gerarTokenCSRF();
$nonce = bin2hex(random_bytes(16));

// CSP Header
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-{$nonce}' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; img-src 'self' data: https:; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; connect-src 'self';");
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estoque do Dia - <?php echo htmlspecialchars($empresaConfig['nome']); ?></title>
    
    <link rel="stylesheet" href="./css/style_dashboard.css">
    <link rel="stylesheet" href="./css/style_gestao.css">
    <link rel="stylesheet" href="./css/style_estoque_dia.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="page-centered">
    
    <!-- Dados para o JS (CSRF e Configs) -->
    <div id="app-data" 
         data-csrf-token="<?php echo $csrfToken; ?>"
         data-empresa-nome="<?php echo htmlspecialchars($empresaConfig['nome']); ?>">
    </div>

    <div class="principal">
        <header class="header-section">
            <div class="logo-container">
                <!-- LOGO DINÂMICA -->
                <?php if (!empty($empresaConfig['logo']) && file_exists($empresaConfig['logo'])): ?>
                    <img src="<?php echo htmlspecialchars($empresaConfig['logo']); ?>" alt="Logo" class="logo-icon-page" style="height: 50px; width: auto; border-radius: 50%;">
                <?php else: ?>
                    <div class="logo-text"><h1><i class="fas fa-boxes logo-icon-page"></i></h1></div>
                <?php endif; ?>
                
                <div class="logo-text">
                    <h1>Estoque do Dia</h1>
                    <p class="logo-subtitle"><?php echo htmlspecialchars($empresaConfig['nome']); ?></p>
                </div>
            </div>
            
            <!-- Botão Fechar (Sem JS Inline) -->
            <button id="btn-fechar-janela" class="btn-logout" title="Fechar Janela">
                  <i class="fas fa-times"></i> Fechar
            </button>
        </header>

        <!-- BARRA DE FILTROS -->
        <div class="category-nav-container">
            <div class="filters-buttons" id="lista-categorias">
                <div style="padding:10px; color:#999;">Carregando categorias...</div>
            </div>
        </div>

        <div class="crud-header" style="margin-top: 15px;">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="input-busca" placeholder="Buscar produto...">
                <i class="fas fa-times btn-clear-search" id="btn-limpar-busca" title="Limpar busca"></i>
            </div>
            <div class="legenda-estoque">
                <span class="dot dot-ok"></span> Normal
                <span class="dot dot-low"></span> Baixo
                <span class="dot dot-out"></span> Esgotado
            </div>
        </div>

        <div id="container-estoque" class="estoque-grid">
            <div style="text-align:center; padding:40px; color:#999; width:100%;">
                <i class="fas fa-spinner fa-spin fa-2x"></i><br>Carregando...
            </div>
        </div>
    </div>

    <!-- Logger Fallback -->
    <script nonce="<?php echo $nonce; ?>">
        if(typeof window.logger === 'undefined') {
            window.logger = { debug: console.log, info: console.info, warn: console.warn, error: console.error };
        }
    </script>
    <script src="js/estoque_dia.js" nonce="<?php echo $nonce; ?>"></script>
</body>
</html>