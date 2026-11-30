<?php
declare(strict_types=1);

function abrirLayout(string $titulo, string $secao, bool $consulta = false): void
{
    $consultaDisponivel = consultaLocalDisponivel();
    ?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escapar($titulo) ?> | Processo Seletivo</title>
    <link rel="stylesheet" href="estilo.css">
</head>
<body>
    <a class="atalho" href="<?= $consulta ? '#conteudo' : '#formulario' ?>"><?= $consulta ? 'Ir para o conteúdo' : 'Ir para o formulário' ?></a>
    <header class="cabecalho" id="topo">
        <div class="largura topo">
            <a class="marca" href="index.php">
                <span class="marca-icone" aria-hidden="true"><span class="icone-documento"></span></span>
                <span>Processo Seletivo Público</span>
            </a>
            <p class="edital">Edital nº XX/YYYY</p>
        </div>
        <nav class="navegacao" aria-label="Menu principal">
            <ul class="largura">
                <li><a href="index.php">Início</a></li>
                <?php if ($consulta): ?>
                    <li><a href="index.php#formulario">Inscrição on-line</a></li>
                <?php else: ?>
                    <li><a href="#formulario" aria-current="location"><?= escapar($secao) ?></a></li>
                    <li><a href="#etapas">Etapas</a></li>
                <?php endif; ?>
                <?php if ($consultaDisponivel): ?>
                    <li><a href="inscricoes.php"<?= $consulta ? ' aria-current="location"' : '' ?>>Inscrições</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>
    <main class="largura conteudo" id="conteudo" tabindex="-1">
        <nav class="caminho" aria-label="Caminho da página">
            <a href="index.php">Início</a>
            <span aria-hidden="true">&rsaquo;</span>
            <?php if ($consulta && $secao !== 'Inscrições'): ?>
                <a href="inscricoes.php">Inscrições</a>
                <span aria-hidden="true">&rsaquo;</span>
            <?php endif; ?>
            <span aria-current="page"><?= escapar($secao) ?></span>
        </nav>
        <div class="apresentacao">
            <h1><?= $consulta ? escapar($titulo) : 'Processo Seletivo Simplificado' ?></h1>
        </div>
    <?php
}

function abrirPagina(int $etapa, string $titulo, string $descricao): void
{
    $cargo = $_SESSION['inscricao']['cargo'] ?? null;
    $inscricaoRecebida = $etapa > count(ETAPAS);
    abrirLayout($titulo, $inscricaoRecebida ? 'Comprovante' : 'Inscrição on-line');
    ?>
        <div class="colunas">
            <aside class="etapas" id="etapas" aria-labelledby="titulo-etapas" tabindex="-1">
                <h2 id="titulo-etapas">Etapas da inscrição</h2>
                <nav class="progresso" aria-labelledby="titulo-etapas">
                    <ol>
                        <?php
                        $numero = 0;
                        foreach (ETAPAS as $url => $nome):
                            ++$numero;
                            $etapaAtual = $numero === $etapa;
                            $concluida = $numero < $etapa;
                            $estado = $etapaAtual ? 'atual' : ($concluida ? 'concluida' : '');
                            ?>
                            <li class="<?= $estado ?>"<?= $etapaAtual ? ' aria-current="step"' : '' ?>>
                                <?php if ($concluida && !$inscricaoRecebida): ?>
                                    <a href="<?= escapar($url) ?>">
                                        <span class="numero-etapa" aria-hidden="true">&#10003;</span>
                                        <span class="visualmente-oculto">Concluída. </span>
                                        <span class="nome-etapa"><?= escapar($nome) ?></span>
                                    </a>
                                <?php else: ?>
                                    <div>
                                        <span class="numero-etapa" aria-hidden="true"><?= $concluida ? '&#10003;' : $numero ?></span>
                                        <?php if ($concluida): ?><span class="visualmente-oculto">Concluída. </span><?php endif; ?>
                                        <span class="nome-etapa"><?= escapar($nome) ?></span>
                                    </div>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </nav>
            </aside>
            <section class="painel" id="formulario" aria-labelledby="titulo-etapa" tabindex="-1">
                <div class="painel-cabecalho">
                    <div>
                        <h2 id="titulo-etapa"><?= escapar($titulo) ?></h2>
                        <p><?= escapar($descricao) ?></p>
                    </div>
                    <?php if ($cargo !== null && $etapa > 1 && !$inscricaoRecebida): ?>
                        <span class="cargo-escolhido"><?= escapar($cargo) ?></span>
                    <?php endif; ?>
                </div>
    <?php
}

function fecharPagina(): void
{
    ?>
            </section>
        </div>
    <?php
    fecharLayout();
}

function fecharLayout(): void
{
    ?>
    </main>
    <footer class="rodape">
        <div class="largura">
            <span>Protótipo de inscrição</span>
            <a href="#topo">Voltar ao topo <span aria-hidden="true">&uarr;</span></a>
        </div>
    </footer>
</body>
</html>
    <?php
}

function campoToken(): void
{
    ?>
    <input type="hidden" name="token" value="<?= escapar(tokenFormulario()) ?>">
    <?php
}

function mostrarErro(string $erro): void
{
    if ($erro !== '') {
        ?>
        <p class="aviso-erro" role="alert"><?= escapar($erro) ?></p>
        <?php
    }
}

function campoTexto(string $id, string $rotulo, array $dados, array $opcoes = []): void
{
    $obrigatorio = $opcoes['required'] ?? false;
    unset($opcoes['required']);
    ?>
    <div class="campo">
        <label for="<?= $id ?>"><?= escapar($rotulo) ?><?= $obrigatorio ? ' <span class="obrigatorio" aria-hidden="true">*</span>' : '' ?></label>
        <input type="<?= escapar((string) ($opcoes['type'] ?? 'text')) ?>" id="<?= $id ?>" name="<?= $id ?>" value="<?= escapar($dados[$id] ?? '') ?>"
            <?= $obrigatorio ? 'required' : '' ?>
            <?php foreach (array_diff_key($opcoes, ['type' => true]) as $chave => $valor): ?>
                <?= $chave ?>="<?= escapar((string) $valor) ?>"
            <?php endforeach; ?>>
    </div>
    <?php
}

function acoesEtapa(?string $voltar = null, string $acao = 'Continuar'): void
{
    ?>
    <div class="painel-acoes">
        <?php if ($voltar !== null): ?>
            <a class="voltar" href="<?= escapar($voltar) ?>"><span aria-hidden="true">&larr;</span> Voltar</a>
        <?php endif; ?>
        <button class="botao" type="submit"><?= escapar($acao) ?> <span aria-hidden="true">&rarr;</span></button>
    </div>
    <?php
}
