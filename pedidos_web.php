<?php
/**
 * SISTEMA DE GESTÃO DE PEDIDOS - WHITE LABEL
 * Versão: 13.0 - Botão Fechar Janela (Sem Logout)
 */

define('BASE_DIR', __DIR__);

require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/logger.php';
require_once BASE_DIR . '/includes/security.php';
require_once BASE_DIR . '/includes/auth.php';

// Configuração de Erros e Logs
if (!defined('DEV_MODE')) define('DEV_MODE', true);
if (DEV_MODE) { error_reporting(E_ALL); ini_set('display_errors', 1); }
else { error_reporting(0); ini_set('display_errors', 0); }

Logger::setLogFile(BASE_DIR . '/logs/app.log');
Logger::setMinLogLevel(DEV_MODE ? 'DEBUG' : 'INFO');

// --- Autenticação ---
if (!estaAutenticado()) { header('Location: login.php'); exit; }
$usuario = obterUsuarioAutenticado($pdo);
if (!$usuario || !in_array($usuario['tipo'], ['Funcionario', 'Admin'])) {
    header('Location: index.php'); exit;
}

$usuarioId = $usuario['id'];
$usuarioNome = $usuario['nome'];
$usuarioTipo = $usuario['tipo'];
$csrfToken = gerarTokenCSRF();

// --- BUSCA DADOS DA EMPRESA (WHITE LABEL) ---
try {
    $stmtEmpresa = $pdo->query("SELECT nome_fantasia FROM empresa LIMIT 1");
    $dadosEmpresa = $stmtEmpresa->fetch(PDO::FETCH_ASSOC);
    $nomeEmpresa = $dadosEmpresa['nome_fantasia'] ?? 'Sistema de Pedidos';
} catch (Exception $e) {
    $nomeEmpresa = 'Sistema de Pedidos';
    Logger::error("Erro ao buscar empresa: " . $e->getMessage());
}

// ==================== PROCESSAMENTO API (AJAX) ====================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    $response = ['sucesso' => false, 'mensagem' => 'Erro desconhecido.'];

    try {
        if (!isset($_POST['csrf_token']) || !hash_equals($csrfToken, $_POST['csrf_token'])) {
            throw new Exception('Token de segurança inválido.');
        }

        $action = sanitizarEntrada($_POST['action']);

        switch ($action) {
            case 'getPedidos':
                $filter = isset($_POST['filter']) ? trim(sanitizarEntrada($_POST['filter'])) : 'todos';
                $search = isset($_POST['search']) ? trim(sanitizarEntrada($_POST['search'])) : '';
                $sort = isset($_POST['sort']) ? trim(sanitizarEntrada($_POST['sort'])) : 'data_pedido_desc';
                $page = max(1, (int)($_POST['page'] ?? 1));
                $limit = min(50, max(1, (int)($_POST['limit'] ?? 10)));
                $offset = ($page - 1) * $limit;

                $sqlBase = "FROM pedidos p LEFT JOIN usuarios u ON p.id_usuario = u.id WHERE 1=1";
                $params = [];

                if ($filter !== 'todos' && !empty($filter)) {
                    $sqlBase .= " AND p.status = ?";
                    $params[] = $filter;
                }

                if (!empty($search)) {
                    $sqlBase .= " AND (u.nome LIKE ? OR p.id LIKE ? OR p.telefone_cliente LIKE ?)";
                    $term = "%$search%";
                    $params[] = $term; $params[] = $term; $params[] = $term;
                }

                $stmtCount = $pdo->prepare("SELECT COUNT(p.id) $sqlBase");
                $stmtCount->execute($params);
                $totalPedidos = $stmtCount->fetchColumn();

                $orderByMap = [
                    'data_pedido_asc' => 'p.data_agendamento ASC',
                    'data_pedido_desc' => 'p.data_agendamento DESC',
                    'valor_asc' => 'p.valor_total ASC',
                    'valor_desc' => 'p.valor_total DESC'
                ];
                $orderBy = $orderByMap[$sort] ?? 'p.data_agendamento DESC';

                $sql = "SELECT p.id, p.id_usuario,
                                COALESCE(u.nome, 'Cliente Desconhecido') AS cliente_nome,
                                p.status, p.valor_total,
                                p.data_pedido, p.hora_pedido, p.data_agendamento, p.tipo_entrega,
                                p.telefone_cliente, p.metodo_pagamento, p.observacoes
                        $sqlBase
                        ORDER BY $orderBy
                        LIMIT ? OFFSET ?";

                $params[] = (int)$limit;
                $params[] = (int)$offset;

                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (!empty($pedidos)) {
                    $pedidoIds = array_column($pedidos, 'id');
                    $inQuery = implode(',', array_fill(0, count($pedidoIds), '?'));
                    $sqlItens = "SELECT id_pedido, nome_produto, descricao_variacao, quantidade
                                FROM itens_pedido WHERE id_pedido IN ($inQuery)";
                    $stmtItens = $pdo->prepare($sqlItens);
                    $stmtItens->execute($pedidoIds);
                    $todosItens = $stmtItens->fetchAll(PDO::FETCH_ASSOC);

                    $itensPorPedido = [];
                    foreach ($todosItens as $item) { $itensPorPedido[$item['id_pedido']][] = $item; }

                    foreach ($pedidos as &$pedido) {
                        $pedido['itens'] = $itensPorPedido[$pedido['id']] ?? [];
                    }
                }

                $stmtStats = $pdo->query("SELECT status, COUNT(id) as count FROM pedidos GROUP BY status");
                $stats = $stmtStats->fetchAll(PDO::FETCH_KEY_PAIR);

                $response = [
                    'sucesso' => true,
                    'dados' => [
                        'pedidos' => $pedidos,
                        'totalPedidos' => (int)$totalPedidos,
                        'statusCounts' => $stats,
                        'totalPages' => ceil($totalPedidos / $limit),
                        'currentPage' => $page
                    ]
                ];
                break;

            case 'getPedidoDetalhes':
                $pedidoId = (int)($_POST['id_pedido'] ?? 0);
                if (!$pedidoId) throw new Exception("ID inválido.");

                $stmt = $pdo->prepare("
                    SELECT p.*,
                            COALESCE(u.nome, 'Cliente Desconhecido') AS cliente_nome,
                            u.cpf AS cliente_cpf,
                            uc.nome AS criado_por_nome, ua.nome AS atualizado_por_nome
                    FROM pedidos p
                    LEFT JOIN usuarios u ON p.id_usuario = u.id
                    LEFT JOIN usuarios uc ON p.criado_por = uc.id
                    LEFT JOIN usuarios ua ON p.atualizado_por = ua.id
                    WHERE p.id = ?
                ");
                $stmt->execute([$pedidoId]);
                $pedido = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$pedido) throw new Exception("Pedido não encontrado.");

                $stmtItens = $pdo->prepare("SELECT * FROM itens_pedido WHERE id_pedido = ?");
                $stmtItens->execute([$pedidoId]);
                $pedido['itens'] = $stmtItens->fetchAll(PDO::FETCH_ASSOC);

                $response = ['sucesso' => true, 'dados' => $pedido];
                break;

            case 'getStats':
                $stmt = $pdo->query("SELECT status, COUNT(id) as count FROM pedidos GROUP BY status");
                $response = ['sucesso' => true, 'dados' => $stmt->fetchAll(PDO::FETCH_KEY_PAIR)];
                break;

            case 'updateStatusPedido':
                $pedidoId = (int)($_POST['id_pedido'] ?? 0);
                $newStatus = sanitizarEntrada($_POST['new_status'] ?? '');
                $motivo = isset($_POST['motivo']) ? sanitizarEntrada($_POST['motivo']) : null;

                $allowed = ['pendente', 'confirmado', 'em_preparo', 'pronto', 'entregue', 'cancelado'];
                if (!in_array($newStatus, $allowed)) throw new Exception("Status inválido.");

                if ($newStatus === 'cancelado') {
                    $stmt = $pdo->prepare("UPDATE pedidos SET status = ?, motivo_cancelamento = ?, data_atualizacao = NOW(), atualizado_por = ? WHERE id = ?");
                    $stmt->execute([$newStatus, $motivo, $usuarioId, $pedidoId]);
                } else {
                    $stmt = $pdo->prepare("UPDATE pedidos SET status = ?, data_atualizacao = NOW(), atualizado_por = ? WHERE id = ?");
                    $stmt->execute([$newStatus, $usuarioId, $pedidoId]);
                }

                $response = ['sucesso' => true, 'mensagem' => 'Status atualizado!'];
                break;

            case 'getListaProdutos':
                $stmt = $pdo->query("SELECT id, nome, preco_venda, descricao FROM produtos WHERE ativo = 1 ORDER BY nome ASC");
                $response = ['sucesso' => true, 'dados' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
                break;

            case 'salvarEdicaoPedido':
                $pedidoId = (int)$_POST['id_pedido'];
                $itensJson = $_POST['itens_json'];
                $observacoes = isset($_POST['observacoes']) ? sanitizarEntrada($_POST['observacoes']) : '';

                if (!$pedidoId) throw new Exception("ID inválido.");
                $novosItens = json_decode($itensJson, true);
                if (empty($novosItens)) throw new Exception("Lista vazia.");

                $pdo->beginTransaction();
                try {
                    $stmtStatus = $pdo->prepare("SELECT status FROM pedidos WHERE id = ? FOR UPDATE");
                    $stmtStatus->execute([$pedidoId]);
                    $statusAtual = $stmtStatus->fetchColumn();

                    if ($statusAtual === 'entregue' || $statusAtual === 'cancelado') {
                        throw new Exception("Não é possível editar pedidos entregues ou cancelados.");
                    }

                    $pdo->prepare("DELETE FROM itens_pedido WHERE id_pedido = ?")->execute([$pedidoId]);

                    $valorTotal = 0;
                    $stmtInsert = $pdo->prepare("INSERT INTO itens_pedido (id_pedido, id_produto, nome_produto, descricao_produto, quantidade, preco_unitario, subtotal) VALUES (?, ?, ?, ?, ?, ?, ?)");

                    foreach ($novosItens as $item) {
                        $subtotal = $item['quantidade'] * $item['preco_unitario'];
                        $valorTotal += $subtotal;
                        $stmtInsert->execute([
                            $pedidoId, $item['id_produto'], $item['nome_produto'], 
                            '', 
                            $item['quantidade'], $item['preco_unitario'], $subtotal
                        ]);
                    }

                    $pdo->prepare("UPDATE pedidos SET valor_total = ?, observacoes = ?, data_atualizacao = NOW(), atualizado_por = ? WHERE id = ?")
                        ->execute([$valorTotal, $observacoes, $usuarioId, $pedidoId]);

                    $pdo->commit();
                    $response = ['sucesso' => true, 'mensagem' => 'Pedido editado com sucesso!'];
                } catch (Exception $e) {
                    $pdo->rollBack();
                    throw $e;
                }
                break;

            case 'logout':
                fazerLogout();
                $response = ['sucesso' => true];
                break;

            default:
                throw new Exception("Ação inválida: $action");
        }

    } catch (Exception $e) {
        $response = ['sucesso' => false, 'mensagem' => $e->getMessage()];
        if ($action !== 'getStats') {
            Logger::error("[API ERROR] " . $e->getMessage());
        }
    }

    echo json_encode($response);
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel de Pedidos - <?php echo htmlspecialchars($nomeEmpresa); ?></title>
    <link rel="stylesheet" href="./css/style_pedidos_web.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div id="app-data"
        data-user-name="<?php echo htmlspecialchars($usuarioNome); ?>"
        data-user-id="<?php echo htmlspecialchars($usuarioId); ?>"
        data-csrf-token="<?php echo htmlspecialchars($csrfToken); ?>"
        data-empresa-nome="<?php echo htmlspecialchars($nomeEmpresa); ?>">
    </div>

    <div class="container-pedidos_web">
        <header class="header-pedidos_web">
            <div class="logo-container-header">
                <!-- Ícone Padronizado (Fogo) -->
                <div class="logo-icon"><i class="fas fa-fire"></i></div>
                <div class="logo-text-header">
                    <h1><?php echo htmlspecialchars($nomeEmpresa); ?></h1>
                    <p>Gestão de Pedidos</p>
                </div>
            </div>

            <!-- BOTÃO FECHAR (Comportamento de fechar janela) -->
            <button class="btn-logout" id="btn-close-window">
                <i class="fas fa-times"></i> Fechar
            </button>
        </header>

                <!-- CARDS DE STATUS (Invertido: Stats na Esquerda, Relógio na Direita) -->
        <section class="status-card-pedidos_web">
            <!-- 1. Estatísticas (Agora ficam na Esquerda) -->
            <div class="stats-pedidos_web" id="stats-pedidos_web">
                <div class="stat-box"><span class="stat-number" id="stat-pendente">0</span><span class="stat-label">Pendentes</span></div>
                <div class="stat-box"><span class="stat-number" id="stat-confirmado">0</span><span class="stat-label">Confirmados</span></div>
                <!-- <div class="stat-box"><span class="stat-number" id="stat-em_preparo">0</span><span class="stat-label">Preparo</span></div> -->
                <div class="stat-box"><span class="stat-number" id="stat-pronto">0</span><span class="stat-label">Prontos</span></div>
                <div class="stat-box"><span class="stat-number" id="stat-entregue">0</span><span class="stat-label">Entregues</span></div>
                <div class="stat-box"><span class="stat-number" id="stat-cancelado">0</span><span class="stat-label">Cancelados</span></div>
            </div>

            <!-- 2. Relógio (Agora fica na Direita, padronizado com Dashboard) -->
            <div class="status-info">
                <div class="current-time" id="current-time"><i class="far fa-clock"></i> <span>--:--</span></div>
            </div>
        </section>

        <!-- FILTROS -->
        <section class="filtros-pedidos_web">
            <div class="filtro-buttons" id="filtro-buttons">
                <button class="filtro-btn active" data-filter="todos"><i class="fas fa-list"></i> Todos</button>
                <button class="filtro-btn" data-filter="pendente"><i class="fas fa-hourglass-start"></i> Pendentes</button>
                <button class="filtro-btn" data-filter="confirmado"><i class="fas fa-check"></i> Confirmados</button>
                <!-- <button class="filtro-btn" data-filter="em_preparo"><i class="fas fa-fire"></i> Preparo</button> -->
                <button class="filtro-btn" data-filter="pronto"><i class="fas fa-box"></i> Prontos</button>
                <button class="filtro-btn" data-filter="entregue"><i class="fas fa-truck"></i> Entregues</button>
                <button class="filtro-btn" data-filter="cancelado"><i class="fas fa-times-circle"></i> Cancelados</button>
            </div>
            <div class="search-sort-container">
                <div class="search-wrapper">
                    <input type="text" id="search-input" placeholder="Buscar cliente, ID...">
                    <button id="btn-clear-search" class="btn-clear-search" style="display:none;"><i class="fas fa-times"></i></button>
                </div>
                <select id="sort-select">
                    <option value="data_pedido_desc">Mais Recentes</option>
                    <option value="data_pedido_asc">Mais Antigos</option>
                    <option value="valor_desc">Maior Valor</option>
                </select>
            </div>
        </section>

        <!-- LISTA DE PEDIDOS -->
        <section class="pedidos-container">
            <div class="pedidos-grid" id="pedidos-grid"></div>
            <div class="pagination-controls" id="pagination-controls">
                <button id="prevPage"><i class="fas fa-chevron-left"></i></button>
                <span id="pageInfo">Página 1 de 1</span>
                <button id="nextPage"><i class="fas fa-chevron-right"></i></button>
            </div>
        </section>
    </div>

    <!-- MODAL DETALHES -->
    <div class="modal-pedidos_web" id="pedido-details-modal">
        <div class="modal-content-pedidos_web">
            <div class="modal-header-pedidos_web">
                <h2 id="modal-title">Pedido #<span id="modal-pedido-id"></span></h2>
                <button class="close-btn-modal" id="close-modal-btn" data-action="close-modal"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body-pedidos_web" id="modal-body-content"></div>
        </div>
    </div>

    <!-- MODAL DE CANCELAMENTO -->
    <div class="modal-pedidos_web" id="cancel-reason-modal" style="z-index: 10002;">
        <div class="modal-content-pedidos_web" style="max-width: 400px;">
            <div class="modal-header-pedidos_web">
                <h2>Cancelar Pedido</h2>
                <button class="close-btn-modal" data-action="close-cancel-modal"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body-pedidos_web">
                <p style="margin-bottom: 10px; color: #666;">Por favor, informe o motivo do cancelamento:</p>
                <textarea id="cancel-reason-text" style="width: 100%; height: 100px; padding: 10px; border: 1px solid #ccc; border-radius: 8px; margin-bottom: 15px;" placeholder="Ex: Cliente desistiu, falta de ingrediente..."></textarea>
                <div style="display: flex; gap: 10px;">
                    <button class="btn-status btn-cancel" data-action="confirm-cancel-submit">Confirmar Cancelamento</button>
                </div>
            </div>
        </div>
    </div>

    <div id="notificationArea"></div>

    <script nonce="<?php echo $nonce; ?>" src="js/logger.js"></script>
    <script nonce="<?php echo $nonce; ?>" src="js/pedidos_web.js"></script>

    <!-- Script Simples para Fechar Janela -->
    <script nonce="<?php echo $nonce; ?>">
        document.getElementById('btn-close-window').addEventListener('click', function() {
            window.close();
            // Fallback caso window.close() seja bloqueado pelo navegador
            setTimeout(() => { window.location.href = 'dashboard.php'; }, 100);
        });
    </script>
</body>
</html>