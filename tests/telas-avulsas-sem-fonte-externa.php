<?php
/**
 * As telas que nao passam pelas views (install.php, update.php e o que mais morar em public/) tambem
 * nao carregam fonte do Google: o IP de quem abre iria para fora sem constar na Politica de
 * Privacidade. O tests/sem-fonte-externa.php so olha views/.
 *
 * Auditoria de 30/11/2026 (rodada 7): install.php e update.php ainda apontavam para o Google Fonts
 * (e update.php e aberto por qualquer visitante que chegue em /update.php).
 * Rodar: php tests/telas-avulsas-sem-fonte-externa.php
 */
$falhas = 0;
function ok(string $d): void { echo "  OK   $d\n"; }
function falha(string $d, string $x = ''): void { global $falhas; $falhas++; echo "  FALHA $d" . ($x !== '' ? "\n         $x" : '') . "\n"; }
$ROOT = dirname(__DIR__);

echo "\n1. Nenhum PHP de public/ aponta para o Google Fonts\n";
$achou = [];
foreach (array_merge(glob($ROOT . '/public/*.php') ?: [], glob($ROOT . '/public/api/*.php') ?: []) as $f) {
    if (preg_match('#fonts\.(googleapis|gstatic)\.com#', (string) file_get_contents($f))) {
        $achou[] = substr(str_replace('\\', '/', $f), strlen(str_replace('\\', '/', $ROOT)) + 1);
    }
}
if (!$achou) ok('nenhum'); else falha('ainda carregam do Google', implode(', ', $achou));

echo "\n2. install.php e update.php usam as fontes locais\n";
foreach (['public/install.php', 'public/update.php'] as $v) {
    $s = (string) file_get_contents($ROOT . '/' . $v);
    if (str_contains($s, 'assets/css/fonts.css')) ok($v); else falha("$v sem assets/css/fonts.css", 'fica sem as fontes do tema');
}

echo "\n" . ($falhas ? "FALHOU: $falhas\n" : "TUDO OK\n");
exit($falhas ? 1 : 0);
