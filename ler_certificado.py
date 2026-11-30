"""Lê os anexos das inscrições e atualiza os dados extraídos no SQLite."""

import argparse
import os
import re
import sqlite3
import sys
from contextlib import closing
from datetime import date, datetime, timezone
from pathlib import Path

import pymupdf


MESES = (
    'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho',
    'agosto', 'setembro', 'outubro', 'novembro', 'dezembro',
)
MAX_PAGINAS = 20


class RevisaoNecessaria(Exception):
    pass


def ler_com_ocr(pagina, tessdata):
    if not (tessdata / 'por.traineddata').is_file():
        raise RuntimeError('Configure o arquivo por.traineddata para habilitar o OCR.')

    escala = min(220 / 72, 2400 / max(pagina.rect.width, pagina.rect.height))
    imagem = pagina.get_pixmap(matrix=pymupdf.Matrix(escala, escala), colorspace=pymupdf.csRGB)
    with pymupdf.open('pdf', imagem.pdfocr_tobytes(language='por', tessdata=str(tessdata))) as resultado:
        return resultado[0].get_text(sort=True).strip()


def ler_texto(arquivo, tipo, tessdata):
    formato = {'application/pdf': 'pdf', 'image/png': 'png', 'image/jpeg': 'jpeg', 'image/gif': 'gif'}[tipo]
    try:
        documento = pymupdf.open(formato, arquivo)
    except (pymupdf.FileDataError, ValueError) as erro:
        raise RevisaoNecessaria('O arquivo não pôde ser lido.') from erro

    with documento:
        if documento.needs_pass:
            raise RevisaoNecessaria('O PDF está protegido por senha.')
        if documento.page_count > MAX_PAGINAS:
            raise RevisaoNecessaria(f'O documento ultrapassa {MAX_PAGINAS} páginas de leitura automática.')

        partes, metodos = [], set()
        for pagina in documento:
            texto = pagina.get_text(sort=True).strip() if formato == 'pdf' else ''
            metodo = 'texto'
            if len(re.findall(r'\w+', texto)) < 12:
                reconhecido = ler_com_ocr(pagina, tessdata)
                if len(reconhecido) > len(texto):
                    texto, metodo = reconhecido, 'ocr'
            if texto:
                partes.append(texto)
                metodos.add(metodo)

    metodo = 'misto' if len(metodos) > 1 else next(iter(metodos), None)
    return '\n\n'.join(partes).replace('\x00', '').strip(), metodo


def campo(texto, *expressoes):
    for expressao in expressoes:
        resultado = re.search(expressao, texto, re.IGNORECASE | re.MULTILINE)
        if resultado:
            return ' '.join(resultado[1].split()).strip(' ,;:') or None
    return None


def data_emissao(texto):
    encontrado = re.search(
        r'(?:\bdata\s+de\s+emiss[aã]o\s*[:\-]?|\bemitid[oa]\s+em)\s*'
        r'(\d{1,2})\s*(?:[/.-]\s*(\d{1,2})\s*[/.-]|de\s+([a-zç]+)\s+de)\s*(\d{4})\b',
        texto, re.IGNORECASE,
    )
    if not encontrado:
        return None
    dia, mes, mes_nome, ano = encontrado.groups()
    try:
        numero_mes = int(mes) if mes else MESES.index(mes_nome.casefold()) + 1
        return date(int(ano), numero_mes, int(dia)).isoformat()
    except ValueError:
        return None


def dados_do_certificado(texto):
    titular = campo(
        texto,
        r'^[ \t]*(?:nome(?: do (?:aluno|participante|titular))?|titular|participante|aluno)[ \t]*:[ \t]*([^\n\r]{2,160})$',
        r'\bcertificamos\s+que\s+([^\n]{2,160}?)\s+(?:concluiu|participou|frequentou|completou)\b',
    )
    curso = campo(
        texto,
        r'^[ \t]*(?:nome do curso|curso|formaç[aã]o)[ \t]*:[ \t]*([^\n\r]{2,200})$',
        r'\b(?:concluiu|participou|frequentou|completou)\s+(?:d[eo]|o|a)\s+curso\s+(?:de\s+)?([^\n,;]{2,200}?)(?:\s+com\s+carga|[,;]|\n|$)',
    )
    instituicao = campo(
        texto,
        r'^[ \t]*(?:instituiç[aã]o(?: de ensino| emissora)?|entidade emissora|emitente)[ \t]*:[ \t]*([^\n\r]{2,200})$',
        r'\b(?:emitido|oferecido|ministrado)\s+pel[ao]\s+([^\n,;]{2,200})(?:[,;]|\n|$)',
    )
    carga = campo(texto, r'\bcarga\s+hor[aá]ria\s*(?:total\s*)?(?:de\s*|[:\-]\s*)?(\d{1,5}(?:[.,]\d{1,2})?)\s*(?:horas?\b|h\b)')
    return {
        'titular': titular,
        'curso': curso,
        'instituicao': instituicao,
        'carga_horaria': float(carga.replace(',', '.')) if carga else None,
        'data_emissao': data_emissao(texto),
    }


def processar(db, inscricao_id, tessdata):
    registro = db.execute(
        'SELECT arquivo, tipo_arquivo, status, processado_em FROM certificados WHERE inscricao_id = ?',
        (inscricao_id,),
    ).fetchone()
    if registro is None:
        raise ValueError('Inscrição sem certificado no banco.')
    arquivo, tipo, status_anterior, data_anterior = registro

    texto, metodo, observacao = '', None, None
    try:
        texto, metodo = ler_texto(arquivo, tipo, tessdata)
    except RevisaoNecessaria as erro:
        observacao = str(erro)

    dados = dados_do_certificado(texto)
    if observacao is None and not any(valor is not None for valor in dados.values()):
        observacao = 'Nenhum campo reconhecido.' if texto else 'Nenhum texto legível identificado.'

    with db:
        db.execute(
            '''UPDATE certificados
               SET status = :status, texto_extraido = :texto, metodo_leitura = :metodo,
                   titular = :titular, curso = :curso, instituicao = :instituicao,
                   carga_horaria = :carga_horaria, data_emissao = :data_emissao,
                   observacao = :observacao, processado_em = :processado
               WHERE inscricao_id = :id AND status = :status_anterior AND processado_em IS :data_anterior''',
            {
                **dados, 'status': 'revisao' if observacao else 'extraido',
                'texto': texto or None, 'metodo': metodo, 'observacao': observacao, 'id': inscricao_id,
                'processado': datetime.now(timezone.utc).isoformat(),
                'status_anterior': status_anterior, 'data_anterior': data_anterior,
            },
        )


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--banco', type=Path, required=True, help='Caminho para inscricoes.sqlite3.')
    parser.add_argument('--inscricao', type=int, help='ID da inscrição. Sem ID, processa as pendentes.')
    args = parser.parse_args()
    caminho = args.banco.resolve()
    tessdata = Path(os.environ.get('TESSDATA_PREFIX') or caminho.parent / 'tessdata')
    falhou = False

    with closing(sqlite3.connect(caminho.as_uri() + '?mode=rw', uri=True, timeout=5)) as db:
        ids = [args.inscricao] if args.inscricao is not None else [
            linha[0] for linha in db.execute("SELECT inscricao_id FROM certificados WHERE status = 'pendente' ORDER BY inscricao_id")
        ]
        for inscricao_id in ids:
            try:
                processar(db, inscricao_id, tessdata)
            except (RuntimeError, ValueError, sqlite3.Error) as erro:
                print(f'Inscrição {inscricao_id}: {erro}', file=sys.stderr)
                falhou = True
    return int(falhou)


if __name__ == '__main__':
    sys.exit(main())
