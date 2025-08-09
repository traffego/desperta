<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscrição - XV Desperta tu que dormes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .card {
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            border: none;
            border-radius: 15px;
        }
        .btn-primary {
            background: linear-gradient(45deg, #667eea, #764ba2);
            border: none;
            border-radius: 25px;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
        }
        .form-control {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .header-section {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            margin-bottom: 30px;
        }
        .event-info {
            background: linear-gradient(45deg, #f093fb 0%, #f5576c 100%);
            border-radius: 15px;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <!-- Cabeçalho do Evento -->
                <div class="header-section text-center text-white p-4 mb-4">
                    <h1 class="display-4 fw-bold mb-3">
                        <i class="fas fa-cross me-3"></i>
                        XV Desperta tu que dormes
                    </h1>
                    <p class="lead">Um encontro de fé, esperança e renovação espiritual</p>
                </div>

                <!-- Informações do Evento -->
                <div class="event-info p-4 mb-4">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h4><i class="fas fa-info-circle me-2"></i>Informações do Evento</h4>
                            <p class="mb-2"><i class="fas fa-calendar-alt me-2"></i>Data: Em breve</p>
                            <p class="mb-2"><i class="fas fa-map-marker-alt me-2"></i>Local: A definir</p>
                            <p class="mb-0"><i class="fas fa-users me-2"></i>Evento católico de renovação espiritual</p>
                        </div>
                        <div class="col-md-4 text-center">
                            <div class="h2 mb-0">
                                <i class="fas fa-tag me-2"></i>R$ 5,00
                            </div>
                            <small>Taxa de inscrição</small>
                        </div>
                    </div>
                </div>

                <!-- Formulário de Inscrição -->
                <div class="card">
                    <div class="card-header bg-primary text-white text-center">
                        <h3 class="mb-0"><i class="fas fa-user-plus me-2"></i>Formulário de Inscrição</h3>
                        <?php if (MODO_TESTE): ?>
                            <small class="badge bg-warning text-dark mt-2">
                                <i class="fas fa-flask me-1"></i>MODO TESTE - Validação de CPF desabilitada
                            </small>
                        <?php endif; ?>
                    </div>
                    <div class="card-body p-4">
                        <?php if (isset($_GET['erro'])): ?>
                            <div class="alert alert-danger" role="alert">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <?php echo htmlspecialchars($_GET['erro']); ?>
                            </div>
                        <?php endif; ?>

                        <form action="processar_inscricao.php" method="POST" id="formInscricao">
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label for="nome" class="form-label">
                                        <i class="fas fa-user me-1"></i>Nome Completo *
                                    </label>
                                    <input type="text" class="form-control" id="nome" name="nome" required
                                           value="João da Silva Santos">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">
                                        <i class="fas fa-envelope me-1"></i>E-mail *
                                    </label>
                                    <input type="email" class="form-control" id="email" name="email" required
                                           value="joao.silva@email.com">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="cpf" class="form-label">
                                        <i class="fas fa-id-card me-1"></i>CPF *
                                    </label>
                                    <input type="text" class="form-control" id="cpf" name="cpf" required 
                                           placeholder="000.000.000-00" maxlength="14" value="111.111.111-11">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="telefone" class="form-label">
                                        <i class="fas fa-phone me-1"></i>Telefone *
                                    </label>
                                    <input type="tel" class="form-control" id="telefone" name="telefone" required 
                                           placeholder="(00) 00000-0000" value="(11) 99999-8888">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="data_nascimento" class="form-label">
                                        <i class="fas fa-birthday-cake me-1"></i>Data de Nascimento *
                                    </label>
                                    <input type="date" class="form-control" id="data_nascimento" name="data_nascimento" required
                                           value="1990-05-15">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-12 mb-3">
                                    <label for="endereco" class="form-label">
                                        <i class="fas fa-home me-1"></i>Endereço Completo
                                    </label>
                                    <textarea class="form-control" id="endereco" name="endereco" rows="3" 
                                              placeholder="Rua, número, bairro, cidade, CEP...">Rua das Flores, 123, Centro, São Paulo - SP, CEP: 01234-567</textarea>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-12 mb-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="aceito_termos" required checked>
                                        <label class="form-check-label" for="aceito_termos">
                                            Declaro que as informações fornecidas são verdadeiras e aceito participar do evento
                                            <strong>XV Desperta tu que dormes</strong> *
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="button" class="btn btn-outline-secondary" onclick="gerarDadosAleatorios()">
                                    <i class="fas fa-random me-2"></i>
                                    Gerar Dados Aleatórios
                                </button>
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-credit-card me-2"></i>
                                    Prosseguir para Pagamento (R$ 5,00)
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <small class="text-white">
                        <i class="fas fa-shield-alt me-1"></i>
                        Seus dados estão seguros e serão utilizados apenas para este evento
                    </small>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>
    
    <script>
        $(document).ready(function() {
            // Máscaras para os campos
            $('#cpf').mask('000.000.000-00');
            $('#telefone').mask('(00) 00000-0000');
            
            // Validação do formulário
            $('#formInscricao').on('submit', function(e) {
                const modoTeste = <?php echo MODO_TESTE ? 'true' : 'false'; ?>;
                
                let cpf = $('#cpf').val().replace(/\D/g, '');
                
                if (!modoTeste && !validarCPF(cpf)) {
                    e.preventDefault();
                    alert('Por favor, insira um CPF válido.');
                    $('#cpf').focus();
                    return false;
                }
                
                let telefone = $('#telefone').val().replace(/\D/g, '');
                if (telefone.length < 10) {
                    e.preventDefault();
                    alert('Por favor, insira um telefone válido.');
                    $('#telefone').focus();
                    return false;
                }
            });
            
            // Função para validar CPF
            function validarCPF(cpf) {
                if (cpf.length !== 11 || /^(\d)\1+$/.test(cpf)) {
                    return false;
                }
                
                let soma = 0;
                for (let i = 0; i < 9; i++) {
                    soma += parseInt(cpf.charAt(i)) * (10 - i);
                }
                let resto = 11 - (soma % 11);
                let digito1 = (resto === 10 || resto === 11) ? 0 : resto;
                
                if (parseInt(cpf.charAt(9)) !== digito1) {
                    return false;
                }
                
                soma = 0;
                for (let i = 0; i < 10; i++) {
                    soma += parseInt(cpf.charAt(i)) * (11 - i);
                }
                resto = 11 - (soma % 11);
                let digito2 = (resto === 10 || resto === 11) ? 0 : resto;
                
                return parseInt(cpf.charAt(10)) === digito2;
            }
        });
        
        // Função para gerar dados aleatórios para testes
        function gerarDadosAleatorios() {
            const nomes = [
                'Maria Silva Santos', 'João Oliveira Lima', 'Ana Costa Pereira', 'Carlos Rodrigues Alves',
                'Lucia Fernandes Souza', 'Pedro Santos Martins', 'Juliana Almeida Rocha', 'Rafael Barbosa Cruz',
                'Fernanda Ribeiro Gomes', 'Bruno Carvalho Dias', 'Camila Nascimento Lopes', 'Diego Ramos Silva',
                'Patricia Moreira Campos', 'Thiago Correia Santos', 'Isabela Teixeira Araújo'
            ];
            
            const sobrenomes = ['Silva', 'Santos', 'Oliveira', 'Souza', 'Rodrigues', 'Ferreira', 'Alves', 'Pereira'];
            const dominios = ['gmail.com', 'hotmail.com', 'yahoo.com.br', 'outlook.com', 'uol.com.br'];
            
            // Gerar nome aleatório
            const nome = nomes[Math.floor(Math.random() * nomes.length)];
            
            // Gerar email baseado no nome
            const nomeEmail = nome.toLowerCase().replace(/\s/g, '.').normalize("NFD").replace(/[\u0300-\u036f]/g, "");
            const dominio = dominios[Math.floor(Math.random() * dominios.length)];
            const numero = Math.floor(Math.random() * 999);
            const email = nomeEmail + (numero > 0 ? numero : '') + '@' + dominio;
            
            // Gerar CPF para teste
            function gerarCPF() {
                const modoTeste = <?php echo MODO_TESTE ? 'true' : 'false'; ?>;
                
                if (modoTeste) {
                    // Modo teste: CPF simples baseado em timestamp
                    const timestamp = Date.now().toString();
                    const cpfNumeros = timestamp.slice(-11).padStart(11, '1');
                    return cpfNumeros.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4');
                } else {
                    // Modo produção: CPF válido
                    const cpf = [];
                    for (let i = 0; i < 9; i++) {
                        cpf[i] = Math.floor(Math.random() * 9);
                    }
                    
                    // Calcular primeiro dígito
                    let soma = 0;
                    for (let i = 0; i < 9; i++) {
                        soma += cpf[i] * (10 - i);
                    }
                    cpf[9] = ((soma * 10) % 11) % 10;
                    
                    // Calcular segundo dígito
                    soma = 0;
                    for (let i = 0; i < 10; i++) {
                        soma += cpf[i] * (11 - i);
                    }
                    cpf[10] = ((soma * 10) % 11) % 10;
                    
                    return cpf.join('').replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4');
                }
            }
            
            // Gerar telefone
            const ddd = ['11', '21', '31', '41', '51', '61', '71', '81', '85', '87'];
            const telefone = '(' + ddd[Math.floor(Math.random() * ddd.length)] + ') 9' + 
                           Math.floor(Math.random() * 9000 + 1000) + '-' + 
                           Math.floor(Math.random() * 9000 + 1000);
            
            // Gerar data de nascimento (entre 18 e 70 anos)
            const hoje = new Date();
            const anoNasc = hoje.getFullYear() - Math.floor(Math.random() * 52 + 18);
            const mesNasc = Math.floor(Math.random() * 12 + 1).toString().padStart(2, '0');
            const diaNasc = Math.floor(Math.random() * 28 + 1).toString().padStart(2, '0');
            const dataNasc = anoNasc + '-' + mesNasc + '-' + diaNasc;
            
            // Gerar endereço
            const ruas = ['Rua das Flores', 'Av. Paulista', 'Rua Augusta', 'Rua Oscar Freire', 'Av. Ipiranga'];
            const bairros = ['Centro', 'Vila Madalena', 'Jardins', 'Copacabana', 'Ipanema'];
            const cidades = ['São Paulo - SP', 'Rio de Janeiro - RJ', 'Belo Horizonte - MG', 'Curitiba - PR'];
            
            const endereco = ruas[Math.floor(Math.random() * ruas.length)] + ', ' +
                           Math.floor(Math.random() * 9999 + 1) + ', ' +
                           bairros[Math.floor(Math.random() * bairros.length)] + ', ' +
                           cidades[Math.floor(Math.random() * cidades.length)] + ', CEP: ' +
                           Math.floor(Math.random() * 90000 + 10000) + '-' +
                           Math.floor(Math.random() * 900 + 100);
            
            // Preencher campos
            $('#nome').val(nome);
            $('#email').val(email);
            $('#cpf').val(gerarCPF());
            $('#telefone').val(telefone);
            $('#data_nascimento').val(dataNasc);
            $('#endereco').val(endereco);
            $('#aceito_termos').prop('checked', true);
            
            // Aplicar máscaras
            $('#cpf').trigger('input');
            $('#telefone').trigger('input');
        }
    </script>
</body>
</html>
