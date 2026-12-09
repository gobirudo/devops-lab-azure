<?php $jsExtra = $jsExtra ?? []; ?>
<footer class="rodape-site">
    <p>Gobirudo Games · entregue por Git, Jenkins e Ansible na AWS · <b class="versao">v1.0 · 01/12/2026 18:40</b></p>
    <span class="online"><a class="online-ponto" href="/admin/login.php" aria-label="Status: online" tabindex="-1"></a>online</span>
</footer>

<button type="button" class="subir" id="subir" aria-label="Voltar ao topo" title="Voltar ao topo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V6M6 11l6-6 6 6"/></svg></button>

<script src="/js/site.js"></script>
<?php foreach ($jsExtra as $js): ?>
    <script src="<?= e($js) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<!-- deploy via Jenkins -->
