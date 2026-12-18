<?php
/* Espera: $titulo (string), $ativo (chave do MENU), $cssExtra (array opcional) */
$cssExtra = $cssExtra ?? [];
?>
<!doctype html>
<html lang="pt-BR" data-tema="neon" data-layout="grade">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> · Gobirudo Games</title>
    <meta name="description" content="Minha coleção de jogos em cartas colecionáveis.">
    <script>
        try {
            var t = localStorage.getItem('gg-tema');
            var l = localStorage.getItem('gg-layout');
            if (t) document.documentElement.dataset.tema = t;
            if (l) document.documentElement.dataset.layout = l;
        } catch (e) {}
    </script>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="<?= asset('/css/cartas.css') ?>">
    <link rel="stylesheet" href="<?= asset('/css/site.css') ?>">
    <link rel="stylesheet" href="<?= asset('/css/temas.css') ?>">
    <link rel="stylesheet" href="<?= asset('/css/molduras.css') ?>">
    <?php foreach ($cssExtra as $css): ?>
        <link rel="stylesheet" href="<?= e(asset($css)) ?>">
    <?php endforeach; ?>
</head>
<body class="pagina-<?= e($ativo) ?>">
<canvas id="particulas" aria-hidden="true"></canvas>
<?= seloSprite() ?>

<header class="barra-site">
    <nav class="menu" aria-label="Páginas">
        <?php foreach (MENU as $chave => [$href, $nome]): ?>
            <a href="<?= $href ?>"<?= $chave === $ativo ? ' aria-current="page"' : '' ?>><?= $nome ?></a>
        <?php endforeach; ?>
    </nav>

    <a class="marca" href="/" data-texto="Dashboard Gamer"><span>Dashboard Gamer</span></a>


    <div class="seletor-tema">
        <button type="button" class="seletor-botao" id="seletor-botao" aria-expanded="false" aria-controls="seletor-lista">
            <span class="orbe orbe-neon" id="seletor-orbe"></span>
            <span class="nome-tema" id="seletor-nome">Tema</span>
            <span class="seta" aria-hidden="true">▾</span>
        </button>
        <div class="seletor-lista" id="seletor-lista" role="group" aria-label="Escolha um tema" hidden>
            <?php foreach (TEMAS as $chave => [$nome, $desc, $icone]): ?>
                <button type="button" class="tema-btn" data-tema="<?= $chave ?>" data-nome="<?= $nome ?>">
                    <span class="orbe orbe-<?= $chave ?>"><?= $icone ?></span>
                    <span class="tema-info"><strong><?= $nome ?></strong><small><?= $desc ?></small></span>
                </button>
            <?php endforeach; ?>
        </div>
    </div>
</header>
