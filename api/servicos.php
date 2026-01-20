<?php
/**
 * API - GESTÃO DE SERVIÇOS E CONFIGURAÇÕES
 * Versão: 20.3 (Original Refinado + Horários + CSRF)
 */
define('BASE_DIR', dirname(__DIR__));
require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/auth.php';
require_once BASE_DIR . '/includes/security.php'; // Adicionado para CSRF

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
            
            // ALTERAÇÃO: JOIN com servicos_horario para trazer hora_inicio e hora_termino
            $sql = "SELECT s.*, sh.hora_inicio, sh.hora_termino 
                    FROM servicos s
                    LEFT JOIN servicos_horario sh ON s.id = sh.id_servico
                    WHERE s.nome LIKE ? 
                    ORDER BY s.nome";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$termo]);
            
            $response = ['sucesso' => true, 'dados' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
        }

        // 2. SALVAR SERVIÇO (Cria ou Edita)
        elseif ($action === 'salvar') {
            // Validação CSRF (Segurança 20.0)
            if (!verificarTokenCSRF($_POST['csrf_token'] ?? '')) {
                throw new Exception("Token de segurança inválido. Atualize a página.");
            }

            $id = $_POST['id'] ?? '';
            $nome = $_POST['nome'];
            $diasMarcados = $_POST['dias'] ?? [];
            
            // Novos campos de horário
            $horaInicio = $_POST['hora_inicio'] ?? '00:00';
            $horaTermino = $_POST['hora_termino'] ?? '23:59';
            
            $colunasDias = ['segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado', 'domingo', 'feriado'];
            $valores = [$nome];
            $sqlSet = [];
            
            foreach ($colunasDias as $dia) {
                $ativo = in_array($dia, $diasMarcados) ? 1 : 0;
                $sqlSet[] = "`$dia` = ?";
                $valores[] = $ativo;
            }

            $pdo->beginTransaction(); // Inicia transação para garantir integridade

            try {
                if ($id) {
                    // UPDATE SERVICO
                    $valores[] = $id;
                    $sql = "UPDATE servicos SET nome = ?, " . implode(', ', $sqlSet) . " WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($valores);
                    $servicoId = $id;
                    $msg = 'Serviço atualizado!';
                } else {
                    // INSERT SERVICO
                    $placeholders = implode(', ', array_fill(0, count($colunasDias), '?'));
                    $colunasStr = implode('`, `', $colunasDias);
                    $sql = "INSERT INTO servicos (nome, `$colunasStr`) VALUES (?, $placeholders)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($valores);
                    $servicoId = $pdo->lastInsertId();
                    $msg = 'Serviço criado!';
                }

                // SALVAR HORÁRIO (Lógica Upsert Simples: Apaga anterior e insere novo)
                // Isso evita conflitos e garante que sempre tenha 1 registro por serviço
                $pdo->prepare("DELETE FROM servicos_horario WHERE id_servico = ?")->execute([$servicoId]);
                
                $stmtHorario = $pdo->prepare("INSERT INTO servicos_horario (id_servico, hora_inicio, hora_termino) VALUES (?, ?, ?)");
                $stmtHorario->execute([$servicoId, $horaInicio, $horaTermino]);

                $pdo->commit();
                $response = ['sucesso' => true, 'mensagem' => $msg];

            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
        }

        // 3. EXCLUIR SERVIÇO
        elseif ($action === 'excluir') {
            // Validação CSRF
            if (!verificarTokenCSRF($_POST['csrf_token'] ?? '')) throw new Exception("Token inválido.");

            $id = $_POST['id'];
            
            $check = $pdo->prepare("SELECT COUNT(*) FROM produtos_servico WHERE id_servico = ?");
            $check->execute([$id]);
            if ($check->fetchColumn() > 0) {
                throw new Exception("Não é possível excluir este serviço pois existem produtos vinculados a ele.");
            }

            $pdo->beginTransaction();
            try {
                // Remove horário primeiro (FK)
                $pdo->prepare("DELETE FROM servicos_horario WHERE id_servico = ?")->execute([$id]);
                // Remove serviço
                $stmt = $pdo->prepare("DELETE FROM servicos WHERE id = ?");
                $stmt->execute([$id]);
                
                $pdo->commit();
                $response = ['sucesso' => true, 'mensagem' => 'Serviço excluído!'];
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
        }

        // 4. OBTER DADOS DO RECESSO (Mantido Original)
        elseif ($action === 'obter_recesso') {
            $stmt = $pdo->query("SELECT * FROM configuracoes WHERE chave IN ('recesso_ativo', 'recesso_inicio', 'recesso_fim', 'recesso_mensagem')");
            $dados = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $dados[$row['chave']] = $row['valor'];
            }
            $response = ['sucesso' => true, 'dados' => $dados];
        }

        // 5. SALVAR RECESSO (Mantido Original + CSRF)
        elseif ($action === 'salvar_recesso') {
            if (!verificarTokenCSRF($_POST['csrf_token'] ?? '')) throw new Exception("Token inválido.");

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
?>