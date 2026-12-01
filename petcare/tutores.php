<?php

function listarTutores(): void
{
    $tutores = consultar('SELECT id, nome, telefone, email FROM tutores ORDER BY id')->fetchAll();
    responder(200, ['total' => count($tutores), 'tutores' => $tutores]);
}

function buscarTutor(string $id): array|false
{
    return consultar('SELECT id, nome, telefone, email FROM tutores WHERE id = ?', [$id])->fetch();
}

function obterTutor(string $id): array
{
    $tutor = buscarTutor($id);
    if (!$tutor) {
        responder(404, ['detail' => 'Tutor não encontrado']);
    }
    return $tutor;
}

function salvarTutor(?string $id = null): void
{
    exigirToken();
    if ($id !== null) {
        obterTutor($id);
    }

    $dados = lerJson();
    $nome = texto($dados, 'nome');
    $telefone = texto($dados, 'telefone');
    $email = texto($dados, 'email');
    $erros = [];

    if (mb_strlen($nome) < 2 || mb_strlen($nome) > 100) {
        $erros[] = 'O nome deve ter entre 2 e 100 caracteres';
    }
    if ($telefone === '' || mb_strlen($telefone) > 30) {
        $erros[] = 'Informe o telefone com até 30 caracteres';
    }
    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'Informe um e-mail válido';
    }
    verificarErros($erros);

    try {
        if ($id === null) {
            consultar('INSERT INTO tutores (nome, telefone, email) VALUES (?, ?, ?)', [$nome, $telefone, $email]);
        } else {
            consultar('UPDATE tutores SET nome = ?, telefone = ?, email = ? WHERE id = ?', [$nome, $telefone, $email, $id]);
        }
    } catch (PDOException $erro) {
        if (($erro->errorInfo[1] ?? null) === 1062) {
            responder(409, ['detail' => 'E-mail já cadastrado']);
        }
        throw $erro;
    }

    if ($id === null) {
        responder(201, ['id' => (int) conectar()->lastInsertId()]);
    }
    responder(200, obterTutor($id));
}

function excluirTutor(string $id): void
{
    exigirToken();

    try {
        $stmt = consultar('DELETE FROM tutores WHERE id = ?', [$id]);
    } catch (PDOException $erro) {
        if (($erro->errorInfo[1] ?? null) === 1451) {
            responder(409, ['detail' => 'O tutor possui pets vinculados']);
        }
        throw $erro;
    }

    if ($stmt->rowCount() === 0) {
        responder(404, ['detail' => 'Tutor não encontrado']);
    }
    responder(204);
}
