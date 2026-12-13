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
    edge = site[a:b].replace('    - goaccess\n', '')
    backup = site[b:]
    STAGE = {'ansible/playbooks/site.yml': site[:a].rstrip() + '\n'}
    EXTRA = {
     'ansible/roles/nginx/tasks/main.yml': [(
        'Agora acrescente o play do EDGE no site.yml. Ele usa a role <code>oauth2proxy</code> junto: crie também os 2 arquivos dela, que estão na <a href="#e9-6">Etapa 9.6</a>, antes de rodar a 6.5. (A role goaccess do lab antigo fica de fora no modo estudo.)',
        'Now append the EDGE play to site.yml. It uses the <code>oauth2proxy</code> role too: also create its 2 files, which are in <a href="#e9-6">Step 9.6</a>, before running 6.5. (The old lab\'s goaccess role is left out in study mode.)',
        "cd ~/devops-lab-azure/ansible\ncat >> playbooks/site.yml <<'EOF'\n\n" + edge.rstrip() + "\nEOF\nansible-playbook playbooks/site.yml --syntax-check")],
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
