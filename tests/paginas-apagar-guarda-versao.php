<?php
/**
 * Apagar uma pagina no painel guarda o texto em page_versions, como a edicao ja guardava.
 *
 * Antes, /admin/pages/{id}/delete ia direto para o DELETE. O papel Editor (area 'pages') apagava
 * Termos, Privacidade ou Reembolso e o texto que os jogadores aceitaram sumia sem copia, embora a
 * Politica prometa versoes anteriores a pedido e o /admin/pages/save guarde a versao a cada edicao.
 *
 * O teste le a rota no public/index.php, confere a ordem (versao antes do DELETE) e roda o SQL
 * da propria rota num SQLite em memoria para ver o texto chegar em page_versions.
 * Rodar: php tests/paginas-apagar-guarda-versao.php
 */
$falhas = 0;
function ok(string $d): void { echo "  OK   $d\n"; }
function falha(string $d, string $x = ''): void { global $falhas; $falhas++; echo "  FALHA $d" . ($x !== '' ? "\n         $x" : '') . "\n"; }
$ROOT = dirname(__DIR__);

function corpo_rota(string $src, string $metodo, string $rota): ?string {
    $ini = strpos($src, "Router::" . $metodo . "('" . $rota . "'");
    if ($ini === false) return null;
    $fim = strpos($src, 'Router::', $ini + 10);
    return substr($src, $ini, ($fim === false ? strlen($src) : $fim) - $ini);
}

$src = file_get_contents($ROOT . '/public/index.php');

echo "\n1. A rota de apagar guarda a versao antes do DELETE\n";
$del = corpo_rota($src, 'post', '/admin/pages/{id}/delete');
$sqlVersao = null;
if ($del === null) {
    falha('rota /admin/pages/{id}/delete nao encontrada');
} else {
    $pIns = strpos($del, 'INSERT INTO page_versions');
    $pDel = strpos($del, 'DELETE FROM pages');
    if ($pDel === false) falha('nao achei o DELETE FROM pages');
    elseif ($pIns !== false && $pIns < $pDel) ok('INSERT INTO page_versions vem antes do DELETE');
    else falha('a pagina e apagada sem guardar o texto em page_versions');
    $pCsrf = strpos($del, 'Csrf::check');
    if ($pCsrf !== false && ($pIns === false || $pCsrf < $pIns)) ok('CSRF conferido antes de gravar');
    else falha('grava antes de conferir o CSRF');
    if (preg_match('/"(INSERT INTO page_versions.*?)"/s', $del, $m)) $sqlVersao = $m[1];
}

echo "\n2. O SQL da rota copia o texto de verdade (SQLite em memoria)\n";
if ($sqlVersao === null) {
    falha('sem SQL de versao para rodar');
} elseif (!extension_loaded('pdo_sqlite')) {
    ok('pdo_sqlite ausente: parte 2 pulada');
} else {
    $pdo = new PDO('sqlite::memory:');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("CREATE TABLE pages (id INTEGER PRIMARY KEY, slug TEXT, body_ptbr TEXT, body_enus TEXT)");
    $pdo->exec("CREATE TABLE page_versions (id INTEGER PRIMARY KEY AUTOINCREMENT, slug TEXT, body_ptbr TEXT, body_enus TEXT, motivo TEXT, saved_by TEXT, saved_at TEXT DEFAULT (datetime('now')))");
    $pdo->prepare("INSERT INTO pages (id, slug, body_ptbr, body_enus) VALUES (7, 'terms', ?, ?)")->execute(['<p>Termos aceitos</p>', '<p>Terms</p>']);
    $pdo->prepare($sqlVersao)->execute(['editor1', 7]);
    $pdo->prepare("DELETE FROM pages WHERE id = ?")->execute([7]);
    $v = $pdo->query("SELECT slug, body_ptbr, body_enus, motivo, saved_by FROM page_versions")->fetchAll(PDO::FETCH_ASSOC);
    if (count($v) === 1 && $v[0]['slug'] === 'terms' && $v[0]['body_ptbr'] === '<p>Termos aceitos</p>' && $v[0]['body_enus'] === '<p>Terms</p>') ok('texto da pagina apagada ficou em page_versions');
    else falha('page_versions nao recebeu o texto da pagina apagada', json_encode($v));
    if (($v[0]['saved_by'] ?? '') === 'editor1' && ($v[0]['motivo'] ?? '') !== '') ok('registra quem apagou e o motivo');
    else falha('sem quem apagou ou sem motivo');
}

echo "\n" . ($falhas ? "FALHOU: $falhas\n" : "TUDO OK\n");
exit($falhas ? 1 : 0);
