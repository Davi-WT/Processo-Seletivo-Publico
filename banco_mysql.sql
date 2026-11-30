CREATE TABLE IF NOT EXISTS inscricoes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    protocolo VARCHAR(35) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    cargo VARCHAR(80) NOT NULL,
    nome VARCHAR(160) NOT NULL,
    cpf VARCHAR(14) NOT NULL,
    rg VARCHAR(30),
    estado_civil VARCHAR(40),
    filiacao_materna VARCHAR(160),
    filiacao_paterna VARCHAR(160),
    email VARCHAR(254) NOT NULL,
    telefone VARCHAR(32) NOT NULL,
    rua VARCHAR(180),
    numero VARCHAR(20),
    estado VARCHAR(2),
    criada_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS certificados (
    inscricao_id BIGINT UNSIGNED PRIMARY KEY,
    tipo_arquivo VARCHAR(32) NOT NULL,
    arquivo MEDIUMBLOB NOT NULL,
    status VARCHAR(10) NOT NULL DEFAULT 'pendente'
        CHECK (status IN ('pendente', 'extraido', 'revisao')),
    texto_extraido LONGTEXT,
    titular VARCHAR(160),
    curso VARCHAR(200),
    instituicao VARCHAR(200),
    carga_horaria DOUBLE,
    data_emissao DATE,
    metodo_leitura VARCHAR(5) CHECK (metodo_leitura IN ('texto', 'ocr', 'misto', 'ia')),
    observacao TEXT,
    processado_em DATETIME(6),
    CONSTRAINT fk_certificados_inscricao FOREIGN KEY (inscricao_id) REFERENCES inscricoes(id) ON DELETE CASCADE,
    INDEX idx_certificados_status (status, inscricao_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
