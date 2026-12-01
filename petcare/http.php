<?php

function responder(int $status, ?array $dados = null): void
{
    http_response_code($status);
    if ($status !== 204) {
        header('Content-Type: application/json; charset=utf-8');
        // Serializa números com a menor representação que preserva o valor do float.
        ini_set('serialize_precision', '-1');
        echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
    exit;
}

function lerJson(): array
{
    try {
        $dados = json_decode(file_get_contents('php://input'), false, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $erro) {
        responder(400, ['detail' => 'JSON inválido']);
    }

    if (!$dados instanceof stdClass) {
        responder(422, [
            'detail' => 'Dados inválidos',
            'erros' => ['O corpo deve ser um objeto JSON'],
        ]);
    }

    return (array) $dados;
}

function verificarErros(array $erros): void
{
    if ($erros) {
        responder(422, ['detail' => 'Dados inválidos', 'erros' => $erros]);
    }
}

function texto(array $dados, string $campo): string
{
    $valor = $dados[$campo] ?? null;
    return is_string($valor) ? preg_replace('/\A\s+|\s+\z/u', '', $valor) : '';
}
