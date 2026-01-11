<?php
/**
 * Arquivo: includes/security.php
 * Descrição: Contém funções de segurança e validação para o sistema.
 *
 * Este arquivo fornece um conjunto de funções robustas para:
 * - Validação de dados (CPF, e-mail, telefone, senha)
 * - Hash e verificação de senhas
 * - Sanitização de entradas para prevenir XSS
 * - Geração e verificação de tokens CSRF
 * - Geração de tokens seguros
 * - Obtenção do IP do cliente
 * - Respostas padronizadas em JSON para APIs
 *
 * As funções são projetadas para serem seguras, eficientes e fáceis de usar,
 * seguindo as melhores práticas de segurança PHP.
 */

// Inicia a sessão se ainda não estiver iniciada.
// Essencial para o funcionamento dos tokens CSRF.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Valida um número de CPF (Cadastro de Pessoa Física).
 * Implementa o algoritmo de validação dos dígitos verificadores.
 *
 * @param string $cpf O número do CPF a ser validado.
 * @return bool Retorna true se o CPF for válido, false caso contrário.
 */
function validarCPF(string $cpf): bool
{
    // Remove caracteres não numéricos do CPF
    $cpf = preg_replace('/[^0-9]/', '', $cpf);

    // Verifica se o CPF possui 11 dígitos
    if (strlen($cpf) !== 11) {
        return false;
    }

    // Verifica se todos os dígitos são iguais (ex: 111.111.111-11), que são CPFs inválidos
    if (preg_match('/^(\d)\1{10}$/', $cpf)) {
        return false;
    }

    // Calcula e verifica o primeiro dígito verificador
    for ($t = 9; $t < 11; $t++) {
        $d = 0;
        for ($i = 0; $i < $t; $i++) {
            $d += (int)$cpf[$i] * (($t + 1) - $i);
        }
        $d = ((10 * $d) % 11) % 10;
        if ((int)$cpf[$t] !== $d) {
            return false;
        }
    }

    return true;
}

/**
 * Gera um hash seguro para uma senha usando o algoritmo BCRYPT.
 *
 * @param string $senha A senha em texto puro a ser hashed.
 * @return string O hash da senha.
 */
function hashSenha(string $senha): string
{
    // PASSWORD_BCRYPT é o algoritmo recomendado.
    // 'cost' define a força do hash (maior custo = mais seguro, mas mais lento).
    // 12 é um bom equilíbrio para a maioria das aplicações.
    return password_hash($senha, PASSWORD_BCRYPT, ['cost' => 12]);
}

/**
 * Verifica se uma senha em texto puro corresponde a um hash fornecido.
 *
 * @param string $senha A senha em texto puro.
 * @param string $hash O hash da senha armazenado.
 * @return bool Retorna true se a senha corresponder ao hash, false caso contrário.
 */
function verificarSenha(string $senha, string $hash): bool
{
    return password_verify($senha, $hash);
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
    // trim() remove espaços em branco (ou outros caracteres) do início e fim de uma string.
    // htmlspecialchars() converte caracteres especiais em entidades HTML.
    // ENT_QUOTES converte aspas simples e duplas.
    // 'UTF-8' especifica a codificação de caracteres.
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Valida um endereço de e-mail.
 *
 * @param string $email O endereço de e-mail a ser validado.
 * @return bool Retorna true se o e-mail for válido, false caso contrário.
 */
function validarEmail(string $email): bool
{
    // filter_var() é a forma recomendada de validar e-mails no PHP.
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Valida um número de telefone.
 * Considera telefones com 10 ou 11 dígitos (com ou sem DDD).
 *
 * @param string $telefone O número de telefone a ser validado.
 * @return bool Retorna true se o telefone for válido, false caso contrário.
 */
function validarTelefone(string $telefone): bool
{
    // Remove todos os caracteres não numéricos do telefone.
    $telefone = preg_replace('/[^0-9]/', '', $telefone);

    // Verifica se o telefone tem entre 10 e 11 dígitos.
    return (strlen($telefone) >= 10 && strlen($telefone) <= 11);
}

/**
 * Valida a força de uma senha.
 * Requer no mínimo 8 caracteres, uma letra maiúscula, uma minúscula, um número e um caractere especial.
 *
 * @param string $senha A senha a ser validada.
 * @return bool Retorna true se a senha atender aos critérios de força, false caso contrário.
 */
function validarSenha(string $senha): bool
{
    // Mínimo de 8 caracteres
    if (strlen($senha) < 8) {
        return false;
    }
    // Pelo menos uma letra maiúscula
    if (!preg_match('/[A-Z]/', $senha)) {
        return false;
    }
    // Pelo menos uma letra minúscula
    if (!preg_match('/[a-z]/', $senha)) {
        return false;
    }
    // Pelo menos um número
    if (!preg_match('/[0-9]/', $senha)) {
        return false;
    }
    // Pelo menos um caractere especial (não alfanumérico)
    if (!preg_match('/[^A-Za-z0-9]/', $senha)) {
        return false;
    }

    return true;
}

/**
 * Gera um token CSRF (Cross-Site Request Forgery) seguro e o armazena na sessão.
 * Se um token já existir na sessão, ele será retornado.
 *
 * @return string O token CSRF gerado ou existente.
 */
function gerarTokenCSRF(): string
{
    // Verifica se a sessão já possui um token CSRF.
    if (empty($_SESSION['csrf_token'])) {
        // Gera um token aleatório de 32 bytes e o converte para hexadecimal.
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifica se um token CSRF fornecido corresponde ao token armazenado na sessão.
 * Usa hash_equals() para uma comparação segura contra ataques de temporização.
 *
 * @param string $token O token CSRF a ser verificado.
 * @return bool Retorna true se os tokens corresponderem, false caso contrário.
 */
function verificarTokenCSRF(string $token): bool
{
    // Verifica se o token existe na sessão e se o token fornecido não está vazio.
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    // Compara os tokens de forma segura para evitar ataques de temporização.
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Gera um token seguro e aleatório de um determinado comprimento.
 * Útil para tokens de redefinição de senha, chaves de API, etc.
 *
 * @param int $length O comprimento do token em bytes (padrão: 32 bytes = 64 caracteres hexadecimais).
 * @return string O token seguro gerado em formato hexadecimal.
 * @throws Exception Se não for possível gerar bytes aleatórios.
 */
function gerarTokenSeguro(int $length = 32): string
{
    // random_bytes() gera bytes criptograficamente seguros.
    // bin2hex() converte os bytes em uma representação hexadecimal.
    return bin2hex(random_bytes($length));
}

/**
 * Obtém o endereço IP real do cliente, considerando proxies e balanceadores de carga.
 *
 * @return string O endereço IP do cliente. Retorna 'UNKNOWN' se não puder ser determinado.
 */
function obterIPCliente(): string
{
    $ip = 'UNKNOWN';

    // Prioriza o IP de cabeçalhos de proxy, que podem ser forjados.
    // É importante configurar o servidor web para limpar ou confiar apenas em proxies conhecidos.
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        // Pode conter múltiplos IPs separados por vírgula. Pega o primeiro.
        $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
        $ip = $_SERVER['REMOTE_ADDR'];
    }

    // Valida e sanitiza o IP obtido.
    if (filter_var($ip, FILTER_VALIDATE_IP)) {
        return $ip;
    }

    return 'UNKNOWN';
}

/**
 * Retorna uma resposta JSON padronizada para requisições de API.
 * Configura os cabeçalhos HTTP apropriados, incluindo CORS.
 *
 * @param array $dados Um array associativo com os dados a serem retornados no JSON.
 * @param int $statusCode O código de status HTTP da resposta (padrão: 200 OK).
 * @return void Esta função encerra a execução do script.
 */
function responderJSON(array $dados, int $statusCode = 200): void
{
    // Limpa qualquer saída de buffer anterior para garantir que apenas o JSON seja enviado.
    if (ob_get_length() > 0) {
        ob_clean();
    }

    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    // Permite acesso de qualquer origem. Em produção, considere restringir a domínios específicos.
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token');

    // JSON_UNESCAPED_UNICODE garante que caracteres UTF-8 não sejam escapados (ex: "á" em vez de "\u00e1").
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Retorna uma resposta de erro padronizada em JSON.
 *
 * @param string $mensagem A mensagem de erro a ser exibida.
 * @param int $statusCode O código de status HTTP do erro (padrão: 400 Bad Request).
 * @return void Esta função encerra a execução do script.
 */
function responderErro(string $mensagem, int $statusCode = 400): void
{
    responderJSON(['sucesso' => false, 'mensagem' => $mensagem], $statusCode);
}

/**
 * Retorna uma resposta de sucesso padronizada em JSON.
 *
 * @param string $mensagem A mensagem de sucesso a ser exibida.
 * @param array $dados Um array associativo com dados adicionais a serem incluídos na resposta (opcional).
 * @param int $statusCode O código de status HTTP da resposta (padrão: 200 OK).
 * @return void Esta função encerra a execução do script.
 */
function responderSucesso(string $mensagem, array $dados = [], int $statusCode = 200): void
{
    responderJSON(['sucesso' => true, 'mensagem' => $mensagem, 'dados' => $dados], $statusCode);
}

// 
// Exemplo de uso (descomente para testar, mas remova em produção)
// 
/*
// Teste de CPF
$cpfValido = '123.456.789-00'; // Substitua por um CPF válido ou inválido para teste
if (validarCPF($cpfValido)) {
    error_log("CPF $cpfValido é válido.");
} else {
    error_log("CPF $cpfValido é inválido.");
}

// Teste de Hash e Verificação de Senha
$senhaOriginal = 'MinhaSenhaSegura123!';
$hash = hashSenha($senhaOriginal);
error_log("Senha original: $senhaOriginal");
error_log("Hash gerado: $hash");
if (verificarSenha($senhaOriginal, $hash)) {
    error_log("Verificação de senha: SUCESSO.");
} else {
    error_log("Verificação de senha: FALHA.");
}

// Teste de Sanitização
$inputSuja = "<script>alert('XSS');</script>Olá Mundo!";
$inputLimpa = sanitizarEntrada($inputSuja);
error_log("Input suja: $inputSuja");
error_log("Input limpa: $inputLimpa");

// Teste de E-mail
$email = 'teste@example.com';
if (validarEmail($email)) {
    error_log("E-mail $email é válido.");
} else {
    error_log("E-mail $email é inválido.");
}

// Teste de Telefone
$telefone = '(11) 98765-4321';
if (validarTelefone($telefone)) {
    error_log("Telefone $telefone é válido.");
} else {
    error_log("Telefone $telefone é inválido.");
}

// Teste de Força de Senha
$senhaForte = 'Senha@1234';
$senhaFraca = '123';
if (validarSenha($senhaForte)) {
    error_log("Senha '$senhaForte' é forte.");
} else {
    error_log("Senha '$senhaForte' é fraca.");
}
if (validarSenha($senhaFraca)) {
    error_log("Senha '$senhaFraca' é forte.");
} else {
    error_log("Senha '$senhaFraca' é fraca.");
}

// Teste de CSRF Token
$tokenCSRF = gerarTokenCSRF();
error_log("Token CSRF gerado: $tokenCSRF");
// Simula uma verificação de token (usaria $_POST['csrf_token'])
if (verificarTokenCSRF($tokenCSRF)) {
    error_log("Verificação de CSRF: SUCESSO.");
} else {
    error_log("Verificação de CSRF: FALHA.");
}

// Teste de Token Seguro
$tokenSeguro = gerarTokenSeguro(16); // 16 bytes = 32 caracteres hexadecimais
error_log("Token seguro gerado (16 bytes): $tokenSeguro");

// Teste de IP do Cliente
$ipCliente = obterIPCliente();
error_log("IP do Cliente: $ipCliente");

// Exemplo de resposta JSON (descomente para ver a saída e encerrar o script)
// responderSucesso('Operação realizada com sucesso!', ['id' => 1, 'nome' => 'Teste']);
// responderErro('Dados inválidos', 422);
*/
?>