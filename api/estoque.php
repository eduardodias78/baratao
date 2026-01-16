<?php
/**
 * API DE ESTOQUE DO DIA
 * Versão: 7.0 (Lógica Híbrida: Cards por Variação (UN) ou Produto Único (KG))
 */
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../includes/auth.php';

if (!estaAutenticado()) {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Não autenticado']);
    exit;
}

$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'listar_categorias':
            $stmt = $pdo->query("
                SELECT DISTINCT g.nome 
                FROM grupos g
                JOIN produtos p ON p.categoria = g.nome
                WHERE p.ativo = 1
                ORDER BY g.nome
            ");
            $categorias = $stmt->fetchAll(PDO::FETCH_COLUMN);
            echo json_encode(['sucesso' => true, 'dados' => $categorias]);
            break;

        case 'listar_produtos':
            $categoria = $_POST['categoria'] ?? '';
            $busca = $_POST['busca'] ?? '';

            /* 
               LÓGICA HÍBRIDA:
               1. Começamos pela tabela de VARIAÇÕES (v)
               2. Se produto for KG: Filtramos para pegar só a 1ª variação (evita duplicidade visual)
               3. Se produto NÃO for KG: Pegamos todas as variações (gera cards separados: Lata, 2L, etc)
            */
            $sql = "
                SELECT 
                    p.id as id_produto,
                    v.id as id_variacao, -- Este será o ID principal do Card agora
                    
                    -- Concatena nome se for variação relevante (ex: Coca-Cola 2L)
                    CASE 
                        WHEN p.unidade_medida = 'kg' THEN p.nome
                        WHEN v.nome_variacao = 'Unidade' OR v.nome_variacao = 'UN' THEN p.nome
                        ELSE CONCAT(p.nome, ' ', v.nome_variacao)
                    END as nome_exibicao,
                    
                    p.categoria, 
                    p.disponivel, 
                    p.controlar_estoque,
                    p.unidade_medida,
                    
                    COALESCE(e.quantidade_atual, 0) as estoque_atual,
                    COALESCE(e.quantidade_minima, 0) as estoque_minimo

                FROM produtos_variacoes v
                JOIN produtos p ON v.id_produto = p.id
                LEFT JOIN estoque e ON v.id = e.id_variacao
                WHERE p.ativo = 1
            ";

            // APLICA A REGRA DE NEGÓCIO (KG vs UN)
            $sql .= " AND (
                (p.unidade_medida <> 'kg') -- Traz TODAS as variações se não for KG
                OR 
                (p.unidade_medida = 'kg' AND v.id = (
                    SELECT v2.id FROM produtos_variacoes v2 
                    WHERE v2.id_produto = p.id 
                    ORDER BY v2.ordem ASC, v2.id ASC LIMIT 1
                )) -- Traz SÓ A PRIMEIRA se for KG
            )";

            $params = [];

            if ($categoria && $categoria !== 'all') {
                $sql .= " AND p.categoria = :cat";
                $params[':cat'] = $categoria;
            }

            if ($busca) {
                $sql .= " AND (p.nome LIKE :busca OR v.nome_variacao LIKE :busca)";
                $params[':busca'] = "%$busca%";
            }

            $sql .= " ORDER BY p.nome ASC, v.ordem ASC";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['sucesso' => true, 'dados' => $produtos]);
            break;

                case 'atualizar_qtd':
            $id_produto = filter_input(INPUT_POST, 'id_produto', FILTER_VALIDATE_INT);
            $id_variacao = filter_input(INPUT_POST, 'id_variacao', FILTER_VALIDATE_INT);
            $qtd = filter_input(INPUT_POST, 'qtd', FILTER_VALIDATE_FLOAT);

            if ($id_variacao && $qtd !== false) {
                // Verifica/Cria Estoque
                $check = $pdo->prepare("SELECT id FROM estoque WHERE id_variacao = :idv");
                $check->execute([':idv' => $id_variacao]);
                
                if ($check->rowCount() > 0) {
                    // Se já existe, atualiza SÓ a quantidade (mantém o mínimo que o usuário definiu antes)
                    $stmt = $pdo->prepare("UPDATE estoque SET quantidade_atual = :qtd, last_updated = NOW() WHERE id_variacao = :idv");
                    $stmt->execute([':qtd' => $qtd, ':idv' => $id_variacao]);
                } else {
                    // --- CORREÇÃO AQUI ---
                    // Se não existe, CRIA com a quantidade informada e FORÇA O MÍNIMO A SER 0
                    // Assim ele não pega o padrão '5' do banco de dados
                    $stmt = $pdo->prepare("INSERT INTO estoque (id_variacao, quantidade_atual, quantidade_minima, localizacao) VALUES (:idv, :qtd, 0, 'Loja')");
                    $stmt->execute([':idv' => $id_variacao, ':qtd' => $qtd]);
                }

                // Atualiza disponibilidade do produto pai
                $status = ($qtd > 0) ? 1 : 0;
                $stmt = $pdo->prepare("UPDATE produtos SET disponivel = :st WHERE id = :idp");
                $stmt->execute([':st' => $status, ':idp' => $id_produto]);

                echo json_encode(['sucesso' => true]);
            } else {
                echo json_encode(['sucesso' => false, 'mensagem' => 'Dados inválidos']);
            }
            break;

        case 'atualizar_minimo':
            // AGORA RECEBEMOS O ID DA VARIAÇÃO DIRETO (pois cada card é uma variação)
            $id_variacao = filter_input(INPUT_POST, 'id_variacao', FILTER_VALIDATE_INT);
            $minimo = filter_input(INPUT_POST, 'minimo', FILTER_VALIDATE_FLOAT);
    
            if ($id_variacao && $minimo !== false) {
                // Verifica/Cria Estoque
                $check = $pdo->prepare("SELECT id FROM estoque WHERE id_variacao = :idv");
                $check->execute([':idv' => $id_variacao]);

                if ($check->rowCount() > 0) {
                    $stmt = $pdo->prepare("UPDATE estoque SET quantidade_minima = :min WHERE id_variacao = :idv");
                    $stmt->execute([':min' => $minimo, ':idv' => $id_variacao]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO estoque (id_variacao, quantidade_minima, localizacao) VALUES (:idv, :min, 'Loja')");
                    $stmt->execute([':idv' => $id_variacao, ':min' => $minimo]);
                }
                echo json_encode(['sucesso' => true]);
            } else {
                echo json_encode(['sucesso' => false, 'mensagem' => 'Dados inválidos']);
            }
            break;

        case 'alternar_status':
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            $status = filter_input(INPUT_POST, 'status', FILTER_VALIDATE_INT);

            if ($id) {
                $stmt = $pdo->prepare("UPDATE produtos SET disponivel = :status WHERE id = :id");
                $stmt->execute([':status' => $status, ':id' => $id]);
                echo json_encode(['sucesso' => true]);
            } else {
                echo json_encode(['sucesso' => false, 'mensagem' => 'ID inválido']);
            }
            break;

        default:
            echo json_encode(['sucesso' => false, 'mensagem' => 'Ação inválida']);
    }

} catch (PDOException $e) {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Erro Banco: ' . $e->getMessage()]);
}