# Atlética Sigma — Eventos, presença e viagens universitárias

> Site institucional da Atlética Sigma, desenvolvido para reunir informações sobre festas, eventos universitários e viagens em um único lugar. O projeto conta com páginas de divulgação e um sistema para confirmação e consulta de presença nos eventos.

## Apresentação do projeto

O **Site da Atlética Sigma** foi criado para facilitar o acesso dos estudantes às atividades organizadas ou divulgadas pela atlética. A página inicial funciona como um menu de navegação, direcionando o visitante para as áreas de **Festas** e **Viagens**.

Na seção de festas, o visitante encontra informações sobre locais e eventos, podendo confirmar presença e consultar a lista de participantes. Já a seção de viagens apresenta uma experiência universitária com informações sobre destinos, roteiro, atrações e condições divulgadas na página.

## Equipe e divisão de responsabilidades

Este projeto foi desenvolvido em grupo por Cauã Ribeiro e Cristhian.
- Cauã Ribeiro: responsável principalmente pelo desenvolvimento da aba de festas.
- Cristhian: responsável principalmente pelo desenvolvimento da aba de vendas.
- Trabalho em conjunto: apesar da divisão das responsabilidades, ambos colaboraram de forma geral no desenvolvimento do site, auxiliando um ao outro nas diferentes etapas do projeto.

## O problema

Informações sobre festas, confirmações de presença e viagens universitárias podem ficar espalhadas por diferentes canais. Isso dificulta encontrar os detalhes dos eventos e acompanhar quem pretende participar.

## A solução

- **Página inicial:** menu principal com acesso às áreas de festas e viagens.
- **Festas:** apresentação de locais relacionados à vida universitária, com imagens em carrossel e informações dos estabelecimentos.
- **Eventos:** tabela com eventos divulgados, datas e links para confirmação de presença, lista de confirmados e ingressos, quando disponível.
- **Confirmação de presença:** formulário para informar nome completo e telefone, com matrícula e foto opcionais.
- **Lista de confirmados:** consulta dos participantes de cada evento, com total de confirmações, dados cadastrados e foto ou avatar com iniciais.
- **Viagens:** página de divulgação da viagem para Foz do Iguaçu, Paraguai e Argentina, com apresentação da experiência, diferenciais e roteiro.

## Como funciona

1. O visitante acessa o site e escolhe entre **Festas** e **Viagens**.
2. Na página de festas, consulta os locais e os eventos divulgados.
3. Ao selecionar **Cadastrar**, informa os dados solicitados para confirmar presença em um evento.
4. O formulário envia os dados para a API em PHP, que registra a confirmação no banco SQLite.
5. Na página **Ver lista**, o sistema consulta as presenças daquele evento e exibe os participantes.
6. Na área de viagens, o visitante consulta as informações e o roteiro apresentados na página.

A confirmação de presença depende de o site estar sendo executado em um servidor com suporte a PHP e SQLite. Abrir os arquivos HTML diretamente pelo navegador não é suficiente para utilizar o cadastro e a consulta de presenças.

## Dados e armazenamento

- **SQLite (`data/presencas.db`):** armazena os registros de presença.
- **Tabela `presencas`:** contém evento, nome completo, telefone, matrícula, caminho da foto e data de confirmação.
- **`uploads/`:** diretório criado pela API para armazenar as fotos enviadas pelos participantes.
- **Fotos:** são opcionais e aceitas nos formatos JPG, PNG e WEBP, com limite de 4 MB por imagem.
- **Consulta:** a API permite listar todas as presenças ou filtrar os registros pelo nome do evento.

## Tecnologias utilizadas

| Tecnologia | Função |
| --- | --- |
| HTML5 | Estrutura das páginas |
| CSS3 | Estilização e layout responsivo |
| JavaScript | Interações, carrosséis, prévia do formulário e comunicação com a API |
| PHP | Processamento das confirmações e disponibilização da API |
| SQLite | Armazenamento dos dados de presença |
| PDO | Comunicação entre PHP e banco de dados |

## Como executar localmente

**Pré-requisitos:**
- PHP instalado e disponível no terminal.
- Extensões PHP **PDO** e **PDO_SQLite** habilitadas.
- Navegador atualizado.

1. Baixe ou clone o repositório.
2. Abra o terminal na pasta principal do projeto, onde estão `index.php`, `ideia.html` e as demais páginas.
3. Inicie o servidor de desenvolvimento do PHP:

```bash
php -S 127.0.0.1:8000
```

4. Acesse no navegador:

```text
http://127.0.0.1:8000/
```

O arquivo `index.php` redireciona para `ideia.html`. Na primeira execução, a API cria as pastas `data/` e `uploads/`, caso ainda não existam, e inicializa a tabela `presencas` no banco SQLite.

**Importante:** o servidor precisa ter permissão de escrita nas pastas `data/` e `uploads/` para salvar as confirmações e as fotos. Para manter os registros, preserve o arquivo `data/presencas.db` e o conteúdo de `uploads/`.

## Estrutura do projeto

```text
Site-da-atletica/
├── index.php                 # Redireciona para a página inicial
├── ideia.html                # Página inicial e menu principal
├── festas.html               # Divulgação de festas e eventos
├── visual.css                # Estilos da página inicial
├── visualfestas.css          # Estilos da página de festas
├── presenca.html             # Formulário de confirmação de presença
├── presenca.css              # Estilos do formulário
├── confirmados.html          # Lista de participantes confirmados
├── confirmados.css           # Estilos da lista de confirmados
├── viagens.html              # Divulgação da viagem e roteiro
├── viagens.css               # Estilos da página de viagens
├── api/
│   └── presencas.php         # API de cadastro e consulta de presenças
├── data/
│   └── presencas.db          # Banco de dados SQLite
└── imagens/                  # Imagens utilizadas nas páginas
```

A pasta `uploads/` é criada automaticamente pela API quando necessário e recebe as fotos enviadas nos formulários.

## Observações

- Os eventos, datas, links e informações apresentados em `festas.html` são conteúdos definidos diretamente no código e podem ser atualizados conforme a programação da atlética.
- As informações e os valores da viagem exibidos em `viagens.html` também são textos da página e devem ser mantidos atualizados pela equipe responsável.
- O sistema registra confirmações de presença; ele não realiza a venda de ingressos. Quando há um link de compra, o visitante é direcionado ao serviço externo indicado na página.
- O projeto não possui, nesta versão, uma área administrativa ou autenticação de usuários.

## Objetivo do projeto

Centralizar a divulgação de atividades da Atlética Sigma e oferecer uma forma simples de consultar eventos, confirmar presença e visualizar os participantes, além de apresentar as informações das viagens universitárias.
