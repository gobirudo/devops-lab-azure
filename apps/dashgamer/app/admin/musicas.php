<?php
require __DIR__ . '/_inicio.php';
require __DIR__ . '/../lib/site.php';

/* Aceita link do YouTube em qualquer formato e devolve só o ID de 11 caracteres */
function idDoYoutube(string $url): ?string
{
    $url = trim($url);
    if (preg_match('~^[A-Za-z0-9_-]{11}$~', $url)) return $url;
    if (preg_match('~(?:youtu\.be/|[?&]v=|/embed/|/shorts/|/live/)([A-Za-z0-9_-]{11})~', $url, $m)) return $m[1];
    return null;
}

$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'adicionar') {
        $titulo = trim((string) ($_POST['titulo'] ?? ''));
        $jogo   = trim((string) ($_POST['jogo'] ?? ''));
        $yt     = idDoYoutube((string) ($_POST['youtube'] ?? ''));

        if ($titulo === '') $erros[] = 'Informe o nome da música.';
        if ($yt === null)   $erros[] = 'Link do YouTube não reconhecido.';

        if (!$erros) {
            $ordem = (int) $pdo->query('SELECT COALESCE(MAX(ordem), 0) + 1 FROM musicas')->fetchColumn();
            $pdo->prepare('INSERT INTO musicas (titulo, jogo, youtube_id, ordem) VALUES (?, ?, ?, ?)')
                ->execute([$titulo, $jogo ?: null, $yt, $ordem]);
            aviso('ok', "“{$titulo}” adicionada.");
            voltar('/admin/musicas.php');
        }
    }

    if ($acao === 'excluir') {
        $pdo->prepare('DELETE FROM musicas WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
        aviso('ok', 'Música removida.');
        voltar('/admin/musicas.php');
    }

    if ($acao === 'subir' || $acao === 'descer') {
        $lista = musicas($pdo);
        $ids   = array_column($lista, 'id');
        $pos   = array_search((int) ($_POST['id'] ?? 0), array_map('intval', $ids), true);
        $alvo  = $acao === 'subir' ? $pos - 1 : $pos + 1;
        if ($pos !== false && isset($ids[$alvo])) {
            [$ids[$pos], $ids[$alvo]] = [$ids[$alvo], $ids[$pos]];
            $upd = $pdo->prepare('UPDATE musicas SET ordem = ? WHERE id = ?');
            foreach ($ids as $i => $mid) $upd->execute([$i + 1, $mid]);
        }
        voltar('/admin/musicas.php');
    }
}

$musicas = musicas($pdo);
$titulo  = 'Músicas';
$ativo   = 'musicas';
require __DIR__ . '/../partials/admin_topo.php';
?>
<div class="cab"><h1>♪ Músicas do player</h1></div>

<?php if ($erros): ?>
    <div class="flash flash-erro"><?php foreach ($erros as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div>
<?php endif; ?>

<form method="post" class="caixa formulario linha-form">
    <?= campoCsrf() ?>
    <input type="hidden" name="acao" value="adicionar">
    <label>Música *<input name="titulo" required maxlength="120" placeholder="Terra's Theme"></label>
    <label>Jogo<input name="jogo" maxlength="120" placeholder="Final Fantasy VI"></label>
    <label class="largo">Link do YouTube *<input name="youtube" required placeholder="https://www.youtube.com/watch?v=…"></label>
    <button type="submit" class="btn pri">+ Adicionar</button>
</form>

<section class="caixa">
    <table class="tabela">
        <thead><tr><th>#</th><th>Música</th><th>Vídeo</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($musicas as $i => $m): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><span class="nome"><?= e($m['titulo']) ?></span><small><?= e($m['jogo']) ?></small></td>
                <td><a href="https://www.youtube.com/watch?v=<?= e($m['youtube_id']) ?>" target="_blank" rel="noopener noreferrer"><?= e($m['youtube_id']) ?></a></td>
                <td class="acoes">
                    <?php foreach (['subir' => '↑', 'descer' => '↓', 'excluir' => '🗑'] as $acao => $icone): ?>
                        <form method="post"<?= $acao === 'excluir' ? ' onsubmit="return confirm(\'Remover esta música?\')"' : '' ?>>
                            <?= campoCsrf() ?>
                            <input type="hidden" name="acao" value="<?= $acao ?>">
                            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                            <button type="submit" title="<?= ucfirst($acao) ?>"><?= $icone ?></button>
                        </form>
                    <?php endforeach; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$musicas): ?>
            <tr><td colspan="4" class="vazio">Nenhuma música ainda. Cole um link do YouTube acima.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</section>
<?php require __DIR__ . '/../partials/admin_rodape.php';
