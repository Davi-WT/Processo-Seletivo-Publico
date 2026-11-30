<?php
require __DIR__ . '/app.php';
require __DIR__ . '/layout.php';

iniciarSessao();
exigirEtapa(2);
$dados = $_SESSION['inscricao'];
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!tokenValido()) {
        $erro = 'O formulário expirou. Tente novamente.';
    } else {
        $dados = valoresEnviados([
            'nome' => 160, 'cpf' => 14, 'rg' => 30, 'estado-civil' => 40,
            'filiacao-materna' => 160, 'filiacao-paterna' => 160,
        ]);
        if ($dados['nome'] === '') {
            $erro = 'Informe seu nome completo.';
        } elseif (!preg_match('/^(?:[0-9]{11}|[0-9]{3}\.[0-9]{3}\.[0-9]{3}-[0-9]{2})$/D', post('cpf'))) {
            $erro = 'Informe um CPF com 11 dígitos.';
        } else {
            guardarEtapa($dados);
            redirecionar('contatoeEndereco.php');
        }
    }
}

abrirPagina(2, 'Dados pessoais', 'Preencha os campos obrigatórios marcados com asterisco.');
mostrarErro($erro);
?>
            <form method="post" action="dadosPessoais.php">
                <?php campoToken(); ?>
                <div class="campos">
                    <?php campoTexto('nome', 'Nome completo', $dados, ['required' => true, 'autocomplete' => 'name', 'maxlength' => 160]); ?>
                    <?php campoTexto('cpf', 'CPF', $dados, ['required' => true, 'inputmode' => 'numeric', 'maxlength' => 14, 'placeholder' => '000.000.000-00']); ?>
                    <?php campoTexto('rg', 'RG', $dados, ['maxlength' => 30]); ?>
                    <?php campoTexto('estado-civil', 'Estado civil', $dados, ['maxlength' => 40]); ?>
                    <?php campoTexto('filiacao-materna', 'Filiação materna', $dados, ['maxlength' => 160]); ?>
                    <?php campoTexto('filiacao-paterna', 'Filiação paterna', $dados, ['maxlength' => 160]); ?>
                </div>
                <?php acoesEtapa('index.php'); ?>
            </form>
<?php fecharPagina(); ?>
