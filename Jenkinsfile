// =====================================================
// Jenkinsfile - a "ordem de servico" da esteira
// Jenkins le este arquivo do repo e executa os estagios na ordem.
// Se um estagio falhar, os seguintes NAO rodam (site fica como estava).
// =====================================================
pipeline {
    // Roda no proprio Jenkins (PRD-MGMT)
    agent any

    // Gatilho: olha a main no GitHub a cada ~5 min (H = minuto espalhado)
    triggers {
        pollSCM('H/5 * * * *')
    }

    options {
        // Hora em cada linha do log
        timestamps()
        // Nunca 2 deploys ao mesmo tempo
        disableConcurrentBuilds()
        // Guarda so os ultimos 20 builds (disco do MGMT)
        buildDiscarder(logRotator(numToKeepStr: '20'))
    }

    environment {
        // Lab: nao perguntar yes/no no SSH
        ANSIBLE_HOST_KEY_CHECKING = 'False'
        // Cores no log do Jenkins
        ANSIBLE_FORCE_COLOR = 'true'
    }

    stages {
        // 1) Erro de sintaxe em qualquer PHP para tudo aqui
        stage('1. Validar PHP') {
            steps {
                sh "find apps -name '*.php' -print0 | xargs -0 -n1 php -l > /dev/null"
            }
        }

        // 2) Erro de YAML/indentacao no Ansible para tudo aqui
        stage('2. Validar Ansible') {
            steps {
                dir('ansible') {
                    withCredentials([file(credentialsId: 'ansible-vault-pass', variable: 'VAULT_FILE')]) {
                        sh 'ANSIBLE_VAULT_PASSWORD_FILE="$VAULT_FILE" ansible-playbook playbooks/site.yml --syntax-check'
                    }
                }
            }
        }

        // 3) Ensaio: mostra o que MUDARIA, sem mudar nada (--check --diff)
        // 4) Deploy de verdade
        // O MGMT fica de fora (prd:!mgmt): o usuario jenkins nao tem sudo nele
        stage('3. Simular e 4. Deploy') {
            steps {
                dir('ansible') {
                    withCredentials([
                        file(credentialsId: 'ansible-vault-pass', variable: 'VAULT_FILE'),
                        sshUserPrivateKey(credentialsId: 'ansible-ssh', keyFileVariable: 'SSH_KEY')
                    ]) {
                        sh '''
                            export ANSIBLE_VAULT_PASSWORD_FILE="$VAULT_FILE"
                            echo "===== 3. SIMULACAO (--check) ====="
                            ansible-playbook playbooks/site.yml --limit 'prd:!mgmt' --vault-password-file "$VAULT_FILE" --private-key "$SSH_KEY" --check --diff
                            echo "===== 4. DEPLOY ====="
                            ansible-playbook playbooks/site.yml --limit 'prd:!mgmt' --vault-password-file "$VAULT_FILE" --private-key "$SSH_KEY"
                        '''
                    }
                }
            }
        }

        // 5) Teste de fumaca: os sites respondem de verdade?
        // -f = falha se o site devolver erro (500, 502...)
        stage('5. Teste de fumaca') {
            steps {
                sh 'curl -fsS https://dashgamer.gobirudo.online/health.php'
                sh 'curl -fsS -o /dev/null -w "finops HTTP %{http_code}\\n" https://financas.gobirudo.online/login.php'
            }
        }
    }

    // Depois de tudo: mensagem final
    post {
        success { echo 'DEPLOY OK: os 2 sites responderam.' }
        failure { echo 'FALHOU: abra o estagio vermelho e leia as ultimas linhas.' }
    }
}
