<?php
/**
 * O template vai para o site de TODO cliente: nao pode nascer com o streamer parceiro de um servidor
 * so, nem citar o apelido dele ou do servidor em exemplo.
 *
 * Auditoria de 30/11/2026 (rodada 7): a migration dos streamers semeava, em todo site novo (o
 * instalador roda todas as migrations), um streamer real com foto, ativo e em destaque: a home de
 * cada cliente mostrava "Streamer Oficial" de uma pessoa que nao tem nada com aquele servidor, e o
 * "Apoiar" contava o cache para ela. Os exemplos do formulario do painel usavam o mesmo nome.
 *
 * Os apelidos ficam aqui so como sha256 do comeco da palavra (o teste nao publica o que protege).
 * Rodar: php tests/template-sem-streamer-de-outro-servidor.php
 */
$falhas = 0;
function ok(string $d): void { echo "  OK   $d\n"; }
function falha(string $d, string $x = ''): void { global $falhas; $falhas++; echo "  FALHA $d" . ($x !== '' ? "\n         $x" : '') . "\n"; }
$ROOT = dirname(__DIR__);

echo "\n1. Nenhuma migration nem o schema cadastram streamer (rodam em todo site novo)\n";
$sqls = array_merge(glob($ROOT . '/migrations/*.sql') ?: [], [$ROOT . '/schema.sql']);
$semeia = [];
foreach ($sqls as $f) {
    $s = (string) file_get_contents($f);
    // tira os comentarios de linha antes de procurar
    $s = preg_replace('/^\s*--.*$/m', '', $s);
    if (preg_match('/\b(INSERT|REPLACE)\s+(IGNORE\s+)?INTO\s+`?streamers`?\b/i', $s)) $semeia[] = basename($f);
}
if (!$semeia) ok(count($sqls) . ' arquivos SQL, nenhum cadastra streamer');
else falha('SQL que roda na instalacao cadastra streamer', implode(', ', $semeia));

echo "\n2. Nenhum arquivo de texto do repositorio cita os apelidos\n";
$arquivos = [];
$saida = @shell_exec('git -C ' . escapeshellarg($ROOT) . ' ls-files 2>' . (DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null'));
if (is_string($saida) && trim($saida) !== '') {
    foreach (preg_split('/\R/', trim($saida)) as $f) if ($f !== '') $arquivos[] = $f;
} else {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($ROOT, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($ROOT) + 1));
        if (preg_match('#^(\.git/|\.preview/|storage/|vendor/|node_modules/|public/assets/img/custom/)|^config/config\.php$|\.override\.css$#', $rel)) continue;
        $arquivos[] = $rel;
    }
}
$arquivos = array_values(array_filter($arquivos, fn($f) =>
    !preg_match('#\.(png|jpe?g|webp|gif|ico|woff2?|ttf|svg|zip)$|\.min\.js$|/lib/#i', $f)));
// sha256 (24 primeiros) do COMECO da palavra: [tamanho do comeco => hash]. Pega tambem o
// apelido com numero ou sufixo (cupom, nome de arquivo).
$proibidos = [5 => 'da6dac8650ac4f9819ba4f2b', 6 => '02fb6cc8787172136763c92e'];
$achou = [];
foreach ($arquivos as $rel) {
    $txt = @file_get_contents($ROOT . '/' . $rel);
    if (!is_string($txt) || $txt === '') continue;
    foreach (preg_split('/\R/', $txt) as $n => $linha) {
        foreach (preg_split('/[^a-z0-9-]+/', strtolower($linha)) as $tok) {
            $tok = str_replace('-', '', $tok);
            foreach ($proibidos as $tam => $h) {
                if (strlen($tok) >= $tam && substr(hash('sha256', substr($tok, 0, $tam)), 0, 24) === $h) $achou[] = "$rel:" . ($n + 1);
            }
        }
    }
}
if (!$achou) ok(count($arquivos) . ' arquivos de texto, nenhum apelido da lista');
else falha('apelido de streamer/servidor de cliente no template (use um exemplo generico)', implode(', ', array_unique($achou)));

echo "\n" . ($falhas ? "FALHOU: $falhas\n" : "TUDO OK\n");
exit($falhas ? 1 : 0);
