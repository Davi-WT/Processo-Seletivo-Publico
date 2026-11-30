CREATE TABLE IF NOT EXISTS inscricoes (
    id INTEGER PRIMARY KEY,
    protocolo TEXT NOT NULL UNIQUE,
    cargo TEXT NOT NULL,
    nome TEXT NOT NULL,
    cpf TEXT NOT NULL,
    rg TEXT,
    estado_civil TEXT,
    filiacao_materna TEXT,
    filiacao_paterna TEXT,
    email TEXT NOT NULL,
    telefone TEXT NOT NULL,
    rua TEXT,
    numero TEXT,
    estado TEXT,
    criada_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS certificados (
    inscricao_id INTEGER PRIMARY KEY REFERENCES inscricoes(id) ON DELETE CASCADE,
    tipo_arquivo TEXT NOT NULL,
    arquivo BLOB NOT NULL,
    status TEXT NOT NULL DEFAULT 'pendente'
        CHECK (status IN ('pendente', 'extraido', 'revisao')),
    texto_extraido TEXT,
    titular TEXT,
    curso TEXT,
    instituicao TEXT,
    carga_horaria REAL,
    data_emissao TEXT,
    metodo_leitura TEXT CHECK (metodo_leitura IN ('texto', 'ocr', 'misto')),
    observacao TEXT,
    processado_em TEXT
);
