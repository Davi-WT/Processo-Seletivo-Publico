<?php
require dirname(__DIR__) . '/app.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}

iniciarSessao();
$token = post('token');
if ($token !== '' && isset($_SESSION['protocolo']) && hash_equals($_SESSION['protocolo'], protocolo($token))) {
    redirecionar('../confirmacao.php');
}
exigirEtapa(4, '../');

function erroUpload(string $mensagem): never
{
    $_SESSION['erro_upload'] = $mensagem;
    redirecionar('../qualificacoes.php');
}

if (!tokenValido()) {
    erroUpload($_POST === [] && $_FILES === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > TAMANHO_CERTIFICADO
        ? 'O arquivo ultrapassa o limite de 5 MB.'
        : 'O formulário expirou. Selecione o arquivo e tente novamente.');
}

$arquivo = $_FILES['diploma'] ?? [];
$codigoErro = $arquivo['error'] ?? UPLOAD_ERR_NO_FILE;
if ($codigoErro === UPLOAD_ERR_INI_SIZE || $codigoErro === UPLOAD_ERR_FORM_SIZE) {
    erroUpload('O arquivo ultrapassa o limite de 5 MB.');
}
if ($codigoErro !== UPLOAD_ERR_OK || !is_uploaded_file($arquivo['tmp_name'])) {
    erroUpload('Selecione um diploma ou certificado para enviar.');
}
if ($arquivo['size'] > TAMANHO_CERTIFICADO) {
    erroUpload('O arquivo ultrapassa o limite de 5 MB.');
}

$permitidos = ['pdf' => 'application/pdf', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif'];
$extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
$tipo = (new finfo(FILEINFO_MIME_TYPE))->file($arquivo['tmp_name']);
if (!isset($permitidos[$extensao]) || $tipo !== $permitidos[$extensao]) {
    erroUpload('Anexe um arquivo válido em PDF, PNG, JPG ou GIF.');
}

try {
    $conteudo = file_get_contents($arquivo['tmp_name']);
    if ($conteudo === false) {
        throw new RuntimeException('Falha ao ler o arquivo recebido.');
    }
    $protocolo = protocolo($token);
    $id = salvarInscricao($_SESSION['inscricao'], $protocolo, $tipo, $conteudo);
} catch (Throwable $erro) {
    error_log('Falha ao salvar inscrição: ' . $erro->getMessage());
    erroUpload('Não foi possível salvar a inscrição. Anexe o arquivo e tente novamente.');
}

$_SESSION['protocolo'] = $protocolo;
unset($_SESSION['inscricao'], $_SESSION['token']);
session_write_close();

try {
    processarCertificado($id);
} catch (Throwable $erro) {
    error_log('Falha ao iniciar leitura do certificado: ' . $erro->getMessage());
}

redirecionar('../confirmacao.php');
