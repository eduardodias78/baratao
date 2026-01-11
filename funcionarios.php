<?php
// Define o diretório base para inclusões
define('BASE_DIR', __DIR__);

// Inclui arquivos essenciais
require_once BASE_DIR . '/config/database.php';   // Conexão com o banco de dados e inicialização de sessão/DEV_MODE
require_once BASE_DIR . '/includes/logger.php'; // Inclui o sistema de log
require_once BASE_DIR . '/includes/security.php'; // Funções de segurança (CSRF, hash, sanitização)
require_once BASE_DIR . '/includes/auth.php';     // Funções de autenticação

// Configurações de ambiente (DEV_MODE e session_start já devem ser tratados em config/database.php)
// Se DEV_MODE não foi definido por algum motivo, define aqui como fallback
if (!defined('DEV_MODE')) {
    define('DEV_MODE', true);
}

if (DEV_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Configura o logger para este arquivo
Logger::setLogFile(BASE_DIR . '/logs/app.log');
Logger::setMinLogLevel(DEV_MODE ? 'DEBUG' : 'INFO'); // Nível de log dinâmico

// Conectar ao banco de dados
// A variável $pdo deve ser inicializada por conectarBanco() em database.php
// Se a conexão falhar, conectarBanco() já deve ter redirecionado ou encerrado a execução.
// No entanto, uma verificação adicional aqui garante que $pdo é um objeto PDO válido.
if (!isset($pdo) || !($pdo instanceof PDO)) {
    Logger::critical('[FUNCIONARIOS] CRITICAL: Conexão PDO não estabelecida ou inválida.');
    // Redireciona para login ou exibe erro, dependendo da política de segurança
    header('Location: login.php');
    exit;
}

// --- Autenticação e Autorização ---
if (!estaAutenticado()) {
    Logger::warning('[FUNCIONARIOS] Tentativa de acesso não autenticado. Redirecionando para login.', array('ip' => $_SERVER['REMOTE_ADDR']));
    header('Location: login.php');
    exit();
}

// Obtém dados do usuário autenticado
$usuario = obterUsuarioAutenticado($pdo);

if (!$usuario) {
    Logger::error('[FUNCIONARIOS] Dados do usuário autenticado não encontrados. Redirecionando para login.', array('session_id' => session_id()));
    fazerLogout(); // Garante que a sessão seja limpa
    header('Location: login.php');
    exit();
}

$usuarioId = $usuario['id'];
$usuarioNome = $usuario['nome'];
$usuarioTipo = $usuario['tipo'];

// Verifica se o usuário tem permissão de funcionário ou admin
if (!in_array($usuarioTipo, array('Funcionario', 'Admin'))) {
    Logger::warning('[FUNCIONARIOS] Tentativa de acesso não autorizado por tipo de usuário.', array('user_id' => $usuarioId, 'user_type' => $usuarioTipo, 'ip' => $_SERVER['REMOTE_ADDR']));
    header('Location: index.php'); // Redireciona para uma página de acesso negado ou home
    exit();
}

Logger::info('[FUNCIONARIOS] Acesso concedido ao painel de funcionários.', array('user_id' => $usuarioId, 'user_type' => $usuarioTipo));

// --- Geração e Validação de CSRF Token ---
$csrfToken = gerarTokenCSRF(); // Usa a função de security.php

// --- Processamento de Requisições API (AJAX) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $response = array('sucesso' => false, 'mensagem' => 'Erro desconhecido.');

    // Validação do CSRF Token para todas as requisições POST
    if (!isset($_POST['csrf_token']) || !hash_equals($csrfToken, $_POST['csrf_token'])) {
        Logger::warning('[FUNCIONARIOS] Falha na validação do CSRF token.', array('user_id' => $usuarioId, 'action' => (isset($_POST['action']) ? $_POST['action'] : 'N/A'), 'ip' => $_SERVER['REMOTE_ADDR']));
        $response['mensagem'] = 'Erro de segurança: CSRF token inválido.';
        echo json_encode($response);
        exit();
    }

    $action = sanitizarEntrada($_POST['action']);
    Logger::debug('[FUNCIONARIOS] Requisição API recebida.', array('user_id' => $usuarioId, 'action' => $action));

    try {
        switch ($action) {
            case 'getPedidos':
                $filter = isset($_POST['filter']) ? sanitizarEntrada($_POST['filter']) : 'todos';
                $search = isset($_POST['search']) ? sanitizarEntrada($_POST['search']) : '';
                $sort = isset($_POST['sort']) ? sanitizarEntrada($_POST['sort']) : 'data_pedido_desc';
                $page = (int)(isset($_POST['page']) ? $_POST['page'] : 1);
                $limit = (int)(isset($_POST['limit']) ? $_POST['limit'] : 10);

                $offset = ($page - 1) * $limit;

                $sql = "SELECT p.id, p.id_usuario, u.nome AS cliente_nome, p.status, p.valor_total,
                               p.data_pedido, p.hora_pedido, p.tipo_entrega, p.endereco_entrega,
                               p.telefone_cliente, p.metodo_pagamento, p.observacoes, p.data_atualizacao
                        FROM pedidos p
                        JOIN usuarios u ON p.id_usuario = u.id
                        WHERE 1=1";
                $params = array();

                if ($filter !== 'todos') {
                    $sql .= " AND p.status = ?";
                    $params[] = $filter;
                }
                if (!empty($search)) {
                    $sql .= " AND (u.nome LIKE ? OR p.id LIKE ? OR p.telefone_cliente LIKE ?)";
                    $params[] = '%' . $search . '%';
                    $params[] = '%' . $search . '%';
                    $params[] = '%' . $search . '%';
                }

                // Contar total de pedidos para paginação
                $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM ($sql) AS subquery");
                $stmtCount->execute($params);
                $totalPedidos = $stmtCount->fetchColumn();

                // Ordenação
                switch ($sort) {
                    case 'data_pedido_asc':
                        $sql .= " ORDER BY p.data_pedido ASC, p.hora_pedido ASC";
                        break;
                    case 'data_pedido_desc':
                        $sql .= " ORDER BY p.data_pedido DESC, p.hora_pedido DESC";
                        break;
                    case 'valor_asc':
                        $sql .= " ORDER BY p.valor_total ASC";
                        break;
                    case 'valor_desc':
                        $sql .= " ORDER BY p.valor_total DESC";
                        break;
                    default:
                        $sql .= " ORDER BY p.data_pedido DESC, p.hora_pedido DESC";
                        break;
                }

                $sql .= " LIMIT ? OFFSET ?";
                $params[] = $limit;
                $params[] = $offset;

                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Obter itens para cada pedido
                foreach ($pedidos as &$pedido) {
                    $stmtItens = $pdo->prepare("SELECT nome_produto, descricao_produto, quantidade, preco_unitario, preco_total, observacoes FROM itens_pedido WHERE id_pedido = ?");
                    $stmtItens->execute(array($pedido['id']));
                    $pedido['itens'] = $stmtItens->fetchAll(PDO::FETCH_ASSOC);
                }

                // Contar status
                $stmtStatus = $pdo->query("SELECT status, COUNT(*) as count FROM pedidos GROUP BY status");
                $statusCounts = $stmtStatus->fetchAll(PDO::FETCH_KEY_PAIR);

                $response = array(
                    'sucesso' => true,
                    'mensagem' => 'Pedidos carregados com sucesso.',
                    'dados' => array(
                        'pedidos' => $pedidos,
                        'totalPedidos' => $totalPedidos,
                        'statusCounts' => $statusCounts,
                        'currentPage' => $page,
                        'totalPages' => ceil($totalPedidos / $limit)
                    )
                );
                Logger::info('[FUNCIONARIOS] Pedidos carregados.', array('user_id' => $usuarioId, 'filter' => $filter, 'page' => $page));
                break;

            case 'getPedidoDetalhes':
                $pedidoId = (int)sanitizarEntrada(isset($_POST['id_pedido']) ? $_POST['id_pedido'] : 0);
                if (!$pedidoId) {
                    throw new Exception("ID do pedido inválido.");
                }

                $stmtPedido = $pdo->prepare("
                    SELECT p.id, p.id_usuario, u.nome AS cliente_nome, u.cpf AS cliente_cpf,
                           p.status, p.valor_total, p.data_pedido, p.hora_pedido,
                           p.tipo_entrega, p.endereco_entrega, p.telefone_cliente,
                           p.metodo_pagamento, p.observacoes, p.data_criacao, p.data_atualizacao,
                           uc.nome AS criado_por_nome, ua.nome AS atualizado_por_nome
                    FROM pedidos p
                    JOIN usuarios u ON p.id_usuario = u.id
                    LEFT JOIN usuarios uc ON p.criado_por = uc.id
                    LEFT JOIN usuarios ua ON p.atualizado_por = ua.id
                    WHERE p.id = ?
                ");
                $stmtPedido->execute(array($pedidoId));
                $pedido = $stmtPedido->fetch(PDO::FETCH_ASSOC);

                if (!$pedido) {
                    throw new Exception("Pedido não encontrado.");
                }

                $stmtItens = $pdo->prepare("SELECT nome_produto, descricao_produto, quantidade, preco_unitario, preco_total, observacoes FROM itens_pedido WHERE id_pedido = ?");
                $stmtItens->execute(array($pedidoId));
                $pedido['itens'] = $stmtItens->fetchAll(PDO::FETCH_ASSOC);

                $response = array(
                    'sucesso' => true,
                    'mensagem' => 'Detalhes do pedido carregados com sucesso.',
                    'dados' => $pedido
                );
                Logger::info('[FUNCIONARIOS] Detalhes do pedido carregados.', array('user_id' => $usuarioId, 'pedido_id' => $pedidoId));
                break;

            case 'getStats':
                $stmtStatus = $pdo->query("SELECT status, COUNT(*) as count FROM pedidos GROUP BY status");
                $statusCounts = $stmtStatus->fetchAll(PDO::FETCH_KEY_PAIR);

                $response = array(
                    'sucesso' => true,
                    'mensagem' => 'Estatísticas carregadas com sucesso.',
                    'dados' => $statusCounts
                );
                Logger::info('[FUNCIONARIOS] Estatísticas de pedidos carregadas.', array('user_id' => $usuarioId));
                break;

            case 'updateStatusPedido':
                $pedidoId = (int)sanitizarEntrada(isset($_POST['id_pedido']) ? $_POST['id_pedido'] : 0);
                $newStatus = sanitizarEntrada(isset($_POST['new_status']) ? $_POST['new_status'] : '');

                // Validação do novo status
                $allowedStatuses = array('pendente', 'confirmado', 'em_preparo', 'pronto', 'entregue', 'cancelado');
                if (!in_array($newStatus, $allowedStatuses)) {
                    throw new Exception("Status inválido.");
                }

                $stmt = $pdo->prepare("UPDATE pedidos SET status = ?, data_atualizacao = NOW(), atualizado_por = ? WHERE id = ?");
                $stmt->execute(array($newStatus, $usuarioId, $pedidoId));

                if ($stmt->rowCount() > 0) {
                    $response = array('sucesso' => true, 'mensagem' => 'Status do pedido atualizado para ' . $newStatus . '.');
                    Logger::info('[FUNCIONARIOS] Status do pedido atualizado.', array('user_id' => $usuarioId, 'pedido_id' => $pedidoId, 'new_status' => $newStatus));
                } else {
                    $response = array('sucesso' => false, 'mensagem' => 'Nenhuma alteração no status ou pedido não encontrado. (ID: ' . $pedidoId . ')');
                    Logger::warning('[FUNCIONARIOS] Tentativa de atualizar status sem alteração ou pedido não encontrado.', array('user_id' => $usuarioId, 'pedido_id' => $pedidoId, 'new_status' => $newStatus));
                }
                break;

            case 'logout':
                fazerLogout();
                $response = array('sucesso' => true, 'mensagem' => 'Logout realizado com sucesso.');
                Logger::info('[FUNCIONARIOS] Usuário deslogado.', array('user_id' => $usuarioId));
                break;

            default:
                $response['mensagem'] = 'Ação inválida.';
                Logger::warning('[FUNCIONARIOS] Ação API inválida.', array('user_id' => $usuarioId, 'action' => $action));
                break;
        }
    } catch (Exception $e) {
        $response['mensagem'] = 'Erro na requisição: ' . $e->getMessage();
        Logger::error('[FUNCIONARIOS] Erro na requisição API.', array('user_id' => $usuarioId, 'action' => $action, 'error' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()));
    }
    echo json_encode($response);
    exit();
}

// --- HTML da Página ---
// Gerar nonce para CSP
$nonce = bin2hex(random_bytes(16));
header("Content-Security-Policy: default-src 'self'; " .
       "script-src 'self' 'nonce-{$nonce}' https://cdnjs.cloudflare.com; " .
       "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; " .
       "img-src 'self' data:; " .
       "font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; " .
       "connect-src 'self'; " .
       "frame-ancestors 'none'; " .
       "form-action 'self'; " .
       "base-uri 'self';");
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel de Funcionários - Baratao</title>
    <link rel="stylesheet" href="./css/style_funcionario.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" integrity="sha512-Fo3rlrZj/k7ujTnHg4CGR2D7kSs0v4LLanw2qksYuRlEzO+tcaEPQogQ0KaoGN26/zrn20ImR1DfuLWnOo7aBA==" crossorigin="anonymous" referrerpolicy="no-referrer" nonce="<?php echo $nonce; ?>" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div id="app-data"
         data-user-name="<?php echo htmlspecialchars($usuarioNome); ?>"
         data-user-id="<?php echo htmlspecialchars($usuarioId); ?>"
         data-user-tipo="<?php echo htmlspecialchars($usuarioTipo); ?>"
         data-csrf-token="<?php echo htmlspecialchars($csrfToken); ?>"
         data-dev-mode="<?php echo (DEV_MODE ? 'true' : 'false'); ?>">
    </div>

    <div class="container-funcionarios">
        <header class="header-funcionarios">
            <div class="logo-container-header">
                <div class="logo-icon-small"><i class="fas fa-utensils"></i></div>
                <div class="logo-text-header">
                    <h1>Baratao</h1>
                    <p>Painel de Funcionários</p>
                </div>
            </div>
            <button class="btn-logout" id="btn-logout" aria-label="Sair do sistema" data-action="logout">
                <i class="fas fa-sign-out-alt"></i> Sair
            </button>
        </header>

        <section class="status-card-funcionarios">
            <div class="status-info">
                <div class="status-indicator">
                    <span class="status-dot status-open"></span>
                    <span>Aberto</span>
                </div>
                <div class="current-time" id="current-time">
                    <i class="far fa-clock"></i> <span>--:--</span>
                </div>
            </div>
            <div class="stats-funcionarios" id="stats-funcionarios">
                <!-- Stats serão carregados via JS -->
                <div class="stat-box">
                    <span class="stat-number" id="stat-pendente">0</span>
                    <span class="stat-label">Pendentes</span>
                </div>
                <div class="stat-box">
                    <span class="stat-number" id="stat-confirmado">0</span>
                    <span class="stat-label">Confirmados</span>
                </div>
                <div class="stat-box">
                    <span class="stat-number" id="stat-em_preparo">0</span>
                    <span class="stat-label">Em Preparo</span>
                </div>
                <div class="stat-box">
                    <span class="stat-number" id="stat-pronto">0</span>
                    <span class="stat-label">Prontos</span>
                </div>
                <div class="stat-box">
                    <span class="stat-number" id="stat-entregue">0</span>
                    <span class="stat-label">Entregues</span>
                </div>
                <div class="stat-box">
                    <span class="stat-number" id="stat-cancelado">0</span>
                    <span class="stat-label">Cancelados</span>
                </div>
            </div>
        </section>

        <section class="filtros-funcionarios">
            <div class="filtro-buttons" id="filtro-buttons">
                <button class="filtro-btn active" data-filter="todos" aria-pressed="true">
                    <i class="fas fa-list-alt"></i> Todos
                </button>
                <button class="filtro-btn" data-filter="pendente" aria-pressed="false">
                    <i class="fas fa-hourglass-start"></i> Pendentes
                </button>
                <button class="filtro-btn" data-filter="confirmado" aria-pressed="false">
                    <i class="fas fa-check-circle"></i> Confirmados
                </button>
                <button class="filtro-btn" data-filter="em_preparo" aria-pressed="false">
                    <i class="fas fa-fire"></i> Em Preparo
                </button>
                <button class="filtro-btn" data-filter="pronto" aria-pressed="false">
                    <i class="fas fa-box-open"></i> Prontos
                </button>
                <button class="filtro-btn" data-filter="entregue" aria-pressed="false">
                    <i class="fas fa-truck"></i> Entregues
                </button>
                <button class="filtro-btn" data-filter="cancelado" aria-pressed="false">
                    <i class="fas fa-times-circle"></i> Cancelados
                </button>
            </div>
            <div class="search-sort-container">
                <input type="text" id="search-input" placeholder="Buscar por cliente, ID, telefone..." aria-label="Buscar pedidos">
                <select id="sort-select" aria-label="Ordenar pedidos por">
                    <option value="data_pedido_desc">Mais Recentes</option>
                    <option value="data_pedido_asc">Mais Antigos</option>
                    <option value="valor_desc">Maior Valor</option>
                    <option value="valor_asc">Menor Valor</option>
                </select>
            </div>
        </section>

        <section class="pedidos-container">
            <div class="pedidos-grid" id="pedidos-grid">
                <!-- Pedidos serão carregados via JS -->
                <div class="empty-state-funcionarios" id="empty-state" style="display: none;">
                    <i class="fas fa-box-open"></i>
                    <h3>Nenhum pedido encontrado</h3>
                    <p>Ajuste seus filtros ou aguarde novos pedidos.</p>
                </div>
            </div>
            <div class="pagination-controls" id="pagination-controls">
                <button id="prevPage" data-action="prev-page" aria-label="Página anterior"><i class="fas fa-chevron-left"></i></button>
                <span id="pageInfo">Página 1 de 1</span>
                <button id="nextPage" data-action="next-page" aria-label="Próxima página"><i class="fas fa-chevron-right"></i></button>
            </div>
        </section>
    </div>

    <!-- Modal de Detalhes do Pedido -->
    <div class="modal-funcionarios" id="pedido-details-modal" role="dialog" aria-modal="true" aria-labelledby="modal-title">
        <div class="modal-content-funcionarios">
            <div class="modal-header-funcionarios">
                <h2 id="modal-title">Detalhes do Pedido #<span id="modal-pedido-id"></span></h2>
                <button class="close-btn-modal" id="close-modal-btn" data-action="close-modal" aria-label="Fechar detalhes do pedido">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body-funcionarios" id="modal-body-content">
                <!-- Conteúdo do modal será carregado via JS -->
            </div>
        </div>
    </div>

    <div id="notificationArea"></div>

    <script nonce="<?php echo $nonce; ?>" src="js/logger.js"></script>
    <script nonce="<?php echo $nonce; ?>" src="js/funcionarios.js"></script>
</body>
</html>
<?php $pdo = null; // Fecha a conexão com o banco de dados ?>