DROP DATABASE IF EXISTS petcare;
CREATE DATABASE petcare CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE petcare;

CREATE TABLE tutores (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    telefone VARCHAR(30) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE pets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(60) NOT NULL,
    especie VARCHAR(10) NOT NULL,
    raca VARCHAR(100) NULL,
    data_nascimento DATE NOT NULL,
    peso_kg DOUBLE NOT NULL,
    tutor_id INT UNSIGNED NOT NULL,
    CONSTRAINT ck_pets_especie CHECK (especie IN ('cachorro', 'gato', 'ave', 'roedor', 'outro')),
    CONSTRAINT ck_pets_peso CHECK (peso_kg > 0 AND peso_kg <= 200),
    CONSTRAINT fk_pets_tutores FOREIGN KEY (tutor_id) REFERENCES tutores (id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE,
    senha_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE tokens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    token CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    expira_em DATETIME NOT NULL,
    CONSTRAINT fk_tokens_usuarios FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO tutores (nome, telefone, email) VALUES
    ('Helena Duarte', '(61) 90000-1001', 'helena@example.com'),
    ('Miguel Vieira', '(61) 90000-1002', 'miguel@example.com'),
    ('Alice Martins', '(61) 90000-1003', 'alice@example.com'),
    ('Rafael Lima', '(61) 90000-1004', 'rafael@example.com'),
    ('Bianca Sousa', '(61) 90000-1005', 'bianca@example.com');

INSERT INTO pets (nome, especie, raca, data_nascimento, peso_kg, tutor_id) VALUES
    ('Nina', 'cachorro', 'Labrador', '2020-03-17', 25.40, 1),
    ('Pingo', 'gato', NULL, '2022-08-04', 4.20, 1),
    ('Mel', 'cachorro', 'Poodle', '2019-12-10', 7.10, 2),
    ('Tico', 'ave', 'Calopsita', '2023-01-21', 0.09, 2),
    ('Lua', 'gato', 'Siamês', '2021-06-15', 3.85, 3),
    ('Nino', 'roedor', 'Hamster sírio', '2024-11-08', 0.12, 3),
    ('Bento', 'cachorro', NULL, '2021-02-02', 12.45, 4),
    ('Amora', 'gato', NULL, '2023-07-23', 3.60, 4),
    ('Sol', 'ave', NULL, '2024-04-30', 0.04, 5),
    ('Jade', 'outro', NULL, '2020-10-13', 1.25, 5);

INSERT INTO usuarios (nome, email, senha_hash) VALUES
    ('Recepção PetCare', 'recepcao@petcare.example', '$2y$10$wLXRWNObCTNs/M6DeZip0O450bxaJj8Y8CAt0k08iNzXtOmjXvGpq');
