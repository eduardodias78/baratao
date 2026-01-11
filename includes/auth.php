<?php
/**
 * auth.php - Funções de Autenticação e Gerenciamento de Usuários
 *
 * Este arquivo contém funções para autenticação de usuários, registro,
 * recuperação de senha e gerenciamento de sessões. Ele importa funções
 * relacionadas à segurança (hashing, validação de CPF) de 'security.php'
 * para manter a separação de responsabilidades.
 *
 * Requisitos:
 * - PHP 7.4+
 * - PDO para interação com o banco de dados
 * - Arquivo 'security.php' com as funções hashSenha, verificarSenha, validarCPF
 * - A sessão PHP deve ser iniciada antes de usar estas funções (session_start())
 *
 * Padrões: PSR-12
 * Segurança: OWASP Top 10 (SQL Injection, CSRF, Session Management, Broken Authentication)
 */

// Importa funções de segurança (hashing de senha, validação de CPF)
require_once __DIR__ . '/security.php'; // Ajuste o caminho conforme necessário

// --- Constantes de Segurança ---
// Número máximo de tentativas de login falhas antes de bloquear o usuário
define('MAX_LOGIN_ATTEMPTS', 5);
// Duração do bloqueio de login em minutos
define('LOGIN_LOCKOUT_DURATION_MINUTES', 30);
// Duração de expiração do token de reset de senha em horas
define('RESET_TOKEN_EXPIRATION_HOURS', 1);
// Tempo de inatividade da sessão em minutos antes de expirar
define('SESSION_TIMEOUT_MINUTES', 60);

/**
 * Verifica se o usuário está autenticado e se a sessão não expirou.
 *
 * @return bool True se o usuário estiver autenticado e a sessão ativa, false caso contrário.
 */
function estaAutenticado(): bool
{
    // Verifica se as variáveis essenciais da sessão estão definidas
    if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['usuario_tipo'])) {
        error_log('[AUTH] DEBUG: Sessão incompleta. usuario_id ou usuario_tipo não definidos.');
        return false;
    }

    // Verifica a atividade da sessão para evitar sequestro de sessão
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT_MINUTES * 60)) {
        error_log('[AUTH] INFO: Sessão expirada por inatividade para usuário ID: ' . $_SESSION['usuario_id']);
        session_unset();
        session_destroy();
        return false;
    }

    // Atualiza o timestamp da última atividade
    $_SESSION['last_activity'] = time();

    error_log('[AUTH] DEBUG: Usuário ID: ' . $_SESSION['usuario_id'] . ' autenticado e sessão ativa.');
    return true;
}

/**
 * Obtém os dados do usuário autenticado do banco de dados.
 *
 * @param PDO $pdo Objeto PDO para conexão com o banco de dados.
 * @return array|null Retorna um array associativo com os dados do usuário ou null se não autenticado ou erro.
 */
function obterUsuarioAutenticado(PDO $pdo): ?array
{
    if (!estaAutenticado()) {
        error_log('[AUTH] INFO: Tentativa de obter usuário autenticado sem sessão ativa.');
        return null;
    }

    try {
        $stmt = $pdo->prepare("
            SELECT id, nome, cpf, telefone, endereco, tipo, ativo,
                   tentativas_login_falhas, bloqueado_ate, ultimo_acesso
            FROM usuarios
            WHERE id = :id
        ");
        $stmt->bindValue(':id', $_SESSION['usuario_id'], PDO::PARAM_INT);
        $stmt->execute();
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($usuario) {
            error_log('[AUTH] DEBUG: Dados do usuário ID: ' . $usuario['id'] . ' obtidos com sucesso.');
        } else {
            error_log('[AUTH] WARNING: Usuário ID: ' . $_SESSION['usuario_id'] . ' não encontrado no BD, mas estava na sessão.');
            // Limpa a sessão se o usuário não for encontrado no BD
            session_unset();
            session_destroy();
        }
        return $usuario;
    } catch (PDOException $e) {
        error_log('[AUTH] ERROR: Erro ao obter usuário autenticado do BD: ' . $e->getMessage());
        return null;
    }
}

/**
 * Tenta autenticar um usuário com CPF e senha.
 * Implementa lógica de bloqueio por tentativas falhas.
 *
 * @param PDO $pdo Objeto PDO para conexão com o banco de dados.
 * @param string $cpf CPF do usuário.
 * @param string $senha Senha do usuário.
 * @return array Retorna um array com 'sucesso' (bool) e 'mensagem' (string).
 */
function fazerLogin(PDO $pdo, string $cpf, string $senha): array
{
    $cpfLimpo = preg_replace('/[^0-9]/', '', $cpf);
    error_log('[AUTH] INFO: Tentativa de login para CPF: ' . $cpfLimpo);

    try {
        // 1. Buscar usuário pelo CPF
        $stmt = $pdo->prepare("
            SELECT id, nome, cpf, tipo, senha, ativo,
                   tentativas_login_falhas, bloqueado_ate
            FROM usuarios
            WHERE cpf = :cpf
        ");
        $stmt->bindValue(':cpf', $cpfLimpo, PDO::PARAM_STR);
        $stmt->execute();
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$usuario) {
            error_log('[AUTH] WARNING: Tentativa de login falha - CPF não encontrado: ' . $cpfLimpo);
            return ['sucesso' => false, 'mensagem' => 'CPF ou senha inválidos.'];
        }

        // 2. Verificar status de bloqueio
        if ($usuario['bloqueado_ate'] && strtotime($usuario['bloqueado_ate']) > time()) {
            $tempoRestante = ceil((strtotime($usuario['bloqueado_ate']) - time()) / 60);
            error_log('[AUTH] WARNING: Tentativa de login falha - Usuário bloqueado até: ' . $usuario['bloqueado_ate'] . ' para CPF: ' . $cpfLimpo);
            return ['sucesso' => false, 'mensagem' => "Sua conta está bloqueada por {$tempoRestante} minutos devido a muitas tentativas falhas. Tente novamente mais tarde."];
        }

        // 3. Verificar se o usuário está ativo
        if (!$usuario['ativo']) {
            error_log('[AUTH] WARNING: Tentativa de login falha - Usuário inativo para CPF: ' . $cpfLimpo);
            return ['sucesso' => false, 'mensagem' => 'Sua conta está inativa. Entre em contato com o suporte.'];
        }

        // 4. Verificar a senha usando a função de security.php
        if (!verificarSenha($senha, $usuario['senha'])) {
            // Senha incorreta: incrementar tentativas falhas
            $tentativas = $usuario['tentativas_login_falhas'] + 1;
            $bloqueadoAte = null;

            if ($tentativas >= MAX_LOGIN_ATTEMPTS) {
                $bloqueadoAte = date('Y-m-d H:i:s', time() + LOGIN_LOCKOUT_DURATION_MINUTES * 60);
                error_log('[AUTH] ALERT: Usuário bloqueado por tentativas falhas para CPF: ' . $cpfLimpo . ' até: ' . $bloqueadoAte);
            }

            $stmtUpdate = $pdo->prepare("
                UPDATE usuarios
                SET tentativas_login_falhas = :tentativas, bloqueado_ate = :bloqueado_ate
                WHERE id = :id
            ");
            $stmtUpdate->bindValue(':tentativas', $tentativas, PDO::PARAM_INT);
            $stmtUpdate->bindValue(':bloqueado_ate', $bloqueadoAte, PDO::PARAM_STR);
            $stmtUpdate->bindValue(':id', $usuario['id'], PDO::PARAM_INT);
            $stmtUpdate->execute();

            error_log('[AUTH] WARNING: Tentativa de login falha - Senha incorreta para CPF: ' . $cpfLimpo . '. Tentativas: ' . $tentativas);
            return ['sucesso' => false, 'mensagem' => 'CPF ou senha inválidos.'];
        }

        // 5. Login bem-sucedido: resetar tentativas falhas e atualizar último acesso
        $stmtUpdate = $pdo->prepare("
            UPDATE usuarios
            SET tentativas_login_falhas = 0, bloqueado_ate = NULL, ultimo_acesso = NOW()
            WHERE id = :id
        ");
        $stmtUpdate->bindValue(':id', $usuario['id'], PDO::PARAM_INT);
        $stmtUpdate->execute();

        // 6. Instanciar variáveis de sessão
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['usuario_nome'] = $usuario['nome'];
        $_SESSION['usuario_cpf'] = $usuario['cpf'];
        $_SESSION['usuario_tipo'] = $usuario['tipo']; // CRÍTICO: Define o tipo de usuário
        $_SESSION['last_activity'] = time(); // Para controle de inatividade da sessão

        error_log('[AUTH] INFO: Login bem-sucedido para usuário: ' . $usuario['nome'] . ' (ID: ' . $usuario['id'] . ', Tipo: ' . $usuario['tipo'] . ')');
        return ['sucesso' => true, 'mensagem' => 'Login realizado com sucesso.'];

    } catch (PDOException $e) {
        error_log('[AUTH] ERROR: Erro PDO no login para CPF: ' . $cpfLimpo . ' - ' . $e->getMessage());
        return ['sucesso' => false, 'mensagem' => 'Erro interno do servidor. Tente novamente mais tarde.'];
    } catch (Exception $e) {
        error_log('[AUTH] ERROR: Erro inesperado no login para CPF: ' . $cpfLimpo . ' - ' . $e->getMessage());
        return ['sucesso' => false, 'mensagem' => 'Erro inesperado. Tente novamente mais tarde.'];
    }
}

/**
 * Realiza o logout do usuário, destruindo a sessão.
 *
 * @return array Retorna um array com 'sucesso' (bool) e 'mensagem' (string).
 */
function fazerLogout(): array
{
    $usuarioId = $_SESSION['usuario_id'] ?? 'N/A';
    session_unset();
    session_destroy();
    error_log('[AUTH] INFO: Logout realizado para usuário ID: ' . $usuarioId);
    return ['sucesso' => true, 'mensagem' => 'Logout realizado com sucesso.'];
}

/**
 * Registra um novo usuário no sistema.
 *
 * @param PDO $pdo Objeto PDO para conexão com o banco de dados.
 * @param array $dados Array associativo com os dados do usuário (nome, cpf, data_nascimento, telefone, endereco, senha, tipo).
 * @return array Retorna um array com 'sucesso' (bool) e 'mensagem' (string).
 */
function registrarUsuario(PDO $pdo, array $dados): array
{
    // Validação de dados de entrada
    $nome = trim($dados['nome'] ?? '');
    $cpf = preg_replace('/[^0-9]/', '', $dados['cpf'] ?? '');
    $dataNascimento = $dados['data_nascimento'] ?? '';
    $telefone = trim($dados['telefone'] ?? '');
    $endereco = trim($dados['endereco'] ?? '');
    $senha = $dados['senha'] ?? '';
    $tipo = $dados['tipo'] ?? 'Cliente'; // Tipo padrão se não especificado

    // Validações básicas
    if (strlen($nome) < 3) {
        return ['sucesso' => false, 'mensagem' => 'Nome deve ter pelo menos 3 caracteres.'];
    }
    if (!validarCPF($cpf)) { // Usa função de security.php
        return ['sucesso' => false, 'mensagem' => 'CPF inválido.'];
    }
    if (strlen($senha) < 8) { // Senha mais forte
        return ['sucesso' => false, 'mensagem' => 'Senha deve ter pelo menos 8 caracteres.'];
    }
    if (!in_array($tipo, ['Cliente', 'Funcionario', 'Admin'])) {
        error_log('[AUTH] WARNING: Tentativa de registro com tipo de usuário inválido: ' . $tipo);
        return ['sucesso' => false, 'mensagem' => 'Tipo de usuário inválido.'];
    }

    try {
        // Verificar se CPF já existe
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE cpf = :cpf");
        $stmt->bindValue(':cpf', $cpf, PDO::PARAM_STR);
        $stmt->execute();
        if ($stmt->fetch()) {
            error_log('[AUTH] WARNING: Tentativa de registro com CPF já existente: ' . $cpf);
            return ['sucesso' => false, 'mensagem' => 'CPF já cadastrado.'];
        }

        // Hash da senha usando a função de security.php
        $senhaHash = hashSenha($senha);

        // Inserir usuário
        $stmt = $pdo->prepare("
            INSERT INTO usuarios (nome, cpf, data_nascimento, telefone, endereco, senha, tipo, data_criacao, data_atualizacao, ativo)
            VALUES (:nome, :cpf, :data_nascimento, :telefone, :endereco, :senha, :tipo, NOW(), NOW(), 1)
        ");
        $stmt->bindValue(':nome', $nome, PDO::PARAM_STR);
        $stmt->bindValue(':cpf', $cpf, PDO::PARAM_STR);
        $stmt->bindValue(':data_nascimento', $dataNascimento, PDO::PARAM_STR);
        $stmt->bindValue(':telefone', $telefone, PDO::PARAM_STR);
        $stmt->bindValue(':endereco', $endereco, PDO::PARAM_STR);
        $stmt->bindValue(':senha', $senhaHash, PDO::PARAM_STR);
        $stmt->bindValue(':tipo', $tipo, PDO::PARAM_STR);

        if ($stmt->execute()) {
            error_log('[AUTH] INFO: Usuário registrado com sucesso: ' . $nome . ' (CPF: ' . $cpf . ', Tipo: ' . $tipo . ')');
            return ['sucesso' => true, 'mensagem' => 'Usuário registrado com sucesso.'];
        } else {
            error_log('[AUTH] ERROR: Falha ao executar INSERT para registro de usuário: ' . json_encode($dados));
            return ['sucesso' => false, 'mensagem' => 'Erro ao registrar usuário.'];
        }
    } catch (PDOException $e) {
        error_log('[AUTH] ERROR: Erro PDO no registro de usuário para CPF: ' . $cpf . ' - ' . $e->getMessage());
        return ['sucesso' => false, 'mensagem' => 'Erro interno do servidor. Tente novamente mais tarde.'];
    } catch (Exception $e) {
        error_log('[AUTH] ERROR: Erro inesperado no registro de usuário para CPF: ' . $cpf . ' - ' . $e->getMessage());
        return ['sucesso' => false, 'mensagem' => 'Erro inesperado. Tente novamente mais tarde.'];
    }
}

/**
 * Gera um token de reset de senha e o armazena no banco de dados para o CPF fornecido.
 *
 * @param PDO $pdo Objeto PDO para conexão com o banco de dados.
 * @param string $cpf CPF do usuário.
 * @return array Retorna um array com 'sucesso' (bool), 'mensagem' (string) e 'token' (string|null).
 */
function gerarTokenReset(PDO $pdo, string $cpf): array
{
    $cpfLimpo = preg_replace('/[^0-9]/', '', $cpf);
    error_log('[AUTH] INFO: Tentativa de gerar token de reset para CPF: ' . $cpfLimpo);

    try {
        // Verificar se o CPF existe
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE cpf = :cpf");
        $stmt->bindValue(':cpf', $cpfLimpo, PDO::PARAM_STR);
        $stmt->execute();
        if (!$stmt->fetch()) {
            error_log('[AUTH] WARNING: Geração de token falha - CPF não encontrado: ' . $cpfLimpo);
            return ['sucesso' => false, 'mensagem' => 'CPF não encontrado.'];
        }

        // Gerar um token mais seguro (ex: 64 caracteres hexadecimais)
        $token = bin2hex(random_bytes(32)); // 32 bytes = 64 caracteres hexadecimais
        $expira = date('Y-m-d H:i:s', time() + RESET_TOKEN_EXPIRATION_HOURS * 3600); // Expira em 1 hora

        // Salvar no banco
        $stmt = $pdo->prepare("
            UPDATE usuarios
            SET reset_token = :token, reset_token_expira = :expira, data_atualizacao = NOW()
            WHERE cpf = :cpf
        ");
        $stmt->bindValue(':token', $token, PDO::PARAM_STR);
        $stmt->bindValue(':expira', $expira, PDO::PARAM_STR);
        $stmt->bindValue(':cpf', $cpfLimpo, PDO::PARAM_STR);

        if ($stmt->execute()) {
            error_log('[AUTH] INFO: Token de reset gerado com sucesso para CPF: ' . $cpfLimpo);
            return ['sucesso' => true, 'mensagem' => 'Token de reset gerado com sucesso.', 'token' => $token];
        } else {
            error_log('[AUTH] ERROR: Falha ao executar UPDATE para gerar token de reset para CPF: ' . $cpfLimpo);
            return ['sucesso' => false, 'mensagem' => 'Erro ao gerar token de reset.'];
        }
    } catch (PDOException $e) {
        error_log('[AUTH] ERROR: Erro PDO ao gerar token de reset para CPF: ' . $cpfLimpo . ' - ' . $e->getMessage());
        return ['sucesso' => false, 'mensagem' => 'Erro interno do servidor. Tente novamente mais tarde.'];
    } catch (Exception $e) {
        error_log('[AUTH] ERROR: Erro inesperado ao gerar token de reset para CPF: ' . $cpfLimpo . ' - ' . $e->getMessage());
        return ['sucesso' => false, 'mensagem' => 'Erro inesperado. Tente novamente mais tarde.'];
    }
}

/**
 * Valida um token de reset de senha.
 *
 * @param PDO $pdo Objeto PDO para conexão com o banco de dados.
 * @param string $token Token a ser validado.
 * @return array|null Retorna um array associativo com os dados do usuário se o token for válido, ou null caso contrário.
 */
function validarTokenReset(PDO $pdo, string $token): ?array
{
    error_log('[AUTH] INFO: Tentativa de validar token de reset: ' . $token);

    try {
        $stmt = $pdo->prepare("
            SELECT id, nome, cpf, tipo
            FROM usuarios
            WHERE reset_token = :token
            AND reset_token_expira > NOW()
        ");
        $stmt->bindValue(':token', $token, PDO::PARAM_STR);
        $stmt->execute();
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($usuario) {
            error_log('[AUTH] INFO: Token de reset válido para usuário ID: ' . $usuario['id']);
        } else {
            error_log('[AUTH] WARNING: Token de reset inválido ou expirado: ' . $token);
        }
        return $usuario;
    } catch (PDOException $e) {
        error_log('[AUTH] ERROR: Erro PDO ao validar token de reset: ' . $token . ' - ' . $e->getMessage());
        return null;
    } catch (Exception $e) {
        error_log('[AUTH] ERROR: Erro inesperado ao validar token de reset: ' . $token . ' - ' . $e->getMessage());
        return null;
    }
}

/**
 * Reseta a senha de um usuário usando um token válido.
 *
 * @param PDO $pdo Objeto PDO para conexão com o banco de dados.
 * @param string $token Token de reset de senha.
 * @param string $novaSenha A nova senha do usuário.
 * @return array Retorna um array com 'sucesso' (bool) e 'mensagem' (string).
 */
function resetarSenhaComToken(PDO $pdo, string $token, string $novaSenha): array
{
    error_log('[AUTH] INFO: Tentativa de resetar senha com token: ' . $token);

    try {
        // 1. Validar o token
        $usuario = validarTokenReset($pdo, $token);
        if (!$usuario) {
            return ['sucesso' => false, 'mensagem' => 'Token inválido ou expirado.'];
        }

        // 2. Validar a nova senha
        if (strlen($novaSenha) < 8) {
            return ['sucesso' => false, 'mensagem' => 'A nova senha deve ter pelo menos 8 caracteres.'];
        }

        // 3. Hash da nova senha usando a função de security.php
        $senhaHash = hashSenha($novaSenha);

        // 4. Atualizar senha e limpar token no banco de dados
        $stmt = $pdo->prepare("
            UPDATE usuarios
            SET senha = :senha, reset_token = NULL, reset_token_expira = NULL, data_atualizacao = NOW()
            WHERE id = :id
        ");
        $stmt->bindValue(':senha', $senhaHash, PDO::PARAM_STR);
        $stmt->bindValue(':id', $usuario['id'], PDO::PARAM_INT);

        if ($stmt->execute()) {
            error_log('[AUTH] INFO: Senha resetada com sucesso para usuário ID: ' . $usuario['id']);
            return ['sucesso' => true, 'mensagem' => 'Senha alterada com sucesso.'];
        } else {
            error_log('[AUTH] ERROR: Falha ao executar UPDATE para resetar senha para usuário ID: ' . $usuario['id']);
            return ['sucesso' => false, 'mensagem' => 'Erro ao resetar senha.'];
        }
    } catch (PDOException $e) {
        error_log('[AUTH] ERROR: Erro PDO ao resetar senha com token: ' . $token . ' - ' . $e->getMessage());
        return ['sucesso' => false, 'mensagem' => 'Erro interno do servidor. Tente novamente mais tarde.'];
    } catch (Exception $e) {
        error_log('[AUTH] ERROR: Erro inesperado ao resetar senha com token: ' . $token . ' - ' . $e->getMessage());
        return ['sucesso' => false, 'mensagem' => 'Erro inesperado. Tente novamente mais tarde.'];
    }
}