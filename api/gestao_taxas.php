<?php
/**
 * API - GESTÃO DE TAXAS DE ENTREGA
 * Versão: 20.0 - Security First (CSRF + Auth)
 */

define('BASE_DIR', dirname(__DIR__)); 

require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/auth.php';
require_once BASE_DIR . '/includes/security.php'; // Obrigatório para CSRF

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
error_reporting(E_ALL);

// 1. Validação de Autenticação
if (!estaAutenticado()) {
    http_response_code(401);
    echo json_encode(['sucesso' => false, 'mensagem' => 'Não autorizado']);
    exit;
}

// 2. Validação de Permissão (Apenas Funcionario/Admin)
$usuario = obterUsuarioAutenticado($pdo);
if (!in_array($usuario['tipo'], ['Funcionario', 'Admin'])) {
    http_response_code(403);
    echo json_encode(['sucesso' => false, 'mensagem' => 'Acesso negado']);
    exit;
}

$action = $_POST['action'] ?? '';

try {
    // --- SALVAR (CRIAR/EDITAR COMPLETO) ---
    if ($action === 'salvar') {
        if (!verificarTokenCSRF($_POST['csrf_token'] ?? '')) throw new Exception("Token de segurança inválido.");

        $id = $_POST['id'] ?? '';
        $nome = trim($_POST['nome_bairro']);
        $valor = str_replace(',', '.', $_POST['valor_taxa']); // Garante formato decimal
        $ativo = $_POST['ativo'];

        if (empty($nome)) throw new Exception("Nome do bairro é obrigatório.");
        if (!is_numeric($valor)) throw new Exception("Valor inválido.");

        if ($id) {
            $stmt = $pdo->prepare("UPDATE taxas_entrega SET nome_bairro=?, valor_taxa=?, ativo=? WHERE id=?");
            $stmt->execute([$nome, $valor, $ativo, $id]);
            $msg = "Bairro atualizado com sucesso!";
        } else {
            $stmt = $pdo->prepare("INSERT INTO taxas_entrega (nome_bairro, valor_taxa, ativo) VALUES (?, ?, ?)");
            $stmt->execute([$nome, $valor, $ativo]);
            $msg = "Bairro cadastrado com sucesso!";
        }
        echo json_encode(['sucesso' => true, 'mensagem' => $msg]);

    } 
    // --- ATUALIZAR PREÇO (INLINE) ---
    elseif ($action === 'atualizar_preco') {
        // Validação CSRF também aqui!
        if (!verificarTokenCSRF($_POST['csrf_token'] ?? '')) throw new Exception("Token inválido.");

        $id = $_POST['id'];
        $valor = str_replace(',', '.', $_POST['valor']);
        
        if (!is_numeric($valor)) throw new Exception("Valor inválido.");
        
        $stmt = $pdo->prepare("UPDATE taxas_entrega SET valor_taxa = ? WHERE id = ?");
        $stmt->execute([$valor, $id]);
        echo json_encode(['sucesso' => true]);

    } 
    // --- EXCLUIR ---
    elseif ($action === 'excluir') {
        if (!verificarTokenCSRF($_POST['csrf_token'] ?? '')) throw new Exception("Token inválido.");

        $id = $_POST['id'];
        
        // Opcional: Verificar se já foi usado em algum pedido histórico antes de excluir
        // $check = $pdo->prepare("SELECT COUNT(*) FROM pedidos WHERE bairro_entrega = (SELECT nome_bairro FROM taxas_entrega WHERE id = ?)");
        
        $stmt = $pdo->prepare("DELETE FROM taxas_entrega WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['sucesso' => true, 'mensagem' => 'Bairro excluído.']);
    }

} catch (Exception $e) {
    echo json_encode(['sucesso' => false, 'mensagem' => $e->getMessage()]);
}
?>