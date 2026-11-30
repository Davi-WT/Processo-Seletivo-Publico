<?php
declare(strict_types=1);

const CARGOS = ['Administrativo', 'Monitor', 'Motorista', 'Professor', 'Servente', 'Uianes'];
const ESTADOS = [
    'AC' => 'Acre', 'AL' => 'Alagoas', 'AP' => 'Amapá', 'AM' => 'Amazonas',
    'BA' => 'Bahia', 'CE' => 'Ceará', 'DF' => 'Distrito Federal', 'ES' => 'Espírito Santo',
    'GO' => 'Goiás', 'MA' => 'Maranhão', 'MT' => 'Mato Grosso', 'MS' => 'Mato Grosso do Sul',
    'MG' => 'Minas Gerais', 'PA' => 'Pará', 'PB' => 'Paraíba', 'PR' => 'Paraná',
    'PE' => 'Pernambuco', 'PI' => 'Piauí', 'RJ' => 'Rio de Janeiro', 'RN' => 'Rio Grande do Norte',
    'RS' => 'Rio Grande do Sul', 'RO' => 'Rondônia', 'RR' => 'Roraima', 'SC' => 'Santa Catarina',
    'SP' => 'São Paulo', 'SE' => 'Sergipe', 'TO' => 'Tocantins',
];
const ETAPAS = [
    'index.php' => 'Seleção de cargo',
    'dadosPessoais.php' => 'Dados pessoais',
    'contatoeEndereco.php' => 'Contato e endereço',
    'qualificacoes.php' => 'Qualificações',
];
const TAMANHO_CERTIFICADO = 5 * 1024 * 1024;
const FORMATOS_CERTIFICADO = ['application/pdf' => 'pdf', 'image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif'];
const SITUACOES_CERTIFICADO = [
    'pendente' => 'Leitura pendente',
    'extraido' => 'Leitura concluída',
    'revisao' => 'Revisão necessária',
];

function consultaLocalDisponivel(): bool
{
    return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true)
        && preg_match('~^(?:localhost|127\.0\.0\.1|\[::1\])(?::[0-9]{1,5})?$~iD', $_SERVER['HTTP_HOST'] ?? '') === 1
        && !isset($_SERVER['HTTP_FORWARDED'])
        && !isset($_SERVER['HTTP_X_FORWARDED_FOR']);
}

function exigirConsultaLocal(): void
{
    header('Cache-Control: no-store');
    header('Cross-Origin-Resource-Policy: same-origin');
    if (!consultaLocalDisponivel()) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Consulta disponível somente em localhost.');
    }
}

function dataHoraLocal(string $data): DateTimeImmutable
{
    return (new DateTimeImmutable($data, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('America/Sao_Paulo'));
}

function iniciarSessao(): void
{
    session_start([
        'use_strict_mode' => 1,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
}

function redirecionar(string $pagina): never
{
    header('Location: ' . $pagina, true, 303);
    exit;
}

function exigirEtapa(int $etapa, string $base = ''): void
{
    $rascunho = $_SESSION['inscricao'] ?? [];
    foreach ([2 => 'cargo', 3 => 'cpf', 4 => 'email'] as $numero => $campo) {
        if ($etapa >= $numero && !isset($rascunho[$campo])) {
            redirecionar($base . array_keys(ETAPAS)[$numero - 2]);
        }
    }
}

function escapar(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function post(string $campo): string
{
    $valor = $_POST[$campo] ?? '';
    return is_string($valor) ? trim($valor) : '';
}

function tokenFormulario(): string
{
    return $_SESSION['token'] ??= bin2hex(random_bytes(16));
}

function tokenValido(): bool
{
    return isset($_SESSION['token']) && hash_equals($_SESSION['token'], post('token'));
}

function protocolo(string $token): string
{
    return 'PS-' . strtoupper($token);
}

function guardarEtapa(array $campos): void
{
    $_SESSION['inscricao'] = array_replace($_SESSION['inscricao'] ?? [], $campos);
}

function valoresEnviados(array $limites): array
{
    $valores = [];
    foreach ($limites as $campo => $limite) {
        $valores[$campo] = mb_substr(mb_scrub(post($campo), 'UTF-8'), 0, $limite, 'UTF-8');
    }
    return $valores;
}

function pastaDados(): string
{
    $raizPublica = ($_SERVER['DOCUMENT_ROOT'] ?? '') ?: __DIR__;
    $pasta = getenv('PROCESSO_DADOS_DIR') ?: dirname($raizPublica) . '/processo-seletivo-dados';
    if (!is_dir($pasta) && !mkdir($pasta, 0700, true) && !is_dir($pasta)) {
        throw new RuntimeException('Não foi possível criar a pasta de dados.');
    }

    $caminho = realpath($pasta);
    $publica = realpath($raizPublica);
    if ($caminho === false || $publica === false) {
        throw new RuntimeException('Caminho de dados inválido.');
    }
    $dadosComparacao = str_replace('\\', '/', $caminho) . '/';
    $publicaComparacao = rtrim(str_replace('\\', '/', $publica), '/') . '/';
    if (DIRECTORY_SEPARATOR === '\\') {
        $dadosComparacao = strtolower($dadosComparacao);
        $publicaComparacao = strtolower($publicaComparacao);
    }
    if (str_starts_with($dadosComparacao, $publicaComparacao)) {
        throw new RuntimeException('A pasta de dados precisa ficar fora da raiz pública.');
    }
    return $caminho;
}

function banco(): PDO
{
    $caminho = pastaDados() . '/mysql.json';
    if (!is_readable($caminho)) {
        throw new RuntimeException('Configuração do MySQL indisponível.');
    }
    $config = json_decode(file_get_contents($caminho), true, 512, JSON_THROW_ON_ERROR);
    $dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset=utf8mb4";
    return new PDO($dsn, $config['user'], $config['password'], [
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_FOUND_ROWS => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+00:00', sql_mode = CONCAT_WS(',', NULLIF(@@sql_mode, ''), 'STRICT_TRANS_TABLES')",
    ]);
}

function salvarInscricao(array $dados, string $protocolo, string $tipo, string $arquivo): int
{
    $db = banco();
    $db->beginTransaction();

    try {
        $inserir = $db->prepare(
            'INSERT INTO inscricoes (protocolo, cargo, nome, cpf, rg, estado_civil, filiacao_materna,
                filiacao_paterna, email, telefone, rua, numero, estado)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)'
        );
        $valores = [
            $protocolo, $dados['cargo'], $dados['nome'], $dados['cpf'], $dados['rg'],
            $dados['estado-civil'], $dados['filiacao-materna'], $dados['filiacao-paterna'],
            $dados['email'], $dados['telefone'], $dados['rua'], $dados['numero'], $dados['estado'],
        ];
        $inserir->execute(array_map(static fn (string $valor): ?string => $valor === '' ? null : $valor, $valores));
        $id = (int) $db->lastInsertId();

        if ($inserir->rowCount() === 1) {
            $certificado = $db->prepare('INSERT INTO certificados (inscricao_id, tipo_arquivo, arquivo) VALUES (?, ?, ?)');
            $certificado->bindValue(1, $id, PDO::PARAM_INT);
            $certificado->bindValue(2, $tipo);
            $certificado->bindValue(3, $arquivo, PDO::PARAM_LOB);
            $certificado->execute();
        }

        $db->commit();
        return $id;
    } catch (Throwable $erro) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $erro;
    }
}
