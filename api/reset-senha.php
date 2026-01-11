<?php
/**
 * API para Reset de Senha
 * Arquivo: api/reset-senha.php
 */

header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../includes/reset-senha-functions.php';

$acao = $_GET['acao'] ?? '';

// ==================== AÇÃO 1: SOLICITAR TOKEN ====================
if ($acao === 'solicitar-token' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $cpf = trim($_POST['cpf'] ?? '');
    $cpf_limpo = preg_replace('/[^0-9]/', '', $cpf);
    
    if (empty($cpf_limpo) || strlen($cpf_limpo) != 11) {
        http_response_code(400);
        echo json_encode(['sucesso' => false, 'mensagem' => 'CPF inválido']);
        exit;
    }
    
    try {
        // Buscar usuário
        $stmt = $pdo->prepare("SELECT id, nome, telefone FROM usuarios WHERE cpf = ?");
        $stmt->execute([$cpf_limpo]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$usuario) {
            http_response_code(404);
            echo json_encode(['sucesso' => false, 'mensagem' => 'CPF não encontrado']);
            exit;
        }
        
        // Validar telefone
        $telefone_formatado = validarNumero($usuario['telefone']);
        if (!$telefone_formatado) {
            http_response_code(400);
            echo json_encode(['sucesso' => false, 'mensagem' => 'Telefone inválido']);
            exit;
        }
        
        // Gerar token
        $token = gerarToken();
        
        // Salvar no banco
        if (!criarTokenReset($pdo, $usuario['id'], $cpf_limpo, $token, $usuario['telefone'])) {
            throw new Exception('Erro ao criar token');
        }
        
        // Gerar link WhatsApp
        $link_whatsapp = gerarLinkWhatsApp($telefone_formatado, $token, $usuario['nome']);
        
        http_response_code(200);
        echo json_encode([
            'sucesso' => true,
            'mensagem' => '✅ Token gerado! Clique no botão para abrir WhatsApp',
            'token' => $token,
            'link_whatsapp' => $link_whatsapp,
            'nome' => $usuario['nome']
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao processar']);
        error_log('❌ Erro: ' . $e->getMessage());
    }
    exit;
}

// ==================== AÇÃO 2: VALIDAR TOKEN ====================
if ($acao === 'validar-token' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = strtoupper(trim($_POST['token'] ?? ''));
    
    if (empty($token)) {
        http_response_code(400);
        echo json_encode(['sucesso' => false, 'mensagem' => 'Token obrigatório']);
        exit;
    }
    
    try {
        $tokenData = validarToken($pdo, $token);
        
        if (!$tokenData) {
            http_response_code(400);
            echo json_encode(['sucesso' => false, 'mensagem' => 'Token inválido ou expirado']);
            exit;
        }
        
        http_response_code(200);
        echo json_encode([
            'sucesso' => true,
            'mensagem' => '✅ Token válido',
            'token' => $token
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao validar']);
        error_log('❌ Erro: ' . $e->getMessage());
    }
    exit;
}

// ==================== AÇÃO 3: RESETAR SENHA ====================
if ($acao === 'resetar-senha' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = strtoupper(trim($_POST['token'] ?? ''));
    $nova_senha = trim($_POST['nova_senha'] ?? '');
    $confirmar_senha = trim($_POST['confirmar_senha'] ?? '');
    
    if (empty($token) || empty($nova_senha) || empty($confirmar_senha)) {
        http_response_code(400);
        echo json_encode(['sucesso' => false, 'mensagem' => 'Campos obrigatórios']);
        exit;
    }
    
    if ($nova_senha !== $confirmar_senha) {
        http_response_code(400);
        echo json_encode(['sucesso' => false, 'mensagem' => 'As senhas não conferem']);
        exit;
    }
    
    if (strlen($nova_senha) < 6) {
        http_response_code(400);
        echo json_encode(['sucesso' => false, 'mensagem' => 'Senha deve ter no mínimo 6 caracteres']);
        exit;
    }
    
    try {
        $resultado = resetarSenha($pdo, $token, $nova_senha);
        
        if ($resultado['sucesso']) {
            http_response_code(200);
            echo json_encode([
                'sucesso' => true,
                'mensagem' => '✅ Senha alterada com sucesso! Faça login com sua nova senha'
            ]);
        } else {
            http_response_code(400);
            echo json_encode(['sucesso' => false, 'mensagem' => $resultado['mensagem']]);
        }
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao resetar senha']);
        error_log('❌ Erro: ' . $e->getMessage());
    }
    exit;
}

// Ação não encontrada
http_response_code(400);
echo json_encode(['sucesso' => false, 'mensagem' => 'Ação inválida']);

?>