<?php
// debug_pdo.php

// 1. Configurações básicas do PHP e relatório de erros
error_reporting(E_ALL);
ini_set('display_errors', 0); // Não exibir erros diretamente, capturá-los
header('Content-Type: application/json');

$debug_output = [
    'timestamp' => date('Y-m-d H:i:s'),
    'status' => 'error', // Status padrão
    'message' => 'Diagnóstico da conexão PDO.',
    'checks' => [],
    'php_errors_captured' => []
];

// Define BASE_DIR para caminhos consistentes
define('BASE_DIR', __DIR__);

// Caminho para config/database.php
$database_config_path = BASE_DIR . '/config/database.php';

// --- Temporariamente captura erros PHP ---
// Este manipulador capturará notices, warnings e erros recuperáveis.
// Erros fatais (como erros de análise ou arquivo não encontrado para require_once) ainda pararão o script.
set_error_handler(function($errno, $errstr, $errfile, $errline) use (&$debug_output) {
    // Apenas captura erros que não são suprimidos pelo operador @
    if (!(error_reporting() & $errno)) {
        return false; // Deixa o PHP lidar com isso
    }
    $debug_output['php_errors_captured'][] = [
        'type' => $errno,
        'message' => $errstr,
        'file' => $errfile,
        'line' => $errline
    ];
    return true; // Manipula o erro, previne o manipulador padrão do PHP para notices/warnings
});

// Função auxiliar para retornar JSON e sair
function output_json_and_exit(&$debug_output) {
    restore_error_handler(); // Restaura o manipulador de erros antes de sair
    echo json_encode($debug_output, JSON_PRETTY_PRINT);
    exit;
}

// --- Check 1: Verifica se config/database.php existe ---
$debug_output['checks']['database_config_file'] = [
    'path' => $database_config_path,
    'exists' => file_exists($database_config_path)
];

if (!$debug_output['checks']['database_config_file']['exists']) {
    $debug_output['checks']['database_config_file']['error'] = 'Arquivo config/database.php não encontrado.';
    $debug_output['status'] = 'error';
    $debug_output['message'] = 'Erro: config/database.php não encontrado.';
    output_json_and_exit($debug_output);
}

// --- Check 2: Tenta incluir config/database.php ---
$pdo_included = false;
try {
    // Usa @ para suprimir potenciais warnings/notices do próprio require_once,
    // pois eles são capturados pelo nosso manipulador de erros. Erros fatais ainda pararão o script.
    @require_once $database_config_path;
    $pdo_included = true;
} catch (Throwable $e) {
    // Este bloco catch é principalmente para exceções lançadas *dentro* de database.php,
    // não para require_once falhando em encontrar o arquivo ou erros de análise.
    $debug_output['php_errors_captured'][] = [
        'type' => 'Exception',
        'message' => "Exceção durante a inclusão de database.php: " . $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ];
}

$debug_output['checks']['database_config_include'] = [
    'included' => $pdo_included,
    'notes' => 'Verifique "php_errors_captured" para erros/avisos durante a inclusão.'
];

// --- Check 3 & 4: Verifica se $pdo foi inicializado e é uma instância de PDO ---
$debug_output['checks']['pdo_variable'] = [
    'is_set' => isset($pdo),
    'is_pdo_instance' => (isset($pdo) && ($pdo instanceof PDO))
];

if (!$debug_output['checks']['pdo_variable']['is_set'] || !$debug_output['checks']['pdo_variable']['is_pdo_instance']) {
    $debug_output['checks']['pdo_variable']['error'] = 'Variável $pdo não foi inicializada ou não é uma instância PDO após incluir config/database.php.';
    $debug_output['status'] = 'error';
    $debug_output['message'] = 'Erro: $pdo não é uma instância PDO válida após a inclusão.';
    output_json_and_exit($debug_output);
}

// --- Check 5: Tenta fazer uma conexão de teste ---
$debug_output['checks']['test_connection'] = [
    'status' => 'failed',
    'message' => 'Não foi possível realizar uma consulta de teste.'
];

try {
    $stmt = $pdo->query('SELECT 1');
    if ($stmt) {
        $debug_output['checks']['test_connection']['status'] = 'success';
        $debug_output['checks']['test_connection']['message'] = 'Consulta de teste (SELECT 1) executada com sucesso.';
    }
} catch (PDOException $e) {
    $debug_output['checks']['test_connection']['message'] = 'Erro PDO durante a consulta de teste: ' . $e->getMessage();
    $debug_output['php_errors_captured'][] = [
        'type' => 'PDOException',
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ];
} catch (Exception $e) {
    $debug_output['checks']['test_connection']['message'] = 'Erro geral durante a consulta de teste: ' . $e->getMessage();
    $debug_output['php_errors_captured'][] = [
        'type' => 'Exception',
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ];
}

// Atualiza o status final
if ($debug_output['checks']['test_connection']['status'] === 'success') {
    $debug_output['status'] = 'success';
    $debug_output['message'] = 'Diagnóstico da conexão PDO concluído com sucesso.';
} else {
    $debug_output['status'] = 'error';
    $debug_output['message'] = 'Diagnóstico da conexão PDO concluído com erros na conexão de teste.';
}

output_json_and_exit($debug_output);