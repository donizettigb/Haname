# Haname — gestão de clínica

## Instalação local

1. Extraia o pacote em `C:\xampp\htdocs\dashboard\`; `index.html` e `abrir-haname.bat` devem ficar na raiz dessa pasta, ao lado das pastas `js`, `data` e `storage`.
2. Dê dois cliques em `abrir-haname.bat`. Ele confere a instalação local, tenta iniciar o Apache do XAMPP se ainda estiver parado e abre `http://localhost/dashboard/` no navegador.
3. Se o Apache não iniciar, abra o Painel do XAMPP e inicie **Apache** manualmente. O módulo JSON precisa de Apache/PHP e da pasta `storage/` com permissão de gravação; o MySQL não é necessário.
4. O site continua abrindo fora de `/dashboard` e sem o aviso de hospedagem. Sem Apache/PHP local, os dados podem ficar limitados ao armazenamento do navegador atual.

## Primeiro acesso

- Administrador: `admin@haname.com`
- Senha inicial: `admin123`
- Médico: `medico@haname.com` / `med123`
- Paciente: `paciente@haname.com` / `pac123`

O login solicita somente e-mail e senha. A data de nascimento é obrigatória na criação da conta e na edição do perfil, e o cadastro exige idade mínima de 18 anos. Estado e cidade são escolhidos em listas dependentes entre si; o CEP preenche endereço, cidade, estado e DDD quando disponíveis. A lista oficial de localidades e a consulta de CEP precisam de conexão com a internet. O campo “Telefone com DDD” reúne os dois números, que também podem ser informados manualmente.

A agenda inclui uma consulta de teste em 01/11/2026 entre Pessoa Paciente e o médico da conta `medico@haname.com`; use-a para testar a conclusão. Ao concluir, o médico registra sintomas, sinais/achados, possível diagnóstico e prescrição (ou “Sem prescrição”); o relatório fica gravado como parte do agendamento no arquivo JSON local `storage/haname.json`. Depois de salvo, o paciente pode abri-lo no histórico da própria consulta.

## Pagamentos

O menu **Pagamentos** registra, para cada consulta, um código, valor em reais, forma de pagamento e situação. A administração pode lançar mais de um registro por consulta e atualizar a situação; o paciente consulta apenas os registros ligados às próprias consultas. Os valores são armazenados localmente em centavos para evitar arredondamentos.

Este módulo é somente um controle local: a administração registra manualmente os valores e a confirmação de quitação. Não há cobrança, checkout, validação de convênio ou processamento de cartão, e nenhum dado de cartão deve ser informado ou armazenado.

Pacientes adicionais podem ser cadastrados pela página de acesso. As restrições de perfil dos pagamentos são aplicadas pela interface; o endpoint e o arquivo JSON locais não substituem autenticação segura no servidor. Os profissionais e horários de exemplo são ilustrativos. Não exponha o XAMPP à rede/Internet e não insira informações pessoais, financeiras ou de saúde reais: este portal não oferece proteção adequada para produção.

## Validações do código

Execute a partir da raiz deste repositório:

```bash
node --test tests/core.test.cjs tests/local-sync.test.cjs tests/local-runtime.test.cjs tests/cep-autofill.test.cjs tests/location-selectors.test.cjs tests/medical-report-ui.test.cjs tests/phone-display.test.cjs
python3 tests/static-check.py
python3 build.py
```

A pasta `dist/` é apenas uma compilação estática e não inclui os arquivos PHP e JSON mutáveis necessários à instalação local. Para usar o portal em Apache, utilize os arquivos do pacote instalado em `htdocs/dashboard/`.
