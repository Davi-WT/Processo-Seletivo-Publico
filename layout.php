<?php
declare(strict_types=1);

function abrirPagina(int $etapa, string $titulo, string $descricao): void
{
    $cargo = $_SESSION['inscricao']['cargo'] ?? null;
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
    <header class="cabecalho">
        <div class="largura topo">
            <a class="marca" href="index.php">
                <span class="marca-icone" aria-hidden="true"><span class="icone-documento"></span></span>
                <span>Processo Seletivo</span>
            </a>
            <span class="topo-contexto">Inscrição on-line</span>
        </div>
    </header>
    <main class="largura conteudo">
        <div class="apresentacao">
            <p class="edital">Edital nº XX/YYYY</p>
            <h1>Processo Seletivo Simplificado</h1>
        </div>
        <nav class="progresso" aria-label="Etapas da inscrição">
            <ol>
                <?php $numero = 0; foreach (ETAPAS as $url => $nome): ?>
                    <?php ++$numero; ?>
                    <li class="<?= $numero === $etapa ? 'atual' : ($numero < $etapa ? 'concluida' : '') ?>"<?= $numero === $etapa ? ' aria-current="step"' : '' ?>>
                        <?php if ($numero < $etapa && $etapa <= count(ETAPAS)): ?>
                            <a href="<?= $url ?>"><span aria-label="Concluída">&#10003;</span><?= escapar($nome) ?></a>
                        <?php else: ?>
                            <div><span aria-hidden="true"><?= $etapa > count(ETAPAS) ? '&#10003;' : $numero ?></span><?= escapar($nome) ?></div>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </nav>
        <section class="painel" aria-labelledby="titulo-etapa">
            <div class="painel-cabecalho">
                <div>
                    <h2 id="titulo-etapa"><?= escapar($titulo) ?></h2>
                    <p><?= escapar($descricao) ?></p>
                </div>
                <?php if ($cargo !== null && $etapa > 1 && $etapa <= count(ETAPAS)): ?>
                    <span class="cargo-escolhido"><?= escapar($cargo) ?></span>
                <?php endif; ?>
            </div>
    <?php
}

function fecharPagina(): void
{
    ?>
        </section>
    </main>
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
