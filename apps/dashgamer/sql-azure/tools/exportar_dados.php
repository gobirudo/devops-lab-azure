<?php
/*
 * exportar_dados.php = copia os DADOS do MariaDB (VMs) em formato T-SQL.
 *
 * Roda no SRV-APP (ja tem PHP, pdo_mysql e o /etc/gobirudo-games/db.php):
 *   sudo php exportar_dados.php > ~/dados-azure.sql
 *
 * Gera um arquivo .sql que, colado no Query editor do Azure SQL, APAGA as
 * cartas de exemplo dos scripts 001-007 e poe no lugar os dados reais
 * (mesmos ids, para as capas e o "Jogando agora" baterem).
 * Nao copia login_tentativas (lixo temporario).
 */

$cfg = require '/etc/gobirudo-games/db.php';
$pdo = new PDO("mysql:host={$cfg['host']};dbname={$cfg['banco']};charset=utf8mb4",
               $cfg['usuario'], $cfg['senha'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

// Tabela => tem IDENTITY no Azure? (perfil usa id fixo = 1, sem IDENTITY)
$tabelas = ['jogos' => true, 'perfil' => false, 'musicas' => true, 'usuarios' => true];

/* Valor PHP -> literal T-SQL: NULL ou N'texto' (aspas dobradas).
 * Tudo vai entre aspas: o SQL Server converte sozinho N'9.8' para DECIMAL,
 * N'3' para INT e N'2026-12-01 10:00:00' para DATETIME2, e nada perde zero a esquerda. */
function lit($v): string
{
    if ($v === null) return 'NULL';
    return "N'" . str_replace("'", "''", (string) $v) . "'";
}

echo "-- Dados exportados do MariaDB em " . date('Y-m-d H:i') . " (gerado por exportar_dados.php)\n";
echo "SET NOCOUNT ON;\nSET QUOTED_IDENTIFIER ON;  -- exigido pelo indice filtrado de usuarios (008)\n";

// Apaga na ordem certa e repoe
foreach (array_keys($tabelas) as $t) echo "DELETE FROM dbo.$t;\n";

foreach ($tabelas as $t => $identity) {
    $linhas = $pdo->query("SELECT * FROM $t ORDER BY 1")->fetchAll(PDO::FETCH_ASSOC);
    echo "\n-- $t: " . count($linhas) . " linha(s)\n";
    if (!$linhas) continue;
    if ($identity) echo "SET IDENTITY_INSERT dbo.$t ON;\n";
    $colunas = implode(', ', array_keys($linhas[0]));
    foreach ($linhas as $l) {
        echo "INSERT INTO dbo.$t ($colunas) VALUES (" . implode(', ', array_map('lit', $l)) . ");\n";
    }
    if ($identity) echo "SET IDENTITY_INSERT dbo.$t OFF;\n";
}

echo "\n-- Conferencia\nSELECT (SELECT COUNT(*) FROM dbo.jogos) AS jogos, (SELECT COUNT(*) FROM dbo.musicas) AS musicas, (SELECT COUNT(*) FROM dbo.usuarios) AS usuarios;\n";
