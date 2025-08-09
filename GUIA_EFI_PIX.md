## Guia de Integração Efí Pix — Projeto Desperta

Este documento orienta a configuração, operação e boas práticas da integração Pix via Efí para o projeto `desperta`, alinhado ao código existente no repositório.

- Documentação oficial citada: [Credenciais, Certificado e Autorização — API Pix Efí](https://dev.efipay.com.br/docs/api-pix/credenciais/)

### Sumário
- Visão geral da arquitetura
- Pré-requisitos
- Credenciais, escopos e segurança
- Certificado mTLS (P12/PEM)
- Rotas base (Homologação e Produção)
- Autorização OAuth2 (client_credentials)
- Fluxo implementado no projeto
- Webhook (notificação Pix) e consulta por EndToEndId (e2eid)
- Checklist de Homologação/Produção
- Segurança e conformidade
- Troubleshooting e diagnóstico
- Referências

---

### Visão geral da arquitetura

- O back-end PHP autentica na Efí via OAuth2 com mTLS, cria uma cobrança Pix imediata (cob), gera o QR Code, salva a transação no MySQL e expõe uma página de pagamento com timer e verificação periódica de status.
- A confirmação automática acontece via `webhook.php`, que processa notificações Pix da Efí e marca a cobrança como paga no banco.

Arquivos principais no projeto:
- `config.php`: Configurações (banco, Efí, debug, evento)
- `EfiPayAPI.php`: Cliente HTTP para OAuth2, criação de cobrança e QR Code
- `processar_inscricao.php`: Cria inscrição e cobrança Pix
- `pagamento.php`: Exibe QR Code, código copiado e timer; faz polling do status
- `verificar_pagamento.php`: Retorna status atual da cobrança (do banco)
- `webhook.php`: Recebe notificações Pix e atualiza o status da cobrança
- `debug_conectividade.php`: Diagnóstico de conectividade/ambiente

---

### Pré-requisitos

- PHP 7.4+ (com extensões `curl`, `json`, `openssl`, `pdo_mysql`)
- MySQL 5.7+
- Certificado cliente Efí (arquivo `.p12`) com acesso ao Pix
- Acesso à conta Efí com API Pix habilitada

---

### Credenciais, escopos e segurança

- Crie/edite uma aplicação na conta Efí e habilite a API Pix.
- Escopos mínimos para o fluxo atual:
  - `cob.write`, `cob.read` (criar/consultar cobranças)
  - `pix.read` (consultar Pix recebido — usado no webhook)
  - Opcional: `webhook.write`, `webhook.read` (se optar por gerenciar via API)
- Obtenha `Client_Id` e `Client_Secret` e armazene-os com segurança.
- Recomendações:
  - Use variáveis de ambiente para segredos (evite hardcode em `config.php`).
  - Rotacione `Client_Secret` ao trocar o certificado ou colaboradores.

Referência: [Credenciais, Certificado e Autorização — API Pix Efí](https://dev.efipay.com.br/docs/api-pix/credenciais/)

---

### Certificado mTLS (P12/PEM)

- Baixe o `.p12` na sua conta Efí (o download é único — guarde com segurança).
- Converta para PEM (certificado + chave privada) para uso via cURL em PHP.

Exemplos com OpenSSL (gera PEM combinado, sem senha):

```bash
openssl pkcs12 -in certificado.p12 -nodes -out certificado_prod.pem
```

Separando em dois arquivos (caso prefira):

```bash
openssl pkcs12 -in certificado.p12 -clcerts -nokeys -out cert.pem
openssl pkcs12 -in certificado.p12 -nocerts -nodes -out key.pem
```

No projeto, por padrão usamos um único PEM:

- Coloque o arquivo na raiz (ex.: `certificado_prod.pem`).
- Em `config.php`, defina `EFI_CERTIFICADO` apontando para esse arquivo.

Boas práticas:
- Permissões mínimas (ex.: 600/640) e fora do webroot público quando possível.
- Não versionar o certificado no repositório.

---

### Rotas base (Homologação e Produção)

- Hosts oficiais recomendados:
  - Homologação: `https://pix-h.api.efipay.com.br`
  - Produção: `https://pix.api.efipay.com.br`

No cliente (`EfiPayAPI.php`), ajuste a seleção do host conforme o ambiente configurado em `EFI_SANDBOX`.

Referência: [Credenciais, Certificado e Autorização — API Pix Efí](https://dev.efipay.com.br/docs/api-pix/credenciais/)

---

### Autorização OAuth2 (client_credentials)

- Endpoint: `POST {baseUrl}/oauth/token`
- Header: `Authorization: Basic base64(Client_Id:Client_Secret)`
- Body: `{"grant_type":"client_credentials"}`
- mTLS: enviar o certificado cliente (PEM) na conexão TLS.

Resposta esperada (exemplo):

```json
{
  "access_token": "...",
  "token_type": "Bearer",
  "expires_in": 3600,
  "scope": "cob.read cob.write pix.read"
}
```

O projeto armazena `access_token` em memória (instância da classe) e usa Bearer nas chamadas subsequentes.

---

### Fluxo implementado no projeto

1) Inscrição e criação da cobrança (`processar_inscricao.php`)
- Valida dados, gera `txid` e cria a cobrança Pix (PUT `/v2/cob/{txid}`) via `EfiPayAPI::criarCobranca()`.
- Em seguida, chama `EfiPayAPI::gerarQRCode()` (GET `/v2/loc/{id}/qrcode`) e salva `qrcode`/`imagemQrcode` no banco.

2) Exibição do QR Code e polling (`pagamento.php`)
- Exibe QR e código Pix copiado, com timer de expiração.
- Chama `verificar_pagamento.php` a cada 5s para detectar mudança de status.

3) Confirmação automática via webhook (`webhook.php`)
- Recebe `pix[]` da Efí; para cada item, deve consultar os detalhes do Pix via e2eid e marcar como pago.
- Atualiza `status = 'pago'`, `end_to_end_id` e `data_pagamento` ao confirmar.

---

### Webhook e consulta por EndToEndId (e2eid)

1) Configuração
- Em produção, configure o webhook na conta Efí apontando para sua URL pública HTTPS (ex.: `https://seu-dominio.com/desperta/webhook.php`).
- Em `config.php`, ajuste `WEBHOOK_URL` com a URL final.

2) Implementação da consulta por e2eid
- Adicione ao cliente `EfiPayAPI` um método para consultar Pix recebido:

```php
public function consultarPixPorE2EID(string $endToEndId): array {
    $url = $this->baseUrl . '/v2/pix/' . rawurlencode($endToEndId);
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 60);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_SSLCERT, $this->certificatePath);
    curl_setopt($ch, CURLOPT_SSLCERTPASSWD, '');
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $this->accessToken
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    if ($error) {
        throw new Exception('Erro de cURL ao consultar Pix por e2eid: ' . $error);
    }
    if ($httpCode !== 200) {
        throw new Exception('Erro ao consultar Pix por e2eid: HTTP ' . $httpCode . ' - ' . $response);
    }
    return json_decode($response, true) ?: [];
}
```

- No `webhook.php`, use esse método no lugar do stub atual, valide `txid` e `valor` e então atualize o pagamento no banco.

3) Segurança do webhook
- Exigir HTTPS válido e acessível publicamente.
- Logar eventos com parcimônia (sem dados sensíveis).
- Opcional: validar origem/IPs se sua infraestrutura permitir.

---

### Checklist de Homologação/Produção

- `EFI_SANDBOX`: `true` (homolog) / `false` (produção)
- `EFI_CERTIFICADO`: apontar para o PEM do ambiente correspondente
- `EFI_CLIENT_ID` e `EFI_CLIENT_SECRET`: do ambiente correto (evitar hardcode)
- `WEBHOOK_URL`: domínio público e HTTPS na produção
- Ajustar hosts base conforme seção “Rotas base”
- Escopos conferidos em ambos ambientes
- Certificado válido e legível pelo PHP/cURL
- Desativar `DEBUG_MODE` em produção

---

### Segurança e conformidade

- Segredos em variáveis de ambiente; evitar commit em repositório.
- Permissões mínimas do certificado; rotação periódica de segredos.
- Sanitização de entradas (já implementada) e uso de `PDO` com prepared statements.
- Logs sem informações sensíveis; retenção conforme sua política.

---

### Troubleshooting e diagnóstico

- Use `debug_conectividade.php` para checar:
  - Extensões PHP, resolução DNS, conectividade HTTPS, versões cURL/OpenSSL, inicialização do cliente `EfiPayAPI`.

Erros comuns e dicas:
- `cURL error / SSL` (ex.: 35): verifique PEM (contém cert + chave), permissões e cadeia de certificados.
- `HTTP 401 invalid_client`: confira `Client_Id/Client_Secret`, escopos e ambiente (host base).
- `HTTP 400` em `PUT /v2/cob/{txid}`: valide CPF (apenas dígitos), `valor.original` com duas casas, `chave` Pix.
- DNS falhando: use DNS públicos (8.8.8.8/1.1.1.1) ou corrija firewall/proxy.

---

### Referências

- Efí — API Pix: [Credenciais, Certificado e Autorização](https://dev.efipay.com.br/docs/api-pix/credenciais/)

---

Este guia foi escrito para o projeto `desperta` e reflete suas implementações atuais. Ajuste conforme sua infraestrutura (domínio, certificados, segredos e políticas de segurança).


