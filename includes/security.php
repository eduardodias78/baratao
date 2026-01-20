<?php
/**
 * Arquivo: includes/security.php
 * Descrição: Contém funções de segurança e validação para o sistema.
 * Versão: 20.16 - Adicionada função helper h()
 */

// Inicia a sessão se ainda não estiver iniciada.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Atalho seguro para htmlspecialchars (Helper para Views).
 * Evita erro "Call to undefined function h()".
 *
 * @param mixed $string A string a ser escapada.
 * @return string A string segura para exibição HTML.
 */
function h($string): string
{
    // Garante que null vire string vazia e usa a função principal
    return sanitizarEntrada((string)($string ?? ''));
}

/**
 * Sanitiza uma string de entrada para prevenir ataques de Cross-Site Scripting (XSS).
 * Remove espaços em branco do início e fim e converte caracteres especiais em entidades HTML.
 *
 * @param string $input A string de entrada a ser sanitizada.
 * @return string A string sanitizada.
 */
function sanitizarEntrada(string $input): string
{
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Valida um número de CPF (Cadastro de Pessoa Física).
 */
function validarCPF(string $cpf): bool
{
    $cpf = preg_replace('/[^0-9]/', '', $cpf);

    if (strlen($cpf) !== 11) return false;
    if (preg_match('/^(\d)\1{10}$/', $cpf)) return false;

    for ($t = 9; $t < 11; $t++) {
        $d = 0;
        for ($i = 0; $i < $t; $i++) {
            $d += (int)$cpf[$i] * (($t + 1) - $i);
        }
        $d = ((10 * $d) % 11) % 10;
        if ((int)$cpf[$t] !== $d) return false;
    }

    return true;
}

/**
 * Gera um hash seguro para uma senha.
 */
function hashSenha(string $senha): string
{
    return password_hash($senha, PASSWORD_BCRYPT, ['cost' => 12]);
}

/**
 * Verifica se uma senha corresponde ao hash.
 */
function verificarSenha(string $senha, string $hash): bool
{
    return password_verify($senha, $hash);
}

/**
 * Valida um endereço de e-mail.
 */
function validarEmail(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Valida um número de telefone.
 */
function validarTelefone(string $telefone): bool
{
    $telefone = preg_replace('/[^0-9]/', '', $telefone);
    return (strlen($telefone) >= 10 && strlen($telefone) <= 11);
}

/**
 * Valida a força de uma senha.
 */
function validarSenha(string $senha): bool
{
    if (strlen($senha) < 8) return false;
    if (!preg_match('/[A-Z]/', $senha)) return false;
    if (!preg_match('/[a-z]/', $senha)) return false;
    if (!preg_match('/[0-9]/', $senha)) return false;
    if (!preg_match('/[^A-Za-z0-9]/', $senha)) return false;
    return true;
}

/**
 * Gera um token CSRF seguro.
 */
function gerarTokenCSRF(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifica um token CSRF.
 */
function verificarTokenCSRF(string $token): bool
{
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Gera um token seguro aleatório.
 */
function gerarTokenSeguro(int $length = 32): string
{
    return bin2hex(random_bytes($length));
}

/**
 * Obtém o endereço IP real do cliente.
 */
function obterIPCliente(): string
{
    $ip = 'UNKNOWN';
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    if (filter_var($ip, FILTER_VALIDATE_IP)) {
        return $ip;
    }
    return 'UNKNOWN';
}

/**
 * Retorna uma resposta JSON padronizada.
 */
function responderJSON(array $dados, int $statusCode = 200): void
{
    if (ob_get_length() > 0) ob_clean();

    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token');

    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Retorna erro em JSON.
 */
function responderErro(string $mensagem, int $statusCode = 400): void
{
    responderJSON(['sucesso' => false, 'mensagem' => $mensagem], $statusCode);
}

/**
 * Retorna sucesso em JSON.
 */
function responderSucesso(string $mensagem, array $dados = [], int $statusCode = 200): void
{
    responderJSON(['sucesso' => true, 'mensagem' => $mensagem, 'dados' => $dados], $statusCode);
}
?>