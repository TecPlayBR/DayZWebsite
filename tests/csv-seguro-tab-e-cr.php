<?php
/**
 * csv_seguro() (planilha de compras e relatorio do ECA) neutraliza formula que comeca com =, +, -
 * ou @, e tambem TAB e CR no comeco, como pede a OWASP (CSV Injection): a planilha pode descartar o
 * espaco e ler o resto como formula.
 *
 * Auditoria de 30/11/2026 (rodada 7): a correcao da rodada 1 cobria so os quatro sinais.
 * Rodar: php tests/csv-seguro-tab-e-cr.php
 */
$falhas = 0;
function ok(string $d): void { echo "  OK   $d\n"; }
function falha(string $d, string $x = ''): void { global $falhas; $falhas++; echo "  FALHA $d" . ($x !== '' ? "\n         $x" : '') . "\n"; }
$ROOT = dirname(__DIR__);
require $ROOT . '/src/helpers.php';

echo "\n1. Valores perigosos ganham o apostrofo; os comuns ficam iguais\n";
$casos = [
    ['=HYPERLINK',          "=HYPERLINK(\"x\")",  true],
    ['+ no comeco',         '+1',                true],
    ['- no comeco',         '-1',                true],
    ['@ no comeco',         '@SUM(A1)',          true],
    ['TAB no comeco',       "\t=1+1",            true],
    ['CR no comeco',        "\r=1+1",            true],
    ['nick comum',          'Jogador 01',        false],
    ['vazio',               '',                  false],
    ['numero',              '76561190000000001', false],
];
foreach ($casos as [$d, $v, $perigoso]) {
    $r = csv_seguro($v);
    $neutro = $r === "'" . $v;
    if ($perigoso ? $neutro : $r === $v) ok($d);
    else falha($d, 'veio ' . json_encode($r));
}

echo "\n" . ($falhas ? "FALHOU: $falhas\n" : "TUDO OK\n");
exit($falhas ? 1 : 0);
