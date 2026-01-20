<?php
/**
 * SISTEMA DE GESTÃO - TAXAS DE ENTREGA
 * Versão: 20.6 - Filtro A-Z Inteligente (Apenas letras existentes)
 */

if (session_status() === PHP_SESSION_NONE) { session_start(); }

define('BASE_DIR', __DIR__); 

require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/auth.php';
require_once BASE_DIR . '/includes/security.php';
require_once BASE_DIR . '/includes/config_empresa.php';

// Validação de Acesso
if (!estaAutenticado()) { header('Location: login.php'); exit; }
$usuario = obterUsuarioAutenticado($pdo);
if (!in_array($usuario['tipo'], ['Funcionario', 'Admin'])) { header('Location: index.php'); exit; }

// Segurança
$csrfToken = gerarTokenCSRF();
$nonce = bin2hex(random_bytes(16));

// Busca dados e processa letras disponíveis
$letrasDisponiveis = [];
try {
    $stmt = $pdo->query("SELECT * FROM taxas_entrega ORDER BY nome_bairro ASC");
    $bairros = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // LÓGICA INTELIGENTE: Extrai apenas as letras que possuem bairros
    foreach ($bairros as $b) {
        if (!empty($b['nome_bairro'])) {
            // Pega a primeira letra, converte para maiúscula (suporta acentos)
            $letra = mb_strtoupper(mb_substr($b['nome_bairro'], 0, 1, 'UTF-8'), 'UTF-8');
            
            // Tratamento básico para remover acentos (Á -> A) para agrupar corretamente
            $letra = iconv('UTF-8', 'ASCII//TRANSLIT', $letra);
            
            // Garante que é uma letra de A-Z
            if (preg_match('/^[A-Z]$/', $letra)) {
                $letrasDisponiveis[$letra] = true;
            }
        }
    }
    // Ordena as chaves (A, B, C...)
    ksort($letrasDisponiveis);
    $letrasParaExibir = array_keys($letrasDisponiveis);

} catch (Exception $e) {
    $bairros = [];
    $letrasParaExibir = [];
}

header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-{$nonce}' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; img-src 'self' data: https:; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; connect-src 'self';");
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Taxas - <?php echo htmlspecialchars($empresaConfig['nome']); ?></title>
    
    <link rel="stylesheet" href="css/style_dashboard.css">
    <link rel="stylesheet" href="css/style_gestao.css"> 
    <link rel="stylesheet" href="css/style_gestao_taxas.css">
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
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
                    <div class="logo-text"><h1><i class="fas fa-map-marker-alt logo-icon-page"></i></h1></div>
                <?php endif; ?>

                <div class="logo-text">
                    <h1>Taxas de Entrega</h1>
                    <p class="logo-subtitle">Gerencie os valores por bairro</p>
                </div>
            </div>
            
            <button id="btn-fechar-janela" class="btn-logout" title="Fechar Janela">
                  <i class="fas fa-times"></i> Fechar
            </button>
        </header>

        <!-- FILTRO ALFABÉTICO INTELIGENTE -->
        <div class="category-nav-container">
            <div class="filters-buttons" id="filtro-alfabetico">
                <button class="filter-btn active" data-filter="all">
                    <i class="fas fa-list"></i> Todos
                </button>
                
                <?php if (empty($letrasParaExibir)): ?>
                    <!-- Se não houver bairros, não mostra letras -->
                <?php else: ?>
                    <?php foreach ($letrasParaExibir as $letra): ?>
                        <button class="filter-btn" data-filter="<?php echo $letra; ?>">
                            <?php echo $letra; ?>
                        </button>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- BARRA DE AÇÕES E BUSCA -->
        <div class="crud-header">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="input-busca" placeholder="Buscar bairro...">
                <i class="fas fa-times btn-clear-search" id="btn-limpar-busca" title="Limpar busca"></i>
            </div>
            <div class="header-actions">
                <button class="btn-primary" id="btn-novo-bairro">
                    <i class="fas fa-plus"></i> Novo Bairro
                </button>
            </div>
        </div>

        <!-- TABELA DE DADOS -->
        <div class="data-table-container">
            <table class="data-table" id="tabela-taxas">
                <thead>
                    <tr>
                        <th width="50%">Bairro</th>
                        <th width="25%">Taxa (R$)</th>
                        <th width="15%">Status</th>
                        <th width="10%" class="text-center">Ações</th>
                    </tr>
                </thead>
                <tbody id="lista-taxas">
                    <?php if (empty($bairros)): ?>
                        <tr><td colspan="4" style="text-align:center; padding:20px; color:#666;">Nenhum bairro cadastrado.</td></tr>
                    <?php else: ?>
                        <?php foreach ($bairros as $b): 
                            $dataPayload = base64_encode(json_encode($b));
                        ?>
                        <tr data-id="<?php echo $b['id']; ?>">
                            <td class="fw-bold"><?php echo htmlspecialchars($b['nome_bairro']); ?></td>
                            <td>
                                <div class="editable-price-wrapper">
                                    <span class="currency">R$</span>
                                    <input type="text" 
                                           class="input-price-inline" 
                                           value="<?php echo number_format($b['valor_taxa'], 2, ',', '.'); ?>" 
                                           data-id="<?php echo $b['id']; ?>">
                                </div>
                            </td>
                            <td>
                                <span class="badge <?php echo $b['ativo'] ? 'badge-success' : 'badge-danger'; ?>">
                                    <?php echo $b['ativo'] ? 'Ativo' : 'Inativo'; ?>
                                </span>
                            </td>
                            <td class="text-center actions-cell">
                                <div style="display:flex; justify-content:center; gap:5px;">
                                    <button class="action-btn btn-edit" data-action="editar" data-payload="<?php echo $dataPayload; ?>" title="Editar">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <button class="action-btn btn-delete" data-action="excluir" data-id="<?php echo $b['id']; ?>" title="Excluir">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

    <!-- MODAL CADASTRO/EDIÇÃO -->
    <div id="modal-taxa" class="modal-overlay">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h3 id="modal-title">Novo Bairro</h3>
                <button class="modal-close" id="btn-close-modal">&times;</button>
            </div>
            
            <form id="form-taxa" style="position: relative;">
                <div id="modal-loading" class="modal-loading-overlay" style="display:none;">
                    <i class="fas fa-spinner fa-spin"></i>
                    <span>Processando...</span>
                </div>

                <input type="hidden" id="taxa-id" name="id">
                <input type="hidden" name="action" value="salvar">

                <div class="modal-body">
                    <div class="form-group">
                        <label>Nome do Bairro</label>
                        <input type="text" id="nome-bairro" name="nome_bairro" class="form-control" required placeholder="Ex: Centro">
                    </div>
                    <div class="form-group">
                        <label>Valor da Taxa (R$)</label>
                        <input type="text" id="valor-taxa" name="valor_taxa" class="form-control" required placeholder="0,00">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select id="status-taxa" name="ativo" class="form-control">
                            <option value="1">Ativo</option>
                            <option value="0">Inativo</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" id="btn-cancel-modal">Cancelar</button>
                    <button type="submit" class="btn-save">Salvar</button>
                </div>
            </form>
        </div>
    </div>

    <script nonce="<?php echo $nonce; ?>">
        if(typeof window.logger === 'undefined') {
            window.logger = { debug: console.log, info: console.info, warn: console.warn, error: console.error };
        }
    </script>
    <script src="js/gestao_taxas.js" nonce="<?php echo $nonce; ?>"></script>
</body>
</html>