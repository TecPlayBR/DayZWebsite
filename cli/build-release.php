<?php
// ============================================================
// (c) 2026 Tecplay - DayZ Website Template
// Build Release ZIP
// ============================================================
// Gera o ZIP final do template, pronto pra distribuir ao cliente.
// Exclui automaticamente: config.php real, storage local, backups,
// .git, IDEs, dumps SQL e qualquer arquivo de dev.
//
// Uso: php cli/build-release.php [versao]
//      php cli/build-release.php 1.0
// ============================================================

declare(strict_types=1);

if (PHP_SAPI !== 'cli') { die("Rode só via CLI.\n"); }

if (!class_exists('ZipArchive')) {
    die("ERRO: extensão PHP 'zip' não está habilitada. Habilite no php.ini.\n");
}

$ROOT    = dirname(__DIR__);
// Versao: usa o argumento, senao le a ultima do CHANGELOG.md. Antes era '1.0'
// chumbado e o ZIP saia nomeado v1.0 com o template na 3.x.
$version = $argv[1] ?? null;
if (!$version) {
    $version = '0.0.0';
    if (is_readable($ROOT . '/CHANGELOG.md')) {
        $cab = (string) file_get_contents($ROOT . '/CHANGELOG.md', false, null, 0, 2048);
        if (preg_match('/^##\s*\[?v?([0-9]+\.[0-9]+\.[0-9]+)/m', $cab, $m)) $version = $m[1];
    }
}
$date    = date('Y-m-d');
$zipName = "DayZWebsite-v{$version}-{$date}.zip";
$zipPath = $ROOT . '/' . $zipName;

// ============ EXCLUSÕES ============
// Pastas inteiras a IGNORAR (relativo à raiz)
$excludeDirs = [
    '.git',
    '.vscode',
    '.idea',
    '.preview',          // screenshots de dev - não vão pro cliente
    'node_modules',
    'vendor',
    // storage/* fica fora - só os .gitkeep entram pra criar a estrutura de pastas
    'storage/backups',
    'storage/cache',
    'storage/logs',
    'storage/ratelimit',
    'storage/server-status',
    // Chave que cifra o segredo do login em duas etapas: e de CADA instalacao (gitignored).
    // Se entrasse no ZIP, todo cliente receberia a mesma chave, que qualquer outro cliente tem.
    'storage/keys',
    // Imagens de seed da galeria (cliente pode subir as dele depois)
];

// Arquivos específicos a IGNORAR (relativo à raiz)
$excludeFiles = [
    'config/config.php',                    // SEU config local com credenciais reais
    '.env',
    '.env.local',
    '.gitignore',
    '.gitattributes',
    'composer.lock',
    'package-lock.json',
];

// Padrões (regex) a IGNORAR
$excludePatterns = [
    '#\.zip$#i',                     // ZIPs anteriores
    '#\.sql$#i',                     // Dumps SQL (exceto schema.sql)
    '#\.sql\.(gz|bz2)$#i',           // Dumps SQL compactados
    '#^/cli/conformidade-[^/]+/#',   // Backup que o cli/conformidade.py baixa de um cliente
    '#\.log$#i',                     // Logs
    '#\.swp$#',                      // Vim swap
    '#~$#',                          // Backup do editor
    '#\.DS_Store$#',                 // Mac
    '#Thumbs\.db$#',                 // Windows
    '#/cli/(seed_|fix_|enable_).*\.php$#', // Scripts one-shot de dev (mantém só seed-demo, backup, build-release)
    '#/public/assets/img/gallery/seed_g\d+\.png$#', // Imagens semeadas do meu DB local
];

// Arquivos que SEMPRE entram, mesmo se baterem em pattern (whitelist)
$forceInclude = [
    'schema.sql',                    // schema é fundamental
];

// Padroes que SEMPRE entram, mesmo batendo em excludePatterns.
// As migrations sao .sql e caiam na exclusao generica de '#\.sql$#i': o ZIP do
// cliente saia com ZERO migrations. Instalar funcionava (o schema.sql cobre), mas
// o cliente ficava sem a pasta migrations/ e portanto SEM COMO ATUALIZAR depois.
// Descoberto em 2026-08-12 abrindo o ZIP de verdade.
$forceIncludePatterns = [
    '#^/migrations/.+\.sql$#i',
];

// ============ COLETA OS ARQUIVOS ============
// So entra o que esta VERSIONADO no git (o mesmo conjunto que o repositorio publico ja mostra).
// Antes o script varria a pasta inteira e levava pro ZIP de todo cliente o que o .gitignore
// segura fora do git: notas internas (CLAUDE.md, PRODUCT.md, .impeccable/, NOTAS-INTERNAS.md),
// imagem e tema de cliente (assets/img/events, custom, theme.override.css) e a chave das duas
// etapas (storage/keys). Lista de exclusao nao acompanha arquivo novo; a lista do git acompanha.
// Sem git, o script PARA em vez de cair na varredura antiga.
$files = [];
$rootReal = realpath($ROOT);

$gitSaida = [];
$gitRc = 1;
@exec('git -c core.quotepath=off -C ' . escapeshellarg($rootReal) . ' ls-files 2>&1', $gitSaida, $gitRc);
if ($gitRc !== 0 || !$gitSaida) {
    fwrite(STDERR, "ERRO: nao consegui listar os arquivos versionados (git ls-files).\n"
        . ($gitSaida ? 'git disse: ' . $gitSaida[0] . "\n" : '')
        . "Rode este script dentro do clone do repositorio, com o git instalado.\n"
        . "Ele nao empacota a pasta inteira de proposito: ela tem arquivo local que nao pode ir pro cliente.\n");
    exit(1);
}

$skipped = 0;
foreach ($gitSaida as $rel) {
    $rel = ltrim(str_replace('\\', '/', trim($rel)), '/');
    if ($rel === '') continue;
    $abs = $rootReal . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    if (!is_file($abs)) { $skipped++; continue; } // apagado na pasta e ainda no indice

    // Skip se está dentro de uma pasta excluída
    $skip = false;
    foreach ($excludeDirs as $dir) {
        if (str_starts_with($rel, $dir . '/') || $rel === $dir) {
            $skip = true; break;
        }
    }
    if ($skip) { $skipped++; continue; }

    // Skip se é arquivo explicitamente excluído
    if (in_array($rel, $excludeFiles, true)) { $skipped++; continue; }

    // Skip por pattern (a menos que esteja no force-include)
    $forcado = in_array($rel, $forceInclude, true);
    if (!$forcado) {
        foreach ($forceIncludePatterns as $pat) {
            if (preg_match($pat, '/' . $rel)) { $forcado = true; break; }
        }
    }
    if (!$forcado) {
        foreach ($excludePatterns as $pat) {
            if (preg_match($pat, '/' . $rel)) { $skip = true; break; }
        }
    }
    if ($skip) { $skipped++; continue; }

    $files[$rel] = $abs;
}

// Garante que .gitkeep estejam nas pastas storage que o app precisa em runtime
$needsKeep = ['storage/backups', 'storage/cache', 'storage/logs', 'storage/ratelimit', 'storage/server-status'];

// ============ MONTA O ZIP ============
if (file_exists($zipPath)) unlink($zipPath);
$zip = new ZipArchive();
if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
    die("ERRO: não consegui criar $zipPath\n");
}

// Prefixa tudo com DayZWebsite/ pra cliente extrair direto em uma pasta com nome bonito
$prefix = "DayZWebsite/";

foreach ($files as $rel => $abs) {
    $zip->addFile($abs, $prefix . $rel);
}

// Cria as pastas vazias necessárias com .gitkeep
foreach ($needsKeep as $dir) {
    $zip->addFromString($prefix . $dir . '/.gitkeep', '');
}

// Adiciona um arquivo INSTRUCOES_RAPIDAS.txt na raiz pra cliente apressado
$quick = <<<TXT
================================================================
  TECPLAY DAYZ WEBSITE - INSTALACAO RAPIDA
================================================================

1. SUBA TUDO pro seu host (FTP/cPanel)
2. APONTE o public_html pra pasta "public/"
3. CRIE uma database MySQL no cPanel
4. ACESSE https://seudominio.com/install.php
5. PREENCHA o wizard

Pronto. Para detalhes completos abra INSTALACAO.md.

IMPORTANTE - LEIA ANTES DE USAR:
- LICENSE.txt   (licenca, proibicoes, sancoes)
- INSTALACAO.md (passo-a-passo completo)
- README.md     (visao geral do template)

SUPORTE OFICIAL (versao original, plano contratado):
  https://tecplay.inf.br/suporte/

MODIFICACOES SOB DEMANDA (servico pago):
  https://tecplay.inf.br/servicos/#web

E-mail:  suporte@tecplay.inf.br

================================================================
  Versao: {$version}
  Build:  {$date}
================================================================
TXT;
$zip->addFromString($prefix . 'INSTRUCOES_RAPIDAS.txt', $quick);

$totalFiles = $zip->numFiles;
$zip->close();

$sizeKb = round(filesize($zipPath) / 1024, 1);
$sizeMb = round($sizeKb / 1024, 2);

echo "\n";
echo "============================================================\n";
echo "  ZIP gerado com sucesso!\n";
echo "============================================================\n";
echo "  Nome:    $zipName\n";
echo "  Local:   $zipPath\n";
echo "  Arquivos: $totalFiles (ignorados: $skipped)\n";
echo "  Tamanho: {$sizeKb} KB ({$sizeMb} MB)\n";
echo "============================================================\n";
echo "\n";
echo "Checklist pre-distribuicao:\n";
echo "  [ ] Abra o ZIP e confirme que NAO tem config/config.php\n";
echo "  [ ] Confirme que storage/cache, logs, etc. estao VAZIOS (so .gitkeep)\n";
echo "  [ ] Teste extracao em pasta limpa\n";
echo "  [ ] LICENSE.txt, INSTALACAO.md e INSTRUCOES_RAPIDAS.txt estao na raiz\n";
echo "\n";
