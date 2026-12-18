<?php
/*
 * Login do admin: sessão protegida, token CSRF e freio contra força bruta.
 */

const PROXY_CONFIAVEL  = '10.10.10.11';  // SRV-EDGE antigo (so se faltar o entra.php)
const SESSAO_MINUTOS   = 30;
const MAX_TENTATIVAS   = 5;
const JANELA_MINUTOS   = 15;

/* Config do login Entra. Dois modos:
 * - VMs (padrao): o Ansible escreve /etc/gobirudo-games/entra.php
 *     entra   = true mostra o botao "Entrar com conta Microsoft"
 *     edge_ip = IP do SRV-EDGE (unico que pode mandar o cabecalho X-Entra-Email)
 * - App Service (PaaS, Extra 3): variavel de ambiente ENTRA_MODO=easyauth.
 *     Quem faz o login e o "Authentication" do proprio App Service (Easy Auth).
 *     Ele entrega o e-mail no cabecalho X-MS-CLIENT-PRINCIPAL-NAME e apaga
 *     esse cabecalho de qualquer pedido que chegue de fora (nao da para falsificar).
 * 'botao' = para onde o botao da tela de login leva. */
function configEntra(): array
{
    static $cfg = null;
    if ($cfg === null) {
        if (getenv('ENTRA_MODO') === 'easyauth') {
            // .php no fim: o Nginx do App Service nao tem as URLs limpas das VMs
            $cfg = ['entra' => true, 'edge_ip' => '', 'modo' => 'easyauth',
                    'botao' => '/.auth/login/aad?post_login_redirect_uri=/admin/entra.php'];
        } else {
            $arquivo = '/etc/gobirudo-games/entra.php';
            $cfg = is_file($arquivo) ? (array) require $arquivo : [];
            $cfg += ['entra' => false, 'edge_ip' => '', 'modo' => 'nginx', 'botao' => '/admin/entra'];
        }
    }
    return $cfg;
}

/* E-mail confirmado pela Microsoft, conforme o modo. Vazio = nao confiavel. */
function emailEntraConfirmado(array $cfg): string
{
    if (empty($cfg['entra'])) return '';
    if ($cfg['modo'] === 'easyauth') {
        // So aceita se o provedor foi o Entra (aad); o App Service escreve os dois
        if (strtolower((string) ($_SERVER['HTTP_X_MS_CLIENT_PRINCIPAL_IDP'] ?? '')) !== 'aad') return '';
        return strtolower(trim((string) ($_SERVER['HTTP_X_MS_CLIENT_PRINCIPAL_NAME'] ?? '')));
    }
    // VMs: o cabecalho so vale se veio do IP do SRV-EDGE
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if ($cfg['edge_ip'] === '' || !hash_equals((string) $cfg['edge_ip'], $ip)) return '';
    return strtolower(trim((string) ($_SERVER['HTTP_X_ENTRA_EMAIL'] ?? '')));
}

function iniciarSessao(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;

    session_name('gg_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/admin',
        'httponly' => true,       // JavaScript não lê o cookie
        'samesite' => 'Strict',   // outro site não consegue usar sua sessão
        // Sempre Secure: o Apache recebe HTTP do Nginx (HTTPS fica no EDGE),
        // entao $_SERVER['HTTPS'] vinha vazio e o cookie ia SEM Secure
        'secure'   => true,
    ]);
    session_start();
}

function usuarioLogado(): ?string
{
    iniciarSessao();
    if (empty($_SESSION['usuario'])) return null;

    if (time() - ($_SESSION['ativo_em'] ?? 0) > SESSAO_MINUTOS * 60) {
        encerrarSessao();
        return null;
    }
    $_SESSION['ativo_em'] = time();
    return $_SESSION['usuario'];
}

function exigirLogin(): string
{
    $usuario = usuarioLogado();
    if ($usuario === null) {
        header('Location: /admin/login.php');
        exit;
    }
    return $usuario;
}

function entrar(string $usuario): void
{
    iniciarSessao();
    session_regenerate_id(true);   // troca o ID para evitar sequestro de sessão
    $_SESSION['usuario']  = $usuario;
    $_SESSION['ativo_em'] = time();
}

function encerrarSessao(): void
{
    iniciarSessao();
    $_SESSION = [];
    setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => '/admin']);
    session_destroy();
}

/* ---------- CSRF ---------- */

function tokenCsrf(): string
{
    iniciarSessao();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function campoCsrf(): string
{
    return '<input type="hidden" name="csrf" value="' . tokenCsrf() . '">';
}

function validarCsrf(): void
{
    iniciarSessao();
    if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Formulário expirado. Volte e recarregue a página.');
    }
}

/* ---------- Força bruta ---------- */

function ipCliente(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    // App Service (PaaS): o balanceador da Azure fica na frente e poe o IP real
    // do visitante no FIM do X-Forwarded-For, as vezes com porta ("1.2.3.4:5678").
    // Ligado so com CONFIAR_XFF=1 nas Application Settings.
    if (getenv('CONFIAR_XFF') === '1' && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $lista = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $real  = preg_replace('/:\d+$/', '', trim(end($lista)));
        if (filter_var($real, FILTER_VALIDATE_IP)) return $real;
    }
    // Só confia no cabeçalho se a requisição veio do nosso Nginx
    $proxy = configEntra()['edge_ip'] ?: PROXY_CONFIAVEL;
    if ($ip === $proxy && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $lista = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $real  = trim(end($lista));
        if (filter_var($real, FILTER_VALIDATE_IP)) return $real;
    }
    return $ip;
}

function loginBloqueado(PDO $pdo, string $ip): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM login_tentativas WHERE ip = ? AND criado_em > ' . sqlMinutosAtras($pdo, JANELA_MINUTOS));
    $stmt->execute([$ip]);
    return (int) $stmt->fetchColumn() >= MAX_TENTATIVAS;
}

function registrarFalha(PDO $pdo, string $ip): void
{
    $pdo->prepare('INSERT INTO login_tentativas (ip) VALUES (?)')->execute([$ip]);
}

function limparFalhas(PDO $pdo, string $ip): void
{
    $pdo->prepare('DELETE FROM login_tentativas WHERE ip = ? OR criado_em < ' . sqlMinutosAtras($pdo, 24 * 60))->execute([$ip]);
}
