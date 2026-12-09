<?php
require __DIR__ . '/_inicio.php';
require __DIR__ . '/../lib/site.php';
require __DIR__ . '/../lib/capas.php';

$id    = (int) ($_GET['id'] ?? 0);
$jogo  = [
    'nome' => '', 'franquia' => '', 'plataforma' => '', 'genero' => 'JRPG', 'nota' => null,
    'vezes_zerado' => 0, 'ultimo_ano_jogado' => null, 'status' => 'zerado', 'hype' => null,
    'progresso' => null, 'online' => 0, 'comentario' => '', 'imagem' => null, 'link_video' => '',
];

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM jogos WHERE id = ?');
    $stmt->execute([$id]);
    $jogo = $stmt->fetch() ?: voltar('/admin/');
}

$erros = [];

/* Lê um número opcional dentro de um intervalo; vazio vira NULL */
function numero(string $campo, float $min, float $max, array &$erros, string $rotulo): ?float
{
    $v = str_replace(',', '.', trim((string) ($_POST[$campo] ?? '')));
    if ($v === '') return null;
    if (!is_numeric($v) || $v < $min || $v > $max) {
        $erros[] = "$rotulo deve estar entre $min e $max.";
        return null;
    }
    return (float) $v;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();

    $jogo['nome']       = trim((string) ($_POST['nome'] ?? ''));
    $jogo['franquia']   = trim((string) ($_POST['franquia'] ?? ''));
    $jogo['plataforma'] = trim((string) ($_POST['plataforma'] ?? ''));
    $jogo['genero']     = (string) ($_POST['genero'] ?? '');
    $jogo['status']     = (string) ($_POST['status'] ?? '');
    $jogo['comentario'] = trim((string) ($_POST['comentario'] ?? ''));
    $jogo['link_video'] = trim((string) ($_POST['link_video'] ?? ''));

    $jogo['nota']              = numero('nota', 0, 11, $erros, 'Nota');
    $jogo['vezes_zerado']      = (int) (numero('vezes_zerado', 0, 255, $erros, 'Vezes zerado') ?? 0);
    $ano                       = numero('ultimo_ano_jogado', 1980, 2100, $erros, 'Último ano');
    $jogo['ultimo_ano_jogado'] = $ano === null ? null : (int) $ano;
    $hype                      = numero('hype', 1, 5, $erros, 'Hype');
    $jogo['hype']              = $hype === null ? null : (int) $hype;
    $prog                      = numero('progresso', 0, 100, $erros, 'Progresso');
    $jogo['progresso']         = $prog === null ? null : (int) $prog;
    $jogo['online']            = isset($_POST['online']) ? 1 : 0;

    if ($jogo['nome'] === '' || mb_strlen_seguro($jogo['nome']) > 120)        $erros[] = 'Nome é obrigatório (até 120 caracteres).';
    if ($jogo['plataforma'] === '' || mb_strlen_seguro($jogo['plataforma']) > 40) $erros[] = 'Plataforma é obrigatória (até 40 caracteres).';
    if (mb_strlen_seguro($jogo['franquia']) > 80)                              $erros[] = 'Franquia: até 80 caracteres.';
    if (!in_array($jogo['genero'], todosGeneros(), true))                      $erros[] = 'Escolha um gênero da lista.';
    if (!isset(STATUS_NOME[$jogo['status']]))                                  $erros[] = 'Status inválido.';
    if (mb_strlen_seguro($jogo['comentario']) > 2000)                          $erros[] = 'Comentário: até 2000 caracteres.';
    if ($jogo['link_video'] !== '' && !preg_match('~^https?://~i', $jogo['link_video'])) $erros[] = 'O link do vídeo precisa começar com http:// ou https://';

    if (!$erros) {
        try {
            $novaCapa = capaDoUpload($_FILES['capa_arquivo'] ?? [], $jogo['nome'])
                     ?? capaDaUrl((string) ($_POST['capa_url'] ?? ''), $jogo['nome']);
            if ($novaCapa) $jogo['imagem'] = $novaCapa;
        } catch (RuntimeException $ex) {
            $erros[] = $ex->getMessage();
        }
    }

    if (!$erros) {
        $campos = ['nome', 'franquia', 'plataforma', 'genero', 'nota', 'vezes_zerado', 'ultimo_ano_jogado',
                   'status', 'hype', 'progresso', 'online', 'comentario', 'imagem', 'link_video'];
        $valores = [];
        foreach ($campos as $c) {
            $v = $jogo[$c];
            $valores[] = ($v === '' && $c !== 'nome') ? null : $v;
        }

        if ($id) {
            $sql = 'UPDATE jogos SET ' . implode(', ', array_map(fn($c) => "$c = ?", $campos)) . ' WHERE id = ?';
            $pdo->prepare($sql)->execute([...$valores, $id]);
        } else {
            $sql = 'INSERT INTO jogos (' . implode(', ', $campos) . ') VALUES (' . implode(', ', array_fill(0, count($campos), '?')) . ')';
            $pdo->prepare($sql)->execute($valores);
        }
        aviso('ok', "“{$jogo['nome']}” salvo.");
        voltar('/admin/');
    }
}

function mb_strlen_seguro(string $s): int
{
    return preg_match_all('/./su', $s);
}

$titulo = $id ? 'Editar jogo' : 'Novo jogo';
$ativo  = 'jogos';
require __DIR__ . '/../partials/admin_topo.php';
?>
<div class="cab">
    <h1><?= $id ? '✎ ' . e($jogo['nome']) : '+ Novo jogo' ?></h1>
    <a class="btn" href="/admin/">← Voltar</a>
</div>

<?php if ($erros): ?>
    <div class="flash flash-erro"><?php foreach ($erros as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="caixa formulario">
    <?= campoCsrf() ?>

    <div class="form-grade">
        <div class="form-campos">
            <label>Nome *<input name="nome" required maxlength="120" value="<?= e($jogo['nome']) ?>"></label>

            <div class="dois">
                <label>Franquia<input name="franquia" maxlength="80" value="<?= e($jogo['franquia']) ?>"></label>
                <label>Plataforma *<input name="plataforma" required maxlength="40" value="<?= e($jogo['plataforma']) ?>" list="plataformas"></label>
            </div>
            <datalist id="plataformas">
                <?php foreach (['SNES','NES','N64','GameCube','Wii','Switch','GB','GBC','GBA','DS','3DS','PS1','PS2','PS3','PS4','PS5','PSP','Xbox','PC'] as $p): ?>
                    <option value="<?= $p ?>"><?php endforeach; ?>
            </datalist>

            <div class="dois">
                <label>Gênero *
                    <select name="genero">
                        <?php foreach (CATEGORIAS as $cat): if (!$cat['generos']) continue; ?>
                            <optgroup label="<?= e($cat['nome']) ?>">
                                <?php foreach ($cat['generos'] as $g): ?>
                                    <option<?= $g === $jogo['genero'] ? ' selected' : '' ?>><?= e($g) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Status *
                    <select name="status" id="status">
                        <?php foreach (STATUS_NOME as $chave => $nome): ?>
                            <option value="<?= $chave ?>"<?= $chave === $jogo['status'] ? ' selected' : '' ?>><?= $nome ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>

            <div class="tres">
                <label>Nota (0 a 11)<input name="nota" inputmode="decimal" value="<?= $jogo['nota'] === null ? '' : e((string) (float) $jogo['nota']) ?>"></label>
                <label>Vezes zerado<input name="vezes_zerado" type="number" min="0" max="255" value="<?= (int) $jogo['vezes_zerado'] ?>"></label>
                <label>Último ano<input name="ultimo_ano_jogado" type="number" min="1980" max="2100" value="<?= e((string) $jogo['ultimo_ano_jogado']) ?>"></label>
            </div>

            <div class="dois">
                <label data-so="wishlist">Hype 🔥 (1 a 5)<input name="hype" type="number" min="1" max="5" value="<?= e((string) $jogo['hype']) ?>"></label>
                <label data-so="jogando">Progresso (%)<input name="progresso" type="number" min="0" max="100" value="<?= e((string) $jogo['progresso']) ?>"></label>
            </div>
            <label data-so="jogando" class="check"><input type="checkbox" name="online" value="1"<?= !empty($jogo['online']) ? ' checked' : '' ?>> Jogo online (aparece como "Online" no Jogando agora da home)</label>

            <label>Comentário<textarea name="comentario" rows="3" maxlength="2000"><?= e($jogo['comentario']) ?></textarea></label>
            <label>Link do vídeo (YouTube etc.)<input name="link_video" type="url" maxlength="255" value="<?= e($jogo['link_video']) ?>" placeholder="https://"></label>
        </div>

        <div class="form-capa">
            <span class="rotulo">Capa</span>
            <div class="preview">
                <?php if ($jogo['imagem']): ?>
                    <img id="preview" src="<?= capaUrl($jogo['imagem']) ?>" alt="Capa atual">
                <?php else: ?>
                    <img id="preview" alt="" hidden>
                    <span id="preview-vazio">Sem capa</span>
                <?php endif; ?>
            </div>
            <label class="arquivo">Enviar imagem (até <?= CAPA_MAX_MB ?> MB)
                <input type="file" name="capa_arquivo" accept="image/jpeg,image/png,image/webp,image/gif" id="capa-arquivo">
            </label>
            <label>ou colar URL da imagem<input name="capa_url" type="url" placeholder="https://…" id="capa-url"></label>
            <small class="dica">Deixe em branco para manter a capa atual.</small>
        </div>
    </div>

    <div class="rodape-form">
        <button type="submit" class="btn pri">Salvar</button>
    </div>
</form>

<script>
(function () {
    var status = document.getElementById('status');
    function mostrar() {
        document.querySelectorAll('[data-so]').forEach(function (el) {
            el.style.opacity = el.dataset.so === status.value ? '1' : '.4';
        });
    }
    status.addEventListener('change', mostrar);
    mostrar();

    var prev = document.getElementById('preview');
    var vazio = document.getElementById('preview-vazio');
    function mostrarCapa(src) { prev.src = src; prev.hidden = false; if (vazio) vazio.hidden = true; }
    document.getElementById('capa-arquivo').addEventListener('change', function () {
        if (this.files[0]) mostrarCapa(URL.createObjectURL(this.files[0]));
    });
    document.getElementById('capa-url').addEventListener('change', function () {
        if (/^https?:\/\//.test(this.value)) mostrarCapa(this.value);
    });
})();
</script>
<?php require __DIR__ . '/../partials/admin_rodape.php';
