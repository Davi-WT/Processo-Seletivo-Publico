# Processo Seletivo Simplificado

O formulário passa por quatro etapas. A pessoa escolhe o cargo, preenche os dados pessoais, informa o contato e anexa um diploma ou certificado. Ao concluir, recebe um protocolo único. Cada envio concluído recebe um novo registro, inclusive quando o CPF já consta em outra inscrição.

## Executar no XAMPP

1. Inicie o Apache e abra `http://localhost/PHP/Processo-Seletivo-Publico/`. O PHP precisa das extensões `pdo_sqlite`, `fileinfo` e `mbstring`. O esquema de `banco.sql` é aplicado automaticamente.
2. Para ativar a leitura de certificados, execute os comandos abaixo no PowerShell na pasta do projeto. Ajuste o caminho se o XAMPP estiver instalado em outra pasta.

```powershell
$dados = 'C:\xampp\processo-seletivo-dados'
New-Item -ItemType Directory -Force "$dados\tessdata" | Out-Null
python -m venv "$dados\venv"
& "$dados\venv\Scripts\python.exe" -m pip install -r requirements.txt
Invoke-WebRequest -UseBasicParsing `
  -Uri 'https://raw.githubusercontent.com/tesseract-ocr/tessdata_fast/4.1.0/por.traineddata' `
  -OutFile "$dados\tessdata\por.traineddata"
```

O banco fica em `C:\xampp\processo-seletivo-dados\inscricoes.sqlite3`, fora de `htdocs`. A tabela `inscricoes` guarda o formulário e `certificados` guarda o documento, o texto extraído e o resultado da leitura. Em outra instalação, defina `PROCESSO_DADOS_DIR` no ambiente do PHP para escolher uma pasta fora da raiz pública. Use `PROCESSO_PYTHON` se o interpretador estiver fora do ambiente virtual `venv` dessa pasta. `TESSDATA_PREFIX` pode indicar outro diretório para o modelo de OCR.

## Leitura dos certificados

O PHP chama `ler_certificado.py` após salvar o envio. O script lê PDFs com texto e aplica OCR em português a imagens e páginas digitalizadas. Para GIFs animados, a leitura usa o primeiro quadro. A leitura automática tem limite de 20 páginas por documento e 15 segundos na chamada do site. O documento original fica no banco.

Quando o texto permite, o script identifica titular, curso, instituição, carga horária e data de emissão. Campos ausentes ficam vazios. O status `extraido` indica que ao menos um campo foi identificado. A leitura é uma transcrição, e a conferência dos dados deve usar o documento original. Arquivos ilegíveis, protegidos ou sem campos reconhecidos recebem o status `revisao`. Uma indisponibilidade do leitor mantém o status `pendente`, com a inscrição já registrada.

Para processar todos os documentos pendentes, execute:

```powershell
& "$dados\venv\Scripts\python.exe" ler_certificado.py --banco "$dados\inscricoes.sqlite3"
```

Para reprocessar um documento específico, acrescente `--inscricao 1`, com o ID correspondente na tabela `inscricoes`.
