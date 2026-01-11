<?php
/**
 * API DE AUTENTICAÇÃO - Baratão Assados
 * Arquivo: api/auth.php
 *
 * Este arquivo lida com todas as operações de autenticação da API,
 * incluindo login, registro, logout, e reset de senha.
 *
 * Características:
 * - Tratamento de erros robusto com captura de output e logging.
 * - Verificação e reconexão PDO automática.
 * - Funções da API para login, registro, logout, reset de senha e CSRF token.
 * - Segurança aprimorada com validação de CSRF, sanitização de input, Prepared Statements.
 * - Roteamento baseado em $_GET['acao'].
 * - Respostas JSON padronizadas com códigos HTTP corretos.
 * - Logging detalhado para 'logs/api_auth.log'.
 * - Compatibilidade com módulos existentes (database, security, auth, logger).
 * - Gerenciamento de variáveis de sessão.
 */

// ==================== 1. TRATAMENTO DE ERROS CRÍTICO & CAPTURA DE OUTPUT ====================
// Inicia a captura de output para evitar que erros PHP ou warnings quebrem o JSON.
ob_start();

// Configuração de erros para não exibir no output, mas logar em arquivo.
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
// O arquivo de log será gerenciado pela classe Logger.

// ==================== 2. INCLUIR ARQUIVOS ESSENCIAIS ====================
// Define o diretório base para inclusões
define('BASE_DIR', dirname(__DIR__));

require_once BASE_DIR . '/includes/logger.php'; // Inclui o sistema de logging
require_once BASE_DIR . '/config/database.php'; // Inclui a conexão com o banco de dados
require_once BASE_DIR . '/includes/security.php'; // Inclui funções de segurança (CSRF, sanitização, hash)
require_once BASE_DIR . '/includes/auth.php'; // Inclui funções de autenticação (login, registro, token reset)

// Iniciar sessão se ainda não estiver iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configura o logger para esta API
Logger::setLogFile(BASE_DIR . '/logs/api_auth.log');
Logger::setMinLogLevel('INFO'); // Em produção, use 'INFO' ou 'WARNING'

// ==================== 3. HEADERS HTTP & CORS ====================
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *'); // Ajuste para domínios específicos em produção
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token, Authorization'); // Adicionado Authorization

// ==================== 4. FUNÇÕES AUXILIARES PARA RESPOSTAS JSON ====================

/**
 * Retorna uma resposta JSON de erro e encerra a execução.
 * @param string $message Mensagem de erro.
 * @param int $statusCode Código HTTP de status.
 * @param array $context Contexto adicional para o log.
 */
function returnJsonError(string $message, int $statusCode = 500, array $context = []): void
{
    ob_clean(); // Limpa qualquer output anterior
    http_response_code($statusCode);
    // Tenta usar Logger, fallback para log_message se Logger falhar
    if (class_exists('Logger') && method_exists('Logger', 'error')) {
        Logger::error("[API_AUTH] Erro na API: " . $message, array_merge(['status_code' => $statusCode], $context));
    } else {
        log_message('ERROR', "[API_AUTH] Erro na API: " . $message, array_merge(['status_code' => $statusCode], $context));
    }
    echo json_encode(['sucesso' => false, 'mensagem' => $message]);
    exit;
}

/**
 * Retorna uma resposta JSON de sucesso e encerra a execução.
 * @param string $message Mensagem de sucesso.
 * @param array $data Dados adicionais para incluir na resposta.
 * @param int $statusCode Código HTTP de status.
 * @param array $context Contexto adicional para o log.
 */
function returnJsonSuccess(string $message, array $data = [], int $statusCode = 200, array $context = []): void
{
    ob_clean(); // Limpa qualquer output anterior
    http_response_code($statusCode);
    // Tenta usar Logger, fallback para log_message se Logger falhar
    if (class_exists('Logger') && method_exists('Logger', 'info')) {
        Logger::info("[API_AUTH] Sucesso na API: " . $message, array_merge(['status_code' => $statusCode], $context));
    } else {
        log_message('INFO', "[API_AUTH] Sucesso na API: " . $message, array_merge(['status_code' => $statusCode], $context));
    }
    echo json_encode(array_merge(['sucesso' => true, 'mensagem' => $message], $data));
    exit;
}

// ==================== 5. VERIFICAR MÉTODO OPTIONS (CORS Preflight) ====================
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ==================== 6. VERIFICAÇÃO DE CONEXÃO PDO GLOBAL ====================
// Garante que $pdo esteja disponível e seja uma instância válida de PDO.
// A função conectarBanco() de database.php já lida com a criação e reutilização.
global $pdo;
if (!isset($pdo) || !$pdo instanceof PDO) {
    try {
        $pdo = conectarBanco(); // Tenta reconectar se $pdo não estiver válido
    } catch (Exception $e) {
        returnJsonError('Erro interno do servidor: Falha ao conectar com o banco de dados.', 500, ['error_details' => $e->getMessage()]);
    }
}

// ==================== 7. FUNÇÕES DA API ====================

/**
 * Endpoint de Login.
 * Requer CPF e Senha.
 * Retorna dados do usuário e um novo CSRF token.
 * NÃO valida CSRF, pois é a primeira requisição.
 */
function apiLogin(): void
{
    global $pdo;

    $cpf = sanitizarEntrada($_POST['cpf'] ?? '');
    $senha = sanitizarEntrada($_POST['senha'] ?? '');

    if (empty($cpf) || empty($senha)) {
        returnJsonError('CPF e senha são obrigatórios.', 400);
    }

    $cpf_limpo = preg_replace('/[^0-9]/', '', $cpf);

    try {
        $loginResult = fazerLogin($pdo, $cpf_limpo, $senha); // Função de auth.php

        if ($loginResult['sucesso']) {
            // Login bem-sucedido, gerar novo CSRF token
            $newCsrfToken = gerarTokenCSRF(); // Função de security.php
            
            // As variáveis de sessão já foram definidas por fazerLogin()
            // $_SESSION['usuario_id'], $_SESSION['usuario_nome'], $_SESSION['usuario_cpf'], $_SESSION['usuario_tipo'], $_SESSION['last_activity']

            returnJsonSuccess(
                'Login realizado com sucesso.',
                [
                    'usuario' => [
                        'id' => $_SESSION['usuario_id'],
                        'nome' => $_SESSION['usuario_nome'],
                        'cpf' => $_SESSION['usuario_cpf'],
                        'tipo' => $_SESSION['usuario_tipo']
                    ],
                    'csrf_token' => $newCsrfToken
                ],
                200,
                ['user_id' => $_SESSION['usuario_id'], 'user_type' => $_SESSION['usuario_tipo'], 'ip' => obterIPCliente()]
            );
        } else {
            returnJsonError($loginResult['mensagem'], 401, ['cpf' => $cpf_limpo, 'ip' => obterIPCliente()]);
        }
    } catch (Exception $e) {
        returnJsonError('Erro ao processar login.', 500, ['error_details' => $e->getMessage(), 'cpf' => $cpf_limpo, 'ip' => obterIPCliente()]);
    }
}

/**
 * Endpoint de Registro de Usuário.
 * Requer nomeCompleto, cpf, telefone, endereco, dataNascimento, senha, referencia.
 * VALIDA CSRF.
 */
function apiRegistrar(): void
{
    global $pdo;

    // Validação de CSRF Token para requisições POST
    if (!verificarTokenCSRF($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) { // Função de security.php
        returnJsonError('Token CSRF inválido ou ausente.', 403, ['ip' => obterIPCliente()]);
    }

    $data = [
        'nome' => sanitizarEntrada($_POST['nomeCompleto'] ?? ''),
        'cpf' => sanitizarEntrada($_POST['cpf'] ?? ''),
        'telefone' => sanitizarEntrada($_POST['telefone'] ?? ''),
        'endereco' => sanitizarEntrada($_POST['endereco'] ?? ''),
        'data_nascimento' => sanitizarEntrada($_POST['dataNascimento'] ?? ''),
        'senha' => sanitizarEntrada($_POST['senha'] ?? ''),
        'referencia' => sanitizarEntrada($_POST['referencia'] ?? ''),
        'tipo' => sanitizarEntrada($_POST['tipo'] ?? 'Cliente'), // Pode ser 'Cliente', 'Funcionario', 'Admin'
        'origem' => sanitizarEntrada($_POST['origem'] ?? 'registro') // Para diferenciar tipo de usuário
    ];

    // Validação de campos obrigatórios
    $requiredFields = ['nome', 'cpf', 'telefone', 'endereco', 'data_nascimento', 'senha', 'referencia'];
    foreach ($requiredFields as $field) {
        if (empty($data[$field])) {
            returnJsonError("Campo '$field' é obrigatório.", 400);
        }
    }

    // Validação de CPF
    if (!validarCPF($data['cpf'])) { // Função de security.php
        returnJsonError('CPF inválido.', 400, ['cpf' => $data['cpf']]);
    }

    // Validação de senha
    if (!validarSenha($data['senha'])) { // Função de security.php
        returnJsonError('Senha deve ter no mínimo 8 caracteres, incluindo letras maiúsculas, minúsculas, números e caracteres especiais.', 400);
    }

    try {
        $registerResult = registrarUsuario($pdo, $data); // Função de auth.php

        if ($registerResult['sucesso']) {
            returnJsonSuccess('Cadastro realizado com sucesso! Faça login para continuar.', [], 201, ['cpf' => $data['cpf'], 'ip' => obterIPCliente()]);
        } else {
            // registrarUsuario já retorna mensagens específicas para CPF já cadastrado
            $statusCode = ($registerResult['mensagem'] === 'CPF já cadastrado') ? 409 : 400;
            returnJsonError($registerResult['mensagem'], $statusCode, ['cpf' => $data['cpf'], 'ip' => obterIPCliente()]);
        }
    } catch (Exception $e) {
        returnJsonError('Erro ao processar cadastro.', 500, ['error_details' => $e->getMessage(), 'cpf' => $data['cpf'], 'ip' => obterIPCliente()]);
    }
}

/**
 * Endpoint de Logout.
 * Invalida a sessão do usuário.
 * VALIDA CSRF.
 */
function apiLogout(): void
{
    // Validação de CSRF Token para requisições POST
    if (!verificarTokenCSRF($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) { // Função de security.php
        returnJsonError('Token CSRF inválido ou ausente.', 403, ['ip' => obterIPCliente()]);
    }

    $userId = $_SESSION['usuario_id'] ?? 'N/A';
    $userName = $_SESSION['usuario_nome'] ?? 'N/A';

    fazerLogout(); // Função de auth.php que destrói a sessão

    returnJsonSuccess('Logout realizado com sucesso.', [], 200, ['user_id' => $userId, 'user_name' => $userName, 'ip' => obterIPCliente()]);
}

/**
 * Endpoint para solicitar reset de senha via WhatsApp.
 * Requer CPF.
 * VALIDA CSRF.
 */
function apiSolicitarResetWhatsApp(): void
{
    global $pdo;

    // Validação de CSRF Token para requisições POST
    if (!verificarTokenCSRF($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) { // Função de security.php
        returnJsonError('Token CSRF inválido ou ausente.', 403, ['ip' => obterIPCliente()]);
    }

    $cpf = sanitizarEntrada($_POST['cpf'] ?? '');

    if (empty($cpf)) {
        returnJsonError('CPF é obrigatório.', 400);
    }

    $cpf_limpo = preg_replace('/[^0-9]/', '', $cpf);

    try {
        $stmt = $pdo->prepare("SELECT id, nome, telefone FROM usuarios WHERE cpf = ?");
        $stmt->execute([$cpf_limpo]);
        $usuario = $stmt->fetch();

        if (!$usuario) {
            returnJsonError('CPF não encontrado.', 404, ['cpf' => $cpf_limpo, 'ip' => obterIPCliente()]);
        }

        $token = gerarTokenReset($pdo, $cpf_limpo); // Função de auth.php
        
        if (!$token) {
            throw new Exception('Erro ao gerar token de reset.');
        }

        // Enviar via WhatsApp (chamando servidor Node.js)
        $ch = curl_init('http://localhost:3000/api/enviar-token-whatsapp'); // Ajuste o URL conforme necessário
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'telefone' => $usuario['telefone'],
            'token' => $token,
            'nome' => $usuario['nome']
        ]));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($httpCode === 200) {
            returnJsonSuccess('Token enviado via WhatsApp com sucesso.', [], 200, ['cpf' => $cpf_limpo, 'user_id' => $usuario['id'], 'ip' => obterIPCliente()]);
        } else {
            throw new Exception('Erro ao enviar WhatsApp: ' . ($curlError ?: $response));
        }

    } catch (Exception $e) {
        returnJsonError('Erro ao processar solicitação de reset de senha.', 500, ['error_details' => $e->getMessage(), 'cpf' => $cpf_limpo, 'ip' => obterIPCliente()]);
    }
}

/**
 * Endpoint para validar token de reset e definir nova senha.
 * Requer token, nova_senha e confirmar_senha.
 * VALIDA CSRF.
 */
function apiValidarTokenReset(): void
{
    global $pdo;

    // Validação de CSRF Token para requisições POST
    if (!verificarTokenCSRF($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) { // Função de security.php
        returnJsonError('Token CSRF inválido ou ausente.', 403, ['ip' => obterIPCliente()]);
    }

    $token = sanitizarEntrada($_POST['token'] ?? '');
    $nova_senha = sanitizarEntrada($_POST['nova_senha'] ?? '');
    $confirmar_senha = sanitizarEntrada($_POST['confirmar_senha'] ?? '');

    if (empty($token) || empty($nova_senha) || empty($confirmar_senha)) {
        returnJsonError('Campos obrigatórios faltando.', 400);
    }

    if ($nova_senha !== $confirmar_senha) {
        returnJsonError('As senhas não conferem.', 400);
    }

    if (!validarSenha($nova_senha)) { // Função de security.php
        returnJsonError('A nova senha deve ter no mínimo 8 caracteres, incluindo letras maiúsculas, minúsculas, números e caracteres especiais.', 400);
    }

    try {
        $resultado = resetarSenhaComToken($pdo, $token, $nova_senha); // Função de auth.php
        
        if ($resultado['sucesso']) {
            returnJsonSuccess($resultado['mensagem'], [], 200, ['token' => $token, 'ip' => obterIPCliente()]);
        } else {
            returnJsonError($resultado['mensagem'], 400, ['token' => $token, 'ip' => obterIPCliente()]);
        }

    } catch (Exception $e) {
        returnJsonError('Erro ao resetar senha.', 500, ['error_details' => $e->getMessage(), 'token' => $token, 'ip' => obterIPCliente()]);
    }
}

/**
 * Endpoint para obter um novo CSRF token.
 * Não requer CSRF validation, pois é para obter o token inicial.
 */
function apiGetCsrfToken(): void
{
    $newCsrfToken = gerarTokenCSRF(); // Função de security.php
    returnJsonSuccess('CSRF token gerado com sucesso.', ['csrf_token' => $newCsrfToken], 200, ['ip' => obterIPCliente()]);
}

// ==================== 8. ROTEAMENTO PRINCIPAL ====================
try {
    $acao = sanitizarEntrada($_GET['acao'] ?? '');

    switch ($acao) {
        case 'login':
            apiLogin();
            break;
        case 'registrar':
            apiRegistrar();
            break;
        case 'logout':
            apiLogout();
            break;
        case 'solicitar-reset-whatsapp':
            apiSolicitarResetWhatsApp();
            break;
        case 'validar-token-reset':
            apiValidarTokenReset();
            break;
        case 'getCsrfToken':
            apiGetCsrfToken();
            break;
        default:
            returnJsonError('Ação não especificada ou inválida.', 400, ['action' => $acao, 'ip' => obterIPCliente()]);
            break;
    }
} catch (Exception $e) {
    // Captura qualquer exceção não tratada no roteamento
    returnJsonError('Erro interno do servidor: ' . $e->getMessage(), 500, ['error_details' => $e->getMessage(), 'trace' => $e->getTraceAsString(), 'ip' => obterIPCliente()]);
}

// Se por algum motivo a execução chegar aqui sem um exit, limpa o buffer e retorna um erro genérico.
returnJsonError('Requisição inválida ou processamento incompleto.', 500, ['ip' => obterIPCliente()]);

// ob_end_flush() não é necessário aqui, pois returnJsonError/Success já chamam exit.
?>