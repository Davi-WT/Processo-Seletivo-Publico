<?php
declare(strict_types=1);

require __DIR__ . '/app.php';
exigirConsultaLocal();
require __DIR__ . '/mupdf.php';

header('X-Content-Type-Options: nosniff');

function erroCertificado(int $codigo, string $mensagem): never
{
    http_response_code($codigo);
    header('Content-Type: text/plain; charset=utf-8');
    exit($mensagem);
}

function previaPdf(string $arquivo): string
{
    $pasta = pastaDados();
    $entrada = tempnam($pasta, 'pdf-');
    if ($entrada === false) {
        throw new RuntimeException('Não foi possível preparar o PDF.');
    }

    $saida = false;
    try {
        $saida = tempnam($pasta, 'previa-');
        if ($saida === false || file_put_contents($entrada, $arquivo) !== strlen($arquivo)) {
            throw new RuntimeException('Não foi possível preparar a prévia.');
        }
        $imagem = executarMuPDF(['draw', '-q', '-F', 'png', '-w', '1600', '-h', '1600', '-o', '-', $entrada, '1'], $saida);
        if (!str_starts_with($imagem, "\x89PNG\r\n\x1a\n")) {
            throw new RevisaoCertificado('Prévia não disponível para este PDF.');
        }
        return $imagem;
    } finally {
        if ($saida !== false) {
            unlink($saida);
        }
        unlink($entrada);
    }
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!is_int($id)) {
    erroCertificado(404, 'Certificado não encontrado.');
}

try {
    $consulta = banco()->prepare('SELECT tipo_arquivo, arquivo FROM certificados WHERE inscricao_id = ?');
    $consulta->execute([$id]);
    $certificado = $consulta->fetch(PDO::FETCH_ASSOC);
    if ($certificado === false || !isset(FORMATOS_CERTIFICADO[$certificado['tipo_arquivo']])) {
        erroCertificado(404, 'Certificado não encontrado.');
    }

    $tipo = $certificado['tipo_arquivo'];
    $arquivo = $certificado['arquivo'];
    if (filter_input(INPUT_GET, 'original') === '1') {
        $extensao = FORMATOS_CERTIFICADO[$tipo];
        header("Content-Disposition: attachment; filename=\"certificado-{$id}.{$extensao}\"");
    } elseif ($tipo === 'application/pdf') {
        $arquivo = previaPdf($arquivo);
        $tipo = 'image/png';
    }
    header('Content-Type: ' . $tipo);
    header('Content-Length: ' . strlen($arquivo));
    echo $arquivo;
} catch (RevisaoCertificado $falha) {
    erroCertificado(422, 'Prévia indisponível para este documento.');
} catch (Throwable $falha) {
    error_log('Falha ao consultar certificado: ' . $falha->getMessage());
    erroCertificado(503, 'Certificado indisponível no momento.');
}
