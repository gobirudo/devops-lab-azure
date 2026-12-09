-- Ordem manual das linhas (setinhas sobe/desce na tela), igual arrastar no Excel.
-- IF NOT EXISTS = so cria na primeira vez (o site.yml roda este arquivo sempre).
-- 0 = ainda nao foi reordenado (ai vale a ordem antiga: data / id)
ALTER TABLE lancamentos  ADD COLUMN IF NOT EXISTS ordem INT NOT NULL DEFAULT 0;
ALTER TABLE itens_cartao ADD COLUMN IF NOT EXISTS ordem INT NOT NULL DEFAULT 0;
