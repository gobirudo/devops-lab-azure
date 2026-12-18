# =====================================================
# estudo.py - "Modo estudo": a infra nasce do zero, arquivo por arquivo
# Cada caixa "Arquivo completo" ganha uma caixa irma "Criar este arquivo"
# com mkdir -p + cat > ARQUIVO <<'EOF' ... EOF.
# STAGE: versao parcial de um arquivo no momento em que ele aparece
#        (site.yml so com os plays cujas roles ja existem).
# EXTRA: blocos a mais depois de criar um arquivo (acrescentar play etc.)
# O conteudo vem de arquivos/ (mesma fonte do "Arquivo completo").
# =====================================================
import pathlib

def carregar(B):
    site = (B/'arquivos'/'ansible'/'playbooks'/'site.yml').read_text()
    a = site.index('# 4) Garcom')
    b = site.index('# 5) Backup')
    edge = site[a:b].replace('    - goaccess\n', '').replace('    - oauth2proxy\n', '')
    backup = site[b:]
    STAGE = {'ansible/playbooks/site.yml': site[:a].rstrip() + '\n'}
    EXTRA = {
     'ansible/roles/nginx/tasks/main.yml': [(
        'Agora acrescente o play do EDGE no site.yml. Por enquanto ele tem só a role <code>nginx</code>: a <code>oauth2proxy</code> (login Microsoft) entra na <a href="#e9-6">Etapa 9.6</a>, e o painel de visitas é o opcional da <a href="#e6-7">6.7</a>.',
        'Now append the EDGE play to site.yml. For now it has only the <code>nginx</code> role: <code>oauth2proxy</code> (Microsoft login) joins in <a href="#e9-6">Step 9.6</a>, and the visits panel is the optional one in <a href="#e6-7">6.7</a>.',
        "cd ~/devops-lab-azure/ansible\ncat >> playbooks/site.yml <<'EOF'\n\n" + edge.rstrip() + "\nEOF\nansible-playbook playbooks/site.yml --syntax-check")],
     'ansible/roles/oauth2proxy/tasks/main.yml': [(
        'Agora ligue a role no play do EDGE (ela vai <b>antes</b> do nginx) e confira:',
        'Now plug the role into the EDGE play (it goes <b>before</b> nginx) and check:',
        "cd ~/devops-lab-azure/ansible\nsed -i 's/^    - nginx$/    - oauth2proxy\\n    - nginx/' playbooks/site.yml\ngrep -n -A6 'Proxy reverso' playbooks/site.yml\nansible-playbook playbooks/site.yml --syntax-check")],
     'ansible/roles/goaccess/tasks/main.yml': [(
        'Agora ligue a role no play do EDGE (depois do nginx) e acrescente o site <code>stats</code> na lista <code>sites</code>:',
        'Now plug the role into the EDGE play (after nginx) and add the <code>stats</code> site to the <code>sites</code> list:',
        "cd ~/devops-lab-azure/ansible\nsed -i 's/^    - nginx$/    - nginx\\n    - goaccess/' playbooks/site.yml\nsed -i \"/nome: dev-finops/a\\\\  - { nome: stats, dominio: stats.gobirudo.online, backend: '127.0.0.1:8090', entra: true }\" inventories/group_vars/all/vars.yml\ngrep -n 'nome: stats' inventories/group_vars/all/vars.yml\ngrep -n -A7 'Proxy reverso' playbooks/site.yml\nansible-playbook playbooks/site.yml --syntax-check")],
     'ansible/roles/backup/tasks/main.yml': [(
        'Agora acrescente o play do backup no fim do site.yml:',
        'Now append the backup play to the end of site.yml:',
        "cd ~/devops-lab-azure/ansible\ncat >> playbooks/site.yml <<'EOF'\n\n" + backup.rstrip() + "\nEOF\nansible-playbook playbooks/site.yml --syntax-check")],
    }
    return STAGE, EXTRA

def bloco(rel, txt):
    pasta = str(pathlib.PurePosixPath(rel).parent)
    alvo = '~/devops-lab-azure/' + rel
    pre = ('mkdir -p ~/devops-lab-azure/' + pasta + '\n') if pasta != '.' else ''
    return pre + "cat > " + alvo + " <<'EOF'\n" + txt.rstrip('\n') + "\nEOF\nwc -l " + alvo
