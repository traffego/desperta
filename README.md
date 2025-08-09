# Sistema de Inscrição - XV Desperta tu que dormes

Sistema completo de inscrição para eventos católicos com pagamento via PIX usando a API da EfiPay.

## Funcionalidades

### Frontend (Participantes)
- ✅ Formulário de inscrição com validações completas
- ✅ Integração com API PIX da EfiPay
- ✅ Geração automática de QR Code PIX
- ✅ Página de pagamento com timer de expiração
- ✅ Confirmação automática de pagamento
- ✅ Páginas de sucesso e erro personalizadas
- ✅ Interface responsiva com Bootstrap

### Backend (Administração)
- ✅ Dashboard com estatísticas em tempo real
- ✅ Sistema completo de login administrativo
- ✅ Listagem de participantes com filtros avançados
- ✅ Sistema de check-in por CPF otimizado para eventos
- ✅ Edição completa de dados dos participantes
- ✅ Gestão de pagamentos com ações manuais
- ✅ Relatórios visuais com gráficos Chart.js
- ✅ Exportação de dados (CSV/Excel)
- ✅ Configurações personalizáveis do evento
- ✅ Webhook para confirmação automática de pagamentos

### Segurança e Performance
- ✅ Validação completa de dados (CPF, email, telefone)
- ✅ Proteção contra SQL injection
- ✅ Autenticação administrativa
- ✅ Logs automáticos de transações
- ✅ Arquivos de configuração protegidos (.htaccess)
- ✅ Compressão GZIP e cache otimizado

## Pré-requisitos

- PHP 7.4 ou superior
- MySQL 5.7 ou superior
- Extensões PHP: curl, pdo_mysql, json
- Certificado digital da EfiPay (.pem)
- Conta ativa na EfiPay com credenciais PIX

## Instalação

### 1. Configuração do Banco de Dados

1. Crie um banco de dados MySQL
2. Execute o script `database.sql` para criar as tabelas:

```sql
mysql -u usuario -p nome_do_banco < database.sql
```

### 2. Configuração das Credenciais

1. Edite o arquivo `config.php` e configure:
   - Dados de conexão com o banco
   - Credenciais da EfiPay (fornecidas no projeto)
   - URL do webhook
   - Configurações gerais

### 3. Certificado EfiPay

1. Coloque o certificado da EfiPay como `certificado_prod.pem` na raiz do projeto
2. Certifique-se de que o arquivo tem as permissões corretas

### 4. Configuração do Servidor Web

Configure seu servidor web para apontar para o diretório do projeto.

### 5. Webhook

Configure na EfiPay o webhook apontando para:
```
https://seudominio.com/webhook.php
```

## Estrutura do Projeto

```
desperta/
├── index.php                 # Formulário de inscrição
├── processar_inscricao.php   # Processa inscrição e gera PIX
├── pagamento.php            # Página de pagamento PIX
├── confirmacao.php          # Confirmação de pagamento
├── expirado.php            # Página de PIX expirado
├── verificar_pagamento.php  # API para verificar status
├── webhook.php             # Webhook da EfiPay
├── config.php              # Configurações
├── EfiPayAPI.php           # Classe de integração
├── certificado_prod.pem    # Certificado EfiPay
├── database.sql            # Script do banco
├── admin/                      # Área administrativa
│   ├── login.php              # Login administrativo
│   ├── dashboard.php          # Dashboard principal
│   ├── participantes.php      # Lista de participantes
│   ├── editar_participante.php # Edição de participante
│   ├── checkin.php            # Sistema de check-in
│   ├── pagamentos.php         # Gestão de pagamentos
│   ├── relatorios.php         # Relatórios com gráficos
│   ├── configuracoes.php      # Configurações do evento
│   ├── exportar.php           # Exportação CSV/Excel
│   ├── detalhes_participante.php # Detalhes do participante
│   ├── marcar_presente.php    # API para check-in
│   └── logout.php             # Logout administrativo
└── README.md              # Este arquivo
```

## Credenciais Fornecidas

- **Client ID:** 69b6f548a62cf4ac775464356f7404594c475ed6
- **Client Secret:** 895e44b677cf998ff1bdf0296b4ae21094969ad6
- **Chave PIX:** 10ba6099-17e3-4b0a-a53a-363e17bfe295

## Uso do Sistema

### Para Participantes

1. Acesse `index.php`
2. Preencha o formulário de inscrição
3. Pague o PIX gerado (R$ 5,00)
4. Aguarde a confirmação automática

### Para Administradores

1. Acesse `admin/login.php`
2. Login: `admin` / Senha: `desperta2024`
3. Use o dashboard para:
   - Ver estatísticas do evento
   - Listar participantes
   - Fazer check-in por CPF
   - Exportar relatórios

## Funcionalidades da Área Admin

### Dashboard
- Estatísticas em tempo real
- Últimas inscrições
- Resumo de pagamentos

### Participantes
- Lista completa com filtros avançados
- Edição de dados dos participantes
- Detalhes completos de cada inscrição
- Status de pagamento e presença
- Exportação para CSV/Excel

### Pagamentos
- Visualização de todos os pagamentos
- Filtros por status, data e valor
- Confirmação manual de pagamentos
- Cancelamento de transações pendentes
- Exportação de relatórios financeiros

### Check-in
- Busca rápida por CPF
- Confirmação de presença em tempo real
- Interface otimizada para uso no evento
- Histórico de check-ins

### Relatórios
- Dashboard com gráficos interativos
- Estatísticas por status de pagamento
- Análise de faixa etária dos participantes
- Relatórios de inscrições por período
- Exportação completa de dados

### Configurações
- Personalização do nome e descrição do evento
- Definição de valores e limites
- Configuração de cores do tema
- Mensagens personalizáveis
- Controle de inscrições e check-in

## Segurança

- Validação completa de dados
- Proteção contra SQL injection
- Autenticação para área administrativa
- Logs de transações

## Personalização

Para personalizar o evento:

1. Edite as constantes em `config.php`:
   - `EVENTO_NOME`
   - `EVENTO_VALOR`
   - `WEBHOOK_URL`

2. Altere as cores e layout nos arquivos CSS

3. Modifique textos nas páginas conforme necessário

## Troubleshooting

### Problemas Comuns

1. **Erro de certificado SSL**
   - Verifique se o arquivo `certificado_prod.pem` está correto
   - Confirme as permissões do arquivo

2. **Webhook não funciona**
   - Verifique se a URL está acessível publicamente
   - Confirme a configuração na EfiPay

3. **Erro de conexão com banco**
   - Verifique as credenciais em `config.php`
   - Certifique-se de que o banco foi criado

## Suporte

Para suporte técnico, verifique:
- Logs do PHP (`error_log`)
- Logs do webhook (escritos automaticamente)
- Documentação oficial da EfiPay

## Licença

Este projeto foi desenvolvido para o evento "XV Desperta tu que dormes" e pode ser adaptado para outros eventos católicos similares.
