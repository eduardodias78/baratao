<?php
/**
 * LOGOUT DO SISTEMA
 * Responsabilidade: Encerrar a sessão e redirecionar para o Login
 */

// Define o diretório base para evitar erros de caminho
define('BASE_DIR', __DIR__);

// Carrega o arquivo de autenticação que contém a função fazerLogout()
// Se não tiver a função, fazemos manualmente abaixo
if (file_exists(BASE_DIR . '/includes/auth.php')) {
    require_once BASE_DIR . '/includes/auth.php';
}

// Inicia sessão se não estiver iniciada (necessário para destruí-la)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Tenta usar a função padrão do sistema
if (function_exists('fazerLogout')) {
    fazerLogout();
} 
// 2. Fallback: Destrói manualmente se a função não existir
else {
    $_SESSION = array(); // Limpa variáveis
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy(); // Destrói a sessão
}

// 3. Redireciona para o início do sistema (Login)
header("Location: login.php");
exit;
?>