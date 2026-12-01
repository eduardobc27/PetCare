<?php

require __DIR__ . '/http.php';
require __DIR__ . '/conexao.php';
require __DIR__ . '/autenticacao.php';
require __DIR__ . '/tutores.php';
require __DIR__ . '/pets.php';

$metodo = $_SERVER['REQUEST_METHOD'];
$caminho = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
$base = '/petcare';

if (($_SERVER['REDIRECT_STATUS'] ?? '') === '403') {
    responder(404, ['detail' => 'Rota não encontrada']);
}

if ($caminho === $base || str_starts_with($caminho, $base . '/')) {
    $caminho = rtrim(substr($caminho, strlen($base)), '/');

    try {
        if ($metodo === 'POST' && $caminho === '/login') {
            login();
        }
        if ($metodo === 'POST' && $caminho === '/logout') {
            logout();
        }

        if ($caminho === '/tutores') {
            if ($metodo === 'GET') {
                listarTutores();
            }
            if ($metodo === 'POST') {
                salvarTutor();
            }
        }
        if ($metodo === 'GET' && preg_match('#^/tutores/([0-9]+)/pets$#D', $caminho, $partes)) {
            listarPetsDoTutor($partes[1]);
        }
        if (preg_match('#^/tutores/([0-9]+)$#D', $caminho, $partes)) {
            $id = $partes[1];
            if ($metodo === 'GET') {
                responder(200, obterTutor($id));
            }
            if ($metodo === 'PUT') {
                salvarTutor($id);
            }
            if ($metodo === 'DELETE') {
                excluirTutor($id);
            }
        }

        if ($caminho === '/pets') {
            if ($metodo === 'GET') {
                listarPets();
            }
            if ($metodo === 'POST') {
                salvarPet();
            }
        }
        if (preg_match('#^/pets/([0-9]+)$#D', $caminho, $partes)) {
            $id = $partes[1];
            if ($metodo === 'GET') {
                responder(200, obterPet($id));
            }
            if ($metodo === 'PUT') {
                salvarPet($id);
            }
            if ($metodo === 'DELETE') {
                excluirPet($id);
            }
        }
    } catch (Throwable $erro) {
        error_log('PetCare: ' . $erro::class . ' (' . $erro->getCode() . ')');
        responder(500, ['detail' => 'Erro interno']);
    }
}

responder(404, ['detail' => 'Rota não encontrada']);
