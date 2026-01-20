<?php
/**
 * SISTEMA DE GESTÃO - SERVIÇOS (FRONTEND)
 * Versão: 20.2 - Com Horários (Início/Fim)
 */

if (session_status() === PHP_SESSION_NONE) { session_start(); }

define('BASE_DIR', __DIR__);

require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/auth.php';
require_once BASE_DIR . '/includes/security.php';
require_once BASE_DIR . '/includes/config_empresa.php';

if (!estaAutenticado()) { header('Location: login.php'); exit; }
$usuario = obterUsuarioAutenticado($pdo);
if (!in_array($usuario['tipo'], ['Funcionario', 'Admin'])) { header('Location: index.php'); exit; }

$csrfToken = gerarTokenCSRF();
$nonce = bin2hex(random_bytes(16));

header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-{$nonce}' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; img-src 'self' data: https:; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; connect-src 'self';");
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Serviços - <?php echo htmlspecialchars($empresaConfig['nome']); ?></title>
    
    <link rel="stylesheet" href="./css/style_dashboard.css">
    <link rel="stylesheet" href="./css/style_gestao.css">
    <link rel="stylesheet" href="./css/style_gestao_servicos.css">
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
                    <div class="logo-text"><h1><i class="fas fa-calendar-alt logo-icon-page"></i></h1></div>
                <?php endif; ?>

                <div class="logo-text">
                    <h1>Serviços</h1>
                    <p class="logo-subtitle">Horários e Dias de Funcionamento</p>
                </div>
            </div>
            <button id="btn-fechar-janela" class="btn-logout" title="Fechar Janela">
                  <i class="fas fa-times"></i> Fechar
            </button>
        </header>

        <div id="alerta-recesso" style="display:none; background:#ffebee; color:#c62828; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #ffcdd2; align-items:center; gap:10px;">
            <i class="fas fa-exclamation-triangle"></i>
            <div>
                <strong>SISTEMA EM RECESSO</strong><br>
                <span id="texto-alerta-recesso"></span>
            </div>
        </div>

        <div class="crud-header">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="input-busca" placeholder="Buscar serviço...">
                <i class="fas fa-times btn-clear-search" id="btn-limpar-busca" title="Limpar busca"></i>
            </div>
            <div class="header-actions">
                <button class="btn-secondary" id="btn-config-recesso" style="color:#d32f2f; border-color:#ffcdd2;">
                    <i class="fas fa-calendar-times"></i> Configurar Recesso
                </button>
                <button class="btn-primary" id="btn-novo-servico">
                    <i class="fas fa-plus"></i> Novo Serviço
                </button>
            </div>
        </div>

        <div class="data-table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nome do Serviço</th>
                        <th>Horário</th> <!-- NOVA COLUNA -->
                        <th>Dias de Funcionamento</th>
                        <th style="width: 100px;">Ações</th>
                    </tr>
                </thead>
                <tbody id="lista-servicos">
                    <tr><td colspan="4" style="text-align:center; padding:20px">Carregando...</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL SERVIÇO -->
    <div class="modal-overlay" id="modal-servico">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h3 id="modal-title">Novo Serviço</h3>
                <button class="modal-close" id="btn-close-modal-servico">&times;</button>
            </div>
            <form id="form-servico">
                <div class="modal-body">
                    <input type="hidden" name="action" value="salvar">
                    <input type="hidden" name="id" id="serv-id">
                    
                    <div class="form-group">
                        <label>Nome (Ex: Almoço, Jantar)</label>
                        <input type="text" name="nome" id="serv-nome" class="form-control" required>
                    </div>

                    <!-- NOVOS CAMPOS DE HORÁRIO -->
                    <div style="display:flex; gap:15px; margin-bottom:15px;">
                        <div class="form-group" style="flex:1">
                            <label><i class="far fa-clock"></i> Início</label>
                            <input type="time" name="hora_inicio" id="serv-inicio" class="form-control" required>
                        </div>
                        <div class="form-group" style="flex:1">
                            <label><i class="far fa-clock"></i> Término</label>
                            <input type="time" name="hora_termino" id="serv-termino" class="form-control" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Dias de Funcionamento</label>
                        <div class="dias-grid">
                            <label class="chk-dia"><input type="checkbox" name="dias[]" value="segunda"> Segunda</label>
                            <label class="chk-dia"><input type="checkbox" name="dias[]" value="terça"> Terça</label>
                            <label class="chk-dia"><input type="checkbox" name="dias[]" value="quarta"> Quarta</label>
                            <label class="chk-dia"><input type="checkbox" name="dias[]" value="quinta"> Quinta</label>
                            <label class="chk-dia"><input type="checkbox" name="dias[]" value="sexta"> Sexta</label>
                            <label class="chk-dia"><input type="checkbox" name="dias[]" value="sábado"> Sábado</label>
                            <label class="chk-dia"><input type="checkbox" name="dias[]" value="domingo"> Domingo</label>
                            <label class="chk-dia feriado"><input type="checkbox" name="dias[]" value="feriado"> Feriados</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" id="btn-cancel-modal-servico">Cancelar</button>
                    <button type="submit" class="btn-save">Salvar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL RECESSO (Mantido igual) -->
    <div class="modal-overlay" id="modal-recesso">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header" style="background:#d32f2f">
                <h3>Configurar Recesso / Férias</h3>
                <button class="modal-close" id="btn-close-modal-recesso">&times;</button>
            </div>
            <form id="form-recesso">
                <div class="modal-body">
                    <input type="hidden" name="action" value="salvar_recesso">
                    
                    <div class="form-group" style="background:#fff3e0; padding:15px; border-radius:8px;">
                        <label style="display:flex; align-items:center; gap:10px; cursor:pointer; font-weight:bold; color:#e65100;">
                            <input type="checkbox" name="recesso_ativo" id="rec-ativo" value="1" style="width:20px; height:20px;">
                            ATIVAR MODO RECESSO
                        </label>
                        <small style="display:block; margin-top:5px; color:#666;">Quando ativo, o cardápio ficará bloqueado para todos os clientes.</small>
                    </div>

                    <div style="display:flex; gap:15px; margin-top:15px;">
                        <div class="form-group" style="flex:1">
                            <label>Data Início</label>
                            <input type="date" name="recesso_inicio" id="rec-inicio" class="form-control">
                        </div>
                        <div class="form-group" style="flex:1">
                            <label>Data Fim (Retorno)</label>
                            <input type="date" name="recesso_fim" id="rec-fim" class="form-control">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Mensagem para o Cliente</label>
                        <textarea name="recesso_mensagem" id="rec-msg" class="form-control" rows="3" placeholder="Ex: Estamos de férias coletivas..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" id="btn-cancel-modal-recesso">Cancelar</button>
                    <button type="submit" class="btn-save" style="background:#d32f2f">Salvar Configuração</button>
                </div>
            </form>
        </div>
    </div>

    <script nonce="<?php echo $nonce; ?>">
        if(typeof window.logger === 'undefined') {
            window.logger = { debug: console.log, info: console.info, warn: console.warn, error: console.error };
        }
    </script>
    <script src="js/gestao_servicos.js" nonce="<?php echo $nonce; ?>"></script>
</body>
</html>