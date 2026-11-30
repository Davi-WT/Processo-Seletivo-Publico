<?php
require __DIR__ . '/app.php';
require __DIR__ . '/layout.php';

iniciarSessao();
$cargo = $_SESSION['inscricao']['cargo'] ?? '';
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!tokenValido()) {
        $erro = 'O formulário expirou. Selecione o cargo e tente novamente.';
    } elseif (!in_array(post('cargo'), CARGOS, true)) {
        $erro = 'Selecione um dos cargos disponíveis.';
    } else {
        guardarEtapa(['cargo' => post('cargo')]);
        redirecionar('dadosPessoais.php');
    }
}

abrirPagina(1, 'Escolha o cargo', 'Selecione uma das opções abaixo para iniciar sua inscrição.');
mostrarErro($erro);
?>
            <form method="post" action="index.php">
                <?php campoToken(); ?>
                <fieldset class="cargos">
                    <legend class="visualmente-oculto">Cargos disponíveis</legend>
                    <?php foreach (CARGOS as $indice => $opcao): ?>
                        <label class="opcao-cargo" for="cargo-<?= $indice ?>">
                            <input type="radio" id="cargo-<?= $indice ?>" name="cargo" value="<?= escapar($opcao) ?>"
                                <?= $cargo === $opcao ? 'checked' : '' ?> required>
                            <span class="cargo-icone" aria-hidden="true"><span class="icone-documento"></span></span>
                            <span class="cargo-nome"><?= escapar($opcao) ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
                <?php acoesEtapa(); ?>
            </form>
<?php fecharPagina(); ?>
