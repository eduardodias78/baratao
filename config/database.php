<?php
/**
 * BARATÃO ASSADOS - CONFIGURAÇÃO DE CONEXÃO COM O BANCO DE DADOS
 * Versão: 20.0 - Com Correção de Timezone (-03:00)
 *
 * Este arquivo é responsável por estabelecer e gerenciar a conexão com o banco de dados.
 * Ele define as credenciais, inicializa a sessão PHP, inclui o logger e fornece funções
 * para conectar, testar, desconectar e obter o status da conexão PDO.
 *
 * CRÍTICO: A função conectarBanco() é chamada ao final do arquivo para garantir que a
 * variável global $pdo seja inicializada para uso em outros scripts.
 */

// --- 1. Definição das Constantes de Configuração do Banco de Dados ---
define('DB_HOST', '51.222.80.189');
define('DB_USER', 'winnerte_winnertecnolog05');
define('DB_PASS', '781226Edu');
define('DB_NAME', 'winnerte_winnertecnolog05');
define('DB_CHARSET', 'utf8mb4');

// Timeouts para a conexão PDO (em segundos)
define('DB_TIMEOUT_CONNECT', 5); // Tempo máximo para tentar conectar
define('DB_TIMEOUT_READ', 10);    // Tempo máximo para ler dados

// Modo de Desenvolvimento: true para exibir erros detalhados, false para produção
// CRÍTICO: Definido aqui para ser global e único.
if (!defined('DEV_MODE')) {
    define('DEV_MODE', true);
}

// --- 2. Inicialização da Sessão PHP (com verificação) ---
// Garante que a sessão seja iniciada apenas uma vez.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- 3. Inclusão do Logger ---
// O caminho é relativo a este arquivo (config/database.php).
// Se logger.php está em 'includes/', e 'config/' e 'includes/' são irmãos,
// o caminho correto é '../includes/logger.php'.
require_once __DIR__ . '/../includes/logger.php';

// --- 4. Declaração da Variável Global $pdo ---
// Esta variável irá armazenar a instância da conexão PDO.
// É declarada como global para ser acessível em todo o script.
global $pdo;
$pdo = null; // Inicializa como null

/**
 * --- 5. Implementação da Função conectarBanco() ---
 * Estabelece uma conexão PDO com o banco de dados.
 *
 * @return PDO|null Retorna a instância PDO se a conexão for bem-sucedida, ou null em caso de falha.
 */
function conectarBanco(): ?PDO {
    global $pdo; // Acessa a variável global $pdo

    // Verifica se já existe uma conexão PDO ativa e válida
    if ($pdo instanceof PDO) {
        Logger::info('[DATABASE] Conexão PDO já está ativa. Reutilizando.');
        return $pdo;
    }

    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Lança exceções em caso de erros
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Retorna arrays associativos por padrão
        PDO::ATTR_EMULATE_PREPARES   => false,                  // Desativa a emulação de prepared statements (melhor segurança e performance)
        PDO::ATTR_TIMEOUT            => DB_TIMEOUT_CONNECT,     // Timeout de conexão
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET // Define o charset na conexão
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        
        // --- CORREÇÃO CRÍTICA DE TIMEZONE ---
        // Força o MySQL a trabalhar no horário de Brasília (-03:00)
        // Isso resolve divergências entre horário do servidor e horário local
        $pdo->exec("SET time_zone = '-03:00'");
        
        Logger::info('[DATABASE] Conexão com o banco de dados estabelecida com sucesso.');
        return $pdo;
    } catch (PDOException $e) {
        Logger::critical('[DATABASE] Erro crítico ao conectar ao banco de dados: ' . $e->getMessage());
        // Em modo de desenvolvimento, pode-se exibir o erro. Em produção, apenas logar.
        if (DEV_MODE) {
            error_log("Erro de conexão PDO: " . $e->getMessage());
        }
        $pdo = null; // Garante que $pdo seja null em caso de falha
        return null;
    }
}

/**
 * --- 6. Implementação da Função testarConexaoBanco() ---
 * Testa a conexão com o banco de dados sem interferir na conexão principal.
 *
 * @return bool Retorna true se a conexão de teste for bem-sucedida, false caso contrário.
 */
function testarConexaoBanco(): bool {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_TIMEOUT            => DB_TIMEOUT_CONNECT
    ];

    try {
        $testPdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        
        // Também aplica o timezone no teste para garantir consistência
        $testPdo->exec("SET time_zone = '-03:00'");
        
        $testPdo->query('SELECT 1'); // Executa uma consulta simples para testar
        Logger::info('[DATABASE] Teste de conexão com o banco de dados bem-sucedido.');
        $testPdo = null; // Fecha a conexão de teste
        return true;
    } catch (PDOException $e) {
        Logger::warning('[DATABASE] Falha no teste de conexão com o banco de dados: ' . $e->getMessage());
        if (DEV_MODE) {
            error_log("Erro no teste de conexão PDO: " . $e->getMessage());
        }
        return false;
    }
}

/**
 * --- 7. Implementação da Função desconectarBanco() ---
 * Fecha a conexão PDO global.
 */
function desconectarBanco(): void {
    global $pdo;
    if ($pdo instanceof PDO) {
        $pdo = null; // Fecha a conexão definindo a variável como null
        Logger::info('[DATABASE] Conexão com o banco de dados desconectada.');
    } else {
        Logger::info('[DATABASE] Nenhuma conexão PDO ativa para desconectar.');
    }
}

/**
 * --- 8. Implementação da Função obterStatusBanco() ---
 * Retorna o status atual da conexão com o banco de dados.
 *
 * @return string O status da conexão (e.g., "Conectado", "Desconectado", "Erro").
 */
function obterStatusBanco(): string {
    global $pdo;
    if ($pdo instanceof PDO) {
        try {
            $pdo->query('SELECT 1'); // Tenta uma operação para verificar se a conexão está viva
            return "Conectado";
        } catch (PDOException $e) {
            Logger::warning('[DATABASE] Conexão PDO parece estar quebrada: ' . $e->getMessage());
            $pdo = null; // Marca como desconectado se a conexão falhou
            return "Erro na Conexão (quebrada)";
        }
    }
    return "Desconectado";
}

// --- 9. CRÍTICO: CHAMAR conectarBanco() NO FINAL DO ARQUIVO ---
// Esta chamada garante que a variável global $pdo seja inicializada
// com uma instância PDO válida assim que este arquivo for incluído.
conectarBanco();

// --- 10. Bloco de Teste Opcional ---
// Este bloco será executado APENAS se DEV_MODE for true E o arquivo for acessado diretamente
// (não via include/require). Útil para testar a conexão diretamente pelo navegador.
if (DEV_MODE && basename(__FILE__) == basename($_SERVER['PHP_SELF'])) {
    header('Content-Type: application/json');
    $response = [
        'timestamp' => date('Y-m-d H:i:s'),
        'status_conexao_global' => obterStatusBanco(),
        'teste_conexao_independente' => testarConexaoBanco() ? 'Sucesso' : 'Falha',
        'pdo_instance_global' => ($pdo instanceof PDO) ? 'Sim' : 'Não',
        'message' => 'Verificação de conexão com o banco de dados.'
    ];
    echo json_encode($response, JSON_PRETTY_PRINT);
    exit;
}