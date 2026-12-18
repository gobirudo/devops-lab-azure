<?php
$jsExtra = $jsExtra ?? [];

/* Rodape: diz onde o site esta rodando, sem data fixa no codigo.
   - DB_DRIVER=sqlsrv (variavel do Web App) = versao PaaS no Azure
   - sem ela = versao das VMs (MariaDB, entregue pelo Jenkins/Ansible)
   A data e a do ultimo deploy (hora em que o index.php foi gravado no servidor). */
$noPaas    = getenv('DB_DRIVER') === 'sqlsrv';
$entrega   = $noPaas
    ? 'Azure App Service + Azure SQL · via Cloudflare'
    : 'Git, Jenkins e Ansible em VMs no Azure';
$deployEm  = (new DateTime('@' . (int) @filemtime(__DIR__ . '/../index.php')))
    ->setTimezone(new DateTimeZone('America/Sao_Paulo'))
    ->format('d/m/Y');
?>
<footer class="rodape-site">
    <p>Gobirudo Games · <?= e($entrega) ?> · <b class="versao">v2.0 · deploy <?= $deployEm ?></b></p>
    <span class="online"><a class="online-ponto" href="/admin/login.php" aria-label="Status: online" tabindex="-1"></a>online</span>
</footer>

<button type="button" class="subir" id="subir" aria-label="Voltar ao topo" title="Voltar ao topo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V6M6 11l6-6 6 6"/></svg></button>

<script src="<?= asset('/js/site.js') ?>"></script>
<?php foreach ($jsExtra as $js): ?>
    <script src="<?= e(asset($js)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<!-- deploy via Jenkins -->
