<?php
/*
 * Recebe a capa (arquivo enviado ou URL), valida que é imagem de verdade
 * e salva com nome aleatório em /var/www/uploads_loja (VMs).
 * No App Service (PaaS) a pasta vem da variavel UPLOADS_DIR
 * (ex.: /home/site/wwwroot/uploads, que e persistente e ja e servida em /uploads).
 */

define('DIR_UPLOADS', getenv('UPLOADS_DIR') ?: '/var/www/uploads_loja');
const CAPA_MAX_MB   = 2;
const TIPOS_IMAGEM  = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
];

function slug(string $texto): string
{
    $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto) ?: $texto;
    $s = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $s));
    return trim(substr($s, 0, 40), '-') ?: 'capa';
}

/* Retorna o nome do arquivo salvo. Lança RuntimeException com mensagem amigável. */
function salvarCapa(string $conteudo, string $nomeJogo): string
{
    if (strlen($conteudo) > CAPA_MAX_MB * 1024 * 1024) {
        throw new RuntimeException('Imagem maior que ' . CAPA_MAX_MB . ' MB.');
    }

    $info = @getimagesizefromstring($conteudo);
    if (!$info || !isset(TIPOS_IMAGEM[$info['mime']])) {
        throw new RuntimeException('O arquivo não é uma imagem JPG, PNG, WEBP ou GIF.');
    }

    $nome = slug($nomeJogo) . '-' . bin2hex(random_bytes(4)) . '.' . TIPOS_IMAGEM[$info['mime']];
    if (file_put_contents(DIR_UPLOADS . '/' . $nome, $conteudo) === false) {
        throw new RuntimeException('Sem permissão para gravar em ' . DIR_UPLOADS . '.');
    }
    chmod(DIR_UPLOADS . '/' . $nome, 0644);
    return $nome;
}

function capaDoUpload(array $arquivo, string $nomeJogo): ?string
{
    if (($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($arquivo['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Falha no envio da imagem (código ' . $arquivo['error'] . ').');
    }
    return salvarCapa((string) file_get_contents($arquivo['tmp_name']), $nomeJogo);
}

function capaDaUrl(string $url, string $nomeJogo): ?string
{
    $url = trim($url);
    if ($url === '') return null;

    $partes = parse_url($url);
    if (!$partes || !in_array($partes['scheme'] ?? '', ['http', 'https'], true) || empty($partes['host'])) {
        throw new RuntimeException('URL da capa inválida.');
    }

    // Impede usar o servidor para acessar a rede interna (10.x, 127.x...)
    $ip = gethostbyname($partes['host']);
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        throw new RuntimeException('Endereço da capa não permitido.');
    }

    $ctx = stream_context_create(['http' => [
        'timeout'         => 10,
        'follow_location' => 1,
        'max_redirects'   => 3,
        'user_agent'      => 'GobirudoGamesLab/1.0',
    ]]);
    $conteudo = @file_get_contents($url, false, $ctx, 0, CAPA_MAX_MB * 1024 * 1024 + 1);
    if ($conteudo === false) {
        throw new RuntimeException('Não consegui baixar a imagem dessa URL.');
    }
    return salvarCapa($conteudo, $nomeJogo);
}
