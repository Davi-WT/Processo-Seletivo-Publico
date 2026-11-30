<?php
declare(strict_types=1);

require __DIR__ . '/app.php';
exigirConsultaLocal();
require __DIR__ . '/layout.php';

function mostrarDadosRelatorio(array $campos): void
{
    ?>
    <dl class="dados-relatorio">
        <?php foreach ($campos as $rotulo => $valor): ?>
            <div>
                <dt><?= escapar($rotulo) ?></dt>
                <dd><?= escapar($valor === null || $valor === '' ? '—' : (string) $valor) ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>
    <?php
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$pagina = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$voltar = $pagina > 1 ? 'inscricoes.php?pagina=' . $pagina : 'inscricoes.php';
$inscricao = false;
$erro = '';

try {
    if (is_int($id)) {
        $consulta = banco()->prepare(
            'SELECT i.nome, i.cargo, i.protocolo, i.criada_em, i.cpf, i.rg, i.estado_civil,
                    i.filiacao_materna, i.filiacao_paterna, i.email, i.telefone, i.rua, i.numero, i.estado,
                    c.tipo_arquivo, c.status, c.titular, c.curso, c.instituicao, c.carga_horaria,
                    c.data_emissao, c.metodo_leitura, c.processado_em, c.observacao, c.texto_extraido
             FROM inscricoes i
             LEFT JOIN certificados c ON c.inscricao_id = i.id
             WHERE i.id = ?'
        );
        $consulta->execute([$id]);
        $inscricao = $consulta->fetch(PDO::FETCH_ASSOC);
    }
    if ($inscricao === false) {
        http_response_code(404);
        $erro = 'Inscrição não encontrada.';
    }
} catch (Throwable $falha) {
    error_log('Falha ao carregar relatório de inscrição: ' . $falha->getMessage());
    http_response_code(503);
    $erro = 'Não foi possível carregar o relatório. Tente novamente.';
}

abrirLayout('Relatório da inscrição', 'Relatório', true);
?>
        <a class="voltar voltar-relatorio" href="<?= escapar($voltar) ?>"><span aria-hidden="true">&larr;</span> Voltar às inscrições</a>
        <?php if ($erro !== ''): ?>
            <?php mostrarErro($erro); ?>
        <?php else: ?>
            <?php
            $tipoArquivo = $inscricao['tipo_arquivo'];
            $ehPdf = $tipoArquivo === 'application/pdf';
            $status = $inscricao['status'] ?? '';
            $metodos = ['ia' => 'IA local', 'ocr' => 'OCR', 'texto' => 'Texto do PDF', 'misto' => 'Texto e OCR'];
            $horas = $inscricao['carga_horaria'] === null ? null
                : rtrim(rtrim(number_format((float) $inscricao['carga_horaria'], 2, ',', '.'), '0'), ',') . ' h';
            ?>
            <div class="grade-relatorio">
                <section class="painel painel-dados-inscricao" aria-labelledby="dados-inscricao">
                    <div class="painel-cabecalho">
                        <h2 id="dados-inscricao">Dados da inscrição</h2>
                    </div>
                    <?php mostrarDadosRelatorio([
                        'Nome completo' => $inscricao['nome'],
                        'Cargo' => $inscricao['cargo'],
                        'Protocolo' => $inscricao['protocolo'],
                        'Data de inscrição' => dataHoraLocal($inscricao['criada_em'])->format('d/m/Y H:i'),
                        'CPF' => $inscricao['cpf'],
                        'RG' => $inscricao['rg'],
                        'Estado civil' => $inscricao['estado_civil'],
                        'E-mail' => $inscricao['email'],
                        'Telefone' => $inscricao['telefone'],
                        'Filiação materna' => $inscricao['filiacao_materna'],
                        'Filiação paterna' => $inscricao['filiacao_paterna'],
                        'Rua' => $inscricao['rua'],
                        'Número' => $inscricao['numero'],
                        'Estado' => ESTADOS[$inscricao['estado'] ?? ''] ?? $inscricao['estado'],
                    ]); ?>
                </section>
                <section class="painel" aria-labelledby="dados-certificado">
                    <div class="painel-cabecalho">
                        <h2 id="dados-certificado">Dados extraídos do certificado</h2>
                        <span class="situacao-certificado" data-situacao="<?= escapar($status) ?>"><?= escapar(SITUACOES_CERTIFICADO[$status] ?? 'Sem certificado') ?></span>
                    </div>
                    <?php if ($tipoArquivo !== null): ?>
                        <?php mostrarDadosRelatorio([
                            'Titular' => $inscricao['titular'],
                            'Curso' => $inscricao['curso'],
                            'Instituição emissora' => $inscricao['instituicao'],
                            'Carga horária' => $horas,
                            'Data de emissão' => $inscricao['data_emissao'] === null ? null : (new DateTimeImmutable($inscricao['data_emissao']))->format('d/m/Y'),
                            'Método de leitura' => $metodos[$inscricao['metodo_leitura'] ?? ''] ?? null,
                            'Leitura realizada em' => $inscricao['processado_em'] === null ? null : dataHoraLocal($inscricao['processado_em'])->format('d/m/Y H:i'),
                        ]); ?>
                        <?php if (!empty($inscricao['observacao'])): ?>
                            <p class="observacao-certificado"><?= escapar($inscricao['observacao']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($inscricao['texto_extraido'])): ?>
                            <details class="transcricao-certificado">
                                <summary>Texto transcrito</summary>
                                <p><?= escapar($inscricao['texto_extraido']) ?></p>
                            </details>
                        <?php endif; ?>
                    <?php endif; ?>
                </section>
                <section class="painel" aria-labelledby="certificado-original">
                    <div class="painel-cabecalho">
                        <h2 id="certificado-original">Certificado original</h2>
                    </div>
                    <?php if ($tipoArquivo === null): ?>
                        <p>Nenhum certificado anexado.</p>
                    <?php else: ?>
                        <figure class="imagem-certificado">
                            <object data="certificado.php?id=<?= $id ?>" type="<?= escapar($ehPdf ? 'image/png' : $tipoArquivo) ?>" aria-label="Imagem do certificado original">
                                <p>Prévia indisponível. Baixe o arquivo original para consultar o documento.</p>
                            </object>
                            <?php if ($ehPdf): ?><figcaption>Prévia da primeira página do PDF</figcaption><?php endif; ?>
                        </figure>
                        <div class="painel-acoes">
                            <a class="botao" href="certificado.php?id=<?= $id ?>&amp;original=1">Baixar certificado original</a>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
        <?php endif; ?>
<?php fecharLayout(); ?>
