# Guia de referência do Ansible (lab gobirudo-infra)

Documentação viva: cresce a cada fase do projeto. Última atualização: 03/12/2026 (Fase 1).

---

## 1. O que é Ansible (analogia do condomínio)

| Ansible | Condomínio | No lab |
|---|---|---|
| Nó de controle | Síndico | PRD-MGMT |
| Hosts gerenciados | Apartamentos | PRD-EDGE, PRD-WEB, PRD-DB |
| Inventário | Cadastro de moradores | `inventories/hosts.ini` |
| Playbook | Ordem de serviço | `playbooks/common.yml` |
| Role | Receita reutilizável | `roles/common/` (Fase 2) |
| Módulo | Ferramenta do zelador | `apt`, `copy`, `service`... |
| Idempotência | Pintar parede já pintada não estraga nada | rodar 2x = mesmo resultado |

- **Sem agente**: o síndico entra por SSH, não precisa instalar nada nos apartamentos (só Python, que o Ubuntu já tem).
- **Declarativo**: você diz o *estado final* ("nginx instalado"), não o passo a passo.
- **Frase de entrevista**: "Ansible é uma ferramenta de gerência de configuração agentless, via SSH, declarativa e idempotente."

---

## 2. Estrutura de pastas do repo

```
gobirudo-infra/
└── ansible/                 # SEMPRE rodar comandos daqui de dentro
    ├── ansible.cfg          # config do projeto
    ├── inventories/
    │   └── hosts.ini        # quem sao os servidores
    ├── playbooks/
    │   └── common.yml       # ordens de servico
    └── roles/               # receitas reutilizaveis (Fase 2+)
```

---

## 3. ansible.cfg

```ini
[defaults]
# arquivo de inventario (caminho relativo a pasta ansible/)
inventory = inventories/hosts.ini
# usuario que o ansible usa para entrar via ssh
remote_user = ubuntu
# chave privada do MGMT que esta no authorized_keys dos outros
private_key_file = ~/.ssh/id_ed25519
# nao pergunta "yes/no" na primeira conexao ssh (ok em lab)
host_key_checking = False
# descobre o python sozinho e nao mostra aviso
interpreter_python = auto_silent
```

**Regras de ouro**
- O nome é **`ansible.cfg`** (não `.conf`).
- Só é lido se você roda o comando **dentro da pasta** `ansible/`.
- Conferir qual cfg está valendo: `ansible --version` (linha `config file =`).

---

## 4. Inventário (hosts.ini)

```ini
# grupo do proprio MGMT (roda local, sem ssh)
[mgmt]
PRD-MGMT ansible_host=10.20.10.100 ansible_connection=local

# proxy reverso / porta de entrada
[edge]
PRD-EDGE ansible_host=10.20.10.120

# servidor de aplicacao (subnet privada APP)
[web]
PRD-WEB ansible_host=10.20.20.200

# banco de dados (subnet privada DATA)
[db]
PRD-DB ansible_host=10.20.30.220

# grupo "pai" que junta todos os grupos acima
[prd:children]
mgmt
edge
web
db
```

- Ver o inventário montado: `ansible-inventory --graph`
- `all` = todos os hosts. Grupo = `web`, `db`... Host = `PRD-WEB`.

---

## 5. Comandos ad-hoc (uma tarefa rápida, sem playbook)

```bash
# testa conexao + python em todos
ansible all -m ping

# roda comando simples (sem pipe, sem >)
ansible all -m command -a "uptime"

# roda via shell (aceita pipe, >, &&)
ansible all -m shell -a "df -h | grep /dev/root"

# so em um grupo ou host
ansible web -m ping
ansible all -m ping --limit PRD-DB

# como root (sudo) -> -b = become
ansible all -b -m apt -a "update_cache=yes"
```

| Opção | Faz o quê |
|---|---|
| `-m` | módulo |
| `-a` | argumentos do módulo |
| `-b` | become (sudo) |
| `--limit` | restringe a host/grupo |
| `-v` / `-vvv` | mais detalhes (debug) |

---

## 6. ansible-playbook

```bash
# roda o playbook
ansible-playbook playbooks/common.yml

# dry-run: mostra o que MUDARIA, sem mudar nada
ansible-playbook playbooks/common.yml --check --diff

# so num host
ansible-playbook playbooks/common.yml --limit PRD-WEB

# debug
ansible-playbook playbooks/common.yml -v

# checa so a sintaxe do yaml
ansible-playbook playbooks/common.yml --syntax-check
```

---

## 7. Estrutura de um playbook (YAML)

```yaml
---                               # inicio do arquivo yaml
- name: Base comum dos servidores # nome do play (aparece na saida)
  hosts: prd                      # em quem roda (grupo do inventario)
  become: true                    # usa sudo em todas as tarefas

  tasks:                          # lista de tarefas, em ordem
    - name: Atualiza cache do apt # nome da tarefa
      ansible.builtin.apt:        # modulo usado
        update_cache: true        # = apt update
        cache_valid_time: 3600    # so atualiza se cache tiver +1h
```

- Indentação = **2 espaços**, nunca TAB.
- `-` = item de lista. `chave: valor` = dicionário.

---

## 8. Lendo o PLAY RECAP

```
PRD-WEB : ok=4  changed=1  unreachable=0  failed=0  skipped=0
```

| Campo | Significa |
|---|---|
| `ok` | tarefa rodou (com ou sem mudança) |
| `changed` | mudou algo no servidor |
| `unreachable` | não conseguiu conectar (SSH/rede) |
| `failed` | a tarefa deu erro |
| `skipped` | pulada por condição (`when`) |

**Teste de idempotência**: rode 2x. Na 2ª vez, `changed=0` = playbook idempotente.

---

## 9. ansible vs ansible-core

| | ansible-core | ansible (pacote completo) |
|---|---|---|
| Traz | motor + `ansible.builtin` | core + coleções da comunidade |
| `community.general.timezone` | não tem | tem |

- Ver coleções instaladas: `ansible-galaxy collection list`
- Instalar só uma: `ansible-galaxy collection install community.general`
- No lab: **Ansible 2.20.1 completo** no MGMT.

---

## 10. Módulos que usamos

| Módulo | Para quê | Exemplo curto |
|---|---|---|
| `ansible.builtin.apt` | pacotes | `name: nginx, state: present` |
| `ansible.builtin.copy` | copiar arquivo/conteúdo | `src: x, dest: /etc/x` |
| `ansible.builtin.lineinfile` | garantir UMA linha no arquivo | `path: /etc/hosts, line: "..."` |
| `ansible.builtin.blockinfile` | garantir um BLOCO de linhas | bloco do /etc/hosts |
| `ansible.builtin.file` | pasta, permissão, dono, link | `state: directory, mode: "0755"` |
| `ansible.builtin.service` | iniciar/habilitar serviço | `state: started, enabled: true` |
| `community.general.timezone` | fuso horário | `name: America/Sao_Paulo` |

Ajuda de qualquer módulo: `ansible-doc ansible.builtin.apt`

---

## 11. Erros comuns (troubleshooting real)

| Sintoma | Causa | Correção |
|---|---|---|
| Ansible ignora seu cfg | arquivo chamado `ansible.conf` | `mv ansible.conf ansible.cfg` |
| `section [defaults] already exists` | conteúdo colado 2x no cfg | apagar a duplicata (`sed -i '22,$d' ansible.cfg` ou `truncate -s 0` e colar de novo) |
| cfg não é lido | rodou fora da pasta `ansible/` | `cd ~/gobirudo-infra/ansible` |
| `Failed to update apt cache: unknown reason` | VM privada sem saída (NAT / rota) | checar NAT-GW-PRD e RT-PRD-PRIV (0.0.0.0/0 → NAT) |
| `UNREACHABLE` | SSH: chave, SG ou IP errado | `ssh ubuntu@PRD-WEB` na mão; SG libera 22 de SG-PRD-MGMT? |
| `couldn't resolve module/action 'community.general...'` | só tem ansible-core | instalar a coleção (seção 9) |
| erro de YAML / `mapping values` | indentação ou TAB | `--syntax-check`; usar 2 espaços |

---

## 12. Próximas seções (crescem por fase)

- Fase 2: roles (`roles/common`), `site.yml`, variáveis (`group_vars`), handlers
- Fase 3: Ansible Vault (segredos), templates Jinja2
- Fase 4: Nginx + Let's Encrypt via Ansible
- Fase 5: rodar playbooks pelo Jenkins
