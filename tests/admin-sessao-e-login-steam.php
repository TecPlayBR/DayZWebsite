<?php
/**
 * Tres portas fechadas na auditoria de 30/11/2026, executadas de verdade (SQLite na memoria, sem rede):
 *  1. sessao do admin confere o banco a cada pedido: admin apagado ou com a senha trocada perde o
 *     acesso, rebaixado perde o papel, e a sessao aberta antes da versao nova nao cai;
 *  2. login Steam so aceita resposta emitida PARA ESTE SITE (return_to nosso e assinado);
 *  3. a planilha de compras passa todo campo pelo csv_seguro (nick da Steam nao vira formula).
 * Rodar: php tests/admin-sessao-e-login-steam.php
 */

namespace App {
    class Database {
        public static ?\PDO $pdo = null;
        public static function pdo(): \PDO { return self::$pdo; }
        public static function query(string $sql, array $params = []): \PDOStatement { $st = self::$pdo->prepare(str_replace('NOW()', "datetime('now')", $sql)); $st->execute($params); return $st; }
        public static function execute(string $sql, array $params = []): int { return self::query($sql, $params)->rowCount(); }
        public static function fetchOne(string $sql, array $params = []): ?array { $r = self::query($sql, $params)->fetch(\PDO::FETCH_ASSOC); return $r === false ? null : $r; }
        public static function fetchAll(string $sql, array $params = []): array { return self::query($sql, $params)->fetchAll(\PDO::FETCH_ASSOC); }
        public static function fetchColumn(string $sql, array $params = []) { return self::query($sql, $params)->fetchColumn(); }
    }
}

namespace {
    $falhas = 0;
    function ok(string $d): void { echo "  OK   $d\n"; }
    function falha(string $d, string $x = ''): void { global $falhas; $falhas++; echo "  FALHA $d" . ($x !== '' ? "\n         $x" : '') . "\n"; }
    $ROOT = dirname(__DIR__);
    require_once $ROOT . '/src/Auth.php';
    require_once $ROOT . '/src/SteamAuth.php';
    use App\Auth, App\Database, App\SteamAuth;

    $pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    Database::$pdo = $pdo;
    $pdo->exec("CREATE TABLE admin_users (id INTEGER PRIMARY KEY, username TEXT, password_hash TEXT, role TEXT, totp_enabled INTEGER DEFAULT 0, last_login_at TEXT)");
    $novoAdmin = function (int $id, string $role) use ($pdo): array {
        $pdo->prepare("INSERT INTO admin_users (id, username, password_hash, role) VALUES (?, ?, ?, ?)")
            ->execute([$id, "adm$id", password_hash("senha-$id-original", PASSWORD_BCRYPT), $role]);
        return Database::fetchOne("SELECT * FROM admin_users WHERE id = ?", [$id]);
    };

    echo "\n1. Sessao do admin confere o banco\n";
    $_SESSION = []; Auth::entrar($novoAdmin(1, 'super_admin'));
    if (Auth::sessaoAindaValida() && Auth::role() === 'super_admin') ok('admin intacto segue logado'); else falha('admin intacto perdeu a sessao');

    $_SESSION = []; Auth::entrar($novoAdmin(2, 'super_admin'));
    Database::execute("DELETE FROM admin_users WHERE id = 2");
    if (!Auth::sessaoAindaValida()) ok('admin apagado perde o acesso'); else falha('admin apagado continua valendo');

    $_SESSION = []; Auth::entrar($novoAdmin(3, 'super_admin'));
    Database::execute("UPDATE admin_users SET role = 'editor' WHERE id = 3");
    if (Auth::sessaoAindaValida() && Auth::role() === 'editor' && !Auth::can('team')) ok('rebaixado passa a ter so o papel novo'); else falha('rebaixado manteve o papel antigo', Auth::role());

    $_SESSION = []; Auth::entrar($novoAdmin(4, 'super_admin'));
    Database::execute("UPDATE admin_users SET password_hash = ? WHERE id = 4", [password_hash('senha-trocada-123', PASSWORD_BCRYPT)]);
    if (!Auth::sessaoAindaValida()) ok('senha trocada derruba a sessao antiga'); else falha('sessao antiga sobreviveu a troca de senha');

    $_SESSION = []; Auth::entrar($novoAdmin(5, 'super_admin'));
    $h = password_hash('minha-senha-nova', PASSWORD_BCRYPT);
    Database::execute("UPDATE admin_users SET password_hash = ? WHERE id = 5", [$h]);
    Auth::renovarMarcaSenha($h);
    if (Auth::sessaoAindaValida()) ok('quem troca a PROPRIA senha continua logado'); else falha('trocar a propria senha derrubou a propria sessao');

    $_SESSION = []; Auth::entrar($novoAdmin(6, 'super_admin'));
    unset($_SESSION['admin_user']['senha']);   // sessao aberta antes desta versao
    if (Auth::sessaoAindaValida() && !empty($_SESSION['admin_user']['senha'])) ok('sessao antiga (sem marca) nao cai e ganha a marca'); else falha('sessao antiga caiu ou ficou sem marca');

    $src = file_get_contents($ROOT . '/src/Auth.php');
    if (preg_match('/function requireAdmin\(\).*?sessaoAindaValida\(\)/s', $src)) ok('requireAdmin chama sessaoAindaValida'); else falha('requireAdmin nao confere o banco');
    $upd = file_get_contents($ROOT . '/public/update.php');
    if (str_contains($upd, 'Auth::sessaoAindaValida()')) ok('update.php (migration pelo navegador) tambem confere'); else falha('update.php confia so na sessao');
    $idx = file_get_contents($ROOT . '/public/index.php');
    if (str_contains($idx, 'Auth::renovarMarcaSenha($hash)')) ok('troca de senha na equipe renova a marca de quem trocou a propria'); else falha('rota de senha da equipe sem renovarMarcaSenha');

    echo "\n2. Login Steam: resposta tem que ser para este site\n";
    $nosso = 'https://meusite.exemplo/auth/steam/callback';
    $assin = 'signed,op_endpoint,claimed_id,identity,return_to,response_nonce,assoc_handle';
    $base  = ['openid_mode' => 'id_res', 'openid_claimed_id' => 'https://steamcommunity.com/openid/id/76561190000000001', 'openid_signed' => $assin];
    if (SteamAuth::returnToConfere($base + ['openid_return_to' => $nosso], $nosso)) ok('return_to nosso e assinado: aceita'); else falha('recusou o return_to certo');
    if (SteamAuth::returnToConfere($base + ['openid_return_to' => $nosso . '?x=1'], $nosso)) ok('return_to nosso com query: aceita'); else falha('recusou return_to com query');
    $outros = [
        'outro site'               => 'https://site-de-outro.exemplo/auth/steam/callback',
        'sufixo no host'           => 'https://meusite.exemplo.atacante.exemplo/auth/steam/callback',
        'caminho a mais'           => $nosso . '/../x',
        'http em vez de https'     => 'http://meusite.exemplo/auth/steam/callback',
        'vazio'                    => '',
    ];
    foreach ($outros as $nome => $rt) {
        if (!SteamAuth::returnToConfere($base + ['openid_return_to' => $rt], $nosso)) ok("recusa: $nome"); else falha("aceitou: $nome", $rt);
    }
    $semAssinar = ['openid_signed' => 'signed,op_endpoint,claimed_id,identity,response_nonce,assoc_handle'] + $base;
    if (!SteamAuth::returnToConfere(['openid_return_to' => $nosso] + $semAssinar, $nosso)) ok('recusa return_to fora da lista assinada'); else falha('aceitou return_to nao assinado');
    // verifyCallback recusa ANTES de ir a Steam (sem rede neste teste)
    if (SteamAuth::verifyCallback($base + ['openid_return_to' => $outros['outro site']], $nosso) === null) ok('verifyCallback recusa resposta de outro site sem consultar a Steam'); else falha('verifyCallback aceitou resposta de outro site');
    if (str_contains($idx, "SteamAuth::verifyCallback(\$params, rtrim(\$siteUrl, '/') . '/auth/steam/callback')")) ok('o callback passa o endereco esperado'); else falha('callback chama verifyCallback sem o endereco esperado');

    echo "\n3. Planilha de compras\n";
    if (preg_match("#/admin/purchases/export.*?fputcsv\(\\\$out, array_map\('csv_seguro'#s", $idx)) ok('linhas da planilha passam por csv_seguro'); else falha('planilha de compras sem csv_seguro');

    echo "\n--------------------------------------------------------------\n";
    if ($falhas) { echo "FALHOU: $falhas\n"; exit(1); }
    echo "TUDO OK\n";
}
