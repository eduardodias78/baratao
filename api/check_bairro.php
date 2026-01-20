<?php
// ARQUIVO: api/check_bairro.php
// Versão: 53.0 (Algoritmo de Ranking: Resolve "Centro" vs "Polocentro")

ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

// --- 1. NORMALIZAÇÃO (Limpeza Básica) ---
function normalizar($str) {
    $str = mb_strtolower($str, 'UTF-8');
    // Remove acentos
    $str = preg_replace(array("/(á|à|ã|â|ä)/","/(é|è|ê|ë)/","/(í|ì|î|ï)/","/(ó|ò|õ|ô|ö)/","/(ú|ù|û|ü)/","/(ç)/"), explode(" ","a e i o u c"), $str);
    // Remove caracteres especiais
    $str = preg_replace('/[^a-z0-9\s]/', '', $str);
    return trim($str);
}

// --- 2. CÁLCULO DE SCORE (A Mágica) ---
function calcularScore($bairroViaCep, $bairroBanco) {
    $s1 = normalizar($bairroViaCep); // ex: centro
    $s2 = normalizar($bairroBanco);  // ex: polocentro ou setor central

    // A. Match Exato (100 pontos)
    if ($s1 === $s2) return 100;

    // B. Match de Palavra Inteira (90 pontos)
    // Ex: "Centro" dentro de "Setor Centro" (palavra isolada)
    if (preg_match("/\b" . preg_quote($s1, '/') . "\b/", $s2)) return 90;

    // C. Similaridade de Texto (0 a 80 pontos)
    // Usa algoritmo nativo do PHP para ver quantos % das letras batem
    similar_text($s1, $s2, $percent);
    
    // PENALIDADE PARA SUFIXOS (O caso Polocentro)
    // Se s1 está dentro de s2, mas NÃO é palavra inteira (ex: polocentro), tira pontos
    if (strpos($s2, $s1) !== false && !preg_match("/\b" . preg_quote($s1, '/') . "\b/", $s2)) {
        $percent -= 20; // Penaliza "Polocentro"
    }

    // D. BÔNUS FONÉTICO PARA "CENTRO" -> "CENTRAL"
    // Se um é Centro e o outro tem Central, dá match alto
    if (($s1 == 'centro' && strpos($s2, 'central') !== false) || 
        ($s1 == 'central' && strpos($s2, 'centro') !== false)) {
        return 95;
    }

    return $percent;
}

try {
    $baseDir = dirname(__DIR__);
    $dbFile = $baseDir . '/config/database.php';

    if (!file_exists($dbFile)) throw new Exception("Configuração não encontrada.");
    require_once $dbFile;

    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    $bairroNome = isset($data['bairro']) ? trim($data['bairro']) : '';

    if (empty($bairroNome)) {
        echo json_encode(['sucesso' => false, 'erro' => 'Bairro vazio']);
        exit;
    }

    // --- PASSO 1: BUSCA EXATA NO SQL (Mais Rápida) ---
    $stmt = $pdo->prepare("SELECT id, nome_bairro AS bairro, valor_taxa AS taxa FROM taxas_entrega WHERE nome_bairro = :bairro LIMIT 1");
    $stmt->execute([':bairro' => $bairroNome]);
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

    // --- PASSO 2: RANKING DE SIMILARIDADE (Se não achou exato) ---
    if (!$resultado) {
        // Busca TODOS os bairros ativos
        $stmtTodos = $pdo->query("SELECT id, nome_bairro, valor_taxa FROM taxas_entrega WHERE ativo = 1");
        $todosBairros = $stmtTodos->fetchAll(PDO::FETCH_ASSOC);

        $melhorMatch = null;
        $maiorScore = 0;

        foreach ($todosBairros as $b) {
            $score = calcularScore($bairroNome, $b['nome_bairro']);

            // Debug (se quiser ver no console, descomente)
            // error_log("Comparando '$bairroNome' com '{$b['nome_bairro']}': Score $score");

            if ($score > $maiorScore) {
                $maiorScore = $score;
                $melhorMatch = $b;
            }
        }

        // Define um limite mínimo de confiança (ex: 65%)
        // Se o melhor score for muito baixo, assume que é um bairro novo mesmo
        if ($maiorScore >= 65 && $melhorMatch) {
            $resultado = [
                'id' => $melhorMatch['id'],
                'bairro' => $melhorMatch['nome_bairro'],
                'taxa' => $melhorMatch['valor_taxa']
            ];
        }
    }

    if ($resultado) {
        // ENCONTRADO
        echo json_encode([
            'sucesso' => true,
            'acao' => 'encontrado',
            'id' => $resultado['id'],
            'bairro' => $resultado['bairro'],
            'taxa' => $resultado['taxa']
        ]);
    } else {
        // CADASTRAR NOVO
        $stmtInsert = $pdo->prepare("INSERT INTO taxas_entrega (nome_bairro, valor_taxa, ativo) VALUES (:bairro, 0.00, 1)");
        if ($stmtInsert->execute([':bairro' => $bairroNome])) {
            echo json_encode([
                'sucesso' => true,
                'acao' => 'cadastrado',
                'id' => $pdo->lastInsertId(),
                'bairro' => $bairroNome,
                'taxa' => 0.00
            ]);
        } else {
            throw new Exception("Erro ao inserir.");
        }
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['sucesso' => false, 'erro' => $e->getMessage()]);
}