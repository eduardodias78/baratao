<?php
/**
 * API - GESTÃO DE PRODUTOS
 * Versão: 20.3 - Completa (Edição Categoria + Travas de Segurança Originais)
 */
define('BASE_DIR', dirname(__DIR__));
require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/auth.php';
require_once BASE_DIR . '/includes/security.php'; // Adicionado para CSRF

header('Content-Type: application/json');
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $response = ['sucesso' => false, 'mensagem' => 'Erro desconhecido.'];

    try {
        $action = $_POST['action'];

        // --- 1. LISTAR PRODUTOS ---
        if ($action === 'listar') {
            $busca = $_POST['busca'] ?? '';
            $termo = "%$busca%";
            
            $sql = "
                SELECT p.*, 
                GROUP_CONCAT(DISTINCT s.nome SEPARATOR ', ') as servicos_nomes,
                (SELECT COUNT(*) FROM produtos_variacoes pv WHERE pv.id_produto = p.id) as qtd_variacoes
                FROM produtos p 
                LEFT JOIN produtos_servico ps ON p.id = ps.id_produto
                LEFT JOIN servicos s ON ps.id_servico = s.id
                WHERE (p.nome LIKE :b1 OR p.categoria LIKE :b2)
                GROUP BY p.id
                ORDER BY p.categoria, p.nome
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['b1' => $termo, 'b2' => $termo]);
            $response = ['sucesso' => true, 'dados' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
        }
        
        // --- 2. OBTER DETALHES ---
        elseif ($action === 'obter_detalhes') {
            $id = $_POST['id'];
            
            $stmtVar = $pdo->prepare("SELECT * FROM produtos_variacoes WHERE id_produto = ? ORDER BY ordem, nome_variacao");
            $stmtVar->execute([$id]);
            $variacoes = $stmtVar->fetchAll(PDO::FETCH_ASSOC);

            $stmtServ = $pdo->prepare("SELECT id_servico FROM produtos_servico WHERE id_produto = ?");
            $stmtServ->execute([$id]);
            $servicos = $stmtServ->fetchAll(PDO::FETCH_COLUMN);

            $response = ['sucesso' => true, 'dados' => ['variacoes' => $variacoes, 'servicos' => $servicos]];
        }

        // --- 3. SALVAR PRODUTO ---
        elseif ($action === 'salvar') {
            // CSRF Check
            if (!verificarTokenCSRF($_POST['csrf_token'] ?? '')) throw new Exception("Token inválido.");

            $id = $_POST['id'] ?? '';
            $nome = $_POST['nome'];
            $categoria = $_POST['categoria'];
            $preco = str_replace(',', '.', $_POST['preco']);
            $unidade = $_POST['unidade'];
            $ativo = $_POST['ativo'];
            $servicos = $_POST['servicos'] ?? [];
            $variacoes = isset($_POST['variacoes_json']) ? json_decode($_POST['variacoes_json'], true) : [];

            $pdo->beginTransaction();
            try {
                if ($id) {
                    $stmt = $pdo->prepare("UPDATE produtos SET nome=?, categoria=?, preco_venda=?, unidade_medida=?, ativo=? WHERE id=?");
                    $stmt->execute([$nome, $categoria, $preco, $unidade, $ativo, $id]);
                    $produto_id = $id;
                    $msg = 'Produto atualizado!';
                } else {
                    $stmt = $pdo->prepare("INSERT INTO produtos (nome, categoria, preco_venda, unidade_medida, ativo) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$nome, $categoria, $preco, $unidade, $ativo]);
                    $produto_id = $pdo->lastInsertId();
                    $msg = 'Produto criado!';
                }

                // Atualiza Serviços
                $pdo->prepare("DELETE FROM produtos_servico WHERE id_produto = ?")->execute([$produto_id]);
                if (!empty($servicos)) {
                    $stmtIns = $pdo->prepare("INSERT INTO produtos_servico (id_produto, id_servico) VALUES (?, ?)");
                    foreach ($servicos as $servico_id) $stmtIns->execute([$produto_id, $servico_id]);
                }

                // Atualiza Variações
                $pdo->prepare("DELETE FROM produtos_variacoes WHERE id_produto = ?")->execute([$produto_id]);
                if (!empty($variacoes)) {
                    $stmtVar = $pdo->prepare("INSERT INTO produtos_variacoes (id_produto, nome_variacao, fator_multiplicador, ordem) VALUES (?, ?, ?, ?)");
                    foreach ($variacoes as $v) {
                        if(!empty($v['nome'])) {
                            $fator = str_replace(',', '.', $v['fator']);
                            $ordem = intval($v['ordem']);
                            $stmtVar->execute([$produto_id, $v['nome'], $fator, $ordem]);
                        }
                    }
                }

                $pdo->commit();
                $response = ['sucesso' => true, 'mensagem' => $msg];

            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
        }

        // --- 4. EXCLUIR PRODUTO (Com verificação de Pedidos) ---
        elseif ($action === 'excluir') {
            if (!verificarTokenCSRF($_POST['csrf_token'] ?? '')) throw new Exception("Token inválido.");
            
            $id = $_POST['id'];

            // TRAVA DE SEGURANÇA ORIGINAL: Verifica se já foi vendido
            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM itens_pedido WHERE id_produto = ?");
            $stmtCheck->execute([$id]);
            
            if ($stmtCheck->fetchColumn() > 0) {
                throw new Exception('Não é possível excluir este produto pois ele já possui pedidos vinculados. Tente inativá-lo.');
            }

            $pdo->beginTransaction();
            try {
                $pdo->prepare("DELETE FROM produtos_variacoes WHERE id_produto = ?")->execute([$id]);
                $pdo->prepare("DELETE FROM produtos_servico WHERE id_produto = ?")->execute([$id]);
                $stmt = $pdo->prepare("DELETE FROM produtos WHERE id = ?");
                $stmt->execute([$id]);
                
                $pdo->commit();
                $response = ['sucesso' => true, 'mensagem' => 'Produto excluído com sucesso!'];
            } catch (PDOException $e) {
                $pdo->rollBack();
                throw $e;
            }
        }

        // --- 5. LISTAS AUXILIARES ---
        elseif ($action === 'listar_servicos_disponiveis') {
            $stmt = $pdo->query("SELECT id, nome FROM servicos ORDER BY nome");
            $response = ['sucesso' => true, 'dados' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
        }
        
        // --- 6. LISTAR CATEGORIAS (GRUPOS) ---
        elseif ($action === 'listar_grupos') {
            $stmt = $pdo->query("SELECT * FROM grupos ORDER BY nome");
            $response = ['sucesso' => true, 'dados' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
        }
        
        // --- 7. SALVAR CATEGORIA (NOVO: Cria ou Edita) ---
        elseif ($action === 'salvar_grupo') {
            if (!verificarTokenCSRF($_POST['csrf_token'] ?? '')) throw new Exception("Token inválido.");

            $id = $_POST['id_grupo'] ?? ''; // ID opcional para edição
            $nome = trim($_POST['nome_grupo']);
            
            if (empty($nome)) throw new Exception("Nome da categoria é obrigatório.");

            $pdo->beginTransaction();
            try {
                if ($id) {
                    // EDIÇÃO
                    // 1. Busca nome antigo
                    $stmtOld = $pdo->prepare("SELECT nome FROM grupos WHERE id = ?");
                    $stmtOld->execute([$id]);
                    $nomeAntigo = $stmtOld->fetchColumn();

                    // 2. Atualiza Grupo
                    $stmt = $pdo->prepare("UPDATE grupos SET nome = ? WHERE id = ?");
                    $stmt->execute([$nome, $id]);

                    // 3. Atualiza Produtos (Cascata Manual para manter integridade)
                    if ($nomeAntigo && $nomeAntigo !== $nome) {
                        $stmtProd = $pdo->prepare("UPDATE produtos SET categoria = ? WHERE categoria = ?");
                        $stmtProd->execute([$nome, $nomeAntigo]);
                    }
                    $msg = 'Categoria atualizada com sucesso!';
                } else {
                    // CRIAÇÃO
                    // Verifica duplicidade apenas na criação
                    $check = $pdo->prepare("SELECT id FROM grupos WHERE nome = ?");
                    $check->execute([$nome]);
                    if($check->rowCount() > 0) throw new Exception("Esta categoria já existe!");
                    
                    $stmt = $pdo->prepare("INSERT INTO grupos (nome) VALUES (?)");
                    $stmt->execute([$nome]);
                    $msg = 'Categoria criada com sucesso!';
                }
                
                $pdo->commit();
                $response = ['sucesso' => true, 'mensagem' => $msg];
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
        }

        // --- 8. EXCLUIR CATEGORIA (Com Verificação de Produtos) ---
        elseif ($action === 'excluir_grupo') {
            if (!verificarTokenCSRF($_POST['csrf_token'] ?? '')) throw new Exception("Token inválido.");

            $id = $_POST['id'];
            
            // Busca o nome para verificar vínculo nos produtos
            $stmt = $pdo->prepare("SELECT nome FROM grupos WHERE id = ?");
            $stmt->execute([$id]);
            $grupo = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$grupo) throw new Exception("Categoria não encontrada.");

            // TRAVA DE SEGURANÇA: Verifica se tem produtos nesta categoria
            $check = $pdo->prepare("SELECT COUNT(*) FROM produtos WHERE categoria = ?");
            $check->execute([$grupo['nome']]);
            
            if ($check->fetchColumn() > 0) {
                throw new Exception("Não é possível excluir a categoria '{$grupo['nome']}' pois existem produtos vinculados a ela.");
            }

            $stmtDel = $pdo->prepare("DELETE FROM grupos WHERE id = ?");
            $stmtDel->execute([$id]);

            $response = ['sucesso' => true, 'mensagem' => 'Categoria excluída com sucesso!'];
        }

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $response['mensagem'] = 'Erro: ' . $e->getMessage();
    }
    
    echo json_encode($response);
    exit;
}
?>