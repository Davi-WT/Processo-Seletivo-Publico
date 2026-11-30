<?php
require __DIR__ . '/app.php';
require __DIR__ . '/layout.php';

iniciarSessao();
exigirEtapa(3);
$dados = $_SESSION['inscricao'];
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!tokenValido()) {
        $erro = 'O formulário expirou. Tente novamente.';
    } else {
        $dados = valoresEnviados(['email' => 254, 'telefone' => 32, 'rua' => 180, 'numero' => 20, 'estado' => 2]);
        $digitos = preg_replace('/[^0-9]/', '', $dados['telefone']);
        if (!filter_var(post('email'), FILTER_VALIDATE_EMAIL)) {
            $erro = 'Informe um endereço de e-mail válido.';
        } elseif (!preg_match('/^\+?[0-9() -]+$/D', post('telefone')) || strlen($digitos) < 8 || strlen($digitos) > 15) {
            $erro = 'Informe um telefone válido com DDD.';
        } elseif (post('estado') !== '' && !isset(ESTADOS[post('estado')])) {
            $erro = 'Selecione um estado válido.';
        } else {
            guardarEtapa($dados);
            redirecionar('qualificacoes.php');
        }
    }
}

abrirPagina(3, 'Contato e endereço', 'Informe como entrar em contato com você. Os dados de endereço são opcionais.');
mostrarErro($erro);
?>
            <form method="post" action="contatoeEndereco.php">
                <?php campoToken(); ?>
                <div class="campos">
                    <?php campoTexto('email', 'E-mail', $dados, ['type' => 'email', 'required' => true, 'autocomplete' => 'email', 'maxlength' => 254]); ?>
                    <?php campoTexto('telefone', 'Telefone', $dados, ['type' => 'tel', 'required' => true, 'autocomplete' => 'tel', 'maxlength' => 32, 'placeholder' => '(00) 00000-0000']); ?>
                    <?php campoTexto('rua', 'Rua', $dados, ['autocomplete' => 'address-line1', 'maxlength' => 180]); ?>
                    <?php campoTexto('numero', 'Número', $dados, ['maxlength' => 20]); ?>
                    <div class="campo">
                        <label for="estado">Estado</label>
                        <select name="estado" id="estado" autocomplete="address-level1">
                            <option value="">Selecione um estado</option>
                            <?php foreach (ESTADOS as $sigla => $nome): ?>
                                <option value="<?= $sigla ?>" <?= ($dados['estado'] ?? '') === $sigla ? 'selected' : '' ?>><?= escapar($nome) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <?php acoesEtapa('dadosPessoais.php'); ?>
            </form>
<?php fecharPagina(); ?>
