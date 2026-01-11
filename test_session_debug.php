<?php
// --- DEBUG: Início do script test_session_debug.php ---
error_log("test_session_debug.php: Script iniciado.");

// Inicia a sessão
if (session_status() == PHP_SESSION_NONE) {
    session_start();
    error_log("test_session_debug.php: session_start() chamado.");
} else {
    error_log("test_session_debug.php: Sessão já iniciada.");
}

echo "<h1>Informações de Debug da Sessão</h1>";
echo "<p>Este arquivo ajuda a diagnosticar problemas de sessão.</p>";

echo "<h2>Conteúdo de \$_SESSION:</h2>";
echo "<pre>";
var_dump($_SESSION);
echo "</pre>";
error_log("test_session_debug.php: Conteúdo de _SESSION: " . print_r($_SESSION, true));

echo "<h2>Conteúdo de \$_COOKIE:</h2>";
echo "<pre>";
var_dump($_COOKIE);
echo "</pre>";
error_log("test_session_debug.php: Conteúdo de _COOKIE: " . print_r($_COOKIE, true));

echo "<h2>ID da Sessão:</h2>";
echo "<p>" . session_id() . "</p>";
error_log("test_session_debug.php: ID da Sessão: " . session_id());

echo "<h2>Status da Sessão:</h2>";
echo "<p>" . (session_status() === PHP_SESSION_ACTIVE ? 'Ativa' : 'Inativa') . "</p>";
error_log("test_session_debug.php: Status da Sessão: " . (session_status() === PHP_SESSION_ACTIVE ? 'Ativa' : 'Inativa'));

// Teste de persistência: Define uma variável de teste e verifica se ela persiste após recarregar
if (!isset($_SESSION['test_var'])) {
    $_SESSION['test_var'] = 'Valor de teste: ' . time();
    echo "<p>Variável 'test_var' definida. Recarregue esta página para ver se ela persiste.</p>";
    error_log("test_session_debug.php: 'test_var' definida.");
} else {
    echo "<p>Variável 'test_var' persistiu: <strong>" . $_SESSION['test_var'] . "</strong></p>";
    error_log("test_session_debug.php: 'test_var' persistiu: " . $_SESSION['test_var']);
}

echo "<p><a href='cardapio.php'>Tentar acessar cardapio.php</a></p>";
error_log("test_session_debug.php: Script finalizado.");
?>