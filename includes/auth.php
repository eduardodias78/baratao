<?php
/**
 * FUNÇÕES DE AUTENTICAÇÃO E GERENCIAMENTO DE USUÁRIOS
 * Arquivo: includes/auth.php
 * Versão: 20.2 - Com Bairro e Email
 */

require_once __DIR__ . '/security.php';

// Constantes de Segurança
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_DURATION_MINUTES', 30);
define('RESET_TOKEN_EXPIRATION_HOURS', 1);
define('SESSION_TIMEOUT_MINUTES', 60);

if (session_status() === PHP_SESSION_NONE) session_start();

/**
 * Verifica autenticação e inatividade
 */
function estaAutenticado(): bool {
    if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['usuario_tipo'])) return false;

    // Verifica inatividade
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT_MINUTES * 60)) {
        fazerLogout();
        return false;
    }

    $_SESSION['last_activity'] = time();
    return true;
}

/**
 * Retorna dados do usuário logado
 */
function obterUsuarioAutenticado($pdo) {
    if (!estaAutenticado()) return null;
    return [
        'id' => $_SESSION['usuario_id'],
        'nome' => $_SESSION['usuario_nome'],
        'tipo' => $_SESSION['usuario_tipo'],
        'cpf' => $_SESSION['usuario_cpf'] ?? ''
    ];
}

/**
 * Realiza Login com proteção contra Brute Force
 */
function fazerLogin(PDO $pdo, string $cpf, string $senha): array {
    $cpfLimpo = preg_replace('/[^0-9]/', '', $cpf);

    try {
        // 1. Busca Usuário
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE cpf = :cpf LIMIT 1");
        $stmt->execute([':cpf' => $cpfLimpo]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$usuario) return ['sucesso' => false, 'mensagem' => 'CPF ou senha inválidos.'];

        // 2. Verifica Bloqueio
        if ($usuario['bloqueado_ate'] && strtotime($usuario['bloqueado_ate']) > time()) {
            $minutos = ceil((strtotime($usuario['bloqueado_ate']) - time()) / 60);
            return ['sucesso' => false, 'mensagem' => "Conta bloqueada temporariamente. Tente em {$minutos} min."];
        }

        // 3. Verifica Senha
        $senhaValida = function_exists('verificarSenha') ? verificarSenha($senha, $usuario['senha']) : password_verify($senha, $usuario['senha']);

        if (!$senhaValida) {
            $tentativas = ($usuario['tentativas_login_falhas'] ?? 0) + 1;
            $bloqueio = null;
            
            if ($tentativas >= MAX_LOGIN_ATTEMPTS) {
                $bloqueio = date('Y-m-d H:i:s', strtotime("+".LOGIN_LOCKOUT_DURATION_MINUTES." minutes"));
            }

            $upd = $pdo->prepare("UPDATE usuarios SET tentativas_login_falhas = ?, bloqueado_ate = ? WHERE id = ?");
            $upd->execute([$tentativas, $bloqueio, $usuario['id']]);

            return ['sucesso' => false, 'mensagem' => 'CPF ou senha inválidos.'];
        }

        // 4. Sucesso
        $upd = $pdo->prepare("UPDATE usuarios SET tentativas_login_falhas = 0, bloqueado_ate = NULL, ultimo_acesso = NOW() WHERE id = ?");
        $upd->execute([$usuario['id']]);

        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['usuario_nome'] = $usuario['nome'];
        $_SESSION['usuario_cpf'] = $usuario['cpf'];
        $_SESSION['usuario_tipo'] = $usuario['tipo'];
        $_SESSION['last_activity'] = time();

        return ['sucesso' => true];

    } catch (Exception $e) {
        error_log("[AUTH] Erro Login: " . $e->getMessage());
        return ['sucesso' => false, 'mensagem' => 'Erro interno.'];
    }
}

/**
 * Logout
 */
function fazerLogout(): array {
    session_unset();
    session_destroy();
    return ['sucesso' => true, 'mensagem' => 'Saiu com sucesso.'];
}

/**
 * Registro de Usuário (Compatível com DB Real + Bairro + Email)
 */
function registrarUsuario(PDO $pdo, array $dados): array {
    try {
        // 1. Verifica CPF
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE cpf = ?");
        $stmt->execute([$dados['cpf']]);
        if ($stmt->fetch()) return ['sucesso' => false, 'mensagem' => 'CPF já cadastrado.'];

        // 2. Verifica Email (Se preenchido)
        if (!empty($dados['email'])) {
            $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
            $stmt->execute([$dados['email']]);
            if ($stmt->fetch()) return ['sucesso' => false, 'mensagem' => 'E-mail já cadastrado.'];
        }

        // 3. Hash Senha
        $senhaHash = function_exists('hashSenha') ? hashSenha($dados['senha']) : password_hash($dados['senha'], PASSWORD_DEFAULT);

        // 4. Insere (Com Email e Bairro)
        $sql = "INSERT INTO usuarios (nome, email, cpf, telefone, endereco, id_bairro, data_nascimento, senha, tipo, ponto_referencia, data_criacao, ativo) 
                VALUES (:nome, :email, :cpf, :tel, :end, :bairro, :nasc, :senha, :tipo, :ref, NOW(), 1)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':nome'   => $dados['nome'],
            ':email'  => !empty($dados['email']) ? $dados['email'] : null,
            ':cpf'    => $dados['cpf'],
            ':tel'    => $dados['telefone'],
            ':end'    => $dados['endereco'],
            ':bairro' => !empty($dados['id_bairro']) ? $dados['id_bairro'] : null,
            ':nasc'   => !empty($dados['data_nascimento']) ? $dados['data_nascimento'] : date('Y-m-d'),
            ':senha'  => $senhaHash,
            ':tipo'   => $dados['tipo'] ?? 'Cliente',
            ':ref'    => $dados['referencia'] ?? '' // Mapeado para ponto_referencia
        ]);

        return ['sucesso' => true];

    } catch (Exception $e) {
        error_log("[AUTH] Erro Registro: " . $e->getMessage());
        return ['sucesso' => false, 'mensagem' => 'Erro ao registrar.'];
    }
}

/**
 * Gera Token de Reset (Campo: reset_token)
 */
function gerarTokenReset(PDO $pdo, string $cpf) {
    $cpfLimpo = preg_replace('/[^0-9]/', '', $cpf);
    
    // Token curto (6 dígitos) para WhatsApp
    $token = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    $expira = date('Y-m-d H:i:s', strtotime("+".RESET_TOKEN_EXPIRATION_HOURS." hours"));

    try {
        // Atualiza reset_token e reset_token_expira
        $stmt = $pdo->prepare("UPDATE usuarios SET reset_token = ?, reset_token_expira = ? WHERE cpf = ?");
        $stmt->execute([$token, $expira, $cpfLimpo]);
        return $token;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Reseta Senha com Token
 */
function resetarSenhaComToken(PDO $pdo, string $token, string $novaSenha): array {
    try {
        // Busca token válido
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE reset_token = ? AND reset_token_expira > NOW()");
        $stmt->execute([$token]);
        $user = $stmt->fetch();

        if (!$user) return ['sucesso' => false, 'mensagem' => 'Token inválido ou expirado.'];

        $hash = function_exists('hashSenha') ? hashSenha($novaSenha) : password_hash($novaSenha, PASSWORD_DEFAULT);

        // Limpa token após uso
        $upd = $pdo->prepare("UPDATE usuarios SET senha = ?, reset_token = NULL, reset_token_expira = NULL WHERE id = ?");
        $upd->execute([$hash, $user['id']]);

        return ['sucesso' => true];
    } catch (Exception $e) {
        return ['sucesso' => false, 'mensagem' => 'Erro ao alterar senha.'];
    }
}
?>