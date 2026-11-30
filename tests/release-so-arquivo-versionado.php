<?php
/**
 * O ZIP de release (cli/build-release.php) so leva arquivo VERSIONADO no git.
 *
 * Antes ele varria a pasta inteira: notas internas fora do git (CLAUDE.md, NOTAS-INTERNAS.md),
 * imagem de cliente (assets/img/events), a chave das duas etapas (storage/keys) e o backup que o
 * cli/conformidade.py baixa de um cliente iam pro ZIP de TODO cliente.
 *
 * O teste monta um repositorio pequeno numa pasta temporaria (so `git add`, sem commit), poe
 * arquivos fora do git ao lado, roda o build de verdade e abre o ZIP.
 * Pasta temporaria: TEST_TMPDIR se existir, senao a do sistema. E apagada no fim.
 * Rodar: php tests/release-so-arquivo-versionado.php
 */
$falhas = 0;
function ok(string $d): void { echo "  OK   $d\n"; }
function falha(string $d, string $x = ''): void { global $falhas; $falhas++; echo "  FALHA $d" . ($x !== '' ? "\n         $x" : '') . "\n"; }
function grava(string $base, string $rel, string $txt): void {
    $p = $base . '/' . $rel;
    if (!is_dir(dirname($p))) mkdir(dirname($p), 0777, true);
    file_put_contents($p, $txt);
}
function apaga(string $d): void {
    if (!is_dir($d)) return;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) { @chmod($f->getPathname(), 0777); $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname()); }
    @rmdir($d);
}

$ROOT = dirname(__DIR__);
if (!class_exists('ZipArchive')) { falha('extensao zip do PHP ausente', 'o build-release tambem precisa dela'); exit(1); }
exec('git --version 2>&1', $o, $rc);
if ($rc !== 0) { falha('git nao encontrado', 'o build-release so empacota arquivo versionado e precisa do git'); exit(1); }

$tmp = rtrim((getenv('TEST_TMPDIR') ?: sys_get_temp_dir()), '/\\') . '/dz-release-' . bin2hex(random_bytes(4));
mkdir($tmp . '/cli', 0777, true);
copy($ROOT . '/cli/build-release.php', $tmp . '/cli/build-release.php');

// Versionados (vao pro git index)
$versionados = [
    'schema.sql'               => "-- schema\n",
    'CHANGELOG.md'             => "## [1.2.3]\n",
    'public/index.php'         => "<?php\n",
    'migrations/v1.0.0_a.sql'  => "-- mig\n",
    'storage/.htaccess'        => "Require all denied\n",
    'cli/conformidade-cliente-20260101-000000/CHANGELOG.md' => "copia antiga baixada de um cliente\n",
];
foreach ($versionados as $rel => $txt) grava($tmp, $rel, $txt);
// Fora do git (o .gitignore real segura todos estes)
$foraDoGit = [
    'CLAUDE.md'                                   => "nota interna\n",
    'NOTAS-INTERNAS.md'                           => "nota interna\n",
    'storage/keys/2fa.key'                        => "chave-de-teste-nao-real\n",
    'public/assets/img/events/banner-cliente.png' => "img\n",
    'public/assets/css/theme.override.css'        => "/* tema do cliente */\n",
];
foreach ($foraDoGit as $rel => $txt) grava($tmp, $rel, $txt);

$q = escapeshellarg($tmp);
exec("git -C $q init -q 2>&1", $o, $rc1);
exec("git -C $q add cli/build-release.php " . implode(' ', array_map('escapeshellarg', array_keys($versionados))) . ' 2>&1', $o, $rc2);
if ($rc1 !== 0 || $rc2 !== 0) { falha('nao consegui montar o repositorio de teste', implode(' | ', $o)); apaga($tmp); exit(1); }

$saida = [];
exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($tmp . '/cli/build-release.php') . ' 1.2.3 2>&1', $saida, $rcB);
$zips = glob($tmp . '/DayZWebsite-v1.2.3-*.zip') ?: [];

echo "\n1. O build roda e gera o ZIP\n";
if ($rcB === 0 && $zips) ok('ZIP gerado'); else { falha('o build nao gerou o ZIP', implode(' | ', array_slice($saida, 0, 5))); apaga($tmp); echo "\nFALHOU: $falhas\n"; exit(1); }

$z = new ZipArchive();
$z->open($zips[0]);
$nomes = [];
for ($i = 0; $i < $z->numFiles; $i++) $nomes[] = substr((string) $z->getNameIndex($i), strlen('DayZWebsite/'));
$z->close();

echo "\n2. O que e do template entra\n";
foreach (['schema.sql', 'migrations/v1.0.0_a.sql', 'public/index.php', 'storage/.htaccess', 'cli/build-release.php', 'INSTRUCOES_RAPIDAS.txt'] as $rel) {
    if (in_array($rel, $nomes, true)) ok("leva $rel"); else falha("faltou $rel no ZIP");
}

echo "\n3. O que esta fora do git NAO entra\n";
foreach (array_keys($foraDoGit) as $rel) {
    if (!in_array($rel, $nomes, true)) ok("nao leva $rel"); else falha("levou $rel pro ZIP", 'arquivo fora do git iria pra todo cliente');
}

echo "\n4. Backup baixado de cliente nao entra nem versionado por engano\n";
$conf = array_filter($nomes, fn($n) => str_starts_with($n, 'cli/conformidade-'));
if (!$conf) ok('nada de cli/conformidade-*/'); else falha('levou backup de cliente', implode(', ', $conf));

apaga($tmp);
echo "\n" . ($falhas ? "FALHOU: $falhas\n" : "TUDO OK\n");
exit($falhas ? 1 : 0);
