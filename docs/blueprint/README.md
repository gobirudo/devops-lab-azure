# Blueprint DevOps (guia interativo)

`index.html` e o guia completo do lab, em uma pagina so (sem build, sem dependencia
alem da fonte do Google). Abre direto no navegador ou publicado em
https://blueprint.gobirudo.online (vhost estatico no SRV-EDGE).

- Etapas recolhiveis, progresso salvo no navegador, busca e botao Voltar.
- Cada etapa tem o painel "Deu pau?" com sintoma, causa, diagnostico e correcao.
- Botao "Revisar" em cada etapa: marca em amarelo para voltar depois (lista no topo e no indice).
- Botao "Entender" em cada bloco de comando: gaveta lateral explicando linha por linha
  cada comando e opcao, com link para os guias de referencia Linux, Ansible e Docker
  (fim da pagina, botao "Guias" no topo).
- Painel "Meu lab": troca os nomes do guia (repo, VMs, IPs, RGs, dominio...) pelos do seu lab em
  todos os comandos, textos e no Copiar. Salvo so no navegador.
- Botao PT/EN no topo: `en/index.html` e a versao em ingles (todas as Partes, gaveta Entender,
  guias, Meu lab, Revisar). A escolha fica salva no navegador. Comandos e numeracao iguais nas duas.
  Ao publicar no EDGE, copiar tambem a pasta `en/`.
- Botao Baixar: salva a pagina num HTML unico que funciona offline no PC.
- Fonte em `src/` (partes, dicionario, build). Para mudar o guia: edite la e rode `src/build.sh`
  (detalhes em `src/README.md`). Nunca edite o `index.html` gerado direto.
- Todos os segredos do guia sao FALSOS. Nada real vive neste arquivo.
