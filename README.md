# Processo Seletivo Simplificado

O formulário passa por quatro etapas. A pessoa escolhe o cargo, preenche os dados pessoais, informa o contato e anexa um diploma ou certificado. Ao concluir, recebe um protocolo único. Cada envio concluído recebe um novo registro, inclusive quando o CPF já consta em outra inscrição.

## Executar no XAMPP

1. Inicie o Apache e o MySQL no XAMPP. O projeto usa as extensões PHP `pdo_mysql`, `fileinfo` e `mbstring`. Abra `http://localhost/PHP/Processo-Seletivo-Publico/`.
2. Em uma instalação nova, crie o banco `processo_seletivo` no MySQL ou MariaDB com o conjunto de caracteres `utf8mb4` e importe `banco_mysql.sql` nesse banco. Use um usuário próprio para o site, com permissões `SELECT`, `INSERT` e `UPDATE` nas tabelas `inscricoes` e `certificados`.
3. Salve a configuração abaixo como `C:\xampp\processo-seletivo-dados\mysql.json`, fora de `htdocs`, e preencha a senha do usuário criado.

```json
{
  "host": "127.0.0.1",
  "port": 3306,
  "database": "processo_seletivo",
  "user": "processo_seletivo",
  "password": "SENHA_DO_USUARIO"
}
```

A tabela `inscricoes` guarda o formulário, e `certificados` guarda o documento, o texto extraído e o resultado da leitura. Configure `max_allowed_packet` com pelo menos `16M` na seção `[mysqld]` do `my.ini` para aceitar anexos de até 5 MB.

Em outra instalação, defina `PROCESSO_DADOS_DIR` no ambiente do PHP para escolher uma pasta fora da raiz pública.

## Consultar inscrições

No menu **Inscrições**, consulte o nome do candidato, cargo, protocolo, data e situação da leitura do certificado. A consulta fica disponível em `http://localhost/PHP/Processo-Seletivo-Publico/inscricoes.php` na própria máquina do XAMPP.

Clique no nome do candidato para abrir o relatório com os dados da inscrição, os campos extraídos e o certificado. Para PDFs, a prévia mostra a primeira página e o botão de download entrega o documento completo.

## Importar um banco SQLite existente

Com o esquema MySQL aplicado e antes de abrir o formulário para novos envios, execute:

```powershell
$dados = 'C:\xampp\processo-seletivo-dados'
python -m venv "$dados\venv"
& "$dados\venv\Scripts\python.exe" -m pip install -r requirements.txt
& "$dados\venv\Scripts\python.exe" -B migrar_sqlite.py `
  --sqlite "$dados\inscricoes.sqlite3" --config "$dados\mysql.json"
```

A importação abre o SQLite em modo de leitura e copia os registros com seus IDs, protocolos, anexos e dados extraídos. Confira as contagens exibidas ao final. Uma nova execução confere os registros já importados e evita duplicações. Se um registro divergir do original, a transação é desfeita.

## Leitura local dos certificados com IA

O envio salva o anexo e entrega o protocolo. Em segundo plano, `processar_certificados.php` prepara a imagem e a transcrição em português com o MuPDF. O PHP envia ambas ao modelo de visão SmolVLM2 no Ollama local e grava os campos devolvidos na tabela `certificados`. O limite é de 20 páginas por PDF. Para GIFs animados, a leitura usa o primeiro quadro. [MuPDF](https://mupdf.readthedocs.io/en/latest/tools/mutool-draw.html) · [Modelo SmolVLM2](https://ollama.com/ahmadwaqar/smolvlm2-256m-video:q8_0)

O resultado inclui titular, curso, instituição, carga horária e data de emissão. O campo `texto_extraido` guarda a transcrição do OCR. Campos ausentes ficam vazios. A coluna `metodo_leitura` recebe `ia` quando o modelo lê o documento. O status `extraido` indica que ao menos um campo foi identificado. Arquivos ilegíveis, protegidos ou sem campos reconhecidos recebem o status `revisao`. Se o Ollama estiver indisponível, o arquivo fica com status `pendente` para uma nova tentativa.

### Preparar e iniciar no Windows

Para um banco já existente no MariaDB do XAMPP, execute uma vez com um usuário autorizado a alterar a tabela.

```sql
ALTER TABLE certificados MODIFY COLUMN metodo_leitura VARCHAR(5)
    CHECK (metodo_leitura IN ('texto', 'ocr', 'misto', 'ia'));
```

Em MySQL 8, use `SHOW CREATE TABLE certificados` para identificar o `CHECK` anterior de `metodo_leitura`. Remova esse `CHECK` com `ALTER TABLE ... DROP CHECK` e adicione o `CHECK` atualizado de `banco_mysql.sql`.

Coloque `mutool.exe` do MuPDF em `C:\xampp\processo-seletivo-dados\mupdf\mutool.exe`, ou informe o caminho absoluto em `PROCESSO_MUTOOL`. Coloque `por.traineddata` no diretório `tessdata` da pasta de dados para habilitar o OCR em português. O PHP de linha de comando precisa da extensão `curl`. Use o pacote portátil do Ollama para Windows em `C:\xampp\processo-seletivo-dados\ollama`. Com esse pacote, execute no PowerShell na pasta do projeto. [Ollama para Windows](https://docs.ollama.com/windows) · [Pacotes MuPDF](https://mupdf.com/releases) · [Dados de idioma](https://github.com/tesseract-ocr/tessdata_fast/blob/4.1.0/por.traineddata)

```powershell
$dados = 'C:\xampp\processo-seletivo-dados'
$env:PROCESSO_DADOS_DIR = $dados
$env:OLLAMA_MODELS = "$dados\ollama-modelos"
$env:OLLAMA_NO_CLOUD = '1'
$env:OLLAMA_VULKAN = '1'
$ollama = "$dados\ollama\ollama.exe"
Start-Process -FilePath $ollama -ArgumentList 'serve' -WindowStyle Hidden
& $ollama pull ahmadwaqar/smolvlm2-256m-video:q8_0
& 'C:\xampp\php\php.exe' processar_certificados.php --acompanhar
```

Depois do primeiro download, basta iniciar o Ollama e o leitor. `PROCESSO_MODELO_IA` pode indicar outro modelo local com visão e saída estruturada. Sem `--acompanhar`, o leitor processa a fila atual uma vez. Use `--inscricao=1` para reprocessar um documento pelo ID da inscrição.
