<?php
/*
 * Tela de cartas reaproveitada por Coleção, Wishlist e Dropados.
 * Espera $pagina = ['chave', 'titulo', 'selo', 'sub', 'status' => [...]]
 */
require_once __DIR__ . '/../lib/conexao.php';
require_once __DIR__ . '/../lib/cartas.php';
require_once __DIR__ . '/../lib/site.php';

$jogos    = listarJogos(conectar(), $pagina['status']);
$stats    = estatisticas($jogos);
$contagem = contagemPorFiltro($jogos);

$titulo = $pagina['titulo'];
$ativo  = $pagina['chave'];
require __DIR__ . '/topo.php';
?>

<header class="hero">
    <div class="hero-raios" aria-hidden="true"></div>
    <p class="hero-selo"><?= e($pagina['selo']) ?></p>
    <h1 class="hero-titulo"><?= e($pagina['titulo']) ?></h1>
    <p class="hero-sub"><?= e($pagina['sub']) ?></p>

    <div class="hero-stats">
        <?php foreach (statsDaPagina($ativo, $jogos, $stats) as [$valor, $rotulo, $casas, $ouro]): ?>
            <div class="stat<?= $ouro ? ' stat-ouro' : '' ?>">
                <strong data-alvo="<?= $valor ?>"<?= $casas ? ' data-casas="' . $casas . '"' : '' ?>>0</strong>
                <span><?= $rotulo ?></span>
            </div>
        <?php endforeach; ?>
    </div>
</header>

<section class="insignias" aria-label="Filtrar por categoria">
    <?php $n = 0; foreach (INSIGNIAS as $chave => $ins): ?>
        <?php if ($chave !== 'todos' && empty($contagem[$chave])) continue; ?>
        <button type="button" class="insignia" data-filtro="<?= $chave ?>"
                aria-pressed="<?= $chave === 'todos' ? 'true' : 'false' ?>"
                style="--forma:<?= $ins['forma'] ?>;--c1:<?= $ins['cores'][0] ?>;--c2:<?= $ins['cores'][1] ?>;--c3:<?= $ins['cores'][2] ?>;--n:<?= $n++ ?>">
            <span class="insignia-gema">
                <span class="insignia-faceta"></span>
                <svg viewBox="0 0 24 24" aria-hidden="true"><?= $ins['icone'] ?></svg>
            </span>
            <span class="insignia-nome"><?= e($ins['nome']) ?></span>
            <span class="insignia-qtd"><?= (int) $contagem[$chave] ?></span>
        </button>
    <?php endforeach; ?>
</section>

<nav class="painel" aria-label="Controles da coleção">
    <label class="busca">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        <input type="search" id="busca" placeholder="Buscar jogo, franquia, plataforma…" autocomplete="off">
        <kbd>/</kbd>
    </label>

    <select id="ordem" aria-label="Ordenar">
        <option value="ranking"><?= $ativo === 'wishlist' ? 'Hype' : 'Ranking' ?></option>
        <option value="nome">Nome (A–Z)</option>
        <option value="plataforma">Plataforma</option>
        <option value="zerado">Mais zerados</option>
    </select>

    <div class="grupo" role="group" aria-label="Layout">
        <button type="button" class="layout-btn" data-layout="grade" title="Grade">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/></svg>
        </button>
        <button type="button" class="layout-btn" data-layout="vitrine" title="Vitrine">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="8" height="14" rx="1.5"/><rect x="13" y="5" width="8" height="14" rx="1.5"/></svg>
        </button>
    </div>
</nav>

<p class="resultado" id="resultado" aria-live="polite"></p>

<main class="colecao" id="colecao">
<?php foreach ($jogos as $j):
    $r     = $j['raridade'];
    $cat   = CATEGORIAS[$j['categoria']];
    $img   = capaUrl($j['imagem']);
    $busca = implode(' ', [$j['nome'], $j['franquia'], $j['plataforma'], $j['genero'], $cat['nome']]);
    $hype  = $j['status'] === 'wishlist' ? chamas($j['hype'] !== null ? (int) $j['hype'] : null) : '';
?>
    <article class="carta raridade-<?= $r ?>"
             style="--cat:<?= $cat['cor'] ?>"
             data-categoria="<?= $j['categoria'] ?>"
             data-raridade="<?= $r ?>"
             data-pos="<?= $j['pos'] ?>"
             data-nome="<?= e($j['nome']) ?>"
             data-plataforma="<?= e($j['plataforma']) ?>"
             data-zerado="<?= (int) $j['vezes_zerado'] ?>"
             data-busca="<?= e($busca) ?>">
        <div class="carta-inner">

            <div class="face frente">
                <header class="topo">
                    <h2 title="<?= e($j['nome']) ?>"><?= e($j['nome']) ?></h2>
                    <?php if ($hype): ?>
                        <span class="nota nota-hype" title="Hype <?= (int) $j['hype'] ?> de 5"><?= $hype ?></span>
                    <?php else: ?>
                        <?= seloNota($j['nota'], $j['status'] === 'dropado' ? 'dropado' : $r) ?>
                    <?php endif; ?>
                </header>

                <div class="arte<?= $img ? '' : ' sem-imagem' ?>"<?= $img ? ' style="--capa:url(\'' . $img . '\')"' : '' ?>>
                    <span class="rank">#<?= $j['pos'] ?></span>
                    <?php if (isset(STATUS_FAIXA[$j['status']]) && $j['status'] !== $ativo && !($ativo === 'dropados')): ?>
                        <span class="faixa faixa-<?= $j['status'] ?>"><?= STATUS_FAIXA[$j['status']] ?></span>
                    <?php endif; ?>
                    <?php if ($img): ?>
                        <img src="<?= $img ?>" alt="Capa de <?= e($j['nome']) ?>" loading="lazy" decoding="async">
                    <?php endif; ?>
                    <div class="arte-fallback" aria-hidden="true">
                        <span class="arte-iniciais"><?= e(iniciais($j['nome'])) ?></span>
                        <span class="arte-genero"><?= e($j['genero']) ?></span>
                    </div>
                </div>

                <div class="linha">
                    <span><?= e($j['plataforma']) ?></span>
                    <span class="genero"><?= e($j['genero']) ?></span>
                </div>

                <div class="stats">
                    <?php if ($j['status'] === 'jogando' && $j['progresso'] !== null): ?>
                        <div class="linha"><span>Progresso</span><strong><?= (int) $j['progresso'] ?>%</strong></div>
                    <?php else: ?>
                        <div class="linha"><span>Zerado</span><strong><?= (int) $j['vezes_zerado'] ?>x</strong></div>
                    <?php endif; ?>
                    <div class="linha"><span>Última vez</span><strong><?= $j['ultimo_ano_jogado'] ?: '—' ?></strong></div>
                </div>

                <footer class="linha rodape">
                    <span class="franquia"><?= e($j['franquia']) ?></span>
                    <span class="raridade"><?= RARIDADE_NOME[$r] ?></span>
                </footer>

                <button type="button" class="btn-carta" data-virar title="Ou passe o mouse e espere 5s"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L3 20.5l1.5-4.9A8 8 0 1 1 21 12z"/></svg>Comentário</button>
                <span class="virar-aviso" aria-hidden="true"><i></i></span>
            </div>

            <div class="face verso">
                <span class="rotulo">Comentário</span>
                <p class="comentario"><?= e($j['comentario']) ?: 'Sem comentário ainda.' ?></p>
                <dl class="ficha">
                    <div><dt>Categoria</dt><dd><?= e($cat['nome']) ?></dd></div>
                    <div><dt>Status</dt><dd><?= STATUS_NOME[$j['status']] ?? e($j['status']) ?></dd></div>
                    <div><dt>Raridade</dt><dd><?= RARIDADE_NOME[$r] ?></dd></div>
                    <div><dt>Ranking</dt><dd>#<?= $j['pos'] ?></dd></div>
                </dl>
                <?php if ($j['link_video']): ?>
                    <a class="btn-carta btn-video" href="<?= e($j['link_video']) ?>" target="_blank" rel="noopener noreferrer">▶ Ver vídeo</a>
                <?php endif; ?>
                <button type="button" class="btn-carta" data-virar><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 6l-6 6 6 6M4 12h16"/></svg>Voltar</button>
            </div>

        </div>
    </article>
<?php endforeach; ?>
</main>

<div class="vazio" id="vazio"<?= $jogos ? ' hidden' : '' ?>>
    <p class="vazio-titulo">Nenhuma carta encontrada</p>
    <p><?= $jogos ? 'Tente outra busca ou escolha outra insígnia.' : 'Nada por aqui ainda. Adicione pelo painel admin.' ?></p>
</div>

<?php
$jsExtra = ['/js/cartas.js'];
require __DIR__ . '/rodape.php';
