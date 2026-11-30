<?php
require __DIR__ . '/app.php';
require __DIR__ . '/layout.php';

iniciarSessao();
$protocolo = $_SESSION['protocolo'] ?? null;
if ($protocolo === null) {
    redirecionar('index.php');
}

abrirPagina(5, 'Inscrição recebida', 'Seu formulário e o documento foram enviados. Guarde o protocolo para sua referência.');
?>
            <dl class="comprovante">
                <dt>Protocolo da inscrição</dt>
                <dd><?= escapar($protocolo) ?></dd>
            </dl>
            <div class="painel-acoes">
                <a class="botao" href="index.php">Nova inscrição <span aria-hidden="true">&rarr;</span></a>
            </div>
<?php fecharPagina(); ?>
