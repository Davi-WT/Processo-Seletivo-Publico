# Processo Seletivo Simplificado

O formulário passa por quatro etapas. A pessoa escolhe o cargo, preenche os dados pessoais, informa o contato e anexa um diploma ou certificado. Ao concluir, recebe um protocolo único. Cada envio concluído recebe um novo registro, inclusive quando o CPF já consta em outra inscrição.

## Executar no XAMPP

1. Inicie o Apache e o MySQL no XAMPP. O projeto usa as extensões PHP `pdo_mysql`, `fileinfo` e `mbstring`. Abra `http://localhost/PHP/Processo-Seletivo-Publico/`.
2. Em uma instalação nova, crie o banco `processo_seletivo` no MySQL ou MariaDB com o conjunto de caracteres `utf8mb4` e importe `banco_mysql.sql` nesse banco. Use um usuário próprio para o site, com permissões `SELECT`, `INSERT` e `UPDATE` nas tabelas `inscricoes` e `certificados`.
3. Salve a configuração abaixo como `C:\xampp\processo-seletivo-dados\mysql.json`, fora de `htdocs`, e preencha a senha do usuário criado. O PHP e o Python leem o mesmo arquivo.

```json
{
  "host": "127.0.0.1",
  "port": 3306,
  "database": "processo_seletivo",
  "user": "processo_seletivo",
  "password": "SENHA_DO_USUARIO"
}
```

4. Para ativar a leitura de certificados, execute os comandos abaixo no PowerShell na pasta do projeto. Ajuste o caminho se o XAMPP estiver instalado em outra pasta.

```powershell
$dados = 'C:\xampp\processo-seletivo-dados'
New-Item -ItemType Directory -Force "$dados\tessdata" | Out-Null
python -m venv "$dados\venv"
& "$dados\venv\Scripts\python.exe" -m pip install -r requirements.txt
Invoke-WebRequest -UseBasicParsing `
  -Uri 'https://raw.githubusercontent.com/tesseract-ocr/tessdata_fast/4.1.0/por.traineddata' `
  -OutFile "$dados\tessdata\por.traineddata"
```

A tabela `inscricoes` guarda o formulário, e `certificados` guarda o documento, o texto extraído e o resultado da leitura. Configure `max_allowed_packet` com pelo menos `16M` na seção `[mysqld]` do `my.ini` para aceitar anexos de até 5 MB.

Em outra instalação, defina `PROCESSO_DADOS_DIR` no ambiente do PHP para escolher uma pasta fora da raiz pública. Use `PROCESSO_PYTHON` se o interpretador estiver fora do ambiente virtual `venv` dessa pasta. `TESSDATA_PREFIX` pode indicar outro diretório para o modelo de OCR.

## Importar um banco SQLite existente

Com o esquema MySQL aplicado e antes de abrir o formulário para novos envios, execute:

```powershell
& "$dados\venv\Scripts\python.exe" -B migrar_sqlite.py `
  --sqlite "$dados\inscricoes.sqlite3" --config "$dados\mysql.json"
```

A importação abre o SQLite em modo de leitura e copia os registros com seus IDs, protocolos, anexos e dados extraídos. Confira as contagens exibidas ao final. Uma nova execução confere os registros já importados e evita duplicações. Se um registro divergir do original, a transação é desfeita.

## Leitura dos certificados

O PHP chama `ler_certificado.py` após salvar o envio. O script lê PDFs com texto e aplica OCR em português a imagens e páginas digitalizadas. Para GIFs animados, a leitura usa o primeiro quadro. A leitura automática tem limite de 20 páginas por documento e 15 segundos na chamada do site. O documento original fica no banco.

Quando o texto permite, o script identifica titular, curso, instituição, carga horária e data de emissão. Campos ausentes ficam vazios. O status `extraido` indica que ao menos um campo foi identificado. A leitura é uma transcrição, e a conferência dos dados deve usar o documento original. Arquivos ilegíveis, protegidos ou sem campos reconhecidos recebem o status `revisao`. Uma indisponibilidade do leitor mantém o status `pendente`, com a inscrição já registrada.

Para processar todos os documentos pendentes, execute:

```powershell
& "$dados\venv\Scripts\python.exe" -B ler_certificado.py --config "$dados\mysql.json"
```

Para reprocessar um documento específico, acrescente `--inscricao 1`, com o ID correspondente na tabela `inscricoes`.
