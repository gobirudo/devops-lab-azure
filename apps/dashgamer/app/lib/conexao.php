<?php
/*
 * Conexao com o banco. Dois "modos", escolhidos pela variavel DB_DRIVER:
 *
 * 1) VMs (padrao, DB_DRIVER vazio): MariaDB via pdo_mysql.
 *    Credenciais no arquivo /etc/gobirudo-games/db.php (escrito pelo Ansible).
 *
 * 2) PaaS (DB_DRIVER=sqlsrv): Azure SQL Database via pdo_sqlsrv.
 *    Credenciais em variaveis de ambiente (Application Settings do App Service):
 *    DB_HOST (ex.: sql-dashgamer.database.windows.net), DB_NAME, DB_USER, DB_PASS
 *
 * O Azure SQL Free pausa sozinho depois de 15 min sem uso. A 1a conexao depois
 * disso "acorda" o banco e pode falhar ou demorar (cold start). Por isso o modo
 * sqlsrv tenta de novo algumas vezes antes de desistir.
 */

/* Le variavel de ambiente (getenv) com reserva em $_SERVER (PHP-FPM do App Service) */
function env(string $nome, string $padrao = ''): string
{
    $v = getenv($nome);
    if ($v === false || $v === '') $v = $_SERVER[$nome] ?? $padrao;
    return (string) $v;
}

function conectar(): PDO
{
    $opcoes = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];

    if (env('DB_DRIVER') === 'sqlsrv') {
        // Encrypt=yes: Azure SQL exige TLS. LoginTimeout curto + tentativas = aguenta o cold start
        $dsn = sprintf(
            'sqlsrv:Server=tcp:%s,1433;Database=%s;Encrypt=yes;TrustServerCertificate=%s;LoginTimeout=20',
            env('DB_HOST'), env('DB_NAME'),
            // DB_CONFIAR_CERT=1 so em teste local (SQL Server com certificado proprio). No Azure: nunca.
            env('DB_CONFIAR_CERT') === '1' ? 'yes' : 'no'
        );
        $tentativas = 4;
        for ($i = 1; ; $i++) {
            try {
                return new PDO($dsn, env('DB_USER'), env('DB_PASS'), $opcoes);
            } catch (PDOException $e) {
                // Banco acordando (erro 40613 "database not currently available" e parecidos)
                if ($i >= $tentativas) throw $e;
                sleep(5);
            }
        }
    }

    // Modo VMs (original): MariaDB
    $cfg = require '/etc/gobirudo-games/db.php';
    $dsn = "mysql:host={$cfg['host']};dbname={$cfg['banco']};charset=utf8mb4";
    return new PDO($dsn, $cfg['usuario'], $cfg['senha'], $opcoes);
}

/* true quando o banco e o Azure SQL (para as poucas queries que mudam de sintaxe) */
function bancoSqlServer(PDO $pdo): bool
{
    return $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlsrv';
}

/* "Agora menos N minutos" na sintaxe de cada banco (N e sempre inteiro, sem risco de injecao) */
function sqlMinutosAtras(PDO $pdo, int $minutos): string
{
    return bancoSqlServer($pdo)
        ? 'DATEADD(MINUTE, -' . $minutos . ', CURRENT_TIMESTAMP)'
        : '(CURRENT_TIMESTAMP - INTERVAL ' . $minutos . ' MINUTE)';
}
