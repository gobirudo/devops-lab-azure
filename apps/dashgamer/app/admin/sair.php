<?php
require_once __DIR__ . '/../lib/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    encerrarSessao();
}
header('Location: /admin/login.php');
