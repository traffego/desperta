<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teste - Múltiplas Inscrições</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }
        .log-output {
            background: #000;
            color: #00ff00;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            height: 400px;
            overflow-y: auto;
            padding: 15px;
            border-radius: 10px;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="card">
                    <div class="card-header bg-warning text-dark text-center">
                        <h3 class="mb-0">
                            <i class="fas fa-vials me-2"></i>
                            Gerador de Testes - Múltiplas Inscrições
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Atenção:</strong> Esta ferramenta é apenas para testes em ambiente de desenvolvimento. 
                            Use com dados fictícios e ambiente sandbox da EfiPay.
                        </div>
                        
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i>
                            <strong>Modo Teste Ativo:</strong> Validação de CPF desabilitada para facilitar os testes.
                            Os CPFs serão gerados automaticamente baseados em timestamp.
                        </div>

                        <form id="formTeste">
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label for="quantidade" class="form-label">Quantidade de Inscrições</label>
                                    <input type="number" class="form-control" id="quantidade" min="1" max="20" value="5">
                                </div>
                                <div class="col-md-6">
                                    <label for="intervalo" class="form-label">Intervalo entre Inscrições (segundos)</label>
                                    <input type="number" class="form-control" id="intervalo" min="1" max="10" value="2">
                                </div>
                            </div>

                            <div class="row mb-4">
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="pularPix" checked>
                                        <label class="form-check-label" for="pularPix">
                                            Pular geração de PIX (apenas inserir no banco)
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="text-center">
                                <button type="button" class="btn btn-primary btn-lg" onclick="iniciarTeste()">
                                    <i class="fas fa-play me-2"></i>Iniciar Teste
                                </button>
                                <button type="button" class="btn btn-danger ms-2" onclick="pararTeste()" disabled id="btnParar">
                                    <i class="fas fa-stop me-2"></i>Parar Teste
                                </button>
                            </div>
                        </form>

                        <hr>

                        <div class="row">
                            <div class="col-md-6">
                                <h5>Status do Teste</h5>
                                <div class="mb-2">
                                    <strong>Progresso:</strong> 
                                    <span id="progresso">0/0</span>
                                </div>
                                <div class="progress mb-3">
                                    <div class="progress-bar" id="progressBar" role="progressbar" style="width: 0%"></div>
                                </div>
                                <div class="mb-2">
                                    <strong>Sucessos:</strong> <span id="sucessos" class="text-success">0</span>
                                </div>
                                <div class="mb-2">
                                    <strong>Erros:</strong> <span id="erros" class="text-danger">0</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <h5>Ações Rápidas</h5>
                                <div class="d-grid gap-2">
                                    <a href="admin/login.php" class="btn btn-outline-primary" target="_blank">
                                        <i class="fas fa-shield-alt me-2"></i>Área Administrativa
                                    </a>
                                    <a href="admin/participantes.php" class="btn btn-outline-info" target="_blank">
                                        <i class="fas fa-users me-2"></i>Ver Participantes
                                    </a>
                                    <button type="button" class="btn btn-outline-danger" onclick="limparBanco()">
                                        <i class="fas fa-trash me-2"></i>Limpar Dados de Teste
                                    </button>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <h5>Log do Teste</h5>
                        <div class="log-output" id="logOutput">
                            Sistema pronto para testes...<br>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let testeAtivo = false;
        let sucessos = 0;
        let erros = 0;
        let total = 0;
        let atual = 0;

        function log(mensagem) {
            const timestamp = new Date().toLocaleTimeString();
            const logOutput = document.getElementById('logOutput');
            logOutput.innerHTML += `[${timestamp}] ${mensagem}<br>`;
            logOutput.scrollTop = logOutput.scrollHeight;
        }

        function atualizarProgresso() {
            document.getElementById('progresso').textContent = `${atual}/${total}`;
            document.getElementById('sucessos').textContent = sucessos;
            document.getElementById('erros').textContent = erros;
            
            const porcentagem = total > 0 ? (atual / total) * 100 : 0;
            document.getElementById('progressBar').style.width = porcentagem + '%';
        }

        function gerarDadosAleatorios() {
            const nomes = [
                'Maria Silva Santos', 'João Oliveira Lima', 'Ana Costa Pereira', 'Carlos Rodrigues Alves',
                'Lucia Fernandes Souza', 'Pedro Santos Martins', 'Juliana Almeida Rocha', 'Rafael Barbosa Cruz',
                'Fernanda Ribeiro Gomes', 'Bruno Carvalho Dias', 'Camila Nascimento Lopes', 'Diego Ramos Silva',
                'Patricia Moreira Campos', 'Thiago Correia Santos', 'Isabela Teixeira Araújo', 'Roberto Lima Costa',
                'Carla Pereira Souza', 'Fernando Santos Oliveira', 'Beatriz Almeida Silva', 'Gustavo Rocha Lima'
            ];
            
            const dominios = ['gmail.com', 'hotmail.com', 'yahoo.com.br', 'outlook.com', 'uol.com.br'];
            
            // Nome aleatório
            const nome = nomes[Math.floor(Math.random() * nomes.length)];
            
            // Email único
            const timestamp = Date.now();
            const nomeEmail = nome.toLowerCase().replace(/\s/g, '.').normalize("NFD").replace(/[\u0300-\u036f]/g, "");
            const dominio = dominios[Math.floor(Math.random() * dominios.length)];
            const email = nomeEmail + '.' + timestamp + '@' + dominio;
            
            // CPF único e simples para testes
            function gerarCPFUnico() {
                // Usar timestamp para garantir unicidade
                const cpfNumeros = timestamp.toString().slice(-11).padStart(11, '1');
                return cpfNumeros.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4');
            }
            
            // Telefone
            const ddd = ['11', '21', '31', '41', '51', '61', '71', '81', '85', '87'];
            const telefone = '(' + ddd[Math.floor(Math.random() * ddd.length)] + ') 9' + 
                           Math.floor(Math.random() * 9000 + 1000) + '-' + 
                           Math.floor(Math.random() * 9000 + 1000);
            
            // Data de nascimento
            const hoje = new Date();
            const anoNasc = hoje.getFullYear() - Math.floor(Math.random() * 52 + 18);
            const mesNasc = Math.floor(Math.random() * 12 + 1).toString().padStart(2, '0');
            const diaNasc = Math.floor(Math.random() * 28 + 1).toString().padStart(2, '0');
            const dataNasc = anoNasc + '-' + mesNasc + '-' + diaNasc;
            
            // Endereço
            const ruas = ['Rua das Flores', 'Av. Paulista', 'Rua Augusta', 'Rua Oscar Freire', 'Av. Ipiranga'];
            const bairros = ['Centro', 'Vila Madalena', 'Jardins', 'Copacabana', 'Ipanema'];
            const cidades = ['São Paulo - SP', 'Rio de Janeiro - RJ', 'Belo Horizonte - MG', 'Curitiba - PR'];
            
            const endereco = ruas[Math.floor(Math.random() * ruas.length)] + ', ' +
                           Math.floor(Math.random() * 9999 + 1) + ', ' +
                           bairros[Math.floor(Math.random() * bairros.length)] + ', ' +
                           cidades[Math.floor(Math.random() * cidades.length)] + ', CEP: ' +
                           Math.floor(Math.random() * 90000 + 10000) + '-' +
                           Math.floor(Math.random() * 900 + 100);
            
            return {
                nome: nome,
                email: email,
                cpf: gerarCPFUnico(),
                telefone: telefone,
                data_nascimento: dataNasc,
                endereco: endereco
            };
        }

        async function criarInscricao(dados) {
            try {
                const formData = new FormData();
                formData.append('nome', dados.nome);
                formData.append('email', dados.email);
                formData.append('cpf', dados.cpf);
                formData.append('telefone', dados.telefone);
                formData.append('data_nascimento', dados.data_nascimento);
                formData.append('endereco', dados.endereco);
                
                const response = await fetch('processar_inscricao.php', {
                    method: 'POST',
                    body: formData
                });
                
                if (response.ok) {
                    sucessos++;
                    log(`✅ Inscrição criada: ${dados.nome} (${dados.email})`);
                } else {
                    erros++;
                    log(`❌ Erro na inscrição: ${dados.nome} - ${response.statusText}`);
                }
            } catch (error) {
                erros++;
                log(`❌ Erro de rede: ${dados.nome} - ${error.message}`);
            }
        }

        async function iniciarTeste() {
            if (testeAtivo) return;
            
            testeAtivo = true;
            total = parseInt(document.getElementById('quantidade').value);
            const intervalo = parseInt(document.getElementById('intervalo').value) * 1000;
            atual = 0;
            sucessos = 0;
            erros = 0;
            
            document.querySelector('button[onclick="iniciarTeste()"]').disabled = true;
            document.getElementById('btnParar').disabled = false;
            
            log(`🚀 Iniciando teste com ${total} inscrições (intervalo: ${intervalo/1000}s)`);
            
            for (let i = 0; i < total && testeAtivo; i++) {
                atual = i + 1;
                atualizarProgresso();
                
                const dados = gerarDadosAleatorios();
                log(`📝 Criando inscrição ${atual}/${total}: ${dados.nome}`);
                
                await criarInscricao(dados);
                
                if (i < total - 1 && testeAtivo) {
                    await new Promise(resolve => setTimeout(resolve, intervalo));
                }
            }
            
            if (testeAtivo) {
                log(`🏁 Teste concluído! Sucessos: ${sucessos}, Erros: ${erros}`);
                testeAtivo = false;
                document.querySelector('button[onclick="iniciarTeste()"]').disabled = false;
                document.getElementById('btnParar').disabled = true;
            }
        }

        function pararTeste() {
            testeAtivo = false;
            document.querySelector('button[onclick="iniciarTeste()"]').disabled = false;
            document.getElementById('btnParar').disabled = true;
            log('⏹️ Teste interrompido pelo usuário');
        }

        function limparBanco() {
            if (confirm('⚠️ ATENÇÃO! Isso irá apagar TODOS os dados de teste.\n\nTem certeza que deseja continuar?')) {
                // Aqui você pode implementar uma chamada para limpar o banco
                log('🗑️ Função de limpeza não implementada por segurança');
                alert('Por segurança, a limpeza automática não está implementada.\nUse a área administrativa ou o phpMyAdmin para limpar os dados.');
            }
        }
    </script>
</body>
</html>
