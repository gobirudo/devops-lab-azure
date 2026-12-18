<?php
require __DIR__ . '/_inicio.php';
require __DIR__ . '/../lib/site.php';

$p     = perfil($pdo);
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    foreach (['nome', 'cargo', 'bio', 'tags', 'linkedin', 'github'] as $c) {
        $p[$c] = trim((string) ($_POST[$c] ?? ''));
    }
    if ($p['nome'] === '') $erros[] = 'Nome é obrigatório.';
    foreach (['linkedin', 'github'] as $c) {
        if ($p[$c] !== '' && !preg_match('~^https://~i', $p[$c])) $erros[] = ucfirst($c) . ' precisa começar com https://';
    }

    if (!$erros) {
        // UPDATE se a linha 1 ja existe, senao INSERT (funciona no MariaDB e no SQL Server;
        // o antigo ON DUPLICATE KEY UPDATE so existe no MySQL/MariaDB)
        $dados  = [$p['nome'], $p['cargo'], $p['bio'], $p['tags'], $p['linkedin'] ?: null, $p['github'] ?: null];
        $existe = (int) $pdo->query('SELECT COUNT(*) FROM perfil WHERE id = 1')->fetchColumn();
        $sql    = $existe
            ? 'UPDATE perfil SET nome = ?, cargo = ?, bio = ?, tags = ?, linkedin = ?, github = ? WHERE id = 1'
            : 'INSERT INTO perfil (id, nome, cargo, bio, tags, linkedin, github) VALUES (1, ?, ?, ?, ?, ?, ?)';
        $pdo->prepare($sql)->execute($dados);
        aviso('ok', 'Bio atualizada.');
        voltar('/admin/perfil.php');
    }
}

$titulo = 'Bio';
$ativo  = 'perfil';
require __DIR__ . '/../partials/admin_topo.php';
?>
<div class="cab"><h1>👤 Bio</h1></div>

<?php if ($erros): ?>
    <div class="flash flash-erro"><?php foreach ($erros as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div>
<?php endif; ?>

<form method="post" class="caixa formulario estreito">
    <?= campoCsrf() ?>
    <div class="dois">
        <label>Nome *<input name="nome" required maxlength="80" value="<?= e($p['nome']) ?>"></label>
        <label>Cargo / subtítulo<input name="cargo" maxlength="120" value="<?= e($p['cargo']) ?>"></label>
    </div>
    <label>Bio<textarea name="bio" rows="4"><?= e($p['bio']) ?></textarea></label>
    <label>Tags (separadas por vírgula)<input name="tags" maxlength="255" value="<?= e($p['tags']) ?>"></label>
    <div class="dois">
        <label>LinkedIn<input name="linkedin" type="url" maxlength="255" value="<?= e($p['linkedin']) ?>" placeholder="https://linkedin.com/in/…"></label>
        <label>GitHub<input name="github" type="url" maxlength="255" value="<?= e($p['github']) ?>" placeholder="https://github.com/…"></label>
    </div>
    <div class="rodape-form"><button type="submit" class="btn pri">Salvar</button></div>
</form>
<?php require __DIR__ . '/../partials/admin_rodape.php';
