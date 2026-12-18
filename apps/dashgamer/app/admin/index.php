<?php
require __DIR__ . '/_inicio.php';
require __DIR__ . '/../lib/site.php';

$filtro = $_GET['status'] ?? '';
$busca  = trim((string) ($_GET['q'] ?? ''));

$where = [];
$args  = [];
if (isset(STATUS_NOME[$filtro])) { $where[] = 'status = ?'; $args[] = $filtro; }
if ($busca !== '')               { $where[] = '(nome LIKE ? OR franquia LIKE ? OR plataforma LIKE ?)'; array_push($args, "%$busca%", "%$busca%", "%$busca%"); }

$sql  = 'SELECT * FROM jogos' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY atualizado_em DESC, nome';
$stmt = $pdo->prepare($sql);
$stmt->execute($args);
$jogos = $stmt->fetchAll();

$kpi = $pdo->query("SELECT COUNT(*) total,
                           SUM(CASE WHEN imagem IS NOT NULL THEN 1 ELSE 0 END) com_capa,
                           SUM(CASE WHEN status = 'wishlist' THEN 1 ELSE 0 END) wishlist,
                           SUM(CASE WHEN status = 'dropado' THEN 1 ELSE 0 END) dropados
                    FROM jogos")->fetch();

$titulo = 'Jogos';
$ativo  = 'jogos';
require __DIR__ . '/../partials/admin_topo.php';
?>
<div class="cab">
    <h1>Jogos</h1>
    <a class="btn pri" href="/admin/jogo.php">+ Novo jogo</a>
</div>

<div class="kpis">
    <div><strong><?= (int) $kpi['total'] ?></strong><span>Total</span></div>
    <div><strong><?= (int) $kpi['com_capa'] ?></strong><span>Com capa</span></div>
    <div><strong class="roxo"><?= (int) $kpi['wishlist'] ?></strong><span>Wishlist</span></div>
    <div><strong class="vermelho"><?= (int) $kpi['dropados'] ?></strong><span>Dropados</span></div>
</div>

<section class="caixa">
    <form class="filtros" method="get">
        <input type="search" name="q" value="<?= e($busca) ?>" placeholder="Buscar por nome, franquia ou plataforma…">
        <a class="chip<?= $filtro === '' ? ' on' : '' ?>" href="/admin/">Todos</a>
        <?php foreach (STATUS_NOME as $chave => $nome): ?>
            <a class="chip<?= $filtro === $chave ? ' on' : '' ?>" href="?status=<?= $chave ?>"><?= $nome ?></a>
        <?php endforeach; ?>
    </form>

    <table class="tabela">
        <thead><tr><th></th><th>Jogo</th><th>Nota</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($jogos as $j): ?>
            <tr>
                <td>
                    <?php if ($j['imagem']): ?>
                        <img class="thumb" src="<?= capaUrl($j['imagem']) ?>" alt="" loading="lazy">
                    <?php else: ?>
                        <span class="thumb thumb-vazia"></span>
                    <?php endif; ?>
                </td>
                <td><a class="nome" href="/admin/jogo.php?id=<?= (int) $j['id'] ?>"><?= e($j['nome']) ?></a>
                    <small><?= e($j['plataforma']) ?> · <?= e($j['genero']) ?></small></td>
                <td><?= $j['status'] === 'wishlist' ? chamas($j['hype'] !== null ? (int) $j['hype'] : null) : formatarNota($j['nota'] === null ? null : (float) $j['nota']) ?></td>
                <td><span class="st st-<?= $j['status'] ?>"><?= STATUS_NOME[$j['status']] ?></span></td>
                <td class="acoes">
                    <a href="/admin/jogo.php?id=<?= (int) $j['id'] ?>" title="Editar">✎</a>
                    <form method="post" action="/admin/excluir.php" onsubmit="return confirm('Excluir <?= e(addslashes($j['nome'])) ?>?')">
                        <?= campoCsrf() ?>
                        <input type="hidden" name="id" value="<?= (int) $j['id'] ?>">
                        <button type="submit" title="Excluir">🗑</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$jogos): ?>
            <tr><td colspan="5" class="vazio">Nenhum jogo encontrado.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</section>
<?php require __DIR__ . '/../partials/admin_rodape.php';
