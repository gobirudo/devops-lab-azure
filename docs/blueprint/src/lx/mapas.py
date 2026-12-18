# Mapa de cada Parte: as pecas principais em ordem (vira o mini diagrama da Home
# e o diagrama do topo da Parte). Cada entrada: (lista PT, lista EN).
# A ultima peca marcada com * e "o que voce constroi aqui" (fica laranja).
MAPA = {
 'p0':  (['PC', 'chaves*', 'MobaXterm', 'Azure'], ['PC', 'keys*', 'MobaXterm', 'Azure']),
 'p1':  (['RG', 'VNet*', 'NSG*', 'peering', 'NAT'], ['RG', 'VNet*', 'NSG*', 'peering', 'NAT']),
 'p2':  (['Storage', 'VM*', 'IP fixo', 'Managed Identity'], ['Storage', 'VM*', 'fixed IP', 'Managed Identity']),
 'p3':  (['apt', 'swap', 'kit de diagnóstico*'], ['apt', 'swap', 'diagnostic kit*']),
 'p4':  (['pasta', 'staging', 'commit*', 'GitHub', 'PR*'], ['folder', 'staging', 'commit*', 'GitHub', 'PR*']),
 'p5':  (['inventário', 'playbook', 'roles*', 'vault', 'VMs'], ['inventory', 'playbook', 'roles*', 'vault', 'VMs']),
 'p6':  (['Navegador', 'DNS', 'Nginx*', 'Apache', 'MariaDB'], ['Browser', 'DNS', 'Nginx*', 'Apache', 'MariaDB']),
 'p7':  (['develop', 'roles', 'vars DEV', 'VMs DEV*'], ['develop', 'roles', 'DEV vars', 'DEV VMs*']),
 'p8':  (['git push', 'validar', 'simular', 'deploy*', 'fumaça'], ['git push', 'validate', 'simulate', 'deploy*', 'smoke']),
 'p9':  (['Navegador', 'Nginx', 'oauth2-proxy*', 'Entra ID', 'app'], ['Browser', 'Nginx', 'oauth2-proxy*', 'Entra ID', 'app']),
 'p10': (['banco', 'dump', 'Blob*', 'restore*', 'RTO'], ['database', 'dump', 'Blob*', 'restore*', 'RTO']),
 'p11': (['rede', 'acesso', 'borda', 'dados', 'auditoria*'], ['network', 'access', 'edge', 'data', 'audit*']),
 'p12': (['Hyper-V', 'Docker*', 'compose*', 'backup', 'offline'], ['Hyper-V', 'Docker*', 'compose*', 'backup', 'offline']),
 'p13': (['conferir', 'destruir*', 'refazer*', 'contar'], ['check', 'destroy*', 'rebuild*', 'tell']),
 'px1': (['Navegador', 'Entra', 'Guacamole*', 'Windows'], ['Browser', 'Entra', 'Guacamole*', 'Windows']),
 'px2': (['subnet A', 'deny', 'subnet B', 'SecOps*'], ['subnet A', 'deny', 'subnet B', 'SecOps*']),
 'px3': (['VMs', 'App Service*', 'Azure SQL*', 'auto-pause', 'US$ 0'], ['VMs', 'App Service*', 'Azure SQL*', 'auto-pause', 'US$ 0']),
 'pd': (['quebrar', 'sintoma*', 'dicas', 'diagnóstico*', 'conserto', 'lição'], ['break', 'symptom*', 'hints', 'diagnosis*', 'fix', 'lesson']),
}

# Trilhas por vaga: quais Partes caem em cada uma (as outras ficam apagadas, nunca somem).
TRILHAS = {
 'devops':   ['p0', 'p1', 'p2', 'p3', 'p4', 'p5', 'p6', 'p7', 'p8', 'p10', 'p12', 'p13', 'px3', 'pd'],
 'sysadmin': ['p0', 'p1', 'p2', 'p3', 'p5', 'p6', 'p9', 'p10', 'p11', 'p13', 'px1', 'px2', 'pd'],
 'cloud':    ['p0', 'p1', 'p2', 'p6', 'p9', 'p10', 'p11', 'p13', 'px1', 'px3', 'pd'],
}
