<?php

const CAPA_DIR         = __DIR__ . '/../assets/img/capas/';
const CAPA_TAMANHO_MAX = 2 * 1024 * 1024; // 2 MB

function salvar_capa(array $arquivo): ?string
{
    $erro = $arquivo['error'] ?? UPLOAD_ERR_NO_FILE;

    if ($erro === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($erro === UPLOAD_ERR_INI_SIZE || $erro === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('A imagem excede o tamanho máximo de 2 MB.');
    }
    if ($erro !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Falha no envio da imagem. Tente novamente.');
    }
    if ($arquivo['size'] > CAPA_TAMANHO_MAX) {
        throw new RuntimeException('A imagem excede o tamanho máximo de 2 MB.');
    }
    if (!is_uploaded_file($arquivo['tmp_name'])) {
        throw new RuntimeException('Arquivo de imagem inválido.');
    }

    $finfo      = new finfo(FILEINFO_MIME_TYPE);
    $mime       = $finfo->file($arquivo['tmp_name']);
    $permitidos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    if (!isset($permitidos[$mime]) || @getimagesize($arquivo['tmp_name']) === false) {
        throw new RuntimeException('Envie uma imagem JPG, PNG ou WEBP.');
    }

    $nome = bin2hex(random_bytes(16)) . '.' . $permitidos[$mime];

    if (!move_uploaded_file($arquivo['tmp_name'], CAPA_DIR . $nome)) {
        throw new RuntimeException('Não foi possível salvar a imagem.');
    }

    return $nome;
}

function remover_capa(?string $nome): void
{
    if ($nome === null || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $nome)) {
        return;
    }

    $caminho = CAPA_DIR . $nome;
    if (is_file($caminho)) {
        @unlink($caminho);
    }
}