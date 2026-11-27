# Correção do Haname para GitHub Pages

Este pacote corrige as referências dos arquivos HTML para carregar os scripts que estão na raiz do repositório, remove a referência ao inexistente `script.js` e inclui os arquivos visuais na pasta `assets/` usada pelas páginas.

## Como aplicar

1. Extraia o ZIP.
2. Copie todos os arquivos `.html` extraídos para a raiz do repositório `Haname`, substituindo os existentes.
3. Copie a pasta `assets/` extraída para a raiz do repositório.
4. Faça commit e push para a branch/pasta configurada no GitHub Pages (atualmente o site está publicado na raiz, pois a URL é `donizettigb.github.io/Haname/`).
5. Aguarde a publicação e recarregue com `Ctrl+F5`.

Os arquivos JavaScript, `style.css` e `jquery-3.7.1.min.js` continuam na raiz do repositório e não precisam ser movidos.

## Limitação importante

GitHub Pages hospeda arquivos estáticos e não executa PHP. O site pode usar armazenamento local do navegador, mas não terá dados compartilhados entre visitantes nem persistência em servidor via `store.php`. Não publique dados pessoais, de saúde ou credenciais reais neste repositório público.
