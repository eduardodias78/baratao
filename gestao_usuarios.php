<?php
/**
 * SISTEMA DE GESTÃO - USUÁRIOS E EQUIPE
 * Versão: 2.4 (Busca Inteligente: Ignora pontos, traços e acentos)
 */
define('BASE_DIR', __DIR__);
require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/auth.php';

if (!estaAutenticado()) { header('Location: login.php'); exit; }
$usuario = obterUsuarioAutenticado($pdo);

if (!in_array($usuario['tipo'], ['Funcionario', 'Admin'])) { header('Location: index.php'); exit; }

$tiposFiltro = ['Admin', 'Funcionario', 'Cliente'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Usuários</title>
    
    <link rel="stylesheet" href="./css/style_dashboard.css">
    <link rel="stylesheet" href="./css/style_gestao.css">
    <link rel="stylesheet" href="./css/style_gestao_usuarios.css">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="page-centered"> 
    
    <div class="principal">
        <header class="header-section">
            <div class="logo-container">
                <div class="logo-text">
                    <h1><i class="fas fa-users-cog logo-icon-page"></i> Usuários e Equipe</h1>
                    <p class="logo-subtitle">Controle de Acesso e Permissões</p>
                </div>
            </div>
            <a href="javascript:void(0)" onclick="window.close()" class="btn-logout" title="Fechar Janela">
                  <i class="fas fa-times"></i> Fechar
            </a>
        </header>

        <div class="category-nav-container">
            <div class="filters-buttons" id="lista-tipos-filtro">
                <button class="filter-btn active" data-filter="all" onclick="filtrarPorTipo('all', this)">
                    <i class="fas fa-users"></i> Todos
                </button>
                <?php foreach ($tiposFiltro as $tipo): 
                    $icon = 'fa-user';
                    if ($tipo === 'Admin') $icon = 'fa-user-shield';
                    elseif ($tipo === 'Funcionario') $icon = 'fa-user-tie';
                    elseif ($tipo === 'Cliente') $icon = 'fa-user';
                ?>
                    <button class="filter-btn" data-filter="<?php echo $tipo; ?>" onclick="filtrarPorTipo('<?php echo $tipo; ?>', this)">
                        <i class="fas <?php echo $icon; ?>"></i> <?php echo $tipo; ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="crud-header">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="input-busca" placeholder="Buscar por nome, email ou CPF..." onkeyup="filtrarTabelaGlobal()">
                <i class="fas fa-times btn-clear-search" id="btn-limpar-busca" title="Limpar busca" onclick="limparBusca()"></i>
            </div>
            <div class="header-actions">
                <button class="btn-primary" onclick="GestaoUsuarios.openModal()">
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
                <button class="modal-close" onclick="GestaoUsuarios.closeModal()">&times;</button>
            </div>
            <form id="form-usuario">
                <div class="modal-body">
                    <input type="hidden" name="action" value="salvar">
                    <input type="hidden" name="id" id="user-id">
                    
                    <!-- DADOS PESSOAIS -->
                    <h4 style="margin:0 0 15px 0; font-size:14px; color:#666; border-bottom:1px solid #eee; padding-bottom:5px;">Dados Pessoais</h4>
                    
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
                    <h4 style="margin:15px 0 15px 0; font-size:14px; color:#666; border-bottom:1px solid #eee; padding-bottom:5px;">Endereço</h4>
                    
                    <div class="form-group">
                        <label>Endereço Completo</label>
                        <input type="text" name="endereco" id="user-endereco" class="form-control" placeholder="Rua, Número, Bairro...">
                    </div>
                    <div class="form-group">
                        <label>Ponto de Referência</label>
                        <input type="text" name="ponto_referencia" id="user-referencia" class="form-control">
                    </div>

                    <!-- PERMISSÕES -->
                    <h4 style="margin:15px 0 15px 0; font-size:14px; color:#666; border-bottom:1px solid #eee; padding-bottom:5px;">Acesso e Permissões</h4>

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
                        <button type="button" class="btn-secondary" onclick="GestaoUsuarios.openModalReset()">
                            <i class="fas fa-key"></i> Redefinir Senha do Usuário
                        </button>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="GestaoUsuarios.closeModal()">Cancelar</button>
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
                <button class="modal-close" onclick="GestaoUsuarios.closeModalReset()">&times;</button>
            </div>
            <form id="form-reset-senha">
                <div class="modal-body">
                    <input type="hidden" name="user_id_reset" id="user-id-reset">
                    <p style="margin-bottom:15px; color:#555;">Defina uma nova senha manualmente para o usuário <strong id="nome-user-reset"></strong>.</p>
                    
                    <div class="form-group">
                        <label>Nova Senha</label>
                        <div style="position:relative">
                            <input type="password" id="nova-senha-admin" class="form-control" required>
                            <i class="fas fa-eye" style="position:absolute; right:10px; top:10px; cursor:pointer; color:#999;" onclick="togglePass('nova-senha-admin')"></i>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Confirmar Nova Senha</label>
                        <input type="password" id="confirma-senha-admin" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="GestaoUsuarios.closeModalReset()">Cancelar</button>
                    <button type="submit" class="btn-save" style="background:#ff9800">Alterar Senha</button>
                </div>
            </form>
        </div>
    </div>

    <script src="js/gestao_usuarios.js"></script>
    
    <script>
        let tipoAtivo = 'all';

        // Função auxiliar para remover acentos e caracteres especiais (pontos, traços, parênteses)
        function limparTexto(texto) {
            return texto
                .toLowerCase()
                .normalize('NFD').replace(/[\u0300-\u036f]/g, "") // Remove acentos
                .replace(/[^a-z0-9]/g, ""); // Remove tudo que não for letra ou número
        }

        function filtrarPorTipo(tipo, btn) {
            tipoAtivo = tipo;
            document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            filtrarTabelaGlobal();
        }

        function filtrarTabelaGlobal() {
            const inputBusca = document.getElementById('input-busca').value;
            const termoLimpo = limparTexto(inputBusca); // Limpa o que foi digitado
            
            const linhas = document.querySelectorAll('#lista-usuarios tr');

            linhas.forEach(linha => {
                let tipoLinha = linha.getAttribute('data-tipo');
                
                // Pega o texto visível da linha e também limpa
                const textoLinha = limparTexto(linha.innerText);
                
                const matchTipo = (tipoAtivo === 'all') || (tipoLinha === tipoAtivo);
                
                // Compara os textos "limpos"
                const matchBusca = (termoLimpo === '') || textoLinha.includes(termoLimpo);

                if (matchTipo && matchBusca) {
                    linha.style.display = '';
                } else {
                    linha.style.display = 'none';
                }
            });
        }

        function limparBusca() {
            document.getElementById('input-busca').value = '';
            filtrarTabelaGlobal();
        }

        function togglePass(id) {
            const input = document.getElementById(id);
            if (input.type === "password") {
                input.type = "text";
            } else {
                input.type = "password";
            }
        }
    </script>
</body>
</html>