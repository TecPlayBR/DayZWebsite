<?php
/**
 * O repositorio e PUBLICO no GitHub: nada de IP real nem nome de servidor de cliente dentro dele.
 * Auditoria de 30/11/2026 (rodada 2): o placeholder do campo "IP do servidor" em Configuracoes era um IP
 * real de conexao do dono, e comentarios, testes e docs citavam servidores de clientes pelo nome.
 *
 * Os nomes proibidos ficam aqui so como sha256 (o teste nao pode publicar o que ele protege).
 * IP permitido: loopback, rede privada, faixas de documentacao (RFC 5737) e os dois exemplos classicos.
 * Rodar: php tests/repo-publico-sem-dado-interno.php
 */

$falhas = 0;
function ok(string $d): void { echo "  OK   $d\n"; }
function falha(string $d, string $x = ''): void { global $falhas; $falhas++; echo "  FALHA $d" . ($x !== '' ? "\n         $x" : '') . "\n"; }
$ROOT = dirname(__DIR__);

// Arquivos do repositorio: o que o git versiona; sem git, a arvore sem o que e de cada instalacao.
$arquivos = [];
$saida = @shell_exec('git -C ' . escapeshellarg($ROOT) . ' ls-files 2>' . (DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null'));
if (is_string($saida) && trim($saida) !== '') {
    foreach (preg_split('/\R/', trim($saida)) as $f) if ($f !== '') $arquivos[] = $f;
} else {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($ROOT, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($ROOT) + 1));
        if (preg_match('#^(\.git/|\.preview/|storage/|vendor/|node_modules/|public/assets/img/custom/)|^config/config\.php$#', $rel)) continue;
        $arquivos[] = $rel;
    }
}
// So texto: imagem, fonte, svg (caminho de vetor parece IP) e biblioteca minificada ficam de fora.
$arquivos = array_values(array_filter($arquivos, fn($f) =>
    !preg_match('#\.(png|jpe?g|webp|gif|ico|woff2?|ttf|svg|zip)$|\.svg\.php$|\.min\.js$|/lib/#i', $f)));

$nomesProibidos = [   // sha256 (24 primeiros) do nome normalizado: minusculo, sem hifen
    '21f7eede0bea2325d2559fcf', '166264ac250afc64dfa2fcea', 'f5e8ffd2c1cca2ae3416415b',
    '617ef35e7078020e573bb862', '442376480de5c8efaea69fee', '8d9dd931544f23ad72d65c87',
];
$placeholders = ['1.2.3.4', '123.45.67.89'];
$ipPermitido = function (string $ip) use ($placeholders): bool {
    if (in_array($ip, $placeholders, true)) return true;
    $p = array_map('intval', explode('.', $ip));
    foreach ($p as $o) if ($o > 255) return true;          // nao e IP (versao, coordenada)
    if ($p[0] === 127 || $p[0] === 10 || $p[0] === 0 || $p[0] === 255) return true;
    if ($p[0] === 192 && $p[1] === 168) return true;
    if ($p[0] === 172 && $p[1] >= 16 && $p[1] <= 31) return true;
    if ($p[0] === 192 && $p[1] === 0 && $p[2] === 2) return true;     // RFC 5737
    if ($p[0] === 198 && $p[1] === 51 && $p[2] === 100) return true;  // RFC 5737
    if ($p[0] === 203 && $p[1] === 0 && $p[2] === 113) return true;   // RFC 5737
    return false;
};

echo "\n1. Nenhum IP publico real no repositorio\n";
$ips = [];
$nomes = [];
foreach ($arquivos as $rel) {
    $txt = @file_get_contents($ROOT . '/' . $rel);
    if (!is_string($txt) || $txt === '') continue;
    foreach (preg_split('/\R/', $txt) as $n => $linha) {
        if (preg_match_all('/(?<![0-9.])(\d{1,3}(?:\.\d{1,3}){3})(?![0-9.])/', $linha, $m)) {
            foreach ($m[1] as $ip) if (!$ipPermitido($ip)) $ips[] = "$rel:" . ($n + 1);
        }
        $baixo = strtolower($linha);
        foreach (preg_split('/[^a-z0-9-]+/', $baixo) as $tok) {
            $tok = str_replace('-', '', $tok);
            if ($tok === '') continue;
            if (in_array(substr(hash('sha256', $tok), 0, 24), $nomesProibidos, true)) $nomes[] = "$rel:" . ($n + 1);
        }
    }
}
if (!$ips) ok(count($arquivos) . ' arquivos de texto, nenhum IP publico'); else falha('IP publico no repositorio (use 203.0.113.x)', implode(', ', array_unique($ips)));

echo "\n2. Nenhum nome de servidor de cliente no repositorio\n";
if (!$nomes) ok('nenhum nome da lista'); else falha('nome de cliente no repositorio (troque por "um cliente")', implode(', ', array_unique($nomes)));

echo "\n" . ($falhas ? "FALHOU: $falhas\n" : "TUDO OK\n");
exit($falhas ? 1 : 0);
