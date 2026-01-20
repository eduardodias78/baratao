<?php
/**
 * API INDEX (HOME) - VERSÃO 20.24
 * Lógica: Sincronizada 100% com api/cardapio.php para garantir status correto
 */

if (!defined('BASE_DIR')) define('BASE_DIR', dirname(__DIR__));
require_once BASE_DIR . '/config/database.php';

// 1. Configurações de Tempo
date_default_timezone_set('America/Sao_Paulo');
$hoje = date('Y-m-d');
$dia = (int)date('d');
$mes = (int)date('m');
$ano = (int)date('Y');
$horaAgora = date('H:i:s');

// Mapeamento de dias para colunas do banco (igual ao cardápio)
$diasSemanaMap = [0 => 'domingo', 1 => 'segunda', 2 => 'terça', 3 => 'quarta', 4 => 'quinta', 5 => 'sexta', 6 => 'sábado'];
$diaSemanaColuna = $diasSemanaMap[date('w')];

// Inicializa Variáveis
$empresa = [
    'nome' => 'Sistema', 'logo' => '', 'telefone' => '', 'whatsapp' => '', 
    'instagram' => '', 'facebook' => '', 'pluscode' => ''
];

$status = [
    'loja_aberta' => false,
    'servicos' => ['almoco' => false, 'jantinha' => false, 'assados' => false]
];

try {
    // 2. Busca Dados da Empresa
    $stmtEmpresa = $pdo->query("SELECT nome_fantasia, logo_url, telefone, whatsapp, instagram, facebook, pluscode FROM empresa LIMIT 1");
    $dadosEmpresa = $stmtEmpresa->fetch(PDO::FETCH_ASSOC);
    if ($dadosEmpresa) {
        $empresa = [
            'nome' => $dadosEmpresa['nome_fantasia'],
            'logo' => $dadosEmpresa['logo_url'],
            'telefone' => !empty($dadosEmpresa['whatsapp']) ? $dadosEmpresa['whatsapp'] : $dadosEmpresa['telefone'],
            'whatsapp' => $dadosEmpresa['whatsapp'],
            'instagram' => $dadosEmpresa['instagram'],
            'facebook' => $dadosEmpresa['facebook'],
            'pluscode' => $dadosEmpresa['pluscode']
        ];
    }

    // 3. Lógica de Abertura (CÓPIA FIEL DO CARDÁPIO)
    
    // Verifica Feriado
    $stmtFeriado = $pdo->prepare("SELECT count(*) FROM feriado WHERE nr_dia = :d AND nr_mes = :m AND (nr_ano = 0 OR nr_ano = :a)");
    $stmtFeriado->execute([':d' => $dia, ':m' => $mes, ':a' => $ano]);
    $isFeriado = $stmtFeriado->fetchColumn() > 0;
    
    // Define qual coluna usar (feriado ou dia da semana)
    $colunaDia = $isFeriado ? 'feriado' : $diaSemanaColuna;
    
    // Busca Serviço Ativo no Momento
    // A tabela servicos_horario liga o serviço ao horário de funcionamento
    $sqlServico = "
        SELECT s.id, s.nome, sh.hora_inicio, sh.hora_termino 
        FROM servicos s 
        JOIN servicos_horario sh ON s.id = sh.id_servico 
        WHERE s.$colunaDia = 1 
        AND :hora BETWEEN sh.hora_inicio AND sh.hora_termino 
        LIMIT 1
    ";
    
    $stmtServico = $pdo->prepare($sqlServico);
    $stmtServico->execute([':hora' => $horaAgora]);
    $servicoAtual = $stmtServico->fetch(PDO::FETCH_ASSOC);

    if ($servicoAtual) {
        // Se encontrou um serviço ativo agora, a loja está aberta
        $status['loja_aberta'] = true;
        
        // Mapeia o nome do serviço para os booleanos da Home
        // Ajuste os nomes abaixo conforme estão no seu banco de dados (tabela servicos, coluna nome)
        $nomeServico = strtolower($servicoAtual['nome']);
        
        if (strpos($nomeServico, 'almoço') !== false || strpos($nomeServico, 'almoco') !== false) {
            $status['servicos']['almoco'] = true;
        } elseif (strpos($nomeServico, 'jantinha') !== false) {
            $status['servicos']['jantinha'] = true;
        } elseif (strpos($nomeServico, 'assado') !== false) {
            $status['servicos']['assados'] = true;
        }
    }

} catch (Exception $e) {
    error_log("Erro API Index: " . $e->getMessage());
}

return [
    'empresa' => $empresa,
    'status' => $status
];
?>