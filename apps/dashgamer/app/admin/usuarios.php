<?php
/*
 * Admin > Usuarios: quem pode entrar no painel admin.
 * - Criar usuario (senha e/ou conta Entra)
 * - Ligar/desligar a conta Entra (e-mail Microsoft) de cada um
 * - Trocar senha
 * - Apagar (voce mesmo nao pode se apagar: ninguem fica trancado fora)
 * Senha vazia = esse usuario so entra pela conta Entra.
 */
require __DIR__ . '/_inicio.php';

// Conta Entra digitada: vazio = null (sem Entra), invalido = false
function emailEntraLimpo(string $texto): string|null|false
{
    $email = strtolower(trim($texto));
    if ($email === '') return null;
    return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : false;
}

// Outra pessoa (id diferente) ja usa essa conta Entra?
function emailEntraEmUso(PDO $pdo, string $email, int $id): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE email_entra = ? AND id <> ?');
    $stmt->execute([$email, $id]);
    return (int) $stmt->fetchColumn() > 0;
}

$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    $acao = (string) ($_POST['acao'] ?? '');
    $id   = (int) ($_POST['id'] ?? 0);

    if ($acao === 'criar') {
        $nome  = strtolower(trim((string) ($_POST['usuario'] ?? '')));
        $senha = (string) ($_POST['senha'] ?? '');
        $email = emailEntraLimpo((string) ($_POST['email_entra'] ?? ''));

        if (!preg_match('/^[a-z0-9._-]{3,40}$/', $nome)) $erros[] = 'Usuário: 3 a 40 letras/números, sem espaço.';
        if ($email === false)                            $erros[] = 'Conta Entra: e-mail inválido.';
        if ($senha === '' && $email === null)             $erros[] = 'Informe uma senha ou uma conta Entra.';
        if ($senha !== '' && strlen($senha) < 8)          $erros[] = 'Senha: mínimo 8 caracteres.';
        if (is_string($email) && emailEntraEmUso($pdo, $email, 0)) $erros[] = 'Essa conta Entra já está ligada a outro usuário.';

        if (!$erros) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE usuario = ?');
            $stmt->execute([$nome]);
            if ((int) $stmt->fetchColumn() > 0) {
                $erros[] = 'Já existe um usuário com esse nome.';
            } else {
                // Sem senha = hash vazio = login por senha fechado para ele
                $hash = $senha === '' ? '' : password_hash($senha, PASSWORD_DEFAULT);
                $pdo->prepare('INSERT INTO usuarios (usuario, senha_hash, email_entra) VALUES (?, ?, ?)')
                    ->execute([$nome, $hash, $email]);
                aviso('ok', "Usuário $nome criado.");
                voltar('/admin/usuarios.php');
            }
        }
    }

    // Campo vazio = desliga a conta Entra (volta a entrar so com senha)
    if ($acao === 'entra') {
        $email = emailEntraLimpo((string) ($_POST['email_entra'] ?? ''));
        if ($email === false) {
            $erros[] = 'Conta Entra: e-mail inválido.';
        } elseif (is_string($email) && emailEntraEmUso($pdo, $email, $id)) {
            $erros[] = 'Essa conta Entra já está ligada a outro usuário.';
        } else {
            $pdo->prepare('UPDATE usuarios SET email_entra = ? WHERE id = ?')->execute([$email, $id]);
            aviso('ok', $email === null ? 'Conta Entra desligada.' : 'Conta Entra ligada.');
            voltar('/admin/usuarios.php');
        }
    }

    if ($acao === 'senha') {
        $senha = (string) ($_POST['senha'] ?? '');
        if (strlen($senha) < 8) {
            $erros[] = 'Senha: mínimo 8 caracteres.';
        } else {
            $pdo->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?')->execute([password_hash($senha, PASSWORD_DEFAULT), $id]);
            aviso('ok', 'Senha trocada.');
            voltar('/admin/usuarios.php');
        }
    }

    if ($acao === 'apagar') {
        // Nao apaga a si mesmo (quem esta logado agora)
        $pdo->prepare('DELETE FROM usuarios WHERE id = ? AND usuario <> ?')->execute([$id, $usuario]);
        aviso('ok', 'Usuário apagado.');
        voltar('/admin/usuarios.php');
    }
}

$contas = $pdo->query('SELECT id, usuario, email_entra, CASE WHEN senha_hash <> \'\' THEN 1 ELSE 0 END AS tem_senha, ultimo_login FROM usuarios ORDER BY id')->fetchAll();

$titulo = 'Usuários';
$ativo  = 'usuarios';
require __DIR__ . '/../partials/admin_topo.php';
?>
<div class="cab"><h1>🔑 Usuários do admin</h1></div>

<?php if ($erros): ?>
    <div class="flash flash-erro"><?php foreach ($erros as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div>
<?php endif; ?>

<form method="post" class="caixa formulario linha-form" autocomplete="off">
    <?= campoCsrf() ?>
    <input type="hidden" name="acao" value="criar">
    <label>Usuário *<input name="usuario" required maxlength="40" pattern="[a-zA-Z0-9._\-]{3,40}"></label>
    <label>Senha (vazia = só Entra)<input type="password" name="senha" minlength="8" autocomplete="new-password"></label>
    <label class="largo">Conta Entra (opcional)<input type="email" name="email_entra" maxlength="255" placeholder="nome@empresa.com"></label>
    <button type="submit" class="btn pri">+ Criar</button>
</form>

<section class="caixa">
    <table class="tabela">
        <thead><tr><th>Usuário</th><th>Conta Entra</th><th>Nova senha</th><th>Último login</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($contas as $c): ?>
            <?php $euMesmo = $c['usuario'] === $usuario; ?>
            <tr>
                <td>
                    <span class="nome"><?= e($c['usuario']) ?></span>
                    <small><?= $euMesmo ? 'você · ' : '' ?><?= $c['tem_senha'] ? 'com senha' : 'só Entra' ?></small>
                </td>
                <td>
                    <!-- Conta Microsoft que entra como este usuario (vazio = desliga) -->
                    <form method="post" class="form-entra">
                        <?= campoCsrf() ?>
                        <input type="hidden" name="acao" value="entra">
                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                        <input type="email" name="email_entra" value="<?= e($c['email_entra'] ?? '') ?>" placeholder="nome@empresa.com">
                        <button type="submit" class="btn">Salvar</button>
                    </form>
                </td>
                <td>
                    <form method="post" class="form-entra">
                        <?= campoCsrf() ?>
                        <input type="hidden" name="acao" value="senha">
                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                        <input type="password" name="senha" minlength="8" required placeholder="••••••••" autocomplete="new-password">
                        <button type="submit" class="btn">Trocar</button>
                    </form>
                </td>
                <td><small><?= $c['ultimo_login'] ? e(date('d/m/Y H:i', strtotime($c['ultimo_login']))) : '—' ?></small></td>
                <td class="acoes">
                    <?php if (!$euMesmo): ?>
                    <form method="post" onsubmit="return confirm('Apagar o usuário <?= e($c['usuario']) ?>?')">
                        <?= campoCsrf() ?>
                        <input type="hidden" name="acao" value="apagar">
                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                        <button type="submit" title="Apagar">🗑</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require __DIR__ . '/../partials/admin_rodape.php';
