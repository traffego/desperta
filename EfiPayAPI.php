<?php
require_once 'config.php';

class EfiPayAPI {
    private $accessToken;
    private $baseUrl;
    private $clientId;
    private $clientSecret;
    private $certificatePath;
    
    public function __construct() {
        $this->clientId = EFI_CLIENT_ID;
        $this->clientSecret = EFI_CLIENT_SECRET;
        $this->certificatePath = EFI_CERTIFICADO;
        $this->baseUrl = EFI_SANDBOX ? 'https://pix-h.api.efipay.com.br' : 'https://pix.api.efipay.com.br';
        
        if (!file_exists($this->certificatePath)) {
            throw new Exception('Certificado não encontrado: ' . $this->certificatePath);
        }
        
        $this->authenticate();
    }
    
    private function authenticate() {
        $url = $this->baseUrl . '/oauth/token';
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['grant_type' => 'client_credentials']));
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 60);
        
        // Configurações SSL seguindo documentação oficial
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_SSLCERT, $this->certificatePath);
        curl_setopt($ch, CURLOPT_SSLCERTPASSWD, '');
        
        // Headers padrão EfiPay
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode($this->clientId . ':' . $this->clientSecret)
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        
        curl_close($ch);
        
        if ($error) {
            throw new Exception('Erro de cURL na autenticação: ' . $error);
        }
        
        if ($httpCode !== 200) {
            throw new Exception('Erro de autenticação HTTP: ' . $httpCode . ' - Response: ' . $response);
        }
        
        $data = json_decode($response, true);
        
        if (!isset($data['access_token'])) {
            throw new Exception('Token de acesso não encontrado na resposta: ' . $response);
        }
        
        $this->accessToken = $data['access_token'];
    }
    
    public function criarCobranca($txid, $valor, $devedor) {
        $url = $this->baseUrl . '/v2/cob/' . $txid;
        
        $postData = [
            'calendario' => [
                'expiracao' => 1800 // 30 minutos
            ],
            'devedor' => [
                'cpf' => preg_replace('/[^0-9]/', '', $devedor['cpf']), // Apenas números
                'nome' => $devedor['nome']
            ],
            'valor' => [
                'original' => number_format($valor, 2, '.', '')
            ],
            'chave' => EFI_CHAVE_PIX,
            'solicitacaoPagador' => 'Pagamento da inscrição no evento ' . EVENTO_NOME
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 60);
        
        // SSL
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_SSLCERT, $this->certificatePath);
        curl_setopt($ch, CURLOPT_SSLCERTPASSWD, '');
        
        // Headers
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->accessToken
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        
        curl_close($ch);
        
        if ($error) {
            throw new Exception('Erro de cURL ao criar cobrança: ' . $error);
        }
        
        if ($httpCode !== 201) {
            throw new Exception('Erro ao criar cobrança HTTP: ' . $httpCode . ' - Response: ' . $response);
        }
        
        return json_decode($response, true);
    }
    
    public function gerarQRCode($locationId) {
        $url = $this->baseUrl . '/v2/loc/' . $locationId . '/qrcode';
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 60);
        
        // SSL
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_SSLCERT, $this->certificatePath);
        curl_setopt($ch, CURLOPT_SSLCERTPASSWD, '');
        
        // Headers
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $this->accessToken
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        
        curl_close($ch);
        
        if ($error) {
            throw new Exception('Erro de cURL ao gerar QR Code: ' . $error);
        }
        
        if ($httpCode !== 200) {
            throw new Exception('Erro ao gerar QR Code HTTP: ' . $httpCode . ' - Response: ' . $response);
        }
        
        return json_decode($response, true);
    }
    
    public function consultarCobranca($txid) {
        $url = $this->baseUrl . '/v2/cob/' . $txid;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 60);
        
        // SSL
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_SSLCERT, $this->certificatePath);
        curl_setopt($ch, CURLOPT_SSLCERTPASSWD, '');
        
        // Headers
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $this->accessToken
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        
        curl_close($ch);
        
        if ($error) {
            throw new Exception('Erro de cURL ao consultar cobrança: ' . $error);
        }
        
        if ($httpCode !== 200) {
            throw new Exception('Erro ao consultar cobrança HTTP: ' . $httpCode . ' - Response: ' . $response);
        }
        
        return json_decode($response, true);
    }
    
    // Métodos de diagnóstico baseados na documentação oficial
    public function verificarSaldo() {
        $url = $this->baseUrl . '/v2/gn/saldo/';
        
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
            throw new Exception('Erro de cURL ao verificar saldo: ' . $error);
        }
        
        if ($httpCode !== 200) {
            throw new Exception('Erro ao verificar saldo: HTTP ' . $httpCode . ' - ' . $response);
        }
        
        return json_decode($response, true) ?: [];
    }
}
?>