<?php
/**
 * SISTEMA DE GESTÃO - USUÁRIOS E EQUIPE
 * Versão: 20.0 - Security First & UX Premium
 */

define('BASE_DIR', __DIR__);

// 1. Configurações e Segurança
require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/security.php';
require_once BASE_DIR . '/includes/auth.php';
require_once BASE_DIR . '/includes/config_empresa.php'; // Identidade Visual

// 2. Validação de Acesso
if (!estaAutenticado()) { header('Location: login.php'); exit; }
$usuario = obterUsuarioAutenticado($pdo);

// Apenas Admin e Funcionário podem ver (mas só Admin pode criar Admins - validado na API)
if (!in_array($usuario['tipo'], ['Funcionario', 'Admin'])) { header('Location: index.php'); exit; }

$tiposFiltro = ['Admin', 'Funcionario', 'Cliente'];
$csrfToken = gerarTokenCSRF();
$nonce = bin2hex(random_bytes(16));

// 3. Dados da Empresa
$nomeEmpresa = !empty($empresaConfig['nome']) ? $empresaConfig['nome'] : 'Sistema de Gestão';
$logoEmpresa = !empty($empresaConfig['logo']) ? $empresaConfig['logo'] : '';

// 4. CSP Header
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-{$nonce}' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; img-src 'self' data: https:; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; connect-src 'self';");
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Usuários - <?php echo htmlspecialchars($nomeEmpresa); ?></title>
    
    <link rel="stylesheet" href="./css/style_dashboard.css">
    <link rel="stylesheet" href="./css/style_gestao.css">
    <link rel="stylesheet" href="./css/style_gestao_usuarios.css">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="page-centered"> 
    
    <!-- Dados Globais para JS -->
    <div id="app-data" data-csrf-token="<?php echo $csrfToken; ?>"></div>

    <div class="principal">
        <header class="header-section">
            <div class="logo-container">
                <?php if (!empty($logoEmpresa)): ?>
                    <img src="<?php echo htmlspecialchars($logoEmpresa); ?>" alt="Logo" class="logo-icon-page" style="height: 50px; width: 50px; border-radius: 50%; object-fit: cover;" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                    <i class="fas fa-users-cog logo-icon-page" style="display:none;"></i>
                <?php else: ?>
                    <div class="logo-text"><h1><i class="fas fa-users-cog logo-icon-page"></i></h1></div>
                <?php endif; ?>

                <div class="logo-text">
                    <h1>Usuários e Equipe</h1>
                    <p class="logo-subtitle">Controle de Acesso e Permissões</p>
                </div>
            </div>
            <button id="btn-fechar-janela" class="btn-logout" title="Fechar Janela">
                  <i class="fas fa-times"></i> Fechar
            </button>
        </header>

        <div class="category-nav-container">
            <div class="filters-buttons" id="lista-tipos-filtro">
                <button class="filter-btn active" data-filter="all">
                    <i class="fas fa-users"></i> Todos
                </button>
                <?php foreach ($tiposFiltro as $tipo): 
                    $icon = 'fa-user';
                    if ($tipo === 'Admin') $icon = 'fa-user-shield';
                    elseif ($tipo === 'Funcionario') $icon = 'fa-user-tie';
                    elseif ($tipo === 'Cliente') $icon = 'fa-user';
                ?>
                    <button class="filter-btn" data-filter="<?php echo $tipo; ?>">
                        <i class="fas <?php echo $icon; ?>"></i> <?php echo $tipo; ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="crud-header">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="input-busca" placeholder="Buscar por nome, email ou CPF...">
                <i class="fas fa-times btn-clear-search" id="btn-limpar-busca" title="Limpar busca"></i>
            </div>
            <div class="header-actions">
                <button class="btn-primary" id="btn-novo-usuario">
                    <i class="fas fa-plus"></i> Novo Usuário
                </button>
            </div>
        </div>

        <div class="data-table-container">
            <table class="data-table" id="tabela-usuarios">
                <thead>
                    <tr>
                        <th>Usuário</th>
                        <th>CPF / Telefone</th>
                        <th>Tipo</th>
                        <th>Status</th>
                        <th>Último Acesso</th>
                        <th style="width: 120px;">Ações</th>
                    </tr>
                </thead>
                <tbody id="lista-usuarios">
                    <tr><td colspan="6" style="text-align:center; padding:20px">Carregando...</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL USUÁRIO -->
    <div class="modal-overlay" id="modal-usuario">
        <div class="modal-content" style="max-width: 700px;">
            <div class="modal-header">
                <h3 id="modal-title">Novo Usuário</h3>
                <button class="modal-close" id="btn-close-modal">&times;</button>
            </div>
            <form id="form-usuario">
                <div class="modal-body">
                    <input type="hidden" name="action" value="salvar">
                    <input type="hidden" name="id" id="user-id">
                    
                    <!-- DADOS PESSOAIS -->
                    <h4 class="section-title">Dados Pessoais</h4>
                    
                    <div class="form-group">
                        <label>Nome Completo</label>
                        <input type="text" name="nome" id="user-nome" class="form-control" required>
                    </div>

                    <div style="display:flex; gap:15px">
                        <div class="form-group" style="flex:1">
                            <label>CPF</label>
                            <input type="text" name="cpf" id="user-cpf" class="form-control" required placeholder="000.000.000-00">
                        </div>
                        <div class="form-group" style="flex:1">
                            <label>Data Nascimento</label>
                            <input type="date" name="data_nascimento" id="user-nascimento" class="form-control">
                        </div>
                    </div>

                    <div style="display:flex; gap:15px">
                        <div class="form-group" style="flex:1">
                            <label>Email (Login)</label>
                            <input type="email" name="email" id="user-email" class="form-control">
                        </div>
                        <div class="form-group" style="flex:1">
                            <label>Telefone / WhatsApp</label>
                            <input type="text" name="telefone" id="user-telefone" class="form-control" placeholder="(00) 00000-0000">
                        </div>
                    </div>

                    <!-- ENDEREÇO -->
                    <h4 class="section-title">Endereço</h4>
                    
                    <div class="form-group">
                        <label>Endereço Completo</label>
                        <input type="text" name="endereco" id="user-endereco" class="form-control" placeholder="Rua, Número, Bairro...">
                    </div>
                    <div class="form-group">
                        <label>Ponto de Referência</label>
                        <input type="text" name="ponto_referencia" id="user-referencia" class="form-control">
                    </div>

                    <!-- PERMISSÕES -->
                    <h4 class="section-title">Acesso e Permissões</h4>

                    <div style="display:flex; gap:15px">
                        <div class="form-group" style="flex:1">
                            <label>Tipo de Perfil</label>
                            <select name="tipo" id="user-tipo" class="form-control" required>
                                <option value="Cliente">Cliente</option>
                                <option value="Funcionario">Funcionário</option>
                                <option value="Admin">Administrador</option>
                            </select>
                        </div>
                        <div class="form-group" style="flex:1">
                            <label>Status</label>
                            <select name="ativo" id="user-ativo" class="form-control">
                                <option value="1">Ativo</option>
                                <option value="0">Inativo</option>
                            </select>
                        </div>
                    </div>

                    <!-- Campos de Senha (Novo) -->
                    <div id="campos-senha-novo" style="display:none;">
                        <div style="display:flex; gap:15px">
                            <div class="form-group" style="flex:1">
                                <label>Senha</label>
                                <input type="password" name="senha" id="user-senha" class="form-control">
                            </div>
                            <div class="form-group" style="flex:1">
                                <label>Confirmar Senha</label>
                                <input type="password" name="confirma_senha" id="user-confirma-senha" class="form-control">
                            </div>
                        </div>
                    </div>

                    <!-- Reset de Senha (Edição) -->
                    <div id="area-reset-senha" style="display:none; margin-top:10px; padding:15px; background:#f8f9fa; border-radius:8px; border:1px solid #eee;">
                        <label style="font-weight:600; color:#444; margin-bottom:10px; display:block;">Segurança</label>
                        <button type="button" class="btn-secondary" id="btn-open-reset">
                            <i class="fas fa-key"></i> Redefinir Senha do Usuário
                        </button>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" id="btn-cancel-modal">Cancelar</button>
                    <button type="submit" class="btn-save">Salvar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL RESET DE SENHA (ADMIN) -->
    <div class="modal-overlay" id="modal-reset">
        <div class="modal-content" style="max-width: 450px;">
            <div class="modal-header" style="background:#ff9800">
                <h3><i class="fas fa-lock"></i> Redefinir Senha</h3>
                <button class="modal-close" id="btn-close-reset">&times;</button>
            </div>
            <form id="form-reset-senha">
                <div class="modal-body">
                    <input type="hidden" name="user_id_reset" id="user-id-reset">
                    <p style="margin-bottom:15px; color:#555;">Defina uma nova senha manualmente para o usuário <strong id="nome-user-reset"></strong>.</p>
                    
                    <div class="form-group">
                        <label>Nova Senha</label>
                        <div style="position:relative">
                            <input type="password" id="nova-senha-admin" class="form-control" required>
                            <i class="fas fa-eye btn-toggle-pass" data-target="nova-senha-admin" style="position:absolute; right:10px; top:10px; cursor:pointer; color:#999;"></i>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Confirmar Nova Senha</label>
                        <input type="password" id="confirma-senha-admin" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" id="btn-cancel-reset">Cancelar</button>
                    <button type="submit" class="btn-save" style="background:#ff9800">Alterar Senha</button>
                </div>
            </form>
        </div>
    </div>

    <script nonce="<?php echo $nonce; ?>">
        if(typeof window.logger === 'undefined') {
            window.logger = { debug: console.log, info: console.info, warn: console.warn, error: console.error };
        }
    </script>
    <script src="js/gestao_usuarios.js" nonce="<?php echo $nonce; ?>"></script>
</body>
</html>