<?php
declare(strict_types=1);

require __DIR__ . '/app.php';

exigirConsultaLocal();

require __DIR__ . '/layout.php';

$porPagina = 20;
$erro = '';

try {
    $db = banco();
    $total = (int) $db->query('SELECT COUNT(*) FROM inscricoes')->fetchColumn();
    $totalPaginas = max(1, (int) ceil($total / $porPagina));
    $paginaSolicitada = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
    $pagina = min($paginaSolicitada, $totalPaginas);

    $consulta = $db->prepare(
        'SELECT i.id, i.nome, i.cargo, i.protocolo, i.criada_em, c.status
         FROM inscricoes i
         LEFT JOIN certificados c ON c.inscricao_id = i.id
         ORDER BY i.criada_em DESC, i.id DESC
         LIMIT :limite OFFSET :inicio'
    );
    $consulta->bindValue(':limite', $porPagina, PDO::PARAM_INT);
    $consulta->bindValue(':inicio', ($pagina - 1) * $porPagina, PDO::PARAM_INT);
    $consulta->execute();
    $inscricoes = $consulta->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $falha) {
    error_log('Falha ao consultar inscrições: ' . $falha->getMessage());
    http_response_code(503);
    $erro = 'Não foi possível carregar as inscrições. Tente novamente.';
}

abrirLayout('Inscrições cadastradas', 'Inscrições', true);
?>
        <section class="painel" id="lista-inscricoes" aria-label="Lista de inscrições" tabindex="-1">
            <?php if ($erro !== ''): ?>
                <?php mostrarErro($erro); ?>
                <a class="voltar" href="inscricoes.php">Tentar novamente</a>
            <?php elseif ($inscricoes === []): ?>
                <p>Nenhuma inscrição cadastrada.</p>
            <?php else: ?>
                <table class="tabela-inscricoes" role="table">
                    <caption><?= number_format($total, 0, ',', '.') ?> <?= $total === 1 ? 'inscrição cadastrada' : 'inscrições cadastradas' ?></caption>
                    <thead role="rowgroup">
                        <tr role="row">
                            <th scope="col" role="columnheader">Candidato</th>
                            <th scope="col" role="columnheader">Cargo</th>
                            <th scope="col" role="columnheader">Protocolo</th>
                            <th scope="col" role="columnheader">Data de inscrição</th>
                            <th scope="col" role="columnheader">Certificado</th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        <?php foreach ($inscricoes as $inscricao): ?>
                            <?php
                            $data = dataHoraLocal($inscricao['criada_em']);
                            $status = $inscricao['status'] ?? '';
                            ?>
                            <tr role="row">
                                <th class="nome-inscricao" scope="row" role="rowheader">
                                    <a href="relatorio.php?id=<?= (int) $inscricao['id'] ?>&amp;pagina=<?= $pagina ?>"><?= escapar($inscricao['nome']) ?><span class="visualmente-oculto"> — ver relatório</span></a>
                                </th>
                                <td role="cell"><span class="rotulo-inscricao" aria-hidden="true">Cargo</span><span><?= escapar($inscricao['cargo']) ?></span></td>
                                <td role="cell"><span class="rotulo-inscricao" aria-hidden="true">Protocolo</span><code><?= escapar($inscricao['protocolo']) ?></code></td>
                                <td role="cell"><span class="rotulo-inscricao" aria-hidden="true">Data de inscrição</span><time datetime="<?= escapar($data->format(DATE_ATOM)) ?>"><?= escapar($data->format('d/m/Y H:i')) ?></time></td>
                                <td role="cell"><span class="rotulo-inscricao" aria-hidden="true">Certificado</span><span class="situacao-certificado" data-situacao="<?= escapar($status) ?>"><?= escapar(SITUACOES_CERTIFICADO[$status] ?? 'Sem certificado') ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if ($totalPaginas > 1): ?>
                    <nav class="paginacao" aria-label="Páginas de inscrições">
                        <?php if ($pagina > 1): ?>
                            <a class="voltar" href="?pagina=<?= $pagina - 1 ?>">&larr; Anterior</a>
                        <?php endif; ?>
                        <span>Página <?= $pagina ?> de <?= $totalPaginas ?></span>
                        <?php if ($pagina < $totalPaginas): ?>
                            <a class="voltar" href="?pagina=<?= $pagina + 1 ?>">Próxima &rarr;</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </section>
<?php fecharLayout(); ?>
