<?php
/**
 * As rotas de cron (/api/cron.php, /api/deliver-boxes.php, /api/award-rewards.php) recusam
 * chamada quando o agent_token do config esta VAZIO.
 *
 * hash_equals('', '') devolve true: com a comparacao pura, um site com agent_token vazio (ou sem
 * a chave) aceitava /api/cron.php sem token nenhum, de qualquer pessoa. Os endpoints do mod
 * (getcoins/postcoins) ja recusavam token vazio; as tres rotas do index.php nao.
 * Rodar: php tests/cron-token-vazio.php
 */
$falhas = 0;
function ok(string $d): void { echo "  OK   $d\n"; }
function falha(string $d, string $x = ''): void { global $falhas; $falhas++; echo "  FALHA $d" . ($x !== '' ? "\n         $x" : '') . "\n"; }
$ROOT = dirname(__DIR__);
require $ROOT . '/src/helpers.php';

echo "\n1. A conferencia do token\n";
if (!function_exists('agent_token_confere')) {
    falha('agent_token_confere() nao existe em src/helpers.php');
} else {
    $bom = 'TokenDeTesteComMaisDe16Caracteres';
    $casos = [
        ['config com token vazio, chamada sem token',      ['agent_token' => ''], '',          false],
        ['config SEM a chave agent_token, chamada vazia',  [],                    '',          false],
        ['config com token vazio, chamada com qualquer',   ['agent_token' => ''], 'x',         false],
        ['token certo',                                    ['agent_token' => $bom], $bom,      true],
        ['token errado',                                   ['agent_token' => $bom], $bom . 'x', false],
        ['token em array (?token[]=)',                     ['agent_token' => $bom], [$bom],    false],
        ['token null',                                     ['agent_token' => $bom], null,      false],
    ];
    foreach ($casos as [$d, $cfg, $rec, $esperado]) {
        $r = agent_token_confere($cfg, $rec);
        if ($r === $esperado) ok($d . ' -> ' . ($r ? 'aceita' : 'recusa'));
        else falha($d, 'esperado ' . ($esperado ? 'aceitar' : 'recusar') . ', veio ' . ($r ? 'aceitar' : 'recusar'));
    }
}

echo "\n2. As tres rotas de cron usam a conferencia (e nao a comparacao pura)\n";
$src = file_get_contents($ROOT . '/public/index.php');
foreach (['/api/cron.php', '/api/deliver-boxes.php', '/api/award-rewards.php'] as $rota) {
    $ini = strpos($src, "Router::get('" . $rota . "'");
    if ($ini === false) { falha("rota $rota nao encontrada"); continue; }
    $fim = strpos($src, 'Router::', $ini + 10);
    $corpo = substr($src, $ini, ($fim === false ? strlen($src) : $fim) - $ini);
    if (str_contains($corpo, 'agent_token_confere($config')) ok("$rota usa agent_token_confere");
    else falha("$rota nao usa agent_token_confere");
    if (!preg_match("/hash_equals\(\s*\(string\)\s*\(\\\$config\['agent_token'\]/", $corpo)) ok("$rota sem hash_equals direto no agent_token");
    else falha("$rota ainda compara o agent_token com hash_equals direto", "hash_equals('', '') e true");
}

echo "\n" . ($falhas ? "FALHOU: $falhas\n" : "TUDO OK\n");
exit($falhas ? 1 : 0);
