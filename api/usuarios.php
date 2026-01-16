<?php
/**
 * API DE GESTÃO DE USUÁRIOS
 * Versão: 2.2 (Completa, Comentada e Blindada)
 * Responsável pelo CRUD completo da tabela 'usuarios'
 */

// ============================================================================
// 1. CONFIGURAÇÃO DE AMBIENTE E TRATAMENTO DE ERROS
// ============================================================================

// Desativa exibição de erros na tela para não quebrar o JSON
// Os erros serão gravados no log do servidor (error_log)
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Inicia o buffer de saída. Isso "segura" qualquer conteúdo que seria impresso
// na tela (como espaços em branco ou warnings) até que a gente decida enviar.
ob_start();

define('BASE_DIR', dirname(__DIR__));

try {
    // ========================================================================
    // 2. INCLUDES E CONEXÃO
    // ========================================================================
    
    require_once BASE_DIR . '/config/database.php';
    require_once BASE_DIR . '/includes/auth.php';

    // Limpa o buffer de saída. Se os arquivos acima geraram algum espaço em branco
    // ou warning, eles são descartados aqui para garantir um JSON limpo.
    ob_clean(); 

    // Define o cabeçalho como JSON
    header('Content-Type: application/json');

    // ========================================================================
    // 3. VERIFICAÇÃO DE SEGURANÇA E PERMISSÕES
    // ========================================================================

    if (!estaAutenticado()) {
        throw new Exception('Acesso não autorizado. Faça login novamente.');
    }

    $usuarioLogado = obterUsuarioAutenticado($pdo);
    
    // Apenas Funcionários e Admins podem acessar essa API
    if (!in_array($usuarioLogado['tipo'], ['Funcionario', 'Admin'])) {
        throw new Exception('Permissão negada. Você não tem acesso a este recurso.');
    }

    // Captura o método e a ação da requisição
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? $_POST['action'] ?? '';

    // ========================================================================
    // 4. ROTAS DA API
    // ========================================================================

    // ------------------------------------------------------------------------
    // ROTA: LISTAR USUÁRIOS (GET)
    // ------------------------------------------------------------------------
    if ($method === 'GET' && $action === 'listar') {
        // Seleciona todos os campos necessários para a listagem e edição
        $sql = "SELECT 
                    id, nome, email, cpf, tipo, 
                    data_nascimento, telefone, endereco, ponto_referencia, 
                    ativo, ultimo_acesso, created_at 
                FROM usuarios 
                ORDER BY nome ASC";
        
        $stmt = $pdo->query($sql);
        $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Processamento dos dados antes de enviar
        foreach ($usuarios as &$u) {
            // Tratamento de Data de Nascimento (Evita erro com 0000-00-00)
            if ($u['data_nascimento'] === '0000-00-00' || empty($u['data_nascimento'])) {
                $u['data_nascimento'] = ''; // Envia vazio para o input date do HTML
            }

            // Formatação amigável da data de último acesso
            $u['ultimo_acesso_fmt'] = $u['ultimo_acesso'] ? date('d/m/Y H:i', strtotime($u['ultimo_acesso'])) : 'Nunca';
            
            // Garante que campos nulos venham como string vazia (evita null no JS)
            $u['telefone'] = $u['telefone'] ?? '';
            $u['endereco'] = $u['endereco'] ?? '';
            $u['ponto_referencia'] = $u['ponto_referencia'] ?? '';
            $u['email'] = $u['email'] ?? '';
            $u['cpf'] = $u['cpf'] ?? '';
        }

        echo json_encode(['sucesso' => true, 'dados' => $usuarios]);
        exit;
    }

    // ------------------------------------------------------------------------
    // ROTA: SALVAR USUÁRIO (POST - CRIAR OU EDITAR)
    // ------------------------------------------------------------------------
    if ($method === 'POST' && $action === 'salvar') {
        $id = $_POST['id'] ?? '';
        
        // Sanitização básica
        $nome = trim($_POST['nome']);
        $email = trim($_POST['email']);
        $cpf = preg_replace('/[^0-9]/', '', $_POST['cpf']); // Remove formatação do CPF
        $tipo = $_POST['tipo'];
        $ativo = $_POST['ativo'];
        
        // Tratamento de campos opcionais (converte vazio para NULL para o banco)
        $data_nascimento = !empty($_POST['data_nascimento']) ? $_POST['data_nascimento'] : NULL;
        $telefone = !empty($_POST['telefone']) ? $_POST['telefone'] : NULL;
        $endereco = !empty($_POST['endereco']) ? $_POST['endereco'] : NULL;
        $ponto_referencia = !empty($_POST['ponto_referencia']) ? $_POST['ponto_referencia'] : NULL;

        // Validações Obrigatórias
        if (empty($nome)) throw new Exception("O nome é obrigatório.");
        
        // Se email vier vazio, salva como NULL (banco permite, mas tem índice UNIQUE)
        if (empty($email)) $email = NULL;

        // --- MODO: CRIAÇÃO (INSERT) ---
        if (empty($id)) {
            $senha = $_POST['senha'] ?? '';
            $confirma = $_POST['confirma_senha'] ?? '';

            if (empty($senha)) throw new Exception("A senha é obrigatória para novos usuários.");
            if ($senha !== $confirma) throw new Exception("As senhas não conferem.");

            // Verifica duplicidade de CPF
            if (!empty($cpf)) {
                $stmtCheck = $pdo->prepare("SELECT id FROM usuarios WHERE cpf = ?");
                $stmtCheck->execute([$cpf]);
                if ($stmtCheck->rowCount() > 0) throw new Exception("Este CPF já está cadastrado.");
            }

            // Verifica duplicidade de Email
            if ($email) {
                $stmtCheck = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
                $stmtCheck->execute([$email]);
                if ($stmtCheck->rowCount() > 0) throw new Exception("Este email já está cadastrado.");
            }

            // Gera o hash seguro da senha
            $hash = password_hash($senha, PASSWORD_DEFAULT);

            $sql = "INSERT INTO usuarios (
                        nome, email, cpf, tipo, data_nascimento, telefone, 
                        endereco, ponto_referencia, ativo, senha, data_criacao, created_at
                    ) VALUES (
                        ?, ?, ?, ?, ?, ?, 
                        ?, ?, ?, ?, NOW(), NOW()
                    )";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $nome, $email, $cpf, $tipo, $data_nascimento, $telefone, 
                $endereco, $ponto_referencia, $ativo, $hash
            ]);
            
            echo json_encode(['sucesso' => true, 'mensagem' => 'Usuário criado com sucesso!']);

        } 
        // --- MODO: EDIÇÃO (UPDATE) ---
        else {
            // Verifica duplicidade de CPF (excluindo o próprio usuário)
            if (!empty($cpf)) {
                $stmtCheck = $pdo->prepare("SELECT id FROM usuarios WHERE cpf = ? AND id != ?");
                $stmtCheck->execute([$cpf, $id]);
                if ($stmtCheck->rowCount() > 0) throw new Exception("Este CPF já está em uso por outro usuário.");
            }

            // Verifica duplicidade de Email (excluindo o próprio usuário)
            if ($email) {
                $stmtCheck = $pdo->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ?");
                $stmtCheck->execute([$email, $id]);
                if ($stmtCheck->rowCount() > 0) throw new Exception("Este email já está em uso por outro usuário.");
            }

            $sql = "UPDATE usuarios SET 
                        nome = ?, 
                        email = ?, 
                        cpf = ?, 
                        tipo = ?, 
                        data_nascimento = ?, 
                        telefone = ?, 
                        endereco = ?, 
                        ponto_referencia = ?, 
                        ativo = ?, 
                        updated_at = NOW() 
                    WHERE id = ?";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $nome, $email, $cpf, $tipo, $data_nascimento, $telefone, 
                $endereco, $ponto_referencia, $ativo, $id
            ]);

            echo json_encode(['sucesso' => true, 'mensagem' => 'Usuário atualizado com sucesso!']);
        }
        exit;
    }

    // ------------------------------------------------------------------------
    // ROTA: RESETAR SENHA (POST - ADMIN)
    // ------------------------------------------------------------------------
    if ($method === 'POST' && $action === 'reset_senha_admin') {
        if ($usuarioLogado['tipo'] !== 'Admin') {
            throw new Exception("Apenas administradores podem redefinir senhas.");
        }

        $id = $_POST['user_id_reset'];
        $novaSenha = $_POST['nova_senha'];
        
        if (empty($novaSenha) || strlen($novaSenha) < 6) {
            throw new Exception("A senha deve ter no mínimo 6 caracteres.");
        }

        $hash = password_hash($novaSenha, PASSWORD_DEFAULT);

        $sql = "UPDATE usuarios SET senha = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$hash, $id]);

        echo json_encode(['sucesso' => true, 'mensagem' => 'Senha alterada com sucesso!']);
        exit;
    }

    // ------------------------------------------------------------------------
    // ROTA: EXCLUIR USUÁRIO (POST - ADMIN)
    // ------------------------------------------------------------------------
    if ($method === 'POST' && $action === 'excluir') {
        if ($usuarioLogado['tipo'] !== 'Admin') {
            throw new Exception("Apenas administradores podem excluir usuários.");
        }

        $id = $_POST['id'];
        
        // Impede que o usuário exclua a si mesmo
        if ($id == $usuarioLogado['id']) {
            throw new Exception("Você não pode excluir seu próprio usuário.");
        }

        $sql = "DELETE FROM usuarios WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);

        echo json_encode(['sucesso' => true, 'mensagem' => 'Usuário excluído com sucesso!']);
        exit;
    }

} catch (Exception $e) {
    // Se ocorrer qualquer erro durante o processo:
    // 1. Limpa o buffer de saída (descarta HTML parcial)
    // 2. Retorna um JSON com a mensagem de erro
    ob_clean();
    echo json_encode(['sucesso' => false, 'mensagem' => $e->getMessage()]);
}
?>