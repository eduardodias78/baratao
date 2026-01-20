<?php
/**
 * API - DADOS DO CARDÁPIO
 * Arquivo: api/cardapio.php
 * Responsável por buscar e estruturar todos os dados para o Cardápio.
 */

// Se este arquivo for chamado diretamente via URL, define o BASE_DIR
if (!defined('BASE_DIR')) {
    define('BASE_DIR', dirname(__DIR__));
}

require_once BASE_DIR . '/config/database.php';
require_once BASE_DIR . '/includes/config_empresa.php'; 

// Configurações
date_default_timezone_set('America/Sao_Paulo');

// 1. Dados da Empresa
$nomeEmpresa = !empty($empresaConfig['nome']) ? $empresaConfig['nome'] : 'Cardápio Digital';
$telefoneEmpresa = !empty($empresaConfig['telefone']) ? $empresaConfig['telefone'] : '5500000000000';
$logoEmpresa = !empty($empresaConfig['logo']) ? $empresaConfig['logo'] : '';

$telefoneEmpresa = preg_replace('/[^0-9]/', '', $telefoneEmpresa);
if (strlen($telefoneEmpresa) <= 11) $telefoneEmpresa = '55' . $telefoneEmpresa;

// 2. Lógica de Horários
$hoje = date('Y-m-d');
$dia = (int)date('d');
$mes = (int)date('m');
$ano = (int)date('Y');
$horaAgora = date('H:i:s');
$diasSemanaMap = [0 => 'domingo', 1 => 'segunda', 2 => 'terça', 3 => 'quarta', 4 => 'quinta', 5 => 'sexta', 6 => 'sábado'];
$diaSemanaColuna = $diasSemanaMap[date('w')];

$lojaAberta = false;
$nomeServico = '';
$menuData = [];

try {
    // Verifica Feriado
    $stmtFeriado = $pdo->prepare("SELECT count(*) FROM feriado WHERE nr_dia = :d AND nr_mes = :m AND (nr_ano = 0 OR nr_ano = :a)");
    $stmtFeriado->execute([':d' => $dia, ':m' => $mes, ':a' => $ano]);
    $isFeriado = $stmtFeriado->fetchColumn() > 0;
    
    $colunaDia = $isFeriado ? 'feriado' : $diaSemanaColuna;
    
    // Busca Serviço Ativo
    $stmtServico = $pdo->prepare("
        SELECT s.id, s.nome, sh.hora_inicio, sh.hora_termino 
        FROM servicos s 
        JOIN servicos_horario sh ON s.id = sh.id_servico 
        WHERE s.$colunaDia = 1 
        AND :hora BETWEEN sh.hora_inicio AND sh.hora_termino 
        LIMIT 1
    ");
    $stmtServico->execute([':hora' => $horaAgora]);
    $servicoAtual = $stmtServico->fetch(PDO::FETCH_ASSOC);

    $idServicoAtivo = 0;

    if ($servicoAtual) {
        $lojaAberta = true;
        $nomeServico = $servicoAtual['nome'];
        $idServicoAtivo = $servicoAtual['id'];
    }

    // 3. Busca Produtos
    $sqlProdutos = "
        SELECT 
            p.id AS prod_id, p.nome, p.categoria, p.preco_venda AS preco_base, 
            v.id AS var_id, v.nome_variacao, v.fator_multiplicador, v.ordem 
        FROM produtos p 
        JOIN produtos_variacoes v ON p.id = v.id_produto
    ";

    if ($lojaAberta) {
        $sqlProdutos .= " JOIN produtos_servico ps ON p.id = ps.id_produto WHERE p.ativo = 1 AND ps.id_servico = :id_servico ";
    } else {
        $sqlProdutos .= " WHERE p.ativo = 1 ";
    }
    
    $sqlProdutos .= " ORDER BY p.categoria, p.nome, v.ordem";

    $stmtProd = $pdo->prepare($sqlProdutos);
    
    if ($lojaAberta) {
        $stmtProd->execute([':id_servico' => $idServicoAtivo]);
    } else {
        $stmtProd->execute();
    }
    
    $rawProducts = $stmtProd->fetchAll(PDO::FETCH_ASSOC);

    // 4. Organiza Array
    foreach ($rawProducts as $row) {
        $catKey = strtolower(str_replace(' ', '-', $row['categoria']));
        $prodId = $row['prod_id'];
        
        if (!isset($menuData[$catKey])) {
            $menuData[$catKey] = [];
        }
        
        $found = false;
        foreach ($menuData[$catKey] as &$prod) {
            if ($prod['id'] == $prodId) {
                $prod['options'][] = [
                    'id' => $row['var_id'], 
                    'description' => $row['nome_variacao'], 
                    'price' => (float)$row['preco_base'] * (float)$row['fator_multiplicador']
                ];
                $found = true; 
                break;
            }
        }
        unset($prod);

        if (!$found) {
            $menuData[$catKey][] = [
                'id' => $prodId, 
                'name' => $row['nome'], 
                'category' => $row['categoria'], 
                'options' => [[
                    'id' => $row['var_id'], 
                    'description' => $row['nome_variacao'], 
                    'price' => (float)$row['preco_base'] * (float)$row['fator_multiplicador']
                ]]
            ];
        }
    }

} catch (Exception $e) {
    error_log("[API_CARDAPIO] Erro: " . $e->getMessage());
}

// Retorna os dados
return [
    'nomeEmpresa' => $nomeEmpresa,
    'telefoneEmpresa' => $telefoneEmpresa,
    'logoEmpresa' => $logoEmpresa,
    'menuData' => $menuData,
    'lojaAberta' => $lojaAberta,
    'nomeServico' => $nomeServico
];
?>