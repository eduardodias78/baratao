<?php
/**
 * SISTEMA DE GESTÃO - PRODUTOS (FRONTEND)
 * Versão: 20.4 - Ajuste Visual Modal Categoria
 */

// Inicia sessão se necessário
if (session_status() === PHP_SESSION_NONE) { session_start(); }

define('BASE_DIR', __DIR__);

require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/auth.php';
require_once BASE_DIR . '/includes/security.php';
require_once BASE_DIR . '/includes/config_empresa.php';

// Verificação de Acesso
if (!estaAutenticado()) { header('Location: login.php'); exit; }
$usuario = obterUsuarioAutenticado($pdo);
if (!in_array($usuario['tipo'], ['Funcionario', 'Admin'])) { header('Location: index.php'); exit; }

// Segurança
$csrfToken = gerarTokenCSRF();
$nonce = bin2hex(random_bytes(16));

// Busca categorias
try {
    $stmtCat = $pdo->query("SELECT DISTINCT nome FROM grupos ORDER BY nome");
    $categoriasFiltro = $stmtCat->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    $categoriasFiltro = [];
}

header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-{$nonce}' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; img-src 'self' data: https:; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; connect-src 'self';");
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Produtos - <?php echo htmlspecialchars($empresaConfig['nome']); ?></title>
    
    <link rel="stylesheet" href="./css/style_dashboard.css">
    <link rel="stylesheet" href="./css/style_gestao.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="page-centered"> 
    
    <div id="app-data" data-csrf-token="<?php echo $csrfToken; ?>"></div>

    <div class="principal">
        <header class="header-section">
            <div class="logo-container">
                <?php if (!empty($empresaConfig['logo']) && file_exists($empresaConfig['logo'])): ?>
                    <img src="<?php echo htmlspecialchars($empresaConfig['logo']); ?>" alt="Logo" class="logo-icon-page" style="height: 50px; width: auto; border-radius: 50%;">
                <?php else: ?>
                    <div class="logo-text"><h1><i class="fas fa-hamburger logo-icon-page"></i></h1></div>
                <?php endif; ?>

                <div class="logo-text">
                    <h1>Produtos</h1>
                    <p class="logo-subtitle">Cadastro de Cardápio</p>
                </div>
            </div>
            <button id="btn-fechar-janela" class="btn-logout" title="Fechar Janela">
                  <i class="fas fa-times"></i> Fechar
            </button>
        </header>

        <div class="category-nav-container">
            <div class="filters-buttons" id="lista-categorias-filtro">
                <button class="filter-btn active" data-action="filter" data-filter="all">
                    <i class="fas fa-th-large"></i> Todos
                </button>
                
                <?php foreach ($categoriasFiltro as $cat): 
                    $icon = 'fa-tag';
                    $catLower = mb_strtolower($cat);
                    if (strpos($catLower, 'bovino') !== false) $icon = 'fa-drumstick-bite';
                    elseif (strpos($catLower, 'frango') !== false) $icon = 'fa-feather-pointed';
                    elseif (strpos($catLower, 'suino') !== false) $icon = 'fa-bacon';
                    elseif (strpos($catLower, 'bebida') !== false) $icon = 'fa-glass-martini-alt';
                    elseif (strpos($catLower, 'acompanhamento') !== false) $icon = 'fa-utensils';
                    elseif (strpos($catLower, 'espeto') !== false) $icon = 'fa-fire';
                    elseif (strpos($catLower, 'peixe') !== false) $icon = 'fa-fish';
                    elseif (strpos($catLower, 'sobremesa') !== false) $icon = 'fa-ice-cream';
                ?>
                    <button class="filter-btn" data-action="filter" data-filter="<?php echo $cat; ?>">
                        <i class="fas <?php echo $icon; ?>"></i> <?php echo $cat; ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="crud-header">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="input-busca" placeholder="Buscar produto...">
                <i class="fas fa-times btn-clear-search" id="btn-limpar-busca" title="Limpar busca"></i>
            </div>
            <div class="header-actions">
                <button class="btn-secondary" id="btn-gerenciar-categorias">
                    <i class="fas fa-layer-group"></i> Gerenciar Categorias
                </button>
                <button class="btn-primary" id="btn-novo-produto">
                    <i class="fas fa-plus"></i> Novo Produto
                </button>
            </div>
        </div>

        <div class="data-table-container">
            <table class="data-table" id="tabela-produtos-gestao">
                <thead>
                    <tr>
                        <th>Produto</th>
                        <th>Categoria</th>
                        <th>Preço Base</th>
                        <th>Variações</th>
                        <th>Serviços</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody id="lista-produtos">
                    <tr><td colspan="7" style="text-align:center; padding:20px">Carregando...</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL PRODUTO -->
    <div class="modal-overlay" id="modal-produto">
        <div class="modal-content" style="max-width: 650px;">
            <div class="modal-header">
                <h3 id="modal-title">Novo Produto</h3>
                <button class="modal-close" id="btn-close-modal-produto">&times;</button>
            </div>
            
            <form id="form-produto" style="position: relative;">
                <div id="modal-loading" class="modal-loading-overlay" style="display:none;">
                    <i class="fas fa-spinner fa-spin"></i>
                    <span>Carregando dados...</span>
                </div>

                <div class="modal-body">
                    <input type="hidden" name="action" value="salvar">
                    <input type="hidden" name="id" id="prod-id">
                    
                    <div class="form-group">
                        <label>Nome do Produto</label>
                        <input type="text" name="nome" id="prod-nome" class="form-control" required>
                    </div>

                    <div style="display:flex; gap:15px">
                        <div class="form-group" style="flex:1">
                            <label>Categoria</label>
                            <select name="categoria" id="prod-categoria" class="form-control" required>
                                <option value="">Carregando...</option>
                            </select>
                        </div>
                        <div class="form-group" style="flex:1">
                            <label>Status</label>
                            <select name="ativo" id="prod-ativo" class="form-control">
                                <option value="1">Ativo</option>
                                <option value="0">Inativo</option>
                            </select>
                        </div>
                    </div>

                    <div style="display:flex; gap:15px">
                        <div class="form-group" style="flex:1">
                            <label>Preço Base (R$)</label>
                            <input type="number" step="0.01" name="preco" id="prod-preco" class="form-control" required>
                        </div>
                        <div class="form-group" style="flex:1">
                            <label>Unidade</label>
                            <select name="unidade" id="prod-unidade" class="form-control">
                                <option value="un">Unidade (un)</option>
                                <option value="kg">Quilo (kg)</option>
                                <option value="porcao">Porção</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group" style="background: #f9f9f9; padding: 15px; border-radius: 8px; border: 1px solid #eee;">
                        <label style="display:flex; justify-content:space-between; align-items:center;">
                            Variações / Porções
                            <button type="button" class="btn-sm-primary" id="btn-add-variacao">
                                <i class="fas fa-plus"></i> Adicionar
                            </button>
                        </label>
                        <small style="color:#888; display:block; margin-bottom:10px;">Defina a ordem de exibição (1, 2, 3...)</small>
                        
                        <table style="width:100%; font-size:13px;" id="tbl-variacoes">
                            <thead>
                                <tr style="text-align:left; color:#666;">
                                    <th style="width:60px">Ordem</th>
                                    <th>Nome (ex: 300g)</th>
                                    <th style="width:100px">Fator (Mult.)</th>
                                    <th style="width:30px"></th>
                                </tr>
                            </thead>
                            <tbody id="container-variacoes"></tbody>
                        </table>
                    </div>

                    <div class="form-group">
                        <label>Disponível nos Serviços:</label>
                        <div id="container-servicos" style="display:flex; flex-wrap:wrap; gap:10px; padding:10px; background:#f8f9fa; border-radius:8px;">
                            <small>Carregando serviços...</small>
                        </div>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" id="btn-cancel-modal-produto">Cancelar</button>
                    <button type="submit" class="btn-save">Salvar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL CATEGORIA (LARGURA AUMENTADA PARA 600px) -->
    <div class="modal-overlay" id="modal-grupo">
        <div class="modal-content" style="max-width:600px">
            <div class="modal-header">
                <h3>Gerenciar Categorias</h3>
                <button class="modal-close" id="btn-close-modal-grupo">&times;</button>
            </div>
            
            <div class="modal-body">
                <form id="form-grupo" style="margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px solid #eee;">
                    <input type="hidden" name="action" value="salvar_grupo">
                    <input type="hidden" name="id_grupo" id="input-id-grupo">
                    
                    <label style="font-weight:600; margin-bottom:5px; display:block">Nome da Categoria:</label>
                    <div style="display:flex; gap:10px;">
                        <input type="text" name="nome_grupo" id="input-nome-grupo" class="form-control" required placeholder="Ex: Sobremesas">
                        
                        <button type="submit" class="btn-save" id="btn-salvar-grupo" style="white-space:nowrap; min-width: 100px;">
                            <i class="fas fa-plus"></i> Salvar
                        </button>
                        
                        <button type="button" id="btn-cancelar-edicao-grupo" class="btn-secondary" style="display:none;" title="Cancelar Edição">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </form>
                
                <label style="font-weight:600; margin-bottom:10px; display:block">Categorias Existentes:</label>
                <div id="lista-grupos-modal" style="max-height: 250px; overflow-y: auto; border: 1px solid #eee; border-radius: 8px;">
                    <div style="padding:10px; text-align:center; color:#999">Carregando...</div>
                </div>
            </div>
        </div>
    </div>

    <script nonce="<?php echo $nonce; ?>">
        if(typeof window.logger === 'undefined') {
            window.logger = { debug: console.log, info: console.info, warn: console.warn, error: console.error };
        }
    </script>
    <script src="js/gestao_produtos.js" nonce="<?php echo $nonce; ?>"></script>
</body>
</html>