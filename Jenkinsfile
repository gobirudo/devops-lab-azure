// =====================================================
// Jenkinsfile - a "ordem de servico" da esteira (multibranch)
// develop -> publica no DEV | main -> publica em PRD
// Se um estagio falhar, os seguintes NAO rodam (site fica como estava)
// =====================================================
pipeline {
    agent any

    // Olha o GitHub a cada ~5 min (H = minuto espalhado)
    triggers {
        pollSCM('H/5 * * * *')
    }

    options {
        timestamps()
        disableConcurrentBuilds()
        buildDiscarder(logRotator(numToKeepStr: '20'))
    }

    environment {
        ANSIBLE_HOST_KEY_CHECKING = 'False'
        ANSIBLE_FORCE_COLOR = 'true'
        // Para onde vai: main = producao (sem o MGMT), resto = DEV
        ALVO = "${env.BRANCH_NAME == 'main' ? 'prd:!mgmt' : 'dev'}"
    }

    stages {
        stage('0. Destino') {
            steps {
                echo "Branch ${env.BRANCH_NAME} -> publica em: ${env.ALVO}"
            }
        }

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

        // 3) Ensaio (--check --diff) e 4) deploy de verdade, so no ALVO
        stage('3. Simular e 4. Deploy') {
            steps {
                dir('ansible') {
                    withCredentials([
                        file(credentialsId: 'ansible-vault-pass', variable: 'VAULT_FILE'),
                        sshUserPrivateKey(credentialsId: 'ansible-ssh', keyFileVariable: 'SSH_KEY')
                    ]) {
                        sh '''
                            export ANSIBLE_VAULT_PASSWORD_FILE="$VAULT_FILE"
                            export ANSIBLE_PRIVATE_KEY_FILE="$SSH_KEY"
                            echo "===== 3. SIMULACAO (--check) em $ALVO ====="
                            ansible-playbook playbooks/site.yml --limit "$ALVO" --check --diff
                            echo "===== 4. DEPLOY em $ALVO ====="
                            ansible-playbook playbooks/site.yml --limit "$ALVO"
                        '''
                    }
                }
            }
        }

        // 5) Teste de fumaca do DEV: por dentro (DEV tem login Entra por fora)
        //    -f = falha se o site devolver erro (4xx/5xx)
        stage('5. Fumaca DEV') {
            when { not { branch 'main' } }
            steps {
                sh 'curl -fsS -o /dev/null -w "dashgamer DEV HTTP %{http_code}\\n" -H "Host: dev-dashgamer.gobirudo.online" http://SRV-DEV-APP/health.php'
                sh 'curl -fsS -o /dev/null -w "finops DEV HTTP %{http_code}\\n" -H "Host: dev-financas.gobirudo.online" http://SRV-DEV-APP/login.php'
            }
        }

        // 5) Teste de fumaca de PRD: pela internet, igual ao visitante
        stage('5. Fumaca PRD') {
            when { branch 'main' }
            steps {
                sh 'curl -fsSL -o /dev/null -w "dashgamer PRD HTTP %{http_code}\\n" https://dashgamer.gobirudo.online/health.php'
                sh 'curl -fsSL -o /dev/null -w "finops PRD HTTP %{http_code}\\n" https://financas.gobirudo.online/login.php'
            }
        }
    }

    post {
        success { echo "DEPLOY OK em ${env.ALVO}" }
        failure { echo 'FALHOU: abra o estagio vermelho e leia as ultimas linhas.' }
    }
}
