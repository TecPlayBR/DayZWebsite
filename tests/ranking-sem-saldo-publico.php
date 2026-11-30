<?php
/**
 * O ranking publico (/ranking, aba de investimento) nao mostra o SALDO de moedas de ninguem.
 *
 * O perfil publico (/player/{steamId}) ja segue a regra "visitante nunca recebe saldo, nem no
 * HTML nem na query" e a Politica de Privacidade nao lista exibicao publica do saldo. O ranking
 * furava a regra: a consulta trazia `coins` dos 50 maiores compradores e a tabela mostrava a
 * coluna "Saldo atual" para qualquer visitante, sem login.
 * Rodar: php tests/ranking-sem-saldo-publico.php
 */
$falhas = 0;
function ok(string $d): void { echo "  OK   $d\n"; }
function falha(string $d, string $x = ''): void { global $falhas; $falhas++; echo "  FALHA $d" . ($x !== '' ? "\n         $x" : '') . "\n"; }
$ROOT = dirname(__DIR__);

/** Corpo de uma rota do index.php (do Router:: dela ate o proximo Router::). */
function corpo_rota(string $src, string $rota): ?string {
    $ini = strpos($src, "Router::get('" . $rota . "'");
    if ($ini === false) return null;
    $fim = strpos($src, 'Router::', $ini + 10);
    return substr($src, $ini, ($fim === false ? strlen($src) : $fim) - $ini);
}

$src = file_get_contents($ROOT . '/public/index.php');

echo "\n1. A consulta do ranking de investimento nao traz o saldo\n";
$rk = corpo_rota($src, '/ranking');
if ($rk === null) {
    falha('rota /ranking nao encontrada');
} else {
    $selects = [];
    preg_match_all('/SELECT\s(.*?)\sFROM\s+players\b/is', $rk, $m);
    $selects = $m[1] ?? [];
    if (!$selects) falha('nao achei o SELECT ... FROM players da rota /ranking');
    foreach ($selects as $cols) {
        $lista = array_map('trim', explode(',', $cols));
        if (in_array('coins', $lista, true) || preg_grep('/^\*$|\bcoins\b/i', $lista)) {
            falha('a consulta do /ranking ainda le o saldo', trim(preg_replace('/\s+/', ' ', $cols)));
        } else {
            ok('SELECT do /ranking sem coins: ' . trim(preg_replace('/\s+/', ' ', $cols)));
        }
    }
}

echo "\n2. A tabela do ranking nao mostra o saldo\n";
$view = file_get_contents($ROOT . '/views/pages/ranking.php');
if (!preg_match('/\$p\[\'coins\'\]/', $view)) ok("views/pages/ranking.php nao imprime \$p['coins']");
else falha("views/pages/ranking.php ainda imprime \$p['coins'] (saldo do jogador)");
if (!preg_match('/Saldo atual/i', $view)) ok('sem a coluna "Saldo atual"');
else falha('a coluna "Saldo atual" continua no ranking publico');

echo "\n3. O perfil publico continua sem saldo para visitante (guarda da regra que ja existia)\n";
$pl = corpo_rota($src, '/player/{steamId}');
if ($pl === null) {
    falha('rota /player/{steamId} nao encontrada');
} elseif (preg_match('/:\s*"steam_id, display_name, last_seen_at"/', $pl)) {
    ok('visitante: SELECT so com steam_id, display_name, last_seen_at');
} else {
    falha('o SELECT do visitante no /player mudou; confira se nao passou a trazer coins ou total_spent_brl');
}

echo "\n" . ($falhas ? "FALHOU: $falhas\n" : "TUDO OK\n");
exit($falhas ? 1 : 0);
