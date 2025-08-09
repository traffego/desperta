# Solução para Erro de DNS - EfiPay

## Problema
```
Erro cURL: Could not resolve host: api-pix.efipay.com.br
```

## Causas Comuns
1. **Problema de DNS do servidor**
2. **Firewall bloqueando conexões**
3. **Proxy ou CDN interferindo**
4. **Configuração incorreta do servidor**

## Soluções por Prioridade

### 1. Solução Imediata - Arquivo hosts
Adicione no arquivo `/etc/hosts` do servidor:
```
177.69.245.58 api-pix.efipay.com.br
177.69.245.58 api-pix-h.gerencianet.com.br
```

**No Windows (XAMPP):**
Edite `C:\Windows\System32\drivers\etc\hosts` como administrador

### 2. Configurar DNS Alternativo
No arquivo `EfiPayAPI.php`, já foi configurado:
```php
curl_setopt($ch, CURLOPT_DNS_SERVERS, '8.8.8.8,8.8.4.4,1.1.1.1');
```

### 3. Para Ambiente de Desenvolvimento
Altere no `config.php`:
```php
define('EFI_SANDBOX', true); // Usar ambiente de testes
```

### 4. Configuração do PHP.ini
Adicione/modifique no `php.ini`:
```ini
; Configurações de rede
default_socket_timeout = 60
auto_detect_line_endings = On

; cURL
curl.cainfo = "caminho/para/cacert.pem"
```

### 5. Para cPanel/Shared Hosting
Entre em contato com o suporte técnico e solicite:
- Liberação de acesso a `api-pix.efipay.com.br`
- Verificação de configurações de DNS
- Liberação de portas HTTPS (443)

### 6. Configuração Apache/Nginx

**Apache (.htaccess):**
```apache
# Configurações DNS
SetEnvIf Host "^(.*)$" HTTP_HOST=$1
Header set Host %{HTTP_HOST}e
```

**Nginx:**
```nginx
resolver 8.8.8.8 8.8.4.4 valid=300s;
resolver_timeout 5s;
```

## Diagnóstico

### Execute o arquivo de diagnóstico:
```bash
# Acesse via navegador
http://seudominio.com/debug_conectividade.php
```

### Teste manual via terminal:
```bash
# Teste de DNS
nslookup api-pix.efipay.com.br

# Teste de conectividade
curl -I https://api-pix.efipay.com.br

# Teste com DNS alternativo
curl --dns-servers 8.8.8.8 -I https://api-pix.efipay.com.br
```

## Alternativas Temporárias

### 1. Usar Sandbox
```php
// Em config.php
define('EFI_SANDBOX', true);
```

### 2. Implementar Fallback
O sistema já inclui verificação de conectividade antes de tentar o PIX.

### 3. Modo Offline
Você pode implementar um modo offline temporário onde:
- As inscrições são salvas
- O PIX é gerado manualmente depois
- Os pagamentos são confirmados via área administrativa

## Para Produção

### 1. Configurar Webhook
Certifique-se de que o webhook está acessível:
```bash
curl -X POST https://seudominio.com/webhook.php
```

### 2. Certificado SSL
- Baixe o certificado da EfiPay
- Coloque como `certificado_prod.pem` na raiz
- Defina permissões 644

### 3. Logs
Monitore os logs em:
- `error_log` do PHP
- Logs do servidor web
- Logs personalizados do sistema

## Suporte Técnico

### EfiPay
- Site: https://dev.efipay.com.br
- Email: suporte@efipay.com.br
- Telefone: 0800 878 0001

### Hospedagem
Entre em contato com seu provedor de hospedagem informando:
- Erro específico de DNS
- Necessidade de acesso a APIs da EfiPay
- Requisitos de certificados SSL

## Checklist de Verificação

- [ ] Arquivo `certificado_prod.pem` existe e tem permissões corretas
- [ ] DNS está funcionando (teste com `debug_conectividade.php`)
- [ ] Firewall/proxy não está bloqueando
- [ ] Credenciais da EfiPay estão corretas
- [ ] Ambiente (produção/sandbox) está configurado corretamente
- [ ] Logs estão sendo gerados para diagnóstico

## Notas Importantes

1. **Nunca** desabilite verificação SSL em produção
2. Use sempre HTTPS em produção
3. Mantenha logs ativados durante implementação
4. Teste sempre no ambiente sandbox primeiro
5. Configure backup de DNS (8.8.8.8, 1.1.1.1)

Se o problema persistir, entre em contato com o suporte técnico do seu provedor de hospedagem com estas informações.
