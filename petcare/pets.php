<?php

function listarPets(): void
{
    $especie = $_GET['especie'] ?? null;
    $sql = 'SELECT id, nome, especie, raca, data_nascimento, peso_kg, tutor_id FROM pets';

    if ($especie === null || $especie === '') {
        $pets = consultar($sql . ' ORDER BY id')->fetchAll();
    } else {
        $pets = consultar($sql . ' WHERE especie = ? ORDER BY id', [is_string($especie) ? $especie : ''])->fetchAll();
    }
    responder(200, ['total' => count($pets), 'pets' => $pets]);
}

function listarPetsDoTutor(string $id): void
{
    obterTutor($id);
    $pets = consultar(
        'SELECT id, nome, especie, raca, data_nascimento, peso_kg, tutor_id FROM pets WHERE tutor_id = ? ORDER BY id',
        [$id]
    )->fetchAll();

    responder(200, ['total' => count($pets), 'pets' => $pets]);
}

function obterPet(string $id): array
{
    $pet = consultar(
        'SELECT p.id, p.nome, p.especie, p.raca, p.data_nascimento, p.peso_kg, p.tutor_id, t.nome AS tutor_nome
         FROM pets AS p INNER JOIN tutores AS t ON p.tutor_id = t.id WHERE p.id = ?',
        [$id]
    )->fetch();

    if (!$pet) {
        responder(404, ['detail' => 'Pet não encontrado']);
    }
    return $pet;
}

function validarPet(array $dados): array
{
    $nome = texto($dados, 'nome');
    $especie = texto($dados, 'especie');
    $raca = $dados['raca'] ?? null;
    $nascimento = $dados['data_nascimento'] ?? null;
    $peso = $dados['peso_kg'] ?? null;
    $tutorId = $dados['tutor_id'] ?? null;
    $erros = [];

    if (mb_strlen($nome) < 2 || mb_strlen($nome) > 60) {
        $erros[] = 'O nome deve ter entre 2 e 60 caracteres';
    }
    if (!in_array($especie, ['cachorro', 'gato', 'ave', 'roedor', 'outro'], true)) {
        $erros[] = 'A espécie deve ser cachorro, gato, ave, roedor ou outro';
    }
    if ($raca !== null && (!is_string($raca) || mb_strlen(trim($raca)) > 100)) {
        $erros[] = 'A raça deve ser texto com até 100 caracteres ou nula';
    }
    if ((!is_int($peso) && !is_float($peso)) || $peso <= 0 || $peso > 200) {
        $erros[] = 'O peso deve ser um número maior que 0 e até 200 kg';
    }
    if (!nascimentoValido($nascimento)) {
        $erros[] = 'A data de nascimento deve ser válida (AAAA-MM-DD) e não pode ser futura';
    }
    if (!is_int($tutorId) || $tutorId < 1 || !buscarTutor((string) $tutorId)) {
        $erros[] = 'Informe o ID inteiro de um tutor existente';
    }
    verificarErros($erros);

    return [$nome, $especie, $raca === null ? null : trim($raca), $nascimento, $peso, $tutorId];
}

function nascimentoValido(mixed $data): bool
{
    if (!is_string($data) || !preg_match('/\A([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})\z/', $data, $partes)) {
        return false;
    }

    $hoje = new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo'));
    return checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1]) && $data <= $hoje->format('Y-m-d');
}

function salvarPet(?string $id = null): void
{
    exigirToken();
    if ($id !== null) {
        obterPet($id);
    }

    $parametros = validarPet(lerJson());
    try {
        if ($id === null) {
            consultar(
                'INSERT INTO pets (nome, especie, raca, data_nascimento, peso_kg, tutor_id) VALUES (?, ?, ?, ?, ?, ?)',
                $parametros
            );
        } else {
            $parametros[] = $id;
            consultar(
                'UPDATE pets SET nome = ?, especie = ?, raca = ?, data_nascimento = ?, peso_kg = ?, tutor_id = ? WHERE id = ?',
                $parametros
            );
        }
    } catch (PDOException $erro) {
        if (($erro->errorInfo[1] ?? null) === 1452) {
            verificarErros(['Informe o ID inteiro de um tutor existente']);
        }
        throw $erro;
    }

    if ($id === null) {
        responder(201, ['id' => (int) conectar()->lastInsertId()]);
    }
    responder(200, obterPet($id));
}

function excluirPet(string $id): void
{
    exigirToken();
    $stmt = consultar('DELETE FROM pets WHERE id = ?', [$id]);

    if ($stmt->rowCount() === 0) {
        responder(404, ['detail' => 'Pet não encontrado']);
    }
    responder(204);
}
