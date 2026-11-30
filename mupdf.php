<?php
declare(strict_types=1);

class RevisaoCertificado extends RuntimeException
{
}

function executarMuPDF(array $argumentos, string $saida): string
{
    $executavel = getenv('PROCESSO_MUTOOL') ?: pastaDados() . '/mupdf/mutool.exe';
    if (!is_file($executavel)) {
        throw new RuntimeException('Configure o caminho do executável mutool.');
    }

    $nulo = DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null';
    $processo = proc_open(
        [$executavel, ...$argumentos],
        [0 => ['file', $nulo, 'rb'], 1 => ['file', $saida, 'wb'], 2 => ['file', $nulo, 'wb']],
        $pipes
    );
    if (!is_resource($processo)) {
        throw new RuntimeException('Não foi possível iniciar o mutool.');
    }

    $limite = hrtime(true) + 30_000_000_000;
    while (($status = proc_get_status($processo))['running'] && hrtime(true) < $limite) {
        usleep(50_000);
    }
    if ($status['running']) {
        proc_terminate($processo, 9);
    }
    proc_close($processo);
    if ($status['running'] || $status['exitcode'] !== 0) {
        throw new RevisaoCertificado('O documento está protegido ou não pôde ser convertido em imagem.');
    }

    $conteudo = file_get_contents($saida);
    if ($conteudo === false) {
        throw new RuntimeException('Não foi possível ler a saída do mutool.');
    }
    return $conteudo;
}
