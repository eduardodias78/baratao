<?php
/**
 * API - GESTÃO DE SERVIÇOS E CONFIGURAÇÕES
 * Versão: 1.1 (Refinado)
 */
define('BASE_DIR', dirname(__DIR__));
require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/auth.php';

header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

if (!estaAutenticado()) {
    http_response_code(401);
    echo json_encode(['sucesso' => false, 'mensagem' => 'Não autorizado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $response = ['sucesso' => false, 'mensagem' => 'Erro desconhecido.'];

    try {
        $action = $_POST['action'];

        // 1. LISTAR SERVIÇOS
        if ($action === 'listar') {
            $busca = $_POST['busca'] ?? '';
            $termo = "%$busca%";
            
            $sql = "SELECT * FROM servicos WHERE nome LIKE ? ORDER BY nome";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$termo]);
            
            $response = ['sucesso' => true, 'dados' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
        }

        // 2. SALVAR SERVIÇO (Cria ou Edita)
        elseif ($action === 'salvar') {
            $id = $_POST['id'] ?? '';
            $nome = $_POST['nome'];
            $diasMarcados = $_POST['dias'] ?? [];
            
            $colunasDias = ['segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado', 'domingo', 'feriado'];
            $valores = [$nome];
            $sqlSet = [];
            
            foreach ($colunasDias as $dia) {
                $ativo = in_array($dia, $diasMarcados) ? 1 : 0;
                $sqlSet[] = "`$dia` = ?";
                $valores[] = $ativo;
            }

            if ($id) {
                $valores[] = $id;
                $sql = "UPDATE servicos SET nome = ?, " . implode(', ', $sqlSet) . " WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($valores);
                $msg = 'Serviço atualizado!';
            } else {
                $placeholders = implode(', ', array_fill(0, count($colunasDias), '?'));
                $colunasStr = implode('`, `', $colunasDias);
                $sql = "INSERT INTO servicos (nome, `$colunasStr`) VALUES (?, $placeholders)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($valores);
                $msg = 'Serviço criado!';
            }

            $response = ['sucesso' => true, 'mensagem' => $msg];
        }

        // 3. EXCLUIR SERVIÇO
        elseif ($action === 'excluir') {
            $id = $_POST['id'];
            
            $check = $pdo->prepare("SELECT COUNT(*) FROM produtos_servico WHERE id_servico = ?");
            $check->execute([$id]);
            if ($check->fetchColumn() > 0) {
                throw new Exception("Não é possível excluir este serviço pois existem produtos vinculados a ele.");
            }

            $stmt = $pdo->prepare("DELETE FROM servicos WHERE id = ?");
            $stmt->execute([$id]);
            $response = ['sucesso' => true, 'mensagem' => 'Serviço excluído!'];
        }

        // 4. OBTER DADOS DO RECESSO
        elseif ($action === 'obter_recesso') {
            $stmt = $pdo->query("SELECT * FROM configuracoes WHERE chave IN ('recesso_ativo', 'recesso_inicio', 'recesso_fim', 'recesso_mensagem')");
            $dados = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $dados[$row['chave']] = $row['valor'];
            }
            $response = ['sucesso' => true, 'dados' => $dados];
        }

        // 5. SALVAR RECESSO
        elseif ($action === 'salvar_recesso') {
            $ativo = $_POST['recesso_ativo'];
            $inicio = $_POST['recesso_inicio'];
            $fim = $_POST['recesso_fim'];
            $msg = $_POST['recesso_mensagem'];

            $pdo->beginTransaction();
            try {
                $sql = "INSERT INTO configuracoes (chave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)";
                $pdo->prepare($sql)->execute(['recesso_ativo', $ativo]);
                $pdo->prepare($sql)->execute(['recesso_inicio', $inicio]);
                $pdo->prepare($sql)->execute(['recesso_fim', $fim]);
                $pdo->prepare($sql)->execute(['recesso_mensagem', $msg]);
                
                $pdo->commit();
                $response = ['sucesso' => true, 'mensagem' => 'Configurações de recesso salvas!'];
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
        }

    } catch (Exception $e) {
        $response['mensagem'] = 'Erro: ' . $e->getMessage();
    }
    
    echo json_encode($response);
    exit;
}