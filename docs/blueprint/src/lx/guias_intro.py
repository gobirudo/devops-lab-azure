# =====================================================
# guias_intro.py - "Como pensar" no topo de cada guia (PT e EN)
# e as secoes novas: guia Git e Glossario.
# HTML simples. O build poe o intro logo depois do paragrafo de
# abertura do guia, antes dos cartoes de comando.
# =====================================================

INTRO = {}
SEC = {}

INTRO['g-linux'] = ('''
<details class="gi" open><summary>Como pensar o Linux deste lab (leia uma vez)</summary><div>
<h4>1. Tudo é pasta, e cada pasta tem um dono de assunto</h4>
<table class="stack"><thead><tr><th>Pasta</th><th>O que guarda</th><th>No lab</th></tr></thead><tbody>
<tr><td><code>/etc</code></td><td>Configurações (o "Painel de Controle" em texto)</td><td><code>/etc/nginx/sites-available</code>, <code>/etc/apache2</code>, <code>/etc/gobirudo-games/db.php</code></td></tr>
<tr><td><code>/var/log</code></td><td>Logs: o que cada serviço anotou</td><td><code>/var/log/nginx/error.log</code>, <code>/var/log/apache2/error.log</code></td></tr>
<tr><td><code>/var/www</code></td><td>Os sites</td><td><code>/var/www/dashgamer</code>, <code>/var/www/finops</code></td></tr>
<tr><td><code>/home/labadmin</code> (<code>~</code>)</td><td>Sua pasta pessoal</td><td><code>~/devops-lab-azure</code>, <code>~/.ssh</code>, <code>~/.vault_pass</code></td></tr>
<tr><td><code>/tmp</code></td><td>Rascunho, some no reboot</td><td>Onde o scp deixa arquivos antes do <code>sudo cp</code></td></tr>
</tbody></table>
<h4>2. Quem é quem</h4>
<p>Você entra como <b>labadmin</b>. Para mexer em <code>/etc</code> ou ligar serviço, põe <b>sudo</b> na frente (vira root só naquele comando). Os serviços rodam com usuários próprios: <b>www-data</b> (Apache/PHP), <b>mysql</b> (MariaDB), <b>jenkins</b>. Permissão <code>rwx</code> = ler, escrever, executar, para dono / grupo / resto. No lab o código é do <b>root</b> e o <b>www-data</b> só lê.</p>
<h4>3. Os serviços de cada VM</h4>
<table class="stack"><thead><tr><th>VM</th><th>Serviços</th><th>Porta</th></tr></thead><tbody>
<tr><td>SRV-MGMT</td><td>ssh, jenkins</td><td>22, 8080 (só por túnel)</td></tr>
<tr><td>SRV-EDGE</td><td>nginx, oauth2-proxy, fail2ban</td><td>80, 443</td></tr>
<tr><td>SRV-APP</td><td>apache2, php8.3-fpm</td><td>80</td></tr>
<tr><td>SRV-DB</td><td>mariadb, cron (backup 23h)</td><td>3306</td></tr>
</tbody></table>
<h4>4. Roteiro "deu pau" (sempre na mesma ordem)</h4>
<ol>
<li><b>Está rodando?</b> <code>systemctl status NOME</code></li>
<li><b>O que ele disse?</b> <code>journalctl -u NOME -n 50 --no-pager</code> e o <code>error.log</code> do serviço</li>
<li><b>A config está válida?</b> <code>sudo nginx -t</code> · <code>sudo apache2ctl configtest</code></li>
<li><b>Está escutando a porta?</b> <code>sudo ss -tlnp | grep PORTA</code></li>
<li><b>A rede chega?</b> <code>nc -zv -w3 IP PORTA</code>: <i>refused</i> = chegou e ninguém atende; <i>timed out</i> = algo no caminho (NSG) bloqueou</li>
</ol>
<p>Esses 5 passos resolvem quase todo chamado. Os cartões abaixo explicam cada comando com as opções que o lab usa.</p>
</div></details>''', '''
<details class="gi" open><summary>How to think about this lab's Linux (read once)</summary><div>
<h4>1. Everything is a folder, and each folder owns a topic</h4>
<table class="stack"><thead><tr><th>Folder</th><th>What it holds</th><th>In the lab</th></tr></thead><tbody>
<tr><td><code>/etc</code></td><td>Settings (the "Control Panel" as text)</td><td><code>/etc/nginx/sites-available</code>, <code>/etc/apache2</code>, <code>/etc/gobirudo-games/db.php</code></td></tr>
<tr><td><code>/var/log</code></td><td>Logs: what each service wrote down</td><td><code>/var/log/nginx/error.log</code>, <code>/var/log/apache2/error.log</code></td></tr>
<tr><td><code>/var/www</code></td><td>The sites</td><td><code>/var/www/dashgamer</code>, <code>/var/www/finops</code></td></tr>
<tr><td><code>/home/labadmin</code> (<code>~</code>)</td><td>Your home folder</td><td><code>~/devops-lab-azure</code>, <code>~/.ssh</code>, <code>~/.vault_pass</code></td></tr>
<tr><td><code>/tmp</code></td><td>Scratch, gone after reboot</td><td>Where scp drops files before <code>sudo cp</code></td></tr>
</tbody></table>
<h4>2. Who is who</h4>
<p>You log in as <b>labadmin</b>. To touch <code>/etc</code> or start a service, put <b>sudo</b> in front (root for that one command only). Services run as their own users: <b>www-data</b> (Apache/PHP), <b>mysql</b> (MariaDB), <b>jenkins</b>. Permission <code>rwx</code> = read, write, execute, for owner / group / others. In the lab the code belongs to <b>root</b> and <b>www-data</b> only reads it.</p>
<h4>3. The services on each VM</h4>
<table class="stack"><thead><tr><th>VM</th><th>Services</th><th>Port</th></tr></thead><tbody>
<tr><td>SRV-MGMT</td><td>ssh, jenkins</td><td>22, 8080 (tunnel only)</td></tr>
<tr><td>SRV-EDGE</td><td>nginx, oauth2-proxy, fail2ban</td><td>80, 443</td></tr>
<tr><td>SRV-APP</td><td>apache2, php8.3-fpm</td><td>80</td></tr>
<tr><td>SRV-DB</td><td>mariadb, cron (11 pm backup)</td><td>3306</td></tr>
</tbody></table>
<h4>4. The "it broke" routine (always in this order)</h4>
<ol>
<li><b>Is it running?</b> <code>systemctl status NAME</code></li>
<li><b>What did it say?</b> <code>journalctl -u NAME -n 50 --no-pager</code> and the service's <code>error.log</code></li>
<li><b>Is the config valid?</b> <code>sudo nginx -t</code> · <code>sudo apache2ctl configtest</code></li>
<li><b>Is it listening on the port?</b> <code>sudo ss -tlnp | grep PORT</code></li>
<li><b>Does the network get there?</b> <code>nc -zv -w3 IP PORT</code>: <i>refused</i> = it arrived and nobody answers; <i>timed out</i> = something on the way (NSG) blocked it</li>
</ol>
<p>These 5 steps solve almost every ticket. The cards below explain each command with the options the lab uses.</p>
</div></details>''')

INTRO['g-ansible'] = ('''
<details class="gi" open><summary>Como o Ansible pensa neste lab (leia uma vez)</summary><div>
<h4>1. O que acontece quando você roda <code>ansible-playbook playbooks/site.yml --limit dev</code></h4>
<ol>
<li>Lê o <code>ansible.cfg</code> da pasta onde você está (por isso <b>sempre</b> rode de <code>~/devops-lab-azure/ansible</code>).</li>
<li>Abre o <b>inventário</b> (<code>inventories/hosts.ini</code>) e separa as máquinas do grupo <code>dev</code>.</li>
<li>Carrega as <b>variáveis</b>: <code>group_vars/all</code>, depois <code>group_vars/dev</code>, e abre o <b>cofre</b> com <code>~/.vault_pass</code>.</li>
<li>Lê o <code>site.yml</code>: para cada bloco <code>hosts:</code>, aplica as <b>roles</b> na ordem.</li>
<li>Cada <b>task</b> entra por SSH, confere o estado e só muda o que está diferente (<b>ok</b> = já estava certo, <b>changed</b> = mudou).</li>
<li>No fim, roda os <b>handlers</b> avisados (ex.: reiniciar o Apache) e mostra o <b>PLAY RECAP</b>.</li>
</ol>
<h4>2. Ponte com o Intune</h4>
<table class="stack"><thead><tr><th>Ansible</th><th>Intune</th><th>No lab</th></tr></thead><tbody>
<tr><td>inventário + grupos</td><td>grupos de dispositivos</td><td><code>[dev_web]</code>, <code>[prd_db]</code>, <code>[edge]</code></td></tr>
<tr><td>role</td><td>política / perfil de configuração</td><td>common, nginx, web, mariadb, backup</td></tr>
<tr><td><code>hosts:</code> no playbook</td><td>atribuição da política a um grupo</td><td><code>hosts: web</code> recebe a role web</td></tr>
<tr><td>rodar de novo</td><td>o sync que corrige o drift</td><td>mexeu na mão, o playbook devolve</td></tr>
<tr><td>vault</td><td>segredo guardado no Intune</td><td>senhas do banco, client secret</td></tr>
</tbody></table>
<h4>3. Como ler o PLAY RECAP</h4>
<p><code>ok</code> = conferiu e estava certo · <code>changed</code> = mudou algo · <code>failed</code> = deu erro (leia a task em vermelho logo acima) · <code>unreachable</code> = nem conseguiu entrar (VM desligada, chave, NSG). Na 2a rodada, <code>changed=0</code> prova a idempotência.</p>
<h4>4. Regras de ouro</h4>
<ul>
<li>Antes de mexer em produção: <code>--check --diff</code> (simula e mostra o que mudaria).</li>
<li>Arquivo que diz "Gerenciado pelo Ansible" nunca se edita na mão: mude a role e rode.</li>
<li>Teste no <code>dev</code> primeiro; produção só pelo merge na main (o Jenkins roda).</li>
<li>Senha nunca em texto aberto no repo: <code>ansible-vault edit</code>.</li>
</ul>
</div></details>''', '''
<details class="gi" open><summary>How Ansible thinks in this lab (read once)</summary><div>
<h4>1. What happens when you run <code>ansible-playbook playbooks/site.yml --limit dev</code></h4>
<ol>
<li>It reads the <code>ansible.cfg</code> in the folder you are in (that is why you <b>always</b> run from <code>~/devops-lab-azure/ansible</code>).</li>
<li>It opens the <b>inventory</b> (<code>inventories/hosts.ini</code>) and picks the machines in the <code>dev</code> group.</li>
<li>It loads the <b>variables</b>: <code>group_vars/all</code>, then <code>group_vars/dev</code>, and opens the <b>vault</b> with <code>~/.vault_pass</code>.</li>
<li>It reads <code>site.yml</code>: for each <code>hosts:</code> block, it applies the <b>roles</b> in order.</li>
<li>Each <b>task</b> goes in over SSH, checks the state and only changes what differs (<b>ok</b> = already right, <b>changed</b> = it changed).</li>
<li>At the end, it runs the notified <b>handlers</b> (e.g. restart Apache) and prints the <b>PLAY RECAP</b>.</li>
</ol>
<h4>2. Bridge from Intune</h4>
<table class="stack"><thead><tr><th>Ansible</th><th>Intune</th><th>In the lab</th></tr></thead><tbody>
<tr><td>inventory + groups</td><td>device groups</td><td><code>[dev_web]</code>, <code>[prd_db]</code>, <code>[edge]</code></td></tr>
<tr><td>role</td><td>policy / configuration profile</td><td>common, nginx, web, mariadb, backup</td></tr>
<tr><td><code>hosts:</code> in the playbook</td><td>assigning the policy to a group</td><td><code>hosts: web</code> gets the web role</td></tr>
<tr><td>running again</td><td>the sync that fixes drift</td><td>edit by hand, the playbook puts it back</td></tr>
<tr><td>vault</td><td>a secret stored in Intune</td><td>database passwords, client secret</td></tr>
</tbody></table>
<h4>3. How to read the PLAY RECAP</h4>
<p><code>ok</code> = checked and it was right · <code>changed</code> = it changed something · <code>failed</code> = error (read the red task just above) · <code>unreachable</code> = could not even get in (VM off, key, NSG). On the 2nd run, <code>changed=0</code> proves idempotence.</p>
<h4>4. Golden rules</h4>
<ul>
<li>Before touching production: <code>--check --diff</code> (simulates and shows what would change).</li>
<li>A file saying "Managed by Ansible" is never edited by hand: change the role and run.</li>
<li>Test on <code>dev</code> first; production only through the merge into main (Jenkins runs it).</li>
<li>Never a plain-text password in the repo: <code>ansible-vault edit</code>.</li>
</ul>
</div></details>''')

INTRO['g-docker'] = ('''
<details class="gi" open><summary>Como pensar o Docker deste lab (leia uma vez)</summary><div>
<h4>1. As 5 peças</h4>
<table class="stack"><thead><tr><th>Peça</th><th>O que é</th><th>Analogia</th></tr></thead><tbody>
<tr><td>imagem</td><td>O molde só leitura (sistema + programa + dependências)</td><td>A forma do bolo</td></tr>
<tr><td>container</td><td>A imagem rodando. Pode apagar e criar outro igual</td><td>O bolo</td></tr>
<tr><td>volume</td><td>Pasta fora do container: os dados ficam quando o container some</td><td>A geladeira onde o bolo fica guardado</td></tr>
<tr><td>rede</td><td>Os containers se acham pelo NOME do serviço (<code>db</code>, <code>web</code>)</td><td>Ramal interno</td></tr>
<tr><td>compose</td><td>Um arquivo que descreve todos juntos</td><td>A receita da festa inteira</td></tr>
</tbody></table>
<h4>2. No lab (Parte 12: finops local)</h4>
<p>Três serviços no <code>docker-compose.yml</code>: <b>caddy</b> (a porta da frente, como o Nginx), <b>web</b> (PHP + Apache com o código do repo) e <b>db</b> (MariaDB com volume). Mesmo desenho da nuvem: frente, cozinha, despensa. Só que numa VM só.</p>
<h4>3. O ciclo de todo dia</h4>
<ol>
<li><code>docker compose up -d</code>: sobe (ou recria só o que mudou).</li>
<li><code>docker compose ps</code>: todos <i>running</i>/<i>healthy</i>?</li>
<li><code>docker compose logs -f web</code>: o que o serviço está dizendo (Ctrl+C sai).</li>
<li><code>docker compose exec db mariadb</code>: entrar dentro de um container.</li>
<li><code>docker compose down</code>: para e remove os containers. Os volumes ficam.</li>
</ol>
<p class="er">Cuidado: <code>docker compose down -v</code> apaga os VOLUMES = apaga o banco. Só com backup na mão.</p>
<h4>4. Roteiro "deu pau"</h4>
<p><code>ps</code> (está de pé?) → <code>logs</code> (o que disse?) → <code>exec</code> (entrar e testar de dentro) → conferir o <code>docker-compose.yml</code> (porta, volume, variável). Mesma lógica do Linux, só que por container.</p>
</div></details>''', '''
<details class="gi" open><summary>How to think about this lab's Docker (read once)</summary><div>
<h4>1. The 5 pieces</h4>
<table class="stack"><thead><tr><th>Piece</th><th>What it is</th><th>Analogy</th></tr></thead><tbody>
<tr><td>image</td><td>The read-only mold (system + program + dependencies)</td><td>The cake tin</td></tr>
<tr><td>container</td><td>The image running. Delete it and create an identical one</td><td>The cake</td></tr>
<tr><td>volume</td><td>A folder outside the container: data stays when the container goes</td><td>The fridge where the cake is kept</td></tr>
<tr><td>network</td><td>Containers find each other by the service NAME (<code>db</code>, <code>web</code>)</td><td>Internal phone extension</td></tr>
<tr><td>compose</td><td>One file describing all of them together</td><td>The recipe for the whole party</td></tr>
</tbody></table>
<h4>2. In the lab (Part 12: local finops)</h4>
<p>Three services in <code>docker-compose.yml</code>: <b>caddy</b> (the front door, like Nginx), <b>web</b> (PHP + Apache with the repo code) and <b>db</b> (MariaDB with a volume). Same design as the cloud: front, kitchen, pantry. Just on one VM.</p>
<h4>3. The daily cycle</h4>
<ol>
<li><code>docker compose up -d</code>: starts (or recreates only what changed).</li>
<li><code>docker compose ps</code>: all <i>running</i>/<i>healthy</i>?</li>
<li><code>docker compose logs -f web</code>: what the service is saying (Ctrl+C exits).</li>
<li><code>docker compose exec db mariadb</code>: get inside a container.</li>
<li><code>docker compose down</code>: stops and removes the containers. Volumes stay.</li>
</ol>
<p class="er">Careful: <code>docker compose down -v</code> deletes the VOLUMES = deletes the database. Only with a backup at hand.</p>
<h4>4. The "it broke" routine</h4>
<p><code>ps</code> (is it up?) → <code>logs</code> (what did it say?) → <code>exec</code> (get in and test from inside) → check <code>docker-compose.yml</code> (port, volume, variable). Same logic as Linux, per container.</p>
</div></details>''')

SEC['g-git'] = (('Git', 'Git para administradores',
 'Os comandos do Git usados no lab, do dia a dia até desfazer erro. O repo é o cartório: tudo que vai para os servidores passa por ele.',
 '''
<details class="gi" open><summary>Como o Git pensa neste lab (leia uma vez)</summary><div>
<h4>1. Os 4 lugares onde uma mudança mora</h4>
<div class="gflow"><i>pasta (você edita)</i><b>git add →</b><i>staging (separado)</i><b>git commit →</b><i>repo local (registrado)</i><b>git push →</b><i class="on">GitHub (central)</i></div>
<p><code>git status</code> diz em qual lugar cada arquivo está: vermelho = só na pasta; verde = no staging; "ahead of origin" = commit que ainda não foi para o GitHub.</p>
<h4>2. O caminho de uma mudança até produção</h4>
<ol>
<li><code>git switch develop</code> e <code>git pull</code> (comece sempre atualizado).</li>
<li>Edite, <code>git status</code>, <code>git add</code>, <code>git commit -m "o que e por que"</code>, <code>git push</code>.</li>
<li>O Jenkins vê a develop e publica no <b>DEV</b>. Confira o site do DEV.</li>
<li>No GitHub: PR <b>develop → main</b>. O merge é a aprovação.</li>
<li>O Jenkins vê a main e publica em <b>PRD</b>.</li>
</ol>
<h4>3. "Quero desfazer..." (tabela de socorro)</h4>
<table class="stack"><thead><tr><th>Situação</th><th>Comando</th></tr></thead><tbody>
<tr><td>Mudei um arquivo e quero jogar fora (sem commit)</td><td><code>git restore ARQUIVO</code></td></tr>
<tr><td>Dei add sem querer</td><td><code>git restore --staged ARQUIVO</code></td></tr>
<tr><td>Commit errado, ainda NÃO dei push</td><td><code>git reset --soft HEAD~1</code> (volta o commit, mantém a mudança)</td></tr>
<tr><td>Commit errado que JÁ foi para o GitHub</td><td><code>git revert --no-edit HASH</code> e push (seguro, não reescreve)</td></tr>
<tr><td>Quero guardar a mudança e trocar de branch</td><td><code>git stash</code> … <code>git stash pop</code></td></tr>
<tr><td>Fiz besteira e perdi um commit</td><td><code>git reflog</code> mostra tudo que o HEAD já foi</td></tr>
</tbody></table>
<p class="er">Nunca <code>git push --force</code> na develop ou na main. E senha commitada = trocar a senha primeiro, limpar o repo depois.</p>
</div></details>'''),
 ('Git', 'Git for administrators',
 'The Git commands used in the lab, from day to day to undoing mistakes. The repo is the registry: everything that goes to the servers passes through it.',
 '''
<details class="gi" open><summary>How Git thinks in this lab (read once)</summary><div>
<h4>1. The 4 places a change lives</h4>
<div class="gflow"><i>folder (you edit)</i><b>git add →</b><i>staging (set aside)</i><b>git commit →</b><i>local repo (recorded)</i><b>git push →</b><i class="on">GitHub (central)</i></div>
<p><code>git status</code> tells you where each file is: red = only in the folder; green = in staging; "ahead of origin" = a commit not on GitHub yet.</p>
<h4>2. The path of a change to production</h4>
<ol>
<li><code>git switch develop</code> and <code>git pull</code> (always start up to date).</li>
<li>Edit, <code>git status</code>, <code>git add</code>, <code>git commit -m "what and why"</code>, <code>git push</code>.</li>
<li>Jenkins sees develop and ships to <b>DEV</b>. Check the DEV site.</li>
<li>On GitHub: PR <b>develop → main</b>. The merge is the approval.</li>
<li>Jenkins sees main and ships to <b>PRD</b>.</li>
</ol>
<h4>3. "I want to undo..." (rescue table)</h4>
<table class="stack"><thead><tr><th>Situation</th><th>Command</th></tr></thead><tbody>
<tr><td>I changed a file and want to throw it away (no commit)</td><td><code>git restore FILE</code></td></tr>
<tr><td>I ran add by mistake</td><td><code>git restore --staged FILE</code></td></tr>
<tr><td>Wrong commit, NOT pushed yet</td><td><code>git reset --soft HEAD~1</code> (undoes the commit, keeps the change)</td></tr>
<tr><td>Wrong commit ALREADY on GitHub</td><td><code>git revert --no-edit HASH</code> and push (safe, no rewrite)</td></tr>
<tr><td>Keep my change and switch branch</td><td><code>git stash</code> … <code>git stash pop</code></td></tr>
<tr><td>I messed up and lost a commit</td><td><code>git reflog</code> shows everywhere HEAD has been</td></tr>
</tbody></table>
<p class="er">Never <code>git push --force</code> on develop or main. And a committed password = change the password first, clean the repo after.</p>
</div></details>'''))

SEC['g-glos'] = (('Glossário', 'Glossário do lab',
 'Toda palavra difícil do blueprint, explicada do jeito do lab. Nas etapas, a palavra aparece com <span class="gl">sublinhado pontilhado</span>: passe o mouse (ou toque) para ver o balão.', ''),
 ('Glossary', 'Lab glossary',
 'Every hard word in the blueprint, explained the lab\'s way. In the steps, the word has a <span class="gl">dotted underline</span>: hover (or tap) to see the balloon.', ''))
