<?php
/**
 * API DE AUTENTICAÇÃO E USUÁRIOS
 * Arquivo: api/auth.php
 * Versão: 20.2 - Robusta (Full Features)
 * 
 * Funcionalidades:
 * 1. Login (CPF/Senha)
 * 2. Registro (Dados Completos)
 * 3. Logout
 * 4. Recuperação de Senha (WhatsApp via Service)
 * 5. Validação de Token de Reset
 * 6. Geração de Token CSRF
 */

// 1. Configurações e Inclusões
if (!defined('BASE_DIR')) define('BASE_DIR', dirname(__DIR__));
require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/security.php';
require_once BASE_DIR . '/includes/auth.php';     // Contém as queries SQL pesadas
require_once BASE_DIR . '/includes/logger.php';
require_once BASE_DIR . '/includes/WhatsAppService.php'; // Contém a lógica cURL

// Configuração de Log
Logger::setLogFile(BASE_DIR . '/logs/api_auth.log');

// Headers de Segurança e Tipo
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

// --- HELPER: Resposta JSON Padronizada ---
function enviarResposta($sucesso, $mensagem, $dados = [], $codigo = 200) {
    http_response_code($codigo);
    echo json_encode(array_merge(['sucesso' => $sucesso, 'mensagem' => $mensagem], $dados));
    exit;
}

// 2. Processamento da Requisição
try {
    $acao = $_REQUEST['acao'] ?? '';

    // Suporte a JSON no corpo (Payload)
    if (empty($_POST) && $json = json_decode(file_get_contents('php://input'), true)) {
        $_POST = $json;
        $acao = $json['acao'] ?? $acao;
    }

    switch ($acao) {
        
        // ====================================================================
        // 1. LOGIN
        // ====================================================================
        case 'login':
            $cpf = preg_replace('/[^0-9]/', '', $_POST['cpf'] ?? '');
            $senha = $_POST['senha'] ?? '';

            // Validação Básica
            if (empty($cpf) || empty($senha)) {
                enviarResposta(false, 'CPF e Senha são obrigatórios.', [], 400);
            }

            // Chama a função pesada do includes/auth.php
            $loginSucesso = fazerLogin($pdo, $cpf, $senha);

            if ($loginSucesso['sucesso']) {
                session_regenerate_id(true); // Segurança contra fixação de sessão
                $usuario = obterUsuarioAutenticado($pdo);
                $novoToken = gerarTokenCSRF();

                Logger::info("[AUTH] Login realizado: {$usuario['nome']} ({$usuario['tipo']})");

                enviarResposta(true, 'Login realizado com sucesso!', [
                    'redirect' => ($usuario['tipo'] === 'Admin' || $usuario['tipo'] === 'Funcionario') ? 'dashboard.php' : 'index.php',
                    'usuario' => [
                        'id' => $usuario['id'],
                        'nome' => $usuario['nome'],
                        'tipo' => $usuario['tipo']
                    ],
                    'csrf_token' => $novoToken
                ]);
            } else {
                Logger::warning("[AUTH] Falha login CPF: $cpf - " . $loginSucesso['mensagem']);
                enviarResposta(false, $loginSucesso['mensagem'], [], 401);
            }
            break;

        // ====================================================================
        // 2. REGISTRO (CRIAR CONTA)
        // ====================================================================
        case 'registrar':
            // Sanitização
            $dados = [
                'nome' => sanitizarEntrada($_POST['nome'] ?? ''),
                'cpf' => preg_replace('/[^0-9]/', '', $_POST['cpf'] ?? ''),
                'telefone' => preg_replace('/[^0-9]/', '', $_POST['telefone'] ?? ''),
                'endereco' => sanitizarEntrada($_POST['endereco'] ?? ''),
                'data_nascimento' => $_POST['data_nascimento'] ?? null,
                'senha' => $_POST['senha'] ?? '',
                'referencia' => sanitizarEntrada($_POST['referencia'] ?? ''),
                'tipo' => 'Cliente',
                'origem' => 'site' // Para rastreamento
            ];

            // Validações Explícitas
            if (empty($dados['nome']) || empty($dados['cpf']) || empty($dados['senha'])) {
                enviarResposta(false, 'Nome, CPF e Senha são obrigatórios.', [], 400);
            }
            // Usa função do includes/security.php
            if (!validarCPF($dados['cpf'])) {
                enviarResposta(false, 'CPF inválido.', [], 400);
            }
            if (strlen($dados['senha']) < 6) {
                enviarResposta(false, 'A senha deve ter no mínimo 6 caracteres.', [], 400);
            }

            // Chama função pesada do includes/auth.php
            $registro = registrarUsuario($pdo, $dados);

            if ($registro['sucesso']) {
                Logger::info("[AUTH] Novo registro: {$dados['nome']}");
                enviarResposta(true, 'Conta criada com sucesso! Faça login para continuar.', [], 201);
            } else {
                enviarResposta(false, $registro['mensagem'], [], 400);
            }
            break;

        // ====================================================================
        // 3. LOGOUT
        // ====================================================================
        case 'logout':
            fazerLogout();
            enviarResposta(true, 'Sessão encerrada.');
            break;

        // ====================================================================
        // 4. SOLICITAR RESET DE SENHA (WHATSAPP)
        // ====================================================================
        case 'solicitar-reset-whatsapp':
            $cpf = preg_replace('/[^0-9]/', '', $_POST['cpf'] ?? '');
            
            if (empty($cpf)) enviarResposta(false, 'CPF obrigatório.', [], 400);

            // Verifica se usuário existe
            $stmt = $pdo->prepare("SELECT id, nome, telefone FROM usuarios WHERE cpf = ?");
            $stmt->execute([$cpf]);
            $user = $stmt->fetch();

            if (!$user) {
                // Delay para evitar Brute Force de descoberta de usuários
                sleep(1); 
                enviarResposta(false, 'CPF não encontrado.', [], 404);
            }

            // Gera token no banco (includes/auth.php)
            $token = gerarTokenReset($pdo, $cpf);
            
            if ($token) {
                $msg = "Olá {$user['nome']}! 🔐\n\nSeu código de recuperação é: *{$token}*\n\nSe não foi você, ignore esta mensagem.";
                
                // --- AQUI ESTÁ A MÁGICA DO SERVICE ---
                $zapService = new WhatsAppService();
                $enviado = $zapService->enviarMensagem($user['telefone'], $msg);

                if ($enviado) {
                    Logger::info("[AUTH] Token enviado via API para {$user['id']}");
                    enviarResposta(true, 'Código enviado para seu WhatsApp!');
                } else {
                    // FALLBACK INTELIGENTE
                    Logger::warning("[AUTH] API WhatsApp falhou. Usando link manual.");
                    
                    $telLink = preg_replace('/[^0-9]/', '', $user['telefone']);
                    if (strlen($telLink) < 12) $telLink = '55' . $telLink;

                    enviarResposta(true, 'Abrindo WhatsApp...', [
                        'fallback_link' => true,
                        'whatsapp_link' => "https://wa.me/{$telLink}?text=" . urlencode($msg)
                    ]);
                }
            } else {
                enviarResposta(false, 'Erro ao gerar token de segurança.', [], 500);
            }
            break;

        // ====================================================================
        // 5. VALIDAR TOKEN E ALTERAR SENHA
        // ====================================================================
        case 'validar-token-reset':
            $token = $_POST['token'] ?? '';
            $novaSenha = $_POST['nova_senha'] ?? '';
            $confirmaSenha = $_POST['confirmar_senha'] ?? '';

            if (empty($token) || empty($novaSenha)) {
                enviarResposta(false, 'Preencha todos os campos.', [], 400);
            }
            if ($novaSenha !== $confirmaSenha) {
                enviarResposta(false, 'As senhas não conferem.', [], 400);
            }
            if (strlen($novaSenha) < 6) {
                enviarResposta(false, 'A senha deve ter no mínimo 6 caracteres.', [], 400);
            }

            // Função do includes/auth.php
            $resultado = resetarSenhaComToken($pdo, $token, $novaSenha);

            if ($resultado['sucesso']) {
                Logger::info("[AUTH] Senha resetada via token.");
                enviarResposta(true, 'Senha alterada com sucesso! Faça login.');
            } else {
                enviarResposta(false, $resultado['mensagem'], [], 400);
            }
            break;

        // ====================================================================
        // 6. OBTER CSRF TOKEN (Útil para SPAs)
        // ====================================================================
        case 'get-csrf':
            enviarResposta(true, 'Token gerado', ['csrf_token' => gerarTokenCSRF()]);
            break;

        // ====================================================================
        // DEFAULT
        // ====================================================================
        default:
            enviarResposta(false, 'Ação inválida ou não especificada.', [], 400);
    }

} catch (Exception $e) {
    Logger::error("[AUTH] Erro Crítico: " . $e->getMessage());
    enviarResposta(false, 'Erro interno do servidor.', [], 500);
}
?>