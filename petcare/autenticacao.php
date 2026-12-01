<?php

function login(): void
{
    $dados = lerJson();
    $email = texto($dados, 'email');
    $senha = $dados['senha'] ?? null;
    $erros = [];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'Informe um e-mail válido';
    }
    if (!is_string($senha) || trim($senha) === '') {
        $erros[] = 'Informe a senha';
    }
    verificarErros($erros);

    $usuario = consultar('SELECT id, senha_hash FROM usuarios WHERE email = ?', [$email])->fetch();

    // Hash de teste também usado quando o e-mail não existe para manter o custo da verificação.
    $hash = $usuario['senha_hash'] ?? '$2y$10$wLXRWNObCTNs/M6DeZip0O450bxaJj8Y8CAt0k08iNzXtOmjXvGpq';
    $senhaConfere = !str_contains($senha, "\0") && password_verify($senha, $hash);
    if (!$usuario || !$senhaConfere) {
        responder(401, ['detail' => 'E-mail ou senha inválidos']);
    }

    $token = bin2hex(random_bytes(32));
    $expiracao = new DateTimeImmutable('+2 hours', new DateTimeZone('UTC'));
    consultar(
        'INSERT INTO tokens (usuario_id, token, expira_em) VALUES (?, ?, ?)',
        [$usuario['id'], $token, $expiracao->format('Y-m-d H:i:s')]
    );

    responder(200, ['token' => $token, 'tipo' => 'Bearer', 'expira_em' => $expiracao->format(DATE_ATOM)]);
}

function exigirToken(): string
{
    $cabecalho = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (trim($cabecalho) === '') {
        responder(401, ['detail' => 'Token não informado']);
    }

    if (!preg_match('/\ABearer[ \t]+([a-f0-9]{64})\z/i', trim($cabecalho), $partes)
        || !consultar(
            'SELECT id FROM tokens WHERE token = ? AND expira_em > UTC_TIMESTAMP()',
            [$partes[1]]
        )->fetch()) {
        responder(401, ['detail' => 'Token inválido ou expirado']);
    }

    return $partes[1];
}

function logout(): void
{
    $token = exigirToken();
    consultar('DELETE FROM tokens WHERE token = ?', [$token]);
    responder(204);
}
