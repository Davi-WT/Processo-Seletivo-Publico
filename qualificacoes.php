<?php
require __DIR__ . '/app.php';
require __DIR__ . '/layout.php';

iniciarSessao();
exigirEtapa(4);
$erro = $_SESSION['erro_upload'] ?? '';
unset($_SESSION['erro_upload']);

abrirPagina(4, 'Qualificações', 'Anexe seu diploma ou certificado para finalizar a inscrição.');
mostrarErro($erro);
?>
            <form method="post" action="upload/upload.php" enctype="multipart/form-data">
                <?php campoToken(); ?>
                <div class="anexo">
                    <span class="cargo-icone" aria-hidden="true"><span class="icone-documento"></span></span>
                    <div class="campo">
                        <label for="diploma">Diploma ou certificado <span class="obrigatorio" aria-hidden="true">*</span></label>
                        <p id="formatos">PDF, PNG, JPG ou GIF de até 5 MB.</p>
                        <input id="diploma" name="diploma" type="file" accept=".pdf,.png,.jpg,.jpeg,.gif" aria-describedby="formatos" required>
                    </div>
                </div>
                <?php acoesEtapa('contatoeEndereco.php', 'Enviar inscrição'); ?>
            </form>
<?php fecharPagina(); ?>
