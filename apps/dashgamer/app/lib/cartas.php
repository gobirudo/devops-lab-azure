<?php
const STATUS_FAIXA = [
    'dropado'  => 'Dropado',
    'wishlist' => 'Wishlist',
    'jogando'  => 'Jogando',
];

const STATUS_NOME = [
    'zerado'  => 'Zerado',
    'jogando' => 'Jogando',
    'dropado'  => 'Dropado',
    'wishlist' => 'Wishlist',
];

const RARIDADE_NOME = [
    'lendario' => 'Lendário',
    'epico'    => 'Épico',
    'raro'     => 'Raro',
    'comum'    => 'Comum',
    'sem-nota' => 'Sem nota',
];

const CATEGORIAS = [
    'rpg'        => ['nome' => 'RPG',        'cor' => '#a371f7', 'generos' => ['JRPG', 'Action RPG', 'RPG ocidental']],
    'acao'       => ['nome' => 'Ação',       'cor' => '#f85149', 'generos' => ['Ação-aventura', 'Hack and slash', 'Metroidvania', 'Ação']],
    'estrategia' => ['nome' => 'Estratégia', 'cor' => '#2ec4b6', 'generos' => ['Tático', 'Card Game']],
    'corrida'    => ['nome' => 'Corrida',    'cor' => '#ff9f1c', 'generos' => ['Corrida']],
    'esporte'    => ['nome' => 'Esporte',    'cor' => '#3fb950', 'generos' => ['Esporte']],
    'outros'     => ['nome' => 'Outros',     'cor' => '#8b949e', 'generos' => []],
];

const INSIGNIAS = [
    'todos' => [
        'nome'  => 'Todos',
        'forma' => 'circle(50% at 50% 50%)',
        'cores' => ['#f4f7fb', '#9aa6b8', '#3f4a5c'],
        'icone' => '<path d="M3 8l4 4 5-7 5 7 4-4-2 11H5z"/>',
    ],
    'lendario' => [
        'nome'  => 'Lendárias',
        'forma' => 'polygon(50% 0%, 63% 33%, 98% 35%, 71% 57%, 80% 92%, 50% 73%, 20% 92%, 29% 57%, 2% 35%, 37% 33%)',
        'cores' => ['#fff3b0', '#f5b700', '#8a5a00'],
        'icone' => '<path d="M12 7v10M7 12h10"/>',
    ],
    'rpg' => [
        'nome'  => 'RPG',
        'forma' => 'polygon(50% 0%, 100% 14%, 100% 55%, 50% 100%, 0% 55%, 0% 14%)',
        'cores' => ['#dccbff', '#8b5cf6', '#3b1d8a'],
        'icone' => '<path d="M19 5L9.5 14.5M14 5h5v5M7 13.5l3.5 3.5M5 19l2.8-2.8"/>',
    ],
    'acao' => [
        'nome'  => 'Ação',
        'forma' => 'polygon(25% 4%, 75% 4%, 100% 50%, 75% 96%, 25% 96%, 0% 50%)',
        'cores' => ['#ffb8b0', '#ef4444', '#7f1d1d'],
        'icone' => '<path d="M13 2L4.5 13.5h6.5l-1 8.5 8.5-11.5H12z"/>',
    ],
    'estrategia' => [
        'nome'  => 'Estratégia',
        'forma' => 'polygon(50% 0%, 100% 50%, 50% 100%, 0% 50%)',
        'cores' => ['#aef5ea', '#14b8a6', '#0f4f48'],
        'icone' => '<rect x="7" y="5" width="10" height="14" rx="2"/><path d="M12 9.5l2 2.5-2 2.5-2-2.5z"/>',
    ],
    'corrida' => [
        'nome'  => 'Corrida',
        'forma' => 'polygon(30% 0%, 70% 0%, 100% 30%, 100% 70%, 70% 100%, 30% 100%, 0% 70%, 0% 30%)',
        'cores' => ['#ffd6a3', '#f97316', '#7c2d12'],
        'icone' => '<path d="M6 21V4M6 4h12l-3 4 3 4H6"/>',
    ],
    'esporte' => [
        'nome'  => 'Esporte',
        'forma' => 'polygon(50% 0%, 100% 38%, 82% 100%, 18% 100%, 0% 38%)',
        'cores' => ['#c2f7b2', '#22c55e', '#14532d'],
        'icone' => '<circle cx="12" cy="13" r="7"/><path d="M12 6v14M5 13h14"/>',
    ],
    'outros' => [
        'nome'  => 'Outros',
        'forma' => 'circle(50% at 50% 50%)',
        'cores' => ['#e5e7eb', '#6b7280', '#1f2937'],
        'icone' => '<circle cx="7" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="17" cy="12" r="1.5"/>',
    ],
];

function categoriaDoGenero(string $genero): string
{
    foreach (CATEGORIAS as $chave => $categoria) {
        if (in_array($genero, $categoria['generos'], true)) {
            return $chave;
        }
    }
    return 'outros';
}

function raridade(?float $nota): string
{
    if ($nota === null) return 'sem-nota';
    if ($nota >= 9.8)   return 'lendario';
    if ($nota >= 9.5)   return 'epico';
    if ($nota >= 9.0)   return 'raro';
    return 'comum';
}

function listarJogos(PDO $pdo, ?array $status = null): array
{
    $sql = 'SELECT * FROM jogos';
    if ($status) {
        $sql .= ' WHERE status IN (' . implode(',', array_fill(0, count($status), '?')) . ')';
    }
    // CASE no lugar de "nota IS NULL": funciona no MariaDB e no SQL Server (sem nota vai pro fim)
    $sql .= ' ORDER BY CASE WHEN nota IS NULL THEN 1 ELSE 0 END, nota DESC, CASE WHEN hype IS NULL THEN 1 ELSE 0 END, hype DESC, nome';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($status ? array_values($status) : []);
    $jogos = $stmt->fetchAll();

    foreach ($jogos as $i => &$jogo) {
        $jogo['nota']      = $jogo['nota'] === null ? null : (float) $jogo['nota'];
        $jogo['raridade']  = raridade($jogo['nota']);
        $jogo['categoria'] = categoriaDoGenero($jogo['genero']);
        $jogo['pos']       = $i + 1;
    }
    unset($jogo);

    return $jogos;
}

function todosGeneros(): array
{
    return array_merge(...array_values(array_column(CATEGORIAS, 'generos')));
}

function estatisticas(array $jogos): array
{
    $notas = array_filter(array_column($jogos, 'nota'), fn($n) => $n !== null);

    return [
        'total'     => count($jogos),
        'lendarias' => count(array_filter($jogos, fn($j) => $j['raridade'] === 'lendario')),
        'zeradas'   => array_sum(array_map('intval', array_column($jogos, 'vezes_zerado'))),
        'media'     => $notas ? round(array_sum($notas) / count($notas), 1) : 0,
    ];
}

function contagemPorFiltro(array $jogos): array
{
    $contagem = ['todos' => count($jogos), 'lendario' => 0];
    foreach (array_keys(CATEGORIAS) as $chave) {
        $contagem[$chave] = 0;
    }
    foreach ($jogos as $jogo) {
        $contagem[$jogo['categoria']]++;
        if ($jogo['raridade'] === 'lendario') {
            $contagem['lendario']++;
        }
    }
    return $contagem;
}

function formatarNota(?float $nota): string
{
    if ($nota === null) return '—';
    return $nota == floor($nota) ? (string) (int) $nota : number_format($nota, 1, ',', '');
}

function iniciais(string $nome): string
{
    $partes = preg_split('/[\s:\-\/]+/u', $nome, -1, PREG_SPLIT_NO_EMPTY);
    $saida  = '';

    foreach ($partes as $parte) {
        if (preg_match('/^([IVX]+|\d+)$/u', $parte)) {
            $saida .= $parte;
        } elseif (preg_match('/^(\p{Lu})/u', $parte, $m)) {
            $saida .= $m[1];
        }
    }

    $letras = preg_split('//u', $saida !== '' ? $saida : $nome, -1, PREG_SPLIT_NO_EMPTY);
    return implode('', array_slice($letras, 0, 5));
}

function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}


/* ---------- Selo de nota (badge 3D) ---------- */

const SELO_CORES = [
    //            claro      vivo       médio      escuro     bordaescura  texto
    'lendario' => ['#fff6bd', '#ffc61a', '#e08a00', '#8a4b00', '#4a2600', '#2b1500'],
    'epico'    => ['#f4e8ff', '#b784ff', '#7b3fe4', '#42158f', '#220a52', '#1d0845'],
    'raro'     => ['#dcf3ff', '#5db4ff', '#1d73e0', '#0c3d96', '#061f56', '#04163f'],
    'comum'    => ['#f4f6f8', '#b4bec8', '#7c8792', '#444c55', '#20252b', '#1a1e23'],
    'dropado'  => ['#d8c9bd', '#9a877b', '#6b5a52', '#3a2f2b', '#150f0d', '#f0e2d6'],
    'sem-nota' => ['#e9ecef', '#aab2ba', '#78818a', '#414850', '#1e2226', '#1a1e23'],
];

function seloPontos(float $k): string
{
    $v = [[0, -54], [46, -27], [46, 27], [0, 54], [-46, 27], [-46, -27]];
    return implode(' ', array_map(fn($p) => round(50 + $p[0] * $k, 2) . ',' . round(56 + $p[1] * $k, 2), $v));
}

/* Definições (uma vez por página). Cada raridade vira um <symbol> reutilizável. */
function seloSprite(): string
{
    $rim = seloPontos(1); $bev = seloPontos(.86); $fac = seloPontos(.76);
    $f = fn($i) => explode(' ', $fac)[$i];
    [$top, $ur, $lr, $bot, $ll, $ul] = array_map(fn($i) => explode(',', explode(' ', $fac)[$i]), range(0, 5));
    $facetaTopo   = "$ul[0],$ul[1] $top[0],$top[1] $ur[0],$ur[1] 50,56";
    $facetaEsq    = "$ul[0],$ul[1] 50,56 $ll[0],$ll[1]";
    $facetaDir    = "$ur[0],$ur[1] $lr[0],$lr[1] 50,56";
    $facetaBaixo  = "50,56 $lr[0],$lr[1] $bot[0],$bot[1] $ll[0],$ll[1]";
    $h = '<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false"><defs>';
    foreach (SELO_CORES as $r => [$c0, $c1, $c2, $c3, $c4]) {
        $h .= "<linearGradient id=\"rim-$r\" x1=\"0\" y1=\"0\" x2=\"1\" y2=\"1\"><stop offset=\"0\" stop-color=\"$c0\"/><stop offset=\".28\" stop-color=\"$c1\"/><stop offset=\".5\" stop-color=\"$c3\"/><stop offset=\".75\" stop-color=\"$c2\"/><stop offset=\"1\" stop-color=\"$c0\"/></linearGradient>"
             . "<linearGradient id=\"bev-$r\" x1=\"1\" y1=\"1\" x2=\"0\" y2=\"0\"><stop offset=\"0\" stop-color=\"$c0\"/><stop offset=\".5\" stop-color=\"$c2\"/><stop offset=\"1\" stop-color=\"$c4\"/></linearGradient>"
             . "<radialGradient id=\"face-$r\" cx=\".35\" cy=\".25\" r=\".95\"><stop offset=\"0\" stop-color=\"$c0\"/><stop offset=\".4\" stop-color=\"$c1\"/><stop offset=\"1\" stop-color=\"$c2\"/></radialGradient>";
    }
    $h .= '<radialGradient id="spec" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#fff" stop-opacity=".95"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></radialGradient>';
    foreach (SELO_CORES as $r => [$c0, $c1, $c2, $c3, $c4]) {
        $h .= "<symbol id=\"selo-$r\" viewBox=\"0 0 100 112\">"
            . "<polygon points=\"$rim\" fill=\"url(#rim-$r)\" stroke=\"$c4\" stroke-width=\"1.6\" stroke-linejoin=\"round\"/>"
            . "<polygon points=\"$bev\" fill=\"url(#bev-$r)\" stroke=\"$c4\" stroke-opacity=\".55\" stroke-width=\"1\"/>"
            . "<polygon points=\"$fac\" fill=\"url(#face-$r)\" stroke=\"$c4\" stroke-opacity=\".5\" stroke-width=\".8\"/>"
            . "<polygon points=\"$facetaTopo\" fill=\"#fff\" fill-opacity=\".34\"/>"
            . "<polygon points=\"$facetaEsq\" fill=\"#fff\" fill-opacity=\".12\"/>"
            . "<polygon points=\"$facetaDir\" fill=\"#000\" fill-opacity=\".16\"/>"
            . "<polygon points=\"$facetaBaixo\" fill=\"#000\" fill-opacity=\".26\"/>"
            . "<g stroke=\"#fff\" stroke-opacity=\".4\" stroke-width=\".8\" fill=\"none\"><path d=\"M50 56L$ul[0] $ul[1]M50 56L$ur[0] $ur[1]M50 56L$top[0] $top[1]M50 56L$ll[0] $ll[1]M50 56L$lr[0] $lr[1]M50 56L$bot[0] $bot[1]\"/></g>"
            . "<polyline points=\"6,29 50,4 94,29\" fill=\"none\" stroke=\"#fff\" stroke-opacity=\".85\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"/>"
            . "<polyline points=\"6,83 6,31\" fill=\"none\" stroke=\"#fff\" stroke-opacity=\".5\" stroke-width=\"1.6\" stroke-linecap=\"round\"/>"
            . ($r === 'dropado'
                ? "<polygon points=\"78,14 96,29 88,36 80,30 82,22\" fill=\"#150f0d\" fill-opacity=\".85\"/>"
                  . "<path d=\"M78 14L82 22L80 30L88 36\" fill=\"none\" stroke=\"#e8d8cc\" stroke-opacity=\".55\" stroke-width=\"1.2\"/>"
                  . "<path d=\"M30 14L38 30L31 40L44 55L36 70L47 84L42 96\" fill=\"none\" stroke=\"#0d0807\" stroke-width=\"2.6\" stroke-linejoin=\"bevel\"/>"
                  . "<path d=\"M31.2 14L39.2 30L32.2 40L45.2 55L37.2 70L48.2 84L43.2 96\" fill=\"none\" stroke=\"#e8d8cc\" stroke-opacity=\".5\" stroke-width=\".9\"/>"
                  . "<path d=\"M44 55L64 50L72 62L90 60M38 70L20 74M47 84L66 90\" fill=\"none\" stroke=\"#0d0807\" stroke-width=\"1.8\" stroke-linejoin=\"bevel\"/>"
                  . "<path d=\"M45 56L65 51L73 63L91 61\" fill=\"none\" stroke=\"#e8d8cc\" stroke-opacity=\".35\" stroke-width=\".7\"/>"
                  . "<ellipse cx=\"60\" cy=\"84\" rx=\"7\" ry=\"3\" fill=\"#ff5a1f\" fill-opacity=\".25\"/>"
                : "<ellipse cx=\"36\" cy=\"30\" rx=\"17\" ry=\"7\" fill=\"url(#spec)\" transform=\"rotate(-32 36 30)\"/>"
                  . "<path d=\"M80 20l1.8 5.2 5.2 1.8-5.2 1.8-1.8 5.2-1.8-5.2-5.2-1.8 5.2-1.8z\" fill=\"#fff\" fill-opacity=\".95\"/>"
                  . "<path d=\"M21 90l1 3 3 1-3 1-1 3-1-3-3-1 3-1z\" fill=\"#fff\" fill-opacity=\".7\"/>")
            . '</symbol>';
    }
    return $h . '</defs></svg>';
}

function seloNota(?float $nota, string $raridade, string $classe = ''): string
{
    $r = isset(SELO_CORES[$raridade]) ? $raridade : 'sem-nota';
    return '<span class="nota selo selo-' . $r . ($classe ? ' ' . $classe : '') . '" title="Nota ' . formatarNota($nota) . '">'
         . '<svg viewBox="0 0 100 112" aria-hidden="true"><use href="#selo-' . $r . '"/></svg>'
         . '<b>' . formatarNota($nota) . '</b></span>';
}
