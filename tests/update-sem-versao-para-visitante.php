<?php
/**
 * /update.php monta o cabecalho para QUALQUER visitante (a tela de "entre no painel" tambem).
 * A versao do template so aparece para o super_admin: ela diz quais correcoes o site ja tem,
 * e o proprio arquivo promete "Sem login nao vaza NADA: nem versao".
 *
 * Auditoria de 01/12/2026 (rodada 8): o selo com a versao (lida do CHANGELOG.md) saia para
 * qualquer visitante sem login.
 * Rodar: php tests/update-sem-versao-para-visitante.php
 * Usa uma pasta temporaria (TEST_TMPDIR, senao a do sistema) e apaga no fim.
 */
$falhas = 0;
function ok(string $d): void { echo "  OK   $d\n"; }
function falha(string $d, string $x = ''): void { global $falhas; $falhas++; echo "  FALHA $d" . ($x !== '' ? "\n         $x" : '') . "\n"; }
function apaga_pasta(string $p): void {
    if (!is_dir($p)) return;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($p, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) { $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname()); }
    @rmdir($p);
}
$ROOT = dirname(__DIR__);

echo "\n1. Visitante sem login abre /update.php e nao ve a versao\n";
$base = rtrim((string) (getenv('TEST_TMPDIR') ?: sys_get_temp_dir()), '/\\') . '/update-versao-' . bin2hex(random_bytes(4));
@mkdir($base . '/public', 0777, true);
@mkdir($base . '/src', 0777, true);
@mkdir($base . '/config', 0777, true);
copy($ROOT . '/public/update.php', $base . '/public/update.php');
foreach (['Csp.php', 'Database.php', 'Auth.php', 'Csrf.php'] as $f) copy($ROOT . '/src/' . $f, $base . '/src/' . $f);
file_put_contents($base . '/config/config.php', "<?php return ['db' => ['host' => '127.0.0.1', 'name' => 'x', 'user' => 'x', 'pass' => 'x']];\n");
file_put_contents($base . '/CHANGELOG.md', "# Changelog\n\n## [9.8.7] - 2026-01-01\n- teste\n");

$cmd = escapeshellarg(PHP_BINARY) . ' -d display_errors=0 ' . escapeshellarg($base . '/public/update.php');
$saida = (string) shell_exec($cmd);
if ($saida === '' || stripos($saida, 'Faça login primeiro') === false) {
    falha('a tela de visitante nao foi montada', substr($saida, 0, 200));
} elseif (str_contains($saida, '9.8.7')) {
    falha('visitante sem login ve a versao do template', 'o selo da versao tem que depender de $souSuper');
} else {
    ok('tela de login montada, sem a versao');
}
apaga_pasta($base);

echo "\n2. O selo da versao depende do super_admin\n";
$src = (string) file_get_contents($ROOT . '/public/update.php');
if (preg_match('/\$souSuper\s*&&\s*\$versao/', $src)) ok('($souSuper && $versao)');
else falha('o selo da versao nao confere $souSuper');

echo "\n" . ($falhas ? "FALHOU: $falhas\n" : "TUDO OK\n");
exit($falhas ? 1 : 0);
