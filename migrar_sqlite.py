"""Copia as inscrições e os certificados do SQLite para um banco MySQL preparado."""

import argparse
import sqlite3
import sys
from contextlib import closing
from datetime import date, datetime, timezone
from pathlib import Path

import pymysql

from banco_mysql import conectar


INSCRICOES = (
    'id', 'protocolo', 'cargo', 'nome', 'cpf', 'rg', 'estado_civil', 'filiacao_materna',
    'filiacao_paterna', 'email', 'telefone', 'rua', 'numero', 'estado', 'criada_em',
)
CERTIFICADOS = (
    'inscricao_id', 'tipo_arquivo', 'arquivo', 'status', 'texto_extraido', 'titular', 'curso',
    'instituicao', 'carga_horaria', 'data_emissao', 'metodo_leitura', 'observacao', 'processado_em',
)


def data_utc(valor):
    instante = datetime.fromisoformat(valor)
    return instante if instante.tzinfo is None else instante.astimezone(timezone.utc).replace(tzinfo=None)


def copiar_tabela(origem, destino, tabela, campos):
    # Os nomes das tabelas e das colunas vêm das constantes acima.
    colunas = ', '.join(campos)
    chave = campos[0]
    selecao = f'SELECT {colunas} FROM {tabela}'
    consulta = f'{selecao} WHERE {chave} = %s FOR UPDATE'
    parametros = ', '.join(['%s'] * len(campos))
    insercao = f'INSERT INTO {tabela} ({colunas}) VALUES ({parametros})'
    conversores = {'criada_em': data_utc, 'processado_em': data_utc, 'data_emissao': date.fromisoformat}

    novas = 0
    verificadas = 0
    for linha in origem.execute(f'{selecao} ORDER BY {chave}'):
        valores = tuple(
            conversores[campo](valor) if valor is not None and campo in conversores else valor
            for campo, valor in zip(campos, linha, strict=True)
        )
        identificador = (valores[0],)
        destino.execute(consulta, identificador)
        existente = destino.fetchone()
        if existente is None:
            destino.execute(insercao, valores)
            novas += 1
            destino.execute(consulta, identificador)
            existente = destino.fetchone()
        if existente != valores:
            raise ValueError(f'Dados diferentes em {tabela}, ID {valores[0]}.')
        verificadas += 1
    return novas, verificadas


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--sqlite', type=Path, required=True, help='Caminho do banco original.')
    parser.add_argument('--config', type=Path, required=True, help='Caminho do mysql.json de destino.')
    args = parser.parse_args()

    try:
        uri = args.sqlite.resolve().as_uri() + '?mode=ro'
        with closing(sqlite3.connect(uri, uri=True)) as origem, conectar(args.config, autocommit=False) as db:
            origem.execute('BEGIN')
            with db.cursor() as destino:
                inscricoes = copiar_tabela(origem, destino, 'inscricoes', INSCRICOES)
                certificados = copiar_tabela(origem, destino, 'certificados', CERTIFICADOS)
            db.commit()
    except (OSError, ValueError, KeyError, sqlite3.Error, pymysql.MySQLError) as erro:
        print(f'Migração interrompida: {erro}', file=sys.stderr)
        return 1

    for tabela, (novas, verificadas) in [('inscrições', inscricoes), ('certificados', certificados)]:
        print(f'{tabela}: {novas} importado(s), {verificadas} conferido(s).')
    return 0


if __name__ == '__main__':
    sys.exit(main())
