<?php
/**
 * Funções para Reset de Senha
 * Arquivo: includes/reset-senha-functions.php
 */

/**
 * Gerar token de 6 dígitos
 */
function gerarToken() {
    return str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

/**
 * Validar e formatar número de telefone
 */
function validarNumero($telefone) {
    // Remove caracteres especiais
    $telefone = preg_replace('/[^0-9]/', '', $telefone);
    
    // Remove 0 no início se existir
    if (strlen($telefone) == 11 && substr($telefone, 0, 1) == '0') {
        $telefone = substr($telefone, 1);
    }
    
    // Validar comprimento
    if (strlen($telefone) != 10 && strlen($telefone) != 11) {
        return false;
    }
    
    // Se não tiver código do país, adicionar 55 (Brasil)
    if (!str_starts_with($telefone, '55')) {
        $telefone = '55' . $telefone;
    }
    
    return $telefone;
}

/**
 * Gerar link do WhatsApp Web
 */
function gerarLinkWhatsApp($telefone_formatado, $token, $nome) {
    $mensagem = "🔐 *Baratão Assados - Recuperar Senha*\n\n";
    $mensagem .= "Olá $nome! 👋\n\n";
    $mensagem .= "Seu código de recuperação é:\n\n";
    $mensagem .= "*" . $token . "*\n\n";
    $mensagem .= "⏰ Este código expira em 10 minutos\n\n";
    $mensagem .= "Não compartilhe este código com ninguém!";
    
    $mensagem_encoded = urlencode($mensagem);
    return "https://web.whatsapp.com/send?phone={$telefone_formatado}&text={$mensagem_encoded}";
}

/**
 * Criar token no banco de dados
 */
function criarTokenReset($pdo, $usuario_id, $cpf, $token, $telefone) {
    try {
        $expira = date('Y-m-d H:i:s', strtotime('+10 minutes'));
        
        $stmt = $pdo->prepare("
            INSERT INTO reset_tokens 
            (usuario_id, cpf, token, telefone, data_expira, enviado)
            VALUES (?, ?, ?, ?, ?, 1)
        ");
        
        $stmt->execute([$usuario_id, $cpf, $token, $telefone, $expira]);
        return true;
        
    } catch (PDOException $e) {
        error_log('❌ Erro ao criar token: ' . $e->getMessage());
        return false;
    }
}

/**
 * Validar token
 */
function validarToken($pdo, $token) {
    try {
        $stmt = $pdo->prepare("
            SELECT id, usuario_id, cpf, telefone, utilizado 
            FROM reset_tokens
            WHERE token = ? 
            AND data_expira > NOW()
            AND utilizado = 0
            LIMIT 1
        ");
        
        $stmt->execute([$token]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        error_log('❌ Erro ao validar token: ' . $e->getMessage());
        return false;
    }
}

/**
 * Resetar senha
 */
function resetarSenha($pdo, $token, $nova_senha) {
    try {
        // Validar token
        $tokenData = validarToken($pdo, $token);
        
        if (!$tokenData) {
            return ['sucesso' => false, 'mensagem' => 'Token inválido ou expirado'];
        }
        
        // Hash da senha
        $senha_hash = password_hash($nova_senha, PASSWORD_BCRYPT);
        
        // Atualizar senha
        $stmt = $pdo->prepare("UPDATE usuarios SET senha = ? WHERE id = ?");
        $stmt->execute([$senha_hash, $tokenData['usuario_id']]);
        
        // Marcar token como utilizado
        $stmt = $pdo->prepare("UPDATE reset_tokens SET utilizado = 1 WHERE id = ?");
        $stmt->execute([$tokenData['id']]);
        
        return ['sucesso' => true, 'mensagem' => 'Senha alterada com sucesso'];
        
    } catch (PDOException $e) {
        error_log('❌ Erro ao resetar senha: ' . $e->getMessage());
        return ['sucesso' => false, 'mensagem' => 'Erro ao resetar senha'];
    }
}

?>