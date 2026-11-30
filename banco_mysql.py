"""Conexão MySQL usada pelo leitor e pelo importador."""

import json

import pymysql


def conectar(config, *, autocommit=True):
    with config.open(encoding='utf-8') as arquivo:
        opcoes = json.load(arquivo)
    return pymysql.connect(
        host=opcoes['host'], port=opcoes['port'], database=opcoes['database'],
        user=opcoes['user'], password=opcoes['password'], charset='utf8mb4',
        binary_prefix=True, connect_timeout=5, autocommit=autocommit,
        init_command="SET time_zone = '+00:00', sql_mode = CONCAT_WS(',', NULLIF(@@sql_mode, ''), 'STRICT_TRANS_TABLES')",
    )
