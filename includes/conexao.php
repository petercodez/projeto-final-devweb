<?php

function conectar(): PDO
{
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $arquivo = __DIR__ . '/../config/database.php';

    if (!file_exists($arquivo)) {
        http_response_code(500);
        exit('Arquivo config/database.php não encontrado. Copie config/database.example.php para config/database.php.');
    }

    $cfg = require $arquivo;

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $cfg['host'],
        $cfg['porta'],
        $cfg['banco'],
        $cfg['charset']
    );

    try {
        $pdo = new PDO($dsn, $cfg['usuario'], $cfg['senha'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        error_log('Erro de conexão com o banco: ' . $e->getMessage());
        http_response_code(500);
        exit('Não foi possível conectar ao banco de dados.');
    }

    return $pdo;
}