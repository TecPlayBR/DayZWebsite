<?php
/**
 * Escrita do jogador com teto, e script de sementes so pela linha de comando.
 *
 * 1. /wishlist/toggle aceitava QUALQUER texto como package_id e gravava uma linha nova a cada
 *    texto diferente, sem limite: um jogador logado enchia a tabela em laco. Agora so entra
 *    pacote que existe e esta a venda (tirar da lista continua livre).
 * 2. /idade/consentir (3 linhas em consents por pedido) e /idade/declarar (1 linha em
 *    age_verifications + 3 em consents) nao tinham limite de tentativas. Agora 20 por hora
 *    por jogador, como o /idade/verificar ja tinha o dele.
 * 3. seed-legal.php (na raiz) nao conferia se rodava pela linha de comando. Os scripts de cli/
 *    conferem. Pelo navegador ele troca Termos, Privacidade e Reembolso pelo modelo, sem
 *    guardar a versao anterior.
 * Rodar: php tests/escrita-do-jogador-com-teto.php
 */
$falhas = 0;
function ok(string $d): void { echo "  OK   $d\n"; }
function falha(string $d, string $x = ''): void { global $falhas; $falhas++; echo "  FALHA $d" . ($x !== '' ? "\n         $x" : '') . "\n"; }
$ROOT = dirname(__DIR__);

/** Corpo de uma rota do index.php (do Router:: dela ate o proximo Router::). */
function corpo_rota(string $src, string $metodo, string $rota): ?string {
    $ini = strpos($src, "Router::" . $metodo . "('" . $rota . "'");
    if ($ini === false) return null;
    $fim = strpos($src, 'Router::', $ini + 10);
    return substr($src, $ini, ($fim === false ? strlen($src) : $fim) - $ini);
}

$src = file_get_contents($ROOT . '/public/index.php');

echo "\n1. Lista de desejos so grava pacote que existe\n";
$wl = corpo_rota($src, 'post', '/wishlist/toggle');
if ($wl === null) {
    falha('rota /wishlist/toggle nao encontrada');
} else {
    $posInsert = strpos($wl, 'INSERT INTO wishlist');
    $posPkg    = strpos($wl, 'FROM packages');
    if ($posInsert === false) falha('nao achei o INSERT INTO wishlist');
    elseif ($posPkg !== false && $posPkg < $posInsert) ok('confere a tabela packages antes do INSERT');
    else falha('o INSERT INTO wishlist grava qualquer texto, sem conferir se o pacote existe');
    if ($posPkg !== false && preg_match('/FROM packages WHERE id = \? AND enabled = 1/', $wl)) ok('so pacote ativo');
    else falha('a conferencia do pacote nao exige enabled = 1');
    $posDelete = strpos($wl, 'DELETE FROM wishlist');
    if ($posDelete !== false && ($posPkg === false || $posDelete < $posPkg)) ok('tirar da lista continua livre (pacote desativado sai)');
    else falha('tirar da lista passou a depender do pacote existir');
}

echo "\n2. Aceite e declaracao de idade com limite por jogador\n";
foreach (['/idade/consentir', '/idade/declarar', '/idade/verificar'] as $rota) {
    $c = corpo_rota($src, 'post', $rota);
    if ($c === null) { falha("rota $rota nao encontrada"); continue; }
    if (preg_match("/RateLimit::check\('idade-[a-z]+:' \. \\\$steamId/", $c)) ok("$rota tem limite por jogador");
    else falha("$rota grava sem limite de tentativas por jogador");
    $posRl = strpos($c, 'RateLimit::check');
    foreach (['consentirTudo(', 'AgeVerification::declarar(', 'AgeVerification::verificar('] as $grava) {
        $p = strpos($c, $grava);
        if ($p !== false && $posRl !== false && $p < $posRl) falha("$rota grava ($grava) antes de conferir o limite");
    }
}

echo "\n3. Scripts com efeito no banco so rodam pela linha de comando\n";
$scripts = array_merge([$ROOT . '/seed-legal.php'], glob($ROOT . '/cli/*.php') ?: []);
foreach ($scripts as $f) {
    $nome = substr($f, strlen($ROOT) + 1);
    $t = file_get_contents($f);
    if (!preg_match('/Database::|new PDO|->exec\(|ZipArchive/', $t)) continue;   // so biblioteca/sem efeito
    if (preg_match('/^\s*if\s*\(\s*PHP_SAPI\s*!==\s*\'cli\'/m', $t)) {
        // A trava tem que vir antes de carregar o config do banco.
        $pTrava = strpos($t, "PHP_SAPI !== 'cli'");
        $pCfg   = strpos($t, 'config/config.php');
        if ($pCfg !== false && $pCfg < $pTrava) falha("$nome le o config antes da trava de linha de comando");
        else ok("$nome so roda pela linha de comando");
    } elseif (str_ends_with($nome, '-lib.php')) {
        ok("$nome e biblioteca (so funcoes)");
    } else {
        falha("$nome roda pelo navegador se estiver numa pasta publica", 'falta: if (PHP_SAPI !== \'cli\') { ... exit; }');
    }
}

echo "\n" . ($falhas ? "FALHOU: $falhas\n" : "TUDO OK\n");
exit($falhas ? 1 : 0);
