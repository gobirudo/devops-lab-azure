<?php
/* Dados da home e do cabeçalho compartilhado. */

const MENU = [
    'home'     => ['/',              'Home'],
    'colecao'  => ['/colecao.php',   'Coleção'],
    'wishlist' => ['/wishlist.php',  'Wishlist'],
    'dropados' => ['/dropados.php',  'Dropados'],
];

/* chave => [nome, descrição curta, ícone] */
const TEMAS = [
    'holo'       => ['Holográfico',  'Brilho de carta rara', '✨'],
    'retro'      => ['Retrô 16-bit', 'Pixel e nostalgia',    '👾'],
    'neon'       => ['Neon Cyber',   'Noite de arcade',      '🌃'],
    'tech'       => ['Tech',         'Painel de infra',      '💻'],
    'pergaminho' => ['Pergaminho',   'Tomo de RPG antigo',   '📜'],
    'gatinho'    => ['Gatinho',      'Patinhas e pastel',    '🐱'],
    'jardim'     => ['Jardim',       'Pétalas ao vento',     '🌸'],
    'jurassico'  => ['Jurássico',    'Selva pré-histórica',  '🦖'],
    'espacial'   => ['Espacial',     'Rumo às estrelas',     '🚀'],
    'oceano'     => ['Oceano',       'Mergulho profundo',    '🌊'],
    'doces'      => ['Doces',        'Loja de guloseimas',   '🍭'],
];

/* Endereco de CSS/JS com "?v=<data do arquivo>".
   Cada deploy muda a data => o navegador e o Cloudflare baixam o arquivo
   novo em vez de usar a copia velha do cache. */
function asset(string $url): string
{
    $arquivo = __DIR__ . '/..' . $url;
    return is_file($arquivo) ? $url . '?v=' . filemtime($arquivo) : $url;
}

function perfil(PDO $pdo): array
{
    $p = $pdo->query('SELECT * FROM perfil WHERE id = 1')->fetch();
    return $p ?: ['nome' => 'Gobirudo', 'cargo' => '', 'bio' => '', 'tags' => '', 'linkedin' => '', 'github' => ''];
}

function musicas(PDO $pdo): array
{
    return $pdo->query('SELECT * FROM musicas ORDER BY ordem, id')->fetchAll();
}

function topColecao(array $jogos, int $qtd = 10): array
{
    $validos = array_filter($jogos, fn($j) => in_array($j['status'], ['zerado', 'jogando'], true) && $j['nota'] !== null);
    return array_slice(array_values($validos), 0, $qtd);
}

function topWishlist(array $jogos, int $qtd = 10): array
{
    $lista = array_values(array_filter($jogos, fn($j) => $j['status'] === 'wishlist'));
    usort($lista, fn($a, $b) => ((int) $b['hype'] <=> (int) $a['hype']) ?: strcmp($a['nome'], $b['nome']));
    return array_slice($lista, 0, $qtd);
}

function jogandoAgora(array $jogos): ?array
{
    $jogando = array_values(array_filter($jogos, fn($j) => $j['status'] === 'jogando'));
    usort($jogando, fn($a, $b) => ($b['progresso'] !== null) <=> ($a['progresso'] !== null));
    return $jogando[0] ?? null;
}

/* Jogando agora (home): ate 1 offline + 1 online.
   Se nao tiver online, mostra ate 2 offline (e vice-versa). */
function jogandoAgoraLista(array $jogos): array
{
    $jogando = array_values(array_filter($jogos, fn($j) => $j['status'] === 'jogando'));
    usort($jogando, fn($a, $b) => ($b['progresso'] !== null) <=> ($a['progresso'] !== null));
    $off = array_values(array_filter($jogando, fn($j) => empty($j['online'])));
    $on  = array_values(array_filter($jogando, fn($j) => !empty($j['online'])));
    $lista = array_filter([$off[0] ?? null, $on[0] ?? null]);
    foreach ($jogando as $j) {
        if (count($lista) >= 2) break;
        if (!in_array($j, $lista, true)) $lista[] = $j;
    }
    return array_values($lista);
}

/* Mesma carta o dia inteiro; muda à meia-noite. */
function cartaDoDia(array $jogos): ?array
{
    $boas = array_values(array_filter($jogos, fn($j) => $j['nota'] !== null && $j['nota'] >= 9));
    if (!$boas) return null;
    return $boas[crc32(date('Y-m-d')) % count($boas)];
}

function capaUrl(?string $arquivo): ?string
{
    return $arquivo ? '/uploads/' . rawurlencode($arquivo) : null;
}

function chamas(?int $hype): string
{
    return $hype ? str_repeat('🔥', max(1, min(5, $hype))) : '';
}

/* Os 4 números do topo mudam conforme a página: [valor, rótulo, casas decimais, destaque] */
function statsDaPagina(string $pagina, array $jogos, array $stats): array
{
    $plataformas = count(array_unique(array_column($jogos, 'plataforma')));

    if ($pagina === 'wishlist') {
        $hypes = array_filter(array_column($jogos, 'hype'), fn($h) => $h !== null);
        return [
            [$stats['total'], 'Cartas', 0, false],
            [$hypes ? round(array_sum($hypes) / count($hypes), 1) : 0, 'Hype médio', 1, true],
            [count(array_filter($jogos, fn($j) => !empty($j['link_video']))), 'Com vídeo', 0, false],
            [$plataformas, 'Plataformas', 0, false],
        ];
    }
    if ($pagina === 'dropados') {
        return [
            [$stats['total'], 'Cartas', 0, false],
            [$stats['media'], 'Nota média', 1, true],
            [$plataformas, 'Plataformas', 0, false],
            [count(array_unique(array_column($jogos, 'franquia'))), 'Franquias', 0, false],
        ];
    }
    return [
        [$stats['total'], 'Cartas', 0, false],
        [$stats['lendarias'], 'Lendárias', 0, true],
        [$stats['zeradas'], 'Vezes zerado', 0, false],
        [$stats['media'], 'Nota média', 1, false],
    ];
}
