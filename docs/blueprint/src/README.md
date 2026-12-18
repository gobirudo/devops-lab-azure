# Fonte do blueprint

Daqui sai a pagina `docs/blueprint/index.html` (PT) e `docs/blueprint/en/index.html` (EN).
Edite os arquivos desta pasta e rode o build; nunca edite o `index.html` gerado direto.

## Versao (regra)

A versao aparece no topo (PT e EN), no titulo da aba e no nome do arquivo do botao Baixar. Ela mora no arquivo `VERSION`.
**Todo PR que muda o blueprint sobe a versao**: 13.1 -> 13.2 -> 13.3 ... (`echo 13.2 > VERSION` e `./build.sh`).
Assim da para saber, olhando o site, se a publicacao pegou mesmo.

## Gerar a pagina

```bash
cd ~/devops-lab-azure/docs/blueprint/src
./build.sh
```

Precisa so de `python3` (nenhum pacote extra). Saida esperada: `pt 39xxxx` e `en 39xxxx`.
Se aparecer `UI EN nao encontrado`, um texto da interface mudou em PT e falta o par em `lx/ui_en.py`.

## O que e cada coisa

| Caminho | O que guarda |
|---|---|
| `parts/NN.html` | Cada Parte do guia em PT (00 = Parte 0 ... 13; 14, 15 e 16 = extras; 16 = modernizacao PaaS) |
| `parts-en/NN.html` | A mesma Parte em ingles. Se faltar, a pagina EN usa a PT com um aviso |
| `head.html`, `tail.html` | Topo (CSS, barra de botoes, regua) e fim (JavaScript da pagina) |
| `lx/dict.py` | Dicionario do botao "Entender": comandos, opcoes, analogias, erro comum |
| `lx/dict_en.py` | Os mesmos verbetes em ingles |
| `lx/ui_en.py` | Pares texto PT -> EN da interface (botoes, avisos, guias) |
| `lx/lx.js`, `lx/lx.css`, `lx/guias.html` | Gaveta Entender, painel Meu lab e os guias Linux/Ansible/Docker |
| `lx/mapas.py` | Mapa (diagrama) de cada Parte, usado na Home e no topo da Parte, e as trilhas DevOps/SysAdmin/Cloud |
| `lx/quiz.py` | Quiz de multipla escolha de cada Parte (PT e EN). O build embaralha as opcoes |
| `lx/desafios.py` | Desafios "Quebre e conserte" (viram a Parte opcional Desafios, so no DEV) |
| `lx/qz.js` | Desenha o mapa da Parte, o quiz e o status de quiz/desafios na Home |
| `lx/glossario.py` | Termos do glossario (balao ao passar o mouse e o guia Glossario) |
| `lx/crianca.py` | Caixas "Explica como se eu tivesse 10 anos", por etapa |
| `lx/guias_intro.py` | "Como pensar" no topo dos guias e as secoes Git e Glossario |
| `lx/gl.js` | Desenha o balao do glossario e as caixas da crianca |
| `arquivos/` | Copia dos arquivos do repo mostrada nos quadros "Arquivo completo" (chaves e IDs FALSOS) |
| `tools/build.py` | Monta tudo num HTML unico |
| `tools/sync_src.sh` | Atualiza `arquivos/` a partir do repo, trocando segredos por FALSOS |

## Receitas

- **Mudar um passo:** edite `parts/NN.html` (e `parts-en/NN.html`), rode `./build.sh`.
- **Pergunta nova no quiz:** mais uma linha `Q(...)` na Parte em `lx/quiz.py`.
- **Termo novo no glossario:** mais um `T(...)` em `lx/glossario.py`.
- **Caixa "10 anos" nova:** mais uma linha em `lx/crianca.py` com o id da etapa.
- **Desafio novo:** mais um `dict(...)` em `lx/desafios.py` (so quebrar o DEV ou o repo local).
- **Explicar um comando novo no Entender:** acrescente a entrada em `lx/dict.py` (e em `lx/dict_en.py`).
- **Mudou uma role, o inventario ou o Jenkinsfile:** rode `tools/sync_src.sh` e depois `./build.sh`.
- **Conferir antes do commit que nao vazou segredo:**
  `grep -rnE 'ssh-ed25519 AAAAC3NzaC1|[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}' arquivos ../index.html ../en/index.html`
  (nao pode aparecer nada).
- **Publicar:** commit + PR para a develop. Com o Cloudflare Pages ligado (Etapa 13.2: output `docs/blueprint`, branch `main`), o site muda quando o PR develop → main for mergeado. Sem ele: copie `index.html` e a pasta `en/` para o EDGE.

## Usar offline

Na pagina publicada, botao **Baixar** (EN: **Download**): salva um HTML unico que abre sem internet.
O progresso, o Revisar e o Meu lab ficam salvos no navegador, separados por arquivo.
