<?php
/**
 * BARATÃO ASSADOS - API para Dashboard
 *
 * Este script PHP fornece os endpoints da API para a dashboard do funcionário/administrador.
 * Ele busca dados em tempo real do banco de dados para exibir informações como resumo executivo,
 * status da equipe, alertas e tempo médio de preparo.
 *
 * Funcionalidades:
 * - Inclusão de arquivos de configuração, segurança, log e autenticação.
 * - Verificação de autenticação e autorização (apenas Funcionário/Admin).
 * - Validação de CSRF token para requisições seguras.
 * - Implementação de 4 ações: getResumoExecutivo, getStatusEquipe, getAlertas, getTempoMedioPreparo.
 * - Integração com as tabelas: usuarios, pedidos, itens_pedido, estoque, alertas, produtos.
 * - Retorno de respostas em formato JSON.
 * - Logging detalhado de todas as operações e erros.
 * - Configuração de headers de segurança (CORS, X-Frame-Options, etc.).
 * - Tratamento de erros robusto com try/catch e fallback para dados mockados.
 */

// Define o diretório base para inclusões
define('BASE_DIR', __DIR__ . '/../'); // Ajustado para subir um nível e acessar a raiz

// Inclui arquivos essenciais
require_once BASE_DIR . 'config/database.php';   // Conexão com o banco de dados e inicialização de sessão/DEV_MODE
require_once BASE_DIR . 'includes/logger.php'; // Inclui o sistema de log
require_once BASE_DIR . 'includes/security.php'; // Funções de segurança (CSRF, hash, sanitização)
require_once BASE_DIR . 'includes/auth.php';     // Funções de autenticação

// Configurações de ambiente (DEV_MODE e session_start já devem ser tratados em config/database.php)
if (!defined('DEV_MODE')) {
    define('DEV_MODE', true); // Fallback caso não esteja definido
}

if (DEV_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Configura o logger para este arquivo
Logger::setLogFile(BASE_DIR . 'logs/api_dashboard.log');
Logger::setMinLogLevel(DEV_MODE ? 'DEBUG' : 'INFO'); // Nível de log dinâmico

// Headers de segurança e CORS
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: ' . (DEV_MODE ? '*' : 'http://localhost')); // Ajuste para seu domínio em produção
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token, Authorization');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');

// Responde a requisições OPTIONS (preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Conectar ao banco de dados
// A variável $pdo deve ser inicializada por conectarBanco() em database.php
if (!isset($pdo) || !($pdo instanceof PDO)) {
    Logger::critical('[API_DASHBOARD] CRITICAL: Conexão PDO não estabelecida ou inválida.');
    http_response_code(500);
    echo json_encode(['sucesso' => false, 'mensagem' => 'Erro interno do servidor: Conexão com banco de dados falhou.']);
    exit;
}

// --- Autenticação e Autorização ---
if (!estaAutenticado()) {
    Logger::warning('[API_DASHBOARD] Tentativa de acesso não autenticado.', ['ip' => $_SERVER['REMOTE_ADDR']]);
    http_response_code(401); // Unauthorized
    echo json_encode(['sucesso' => false, 'mensagem' => 'Não autenticado.']);
    exit();
}

$usuario = obterUsuarioAutenticado($pdo);

if (!$usuario) {
    Logger::error('[API_DASHBOARD] Dados do usuário autenticado não encontrados.', ['session_id' => session_id()]);
    fazerLogout(); // Garante que a sessão seja limpa
    http_response_code(401);
    echo json_encode(['sucesso' => false, 'mensagem' => 'Sessão inválida. Por favor, faça login novamente.']);
    exit();
}

$usuarioId = $usuario['id'];
$usuarioNome = $usuario['nome'];
$usuarioTipo = $usuario['tipo'];

// Verifica se o usuário tem permissão de funcionário ou admin para acessar a dashboard
if (!in_array($usuarioTipo, ['Funcionario', 'Admin'])) {
    Logger::warning('[API_DASHBOARD] Tentativa de acesso não autorizado por tipo de usuário.', ['user_id' => $usuarioId, 'user_type' => $usuarioTipo, 'ip' => $_SERVER['REMOTE_ADDR']]);
    http_response_code(403); // Forbidden
    echo json_encode(['sucesso' => false, 'mensagem' => 'Acesso negado. Você não tem permissão para acessar esta funcionalidade.']);
    exit();
}

Logger::info('[API_DASHBOARD] Acesso autorizado.', ['user_id' => $usuarioId, 'user_type' => $usuarioTipo]);

// --- Validação do CSRF Token ---
// Para requisições POST, o token deve vir no header 'X-CSRF-Token'
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfTokenHeader = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $sessionCsrfToken = $_SESSION['csrf_token'] ?? '';

    if (!hash_equals($sessionCsrfToken, $csrfTokenHeader)) {
        Logger::warning('[API_DASHBOARD] Falha na validação do CSRF token.', ['user_id' => $usuarioId, 'ip' => $_SERVER['REMOTE_ADDR'], 'received_token' => $csrfTokenHeader]);
        http_response_code(403);
        echo json_encode(['sucesso' => false, 'mensagem' => 'Erro de segurança: CSRF token inválido ou ausente.']);
        exit();
    }
    Logger::debug('[API_DASHBOARD] CSRF token validado com sucesso.');
}

// --- Funções Auxiliares ---

/**
 * Verifica se uma tabela existe no banco de dados.
 * @param PDO $pdo Objeto PDO.
 * @param string $tableName Nome da tabela.
 * @return bool True se a tabela existe, false caso contrário.
 */
function tableExists(PDO $pdo, string $tableName): bool {
    try {
        $stmt = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tableName");
        $stmt->bindParam(':tableName', $tableName);
        $stmt->execute();
        return (bool) $stmt->fetchColumn();
    } catch (PDOException $e) {
        Logger::error("[API_DASHBOARD] Erro ao verificar existência da tabela '$tableName': " . $e->getMessage());
        return false;
    }
}

/**
 * Formata o tempo decorrido desde uma data/hora.
 * @param DateTime $from Data/hora inicial.
 * @param DateTime $to Data/hora final.
 * @return string Tempo formatado (ex: "5 min atrás", "1 hora atrás").
 */
function formatarTempoDesde(DateTime $from, DateTime $to): string {
    $interval = $to->diff($from);
    if ($interval->y > 0) return $interval->y . ' ano(s) atrás';
    if ($interval->m > 0) return $interval->m . ' mês(es) atrás';
    if ($interval->d > 0) return $interval->d . ' dia(s) atrás';
    if ($interval->h > 0) return $interval->h . ' hora(s) atrás';
    if ($interval->i > 0) return $interval->i . ' min atrás';
    return 'Agora';
}

/**
 * Retorna o ícone Font Awesome para um tipo de alerta.
 * @param string $type Tipo do alerta (aviso, erro, info, successo).
 * @return string Classe do ícone.
 */
function getAlertIcon(string $type): string {
    switch ($type) {
        case 'aviso': return 'fa-exclamation-triangle';
        case 'erro': return 'fa-exclamation-circle';
        case 'info': return 'fa-info-circle';
        case 'successo': return 'fa-check-circle';
        default: return 'fa-bell';
    }
}

// --- Processamento de Requisições API ---
$action = $_GET['action'] ?? '';
Logger::debug('[API_DASHBOARD] Requisição API recebida.', ['user_id' => $usuarioId, 'action' => $action]);

$response = ['sucesso' => false, 'mensagem' => 'Ação inválida.'];
$httpCode = 400; // Bad Request

try {
    switch ($action) {
        case 'getResumoExecutivo':
            $httpCode = 200;
            $pedidosHoje = 0;
            $faturamentoHoje = 0.00;
            $ticketMedio = 0.00;
            $taxaConclusao = 0.00;

            if (tableExists($pdo, 'pedidos')) {
                try {
                    // Pedidos recebidos hoje
                    $stmtPedidosHoje = $pdo->prepare("SELECT COUNT(id) FROM pedidos WHERE DATE(data_pedido) = CURDATE()");
                    $stmtPedidosHoje->execute();
                    $pedidosHoje = (int)$stmtPedidosHoje->fetchColumn();

                    // Faturamento do dia (apenas pedidos não cancelados)
                    $stmtFaturamentoHoje = $pdo->prepare("SELECT SUM(valor_total) FROM pedidos WHERE DATE(data_pedido) = CURDATE() AND status != 'cancelado'");
                    $stmtFaturamentoHoje->execute();
                    $faturamentoHoje = (float)$stmtFaturamentoHoje->fetchColumn();
                    $faturamentoHoje = $faturamentoHoje ?: 0.00;

                    // Ticket médio
                    $ticketMedio = ($pedidosHoje > 0) ? ($faturamentoHoje / $pedidosHoje) : 0.00;

                    // Taxa de conclusão (pedidos 'entregue' ou 'pronto' / total de pedidos hoje)
                    $stmtPedidosConcluidosHoje = $pdo->prepare("SELECT COUNT(id) FROM pedidos WHERE DATE(data_pedido) = CURDATE() AND status IN ('entregue', 'pronto')");
                    $stmtPedidosConcluidosHoje->execute();
                    $pedidosConcluidosHoje = (int)$stmtPedidosConcluidosHoje->fetchColumn();
                    $taxaConclusao = ($pedidosHoje > 0) ? ($pedidosConcluidosHoje / $pedidosHoje) * 100 : 0.00;

                    $response = [
                        'sucesso' => true,
                        'mensagem' => 'Resumo executivo carregado do BD.',
                        'dados' => [
                            'pedidosHoje' => $pedidosHoje,
                            'faturamento' => $faturamentoHoje,
                            'ticketMedio' => $ticketMedio,
                            'taxaConclusao' => $taxaConclusao
                        ]
                    ];
                    Logger::info('[API_DASHBOARD] Resumo executivo carregado do BD.', ['user_id' => $usuarioId]);
                } catch (PDOException $e) {
                    Logger::error('[API_DASHBOARD] Erro ao buscar resumo executivo do BD: ' . $e->getMessage(), ['user_id' => $usuarioId, 'file' => $e->getFile(), 'line' => $e->getLine()]);
                    $response['mensagem'] = 'Erro ao buscar resumo executivo do BD. Usando mock.';
                    // Fallback para mock
                    $response['dados'] = [
                        'pedidosHoje' => rand(20, 30),
                        'faturamento' => rand(1000, 1500),
                        'ticketMedio' => rand(45, 55),
                        'taxaConclusao' => rand(85, 99)
                    ];
                }
            } else {
                Logger::warning('[API_DASHBOARD] Tabela "pedidos" não encontrada. Usando mock para resumo executivo.', ['user_id' => $usuarioId]);
                $response['mensagem'] = 'Tabela "pedidos" não encontrada. Usando mock.';
                $response['dados'] = [
                    'pedidosHoje' => rand(20, 30),
                    'faturamento' => rand(1000, 1500),
                    'ticketMedio' => rand(45, 55),
                    'taxaConclusao' => rand(85, 99)
                ];
            }
            $response['sucesso'] = true;
            break;

        case 'getStatusEquipe':
            $httpCode = 200;
            $teamStatus = [];
            $onlineThresholdMinutes = 10; // Considera online se a última atividade foi nos últimos 10 minutos

            if (tableExists($pdo, 'usuarios')) {
                try {
                    $stmt = $pdo->prepare("SELECT id, nome, tipo, last_activity FROM usuarios WHERE tipo IN ('Funcionario', 'Admin')");
                    $stmt->execute();
                    $dbMembers = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($dbMembers as $member) {
                        $lastActivity = new DateTime($member['last_activity'] ?? 'now - 1 hour');
                        $now = new DateTime();
                        $interval = $now->diff($lastActivity);
                        $isOnline = ($interval->i <= $onlineThresholdMinutes && $interval->h == 0 && $interval->d == 0);

                        $teamStatus[] = [
                            'id' => $member['id'],
                            'name' => $member['nome'],
                            'avatar' => 'https://i.pravatar.cc/40?img=' . $member['id'], // Mock avatar
                            'status' => $isOnline ? 'Online' : 'Offline',
                            'station' => $isOnline ? ['Balcão', 'Cozinha', 'Entrega'][array_rand(['Balcão', 'Cozinha', 'Entrega'])] : 'Ausente', // Mock station
                        ];
                    }
                    $response = [
                        'sucesso' => true,
                        'mensagem' => 'Status da equipe carregado do BD.',
                        'dados' => $teamStatus
                    ];
                    Logger::info('[API_DASHBOARD] Status da equipe carregado do BD.', ['user_id' => $usuarioId, 'num_members' => count($teamStatus)]);
                } catch (PDOException $e) {
                    Logger::error('[API_DASHBOARD] Erro ao buscar status da equipe do BD: ' . $e->getMessage(), ['user_id' => $usuarioId, 'file' => $e->getFile(), 'line' => $e->getLine()]);
                    $response['mensagem'] = 'Erro ao buscar status da equipe do BD. Usando mock.';
                    // Fallback para mock
                    $response['dados'] = [
                        ['id' => 1, 'name' => 'João Silva', 'avatar' => 'https://i.pravatar.cc/40?img=1', 'status' => 'Online', 'station' => 'Balcão'],
                        ['id' => 2, 'name' => 'Maria Souza', 'avatar' => 'https://i.pravatar.cc/40?img=2', 'status' => 'Online', 'station' => 'Cozinha'],
                        ['id' => 3, 'name' => 'Pedro Santos', 'avatar' => 'https://i.pravatar.cc/40?img=3', 'status' => 'Offline', 'station' => 'Entrega'],
                    ];
                }
            } else {
                Logger::warning('[API_DASHBOARD] Tabela "usuarios" não encontrada. Usando mock para status da equipe.', ['user_id' => $usuarioId]);
                $response['mensagem'] = 'Tabela "usuarios" não encontrada. Usando mock.';
                $response['dados'] = [
                    ['id' => 1, 'name' => 'João Silva', 'avatar' => 'https://i.pravatar.cc/40?img=1', 'status' => 'Online', 'station' => 'Balcão'],
                    ['id' => 2, 'name' => 'Maria Souza', 'avatar' => 'https://i.pravatar.cc/40?img=2', 'status' => 'Online', 'station' => 'Cozinha'],
                    ['id' => 3, 'name' => 'Pedro Santos', 'avatar' => 'https://i.pravatar.cc/40?img=3', 'status' => 'Offline', 'station' => 'Entrega'],
                ];
            }
            $response['sucesso'] = true;
            break;

        case 'getAlertas':
            $httpCode = 200;
            $alerts = [];
            $now = new DateTime();

            // 1. Alerta: Pedidos pendentes há muito tempo (ex: mais de 15 minutos)
            if (tableExists($pdo, 'pedidos')) {
                try {
                    $stmtAlertPedidosPendentes = $pdo->prepare("SELECT id, data_pedido, hora_pedido FROM pedidos WHERE status = 'pendente' AND TIMESTAMP(data_pedido, hora_pedido) < NOW() - INTERVAL 15 MINUTE ORDER BY data_pedido ASC, hora_pedido ASC LIMIT 5");
                    $stmtAlertPedidosPendentes->execute();
                    $pedidosPendentes = $stmtAlertPedidosPendentes->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($pedidosPendentes as $pedido) {
                        $pedidoDateTime = new DateTime($pedido['data_pedido'] . ' ' . $pedido['hora_pedido']);
                        $alerts[] = [
                            'type' => 'aviso',
                            'message' => "Pedido #{$pedido['id']} pendente há mais de 15 minutos.",
                            'icon' => getAlertIcon('aviso'),
                            'time' => formatarTempoDesde($pedidoDateTime, $now),
                            'action' => 'view_pedido',
                            'data' => ['pedido_id' => $pedido['id']]
                        ];
                    }
                } catch (PDOException $e) {
                    Logger::error('[API_DASHBOARD] Erro ao buscar alertas de pedidos pendentes: ' . $e->getMessage(), ['user_id' => $usuarioId, 'file' => $e->getFile(), 'line' => $e->getLine()]);
                    // Fallback mock
                    $alerts[] = ['type' => 'aviso', 'message' => 'Erro ao carregar pedidos pendentes. (Mock)', 'icon' => getAlertIcon('aviso'), 'time' => 'Agora'];
                }
            } else {
                Logger::warning('[API_DASHBOARD] Tabela "pedidos" não encontrada para alertas de pedidos pendentes.', ['user_id' => $usuarioId]);
            }

            // 2. Alerta: Estoque baixo
            if (tableExists($pdo, 'estoque') && tableExists($pdo, 'produtos')) {
                try {
                    $stmtAlertEstoqueBaixo = $pdo->prepare("SELECT p.nome AS item_nome, e.quantidade_atual, e.quantidade_minima FROM estoque e JOIN produtos p ON e.produto_id = p.id WHERE e.quantidade_atual <= e.quantidade_minima LIMIT 5");
                    $stmtAlertEstoqueBaixo->execute();
                    $estoqueBaixo = $stmtAlertEstoqueBaixo->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($estoqueBaixo as $item) {
                        $alerts[] = [
                            'type' => 'erro',
                            'message' => "Estoque de '{$item['item_nome']}' está baixo. {$item['quantidade_atual']} restantes.",
                            'icon' => getAlertIcon('erro'),
                            'time' => 'Agora',
                            'action' => 'check_estoque',
                            'data' => ['item' => $item['item_nome']]
                        ];
                    }
                } catch (PDOException $e) {
                    Logger::error('[API_DASHBOARD] Erro ao buscar alertas de estoque baixo: ' . $e->getMessage(), ['user_id' => $usuarioId, 'file' => $e->getFile(), 'line' => $e->getLine()]);
                    // Fallback mock
                    $alerts[] = ['type' => 'erro', 'message' => 'Erro ao carregar estoque baixo. (Mock)', 'icon' => getAlertIcon('erro'), 'time' => 'Agora'];
                }
            } else {
                Logger::warning('[API_DASHBOARD] Tabelas "estoque" ou "produtos" não encontradas para alertas de estoque.', ['user_id' => $usuarioId]);
            }

            // 3. Alerta: Alertas não lidos para o usuário logado
            if (tableExists($pdo, 'alertas')) {
                try {
                    $stmtAlertasNaoLidos = $pdo->prepare("SELECT tipo, mensagem, created_at FROM alertas WHERE id_usuario_destino = :usuarioId AND lido = FALSE ORDER BY created_at DESC LIMIT 5");
                    $stmtAlertasNaoLidos->bindParam(':usuarioId', $usuarioId, PDO::PARAM_INT);
                    $stmtAlertasNaoLidos->execute();
                    $alertasNaoLidos = $stmtAlertasNaoLidos->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($alertasNaoLidos as $alerta) {
                        $alertCreated = new DateTime($alerta['created_at']);
                        $alerts[] = [
                            'type' => $alerta['tipo'],
                            'message' => $alerta['mensagem'],
                            'icon' => getAlertIcon($alerta['tipo']),
                            'time' => formatarTempoDesde($alertCreated, $now),
                            'action' => 'view_alert',
                            'data' => []
                        ];
                    }
                } catch (PDOException $e) {
                    Logger::error('[API_DASHBOARD] Erro ao buscar alertas não lidos: ' . $e->getMessage(), ['user_id' => $usuarioId, 'file' => $e->getFile(), 'line' => $e->getLine()]);
                    // Fallback mock
                    $alerts[] = ['type' => 'info', 'message' => 'Erro ao carregar alertas não lidos. (Mock)', 'icon' => getAlertIcon('info'), 'time' => 'Agora'];
                }
            } else {
                Logger::warning('[API_DASHBOARD] Tabela "alertas" não encontrada.', ['user_id' => $usuarioId]);
            }

            // Fallback final se nenhum alerta foi carregado
            if (empty($alerts)) {
                $alerts[] = ['type' => 'info', 'message' => 'Nenhum alerta pendente no momento.', 'icon' => getAlertIcon('info'), 'time' => 'Agora'];
            }

            $response = [
                'sucesso' => true,
                'mensagem' => 'Alertas carregados.',
                'dados' => $alerts
            ];
            Logger::info('[API_DASHBOARD] Alertas carregados.', ['user_id' => $usuarioId, 'num_alerts' => count($alerts)]);
            break;

        case 'getTempoMedioPreparo':
            $httpCode = 200;
            $tempoMedioPreparo = 0;
            $metaPreparo = 20; // Minutos

            if (tableExists($pdo, 'pedidos')) {
                try {
                    // Calcula o tempo médio entre o pedido e a entrega para pedidos entregues hoje
                    $stmt = $pdo->prepare("
                        SELECT AVG(TIMESTAMPDIFF(MINUTE, TIMESTAMP(data_pedido, hora_pedido), data_entrega)) AS tempo_medio
                        FROM pedidos
                        WHERE status = 'entregue'
                        AND data_entrega IS NOT NULL
                        AND DATE(data_pedido) = CURDATE()
                    ");
                    $stmt->execute();
                    $tempoMedioPreparo = (float)$stmt->fetchColumn();
                    $tempoMedioPreparo = round($tempoMedioPreparo ?: 0); // Arredonda para inteiro

                    $status = ($tempoMedioPreparo > 0 && $tempoMedioPreparo <= $metaPreparo) ? 'Dentro da Meta' : 'Acima da Meta';
                    if ($tempoMedioPreparo == 0) $status = 'Sem dados';

                    $response = [
                        'sucesso' => true,
                        'mensagem' => 'Tempo médio de preparo carregado do BD.',
                        'dados' => [
                            'currentTime' => $tempoMedioPreparo,
                            'targetTime' => $metaPreparo,
                            'status' => $status
                        ]
                    ];
                    Logger::info('[API_DASHBOARD] Tempo médio de preparo carregado do BD.', ['user_id' => $usuarioId, 'tempo_medio' => $tempoMedioPreparo]);
                } catch (PDOException $e) {
                    Logger::error('[API_DASHBOARD] Erro ao buscar tempo médio de preparo do BD: ' . $e->getMessage(), ['user_id' => $usuarioId, 'file' => $e->getFile(), 'line' => $e->getLine()]);
                    $response['mensagem'] = 'Erro ao buscar tempo médio de preparo do BD. Usando mock.';
                    // Fallback para mock
                    $response['dados'] = [
                        'currentTime' => rand(15, 25),
                        'targetTime' => $metaPreparo,
                        'status' => (rand(15, 25) <= $metaPreparo) ? 'Dentro da Meta' : 'Acima da Meta'
                    ];
                }
            } else {
                Logger::warning('[API_DASHBOARD] Tabela "pedidos" não encontrada para tempo médio de preparo. Usando mock.', ['user_id' => $usuarioId]);
                $response['mensagem'] = 'Tabela "pedidos" não encontrada. Usando mock.';
                $response['dados'] = [
                    'currentTime' => rand(15, 25),
                    'targetTime' => $metaPreparo,
                    'status' => (rand(15, 25) <= $metaPreparo) ? 'Dentro da Meta' : 'Acima da Meta'
                ];
            }
            $response['sucesso'] = true;
            break;

        default:
            $response['mensagem'] = 'Ação inválida.';
            Logger::warning('[API_DASHBOARD] Ação API inválida.', ['user_id' => $usuarioId, 'action' => $action]);
            break;
    }
} catch (Exception $e) {
    $httpCode = 500;
    $response['mensagem'] = 'Erro interno do servidor: ' . $e->getMessage();
    Logger::critical('[API_DASHBOARD] Erro fatal na requisição API: ' . $e->getMessage(), ['user_id' => $usuarioId, 'action' => $action, 'file' => $e->getFile(), 'line' => $e->getLine()]);
}

http_response_code($httpCode);
echo json_encode($response);
exit();

?>