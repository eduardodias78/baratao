<?php
/**
 * Funções para Reset de Senha (Completo)
 * Arquivo: includes/reset-senha-functions.php
 * Versão: 23.0 - Com função resetarSenha()
 */

require_once __DIR__ . '/config_empresa.php';
require_once __DIR__ . '/WhatsAppService.php';

/**
 * Gera um token numérico de 6 dígitos
 */
function gerarToken() {
    return str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

/**
 * Valida e formata o telefone para o padrão 55 + DDD + Numero
 */
function validarNumero($telefone) {
    $telefone = preg_replace('/[^0-9]/', '', $telefone);
    if (empty($telefone)) return false;
    
    // Adiciona 55 se for número BR (10 ou 11 dígitos)
    if (strlen($telefone) >= 10 && strlen($telefone) <= 11) {
        $telefone = '55' . $telefone;
    }
    return $telefone;
}

/**
 * Envia o token (Tenta API -> Fallback para Link)
 */
function enviarTokenRecuperacao($telefone, $token, $nomeUsuario) {
    global $empresaConfig;
    $nomeEmpresa = $empresaConfig['nome'] ?? 'Sistema';

    $mensagem  = "🔐 *{$nomeEmpresa} - Recuperar Senha*\n\n";
    $mensagem .= "Olá {$nomeUsuario}! 👋\n\n";
    $mensagem .= "Seu código de recuperação é:\n\n";
    $mensagem .= "*" . $token . "*\n\n";
    $mensagem .= "⏰ Válido por 1 hora.\n\n";
    $mensagem .= "Não compartilhe este código.";

    // 1. Tenta enviar via API (Automático)
    $zapService = new WhatsAppService();
    $envioAutomatico = $zapService->enviarMensagem($telefone, $mensagem);

    if ($envioAutomatico) {
        return [
            'tipo' => 'automatico',
            'sucesso' => true,
            'mensagem' => 'Código enviado para seu WhatsApp!'
        ];
    }

    // 2. Fallback: Gera Link (Manual)
    $mensagem_encoded = urlencode($mensagem);
    $link = "https://wa.me/{$telefone}?text={$mensagem_encoded}";

    return [
        'tipo' => 'manual',
        'sucesso' => true,
        'mensagem' => 'Clique abaixo para receber o código.',
        'link' => $link
    ];
}

/**
 * Cria o token no banco de dados
 */
function criarTokenReset($pdo, $usuario_id, $cpf, $token, $telefone) {
    try {
        // Limpa tokens antigos
        $pdo->prepare("DELETE FROM reset_tokens WHERE usuario_id = ?")->execute([$usuario_id]);
        
        $expira = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        $stmt = $pdo->prepare("INSERT INTO reset_tokens (usuario_id, cpf, token, telefone, data_expira, enviado) VALUES (?, ?, ?, ?, ?, 1)");
        $stmt->execute([$usuario_id, $cpf, $token, $telefone, $expira]);
        return true;
    } catch (PDOException $e) {
        error_log('Erro criarTokenReset: ' . $e->getMessage());
        return false;
    }
}

/**
 * Valida se o token existe e não expirou
 */
function validarToken($pdo, $token) {
    try {
        $stmt = $pdo->prepare("SELECT id, usuario_id, cpf, telefone FROM reset_tokens WHERE token = ? AND data_expira > NOW() AND utilizado = 0 LIMIT 1");
        $stmt->execute([$token]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) { return false; }
}

/**
 * CRÍTICO: Função que efetivamente troca a senha no banco
 * (Esta era a função que estava faltando!)
 */
function resetarSenha($pdo, $token, $nova_senha) {
    try {
        // 1. Valida token novamente por segurança
        $tokenData = validarToken($pdo, $token);
        
        if (!$tokenData) {
            return ['sucesso' => false, 'mensagem' => 'Token inválido ou expirado.'];
        }
        
        // 2. Hash da senha (Segurança)
        $senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
        
        // 3. Inicia Transação
        $pdo->beginTransaction();

        // 4. Atualiza senha do usuário
        $stmt = $pdo->prepare("UPDATE usuarios SET senha = ? WHERE id = ?");
        $stmt->execute([$senha_hash, $tokenData['usuario_id']]);
        
        // 5. Marca token como utilizado
        $stmt = $pdo->prepare("UPDATE reset_tokens SET utilizado = 1 WHERE id = ?");
        $stmt->execute([$tokenData['id']]);

        $pdo->commit();
        
        return ['sucesso' => true, 'mensagem' => 'Senha alterada com sucesso!'];
        
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('❌ Erro ao resetar senha: ' . $e->getMessage());
        return ['sucesso' => false, 'mensagem' => 'Erro interno ao salvar senha.'];
    }
}
?>