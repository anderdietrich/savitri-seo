# savitri-seo — Estado do desenvolvimento

Plugin de SEO para savitribc.com.br. Quarto item do menu Savitri.
Plano completo em `artifacts/plano-plugin-seo.pdf`.

**Última atualização:** 28/11/2026 09:10
**Versão atual:** **0.10.0 no workspace** — o site está em **HTTP 500 (FORA DO AR)** desde 09:07 por erro meu
**Status:** 🔴 **INCIDENTE ABERTO** — `includes/class-sv-seo-gsc.php` foi sobrescrito em produção com um conteúdo inválido. Recuperação depende do Anderson (o Bridge mora dentro do WordPress e caiu junto).
**Testes:** 715 asserções, 0 falhas (no workspace, após sincronizar com o servidor)

---

## Decisões já tomadas (Anderson delegou; não perguntar de novo)

| Questão | Decisão | Motivo |
|---|---|---|
| Schema da empresa | **`Organization` + `ProfessionalService`**, sem endereço | Não há endereço público confirmado; `LocalBusiness` exige endereço real. Fácil de ampliar depois. |
| Search Console (Fase 4) | **Fica por último**; precisa de projeto no Google Cloud | Depende do Anderson. Sigo sem ela até o fim. |
| llms.txt | **O plugin assume**; desligar o do Elementor | Dois donos se sobrescrevem. Um só, no controle dele. |
| Títulos com "Copy" | **Corrigir junto da Fase 1** | São 5 edições de título (IDs 123, 129, 132, 139, 147). |
| Nome/slug do plugin | `savitri-seo`, prefixo `_svseo_` | Consistente com Leads/Access/Bridge. |
| Idioma | Só pt-BR. Sem i18n, sem multilíngue. | Site é pt-BR. Textos direto em português. |
| Escopo negativo | Sem monitor de posição, sem otimização de velocidade, sem geração por IA, sem WooCommerce | Já justificado no plano. Não construir. |

---

## Regras invioláveis (violá-las já derrubou o site antes)

1. **Ordem de upload**: primeiro TODAS as dependências novas (`includes/`, `assets/`), o arquivo principal **por último**, conferindo HTTP 200 do site entre cada envio.
2. **Nunca** apagar arquivo do plugin no servidor. **Nunca** sobrescrever regra do Savitri Access.
3. Testar sempre com `&r=$RANDOM` (o LiteSpeed cacheia 404 de `/wp-json/`).
4. `index` é o **padrão**. Nenhuma configuração padrão pode colocar página em noindex.
5. Schema JSON-LD validado contra a propriedade documentada pelo Google, não contra "parece certo".
6. Não instalar nada que exija licença ou serviço externo pago.

---

## Arquitetura

```
work/savitri-seo/
  savitri-seo.php                    bootstrap, constantes, ativação
  includes/
    class-sv-seo-menu.php            menu pai Savitri + ícone
    class-sv-seo-settings.php        sv_seo_settings, sv_seo_org
    class-sv-seo-meta.php            postmeta (título, desc, foco, robots, canonical, og_image)
    class-sv-seo-head.php            wp_head: title, description, og, twitter, canonical, robots
    class-sv-seo-schema.php          JSON-LD @graph
    class-sv-seo-sitemap.php         sitemap próprio
    class-sv-seo-redirects.php       tabela + template_redirect
    class-sv-seo-404.php             monitor de 404
    class-sv-seo-analysis.php        nota on-page + legibilidade
    class-sv-seo-links.php           links internos e órfãs
    class-sv-seo-admin.php           telas do painel + metabox
  assets/
    admin.css                        escopo .sv-app, igual aos outros plugins
    img/savitri.svg                  copiado de work/savitri-leads/assets/img/
    img/savitri.png
  tests/run.php                      stubs, sem WordPress
  build.sh
  README.md / readme.txt
```

**Dados:**
- postmeta: `_svseo_title`, `_svseo_desc`, `_svseo_focus`, `_svseo_robots`, `_svseo_canonical`, `_svseo_og_image`
- options: `sv_seo_settings` (templates por tipo), `sv_seo_org` (dados da empresa)
- tabelas: `wp_sv_seo_redirects`, `wp_sv_seo_404`

**Pontos de encaixe:**
- título → `pre_get_document_title`
- description/og → `wp_head` prio 1
- canonical → remover `rel_canonical` do core, imprimir o próprio
- robots → filtro `wp_robots`
- schema → `wp_head` prio 20, um único `@graph`
- redirect → `template_redirect` prio 1
- purga → `do_action('litespeed_purge_post', $id)`

---

## Tarefas

### Fase 0 — Esqueleto ✅ CONCLUÍDA
- [x] 0.1 Estrutura de pastas + `savitri-seo.php` (constantes, versão, require dos includes, ativação)
- [x] 0.2 `class-sv-seo-menu.php`: registra o pai `savitri` (colaborativo) + ícone da logo
- [x] 0.3 `tests/run.php`: stubs de WP e testes passando (113 asserções)
- [x] 0.4 `build.sh`, `.gitignore`, `readme.txt`
- [x] 0.5 Instalado e ATIVO no site (ordem correta: assets → includes → principal)

**Feito também na Fase 1, antecipado:**
- [x] 1.1 `class-sv-seo-settings.php` com `sv_seo_settings` + `sv_seo_org`
- [x] 1.2 `class-sv-seo-meta.php` (metabox, nonce, sanitização, purge do LiteSpeed)
- [x] 1.3 `class-sv-seo-head.php` (title, description, canonical, robots, og/twitter)
- [x] 1.4 `class-sv-seo-schema.php` (`@graph` com 6 tipos, `@id` únicos e referências válidas)

**Terceira rodada de bugs (revisão da Evy em produção, 23:53):**
- **GRAVE — canonical do blog apontava para a home.** `/blog-list/` e `/blog-list/page/2/` saíam com canonical `https://savitribc.com.br/`, porque a página de posts não é `is_singular()` e caía no fallback da home. Risco real de desindexar o blog inteiro. Corrigido com `is_home() && ! is_front_page()` + preservação da paginação.
- `og:image` ausente em 100% do site: `imagem_social()` caía em `$org['logo']` vazio. Agora o último recurso é `get_site_icon_url(512)` (mesma imagem que o schema já usa).
- Descrição colando blocos sem separador ("finanças e M&A Prepara-se para o futuro"): `wp_strip_all_tags` sem espaço. Agora fecha de bloco (`</p>`, `</h1>`, `<br>`, `</li>`…) vira espaço antes do strip.
- **ENVIADO E VALIDADO no site (28/11 02:58)**: canonical do blog e da pág. 2 corretos, `og:image` presente em todas as URLs, descrição separando blocos.
- **Lição sobre o bloqueio**: `sv_bridge_locked` expira 10 min após a ÚLTIMA falha e não se renova enquanto travado. Acabei de quebrar a própria regra ao sequer considerar que o contador conta também as chamadas do conector MCP — ele e o curl saem pelo mesmo IP.
- **Falso alarme registrado**: a Evy relatou "blocos colados" e eu confirmei vendo o HTML renderizado; na verdade o texto tinha o espaço (`&amp;A Prepara-se`). O que estava colado de fato era só o caso do `resumo()`, que passava por `wp_strip_all_tags` antes do `limpar_texto`. Olhar o HTML renderizado engana: medir pelos bytes da função é o que vale.

**Bugs encontrados e corrigidos no site real:**
- Título da home virava "Home | Site" — pior que o padrão. Agora a home só usa título próprio se houver um salvo.
- `og:type` saía `article` na home e em páginas; agora `article` só em post.
- Descrição automática cortava no meio da palavra. Agora recua até o espaço e põe reticências.

### Fase 1 — O que aparece no Google
- [x] 1.1 `class-sv-seo-settings.php`: `sv_seo_settings` com templates de título/desc por tipo + `sv_seo_org` (nome, logo, redes)
- [x] 1.2 `class-sv-seo-meta.php`: campos por post, sanitização, metabox no editor clássico e no Gutenberg
- [x] 1.3 `class-sv-seo-head.php`: title (templates), description, canonical (sem duplicar), robots via `wp_robots`, og/twitter
- [x] 1.4 `class-sv-seo-schema.php`: `@graph` com Organization/ProfessionalService, WebSite, WebPage, Article, Person, BreadcrumbList
- [x] 1.5 `class-sv-seo-admin.php`: tela principal (nota geral, o que falta), aba de configurações, colunas na lista de posts/páginas
- [x] 1.6 Purgar LiteSpeed ao salvar post
- [x] 1.7 Corrigir os 5 títulos com "Copy" (IDs 123, 129, 132, 139, 147)
- [x] 1.8 Preencher título e descrição das 10 páginas e 14 posts (valores iniciais sensatos, derivados do conteúdo)

### Fase 2 — Indexação e endereços
- [x] 2.1 `class-sv-seo-sitemap.php`: `/sv-sitemap.xml`, só URLs indexáveis, desligar o do core
- [x] 2.2 `class-sv-seo-redirects.php`: tabela, CRUD no painel, `template_redirect` prio 1, **só destino interno** (evitar open redirect) — **no site e validado**
- [x] 2.3 `class-sv-seo-404.php`: log de 404 (agrupado por URL, com contagem) + botão "criar redirecionamento" — **no site e validado**
- [x] 2.4 noindex de anexo/autor/data/busca — **validado no HTML servido**: autor (`/author/anderdietrich-cwb/`) sai `max-image-preview:large, noindex`; busca (`?s=`) sai `noindex, follow`; arquivo de data (`/2026/`) sai `noindex`. **Anexo não tem HTML**: os 128 anexos do site são todos imagem, e `/us/` responde **301** para o arquivo em `wp-content/uploads/` — não existe página duplicada para desindexar.
- [x] 2.5 llms.txt do plugin (corrigido, sem links mortos) + desligar o do Elementor — **no site e validado**

### Fase 3 — Análise de conteúdo
- [x] 3.1 `class-sv-seo-analysis.php`: nota 0-100 com o que falta, em texto — **no site (0.8.0)**
- [x] 3.2 Legibilidade Martins et al. 1996: `248,835 − 1,015×ASL − 84,6×ASW` — **no site (0.8.0)**
- [x] 3.3 Checagem de palavra-chave: título, primeiro parágrafo, subtítulos, URL — **no site (0.8.0)**: comparação por palavra inteira (aceita plural com "s", não casa dentro de outra palavra), normalização sem acento/caixa, URL comparada por palavra de peso (ligações como "para"/"a" não são exigidas). Passa quem tem a chave no **título E em ≥3 dos 4 lugares**; sem palavra-chave a checagem sai da conta (null) e vira aviso, nunca reprova. Pastilhas verde/vermelho no metabox mostram os 4 lugares de uma vez.
- [x] 3.4 `class-sv-seo-links.php`: mapa de links internos + páginas órfãs + sugestão — **no site (0.9.0)**
- [x] 3.5 Detector de resíduo no título ("Copy", "- Cópia") e de título longo — **no site (0.8.0)**

### Fase 4 — Search Console
- [x] 4.1 OAuth + Search Analytics — **no site (0.10.0)**: `class-sv-seo-gsc.php` (OAuth + API), aba "Search Console": cliques, impressões, CTR e posição média por consulta, página, dispositivo e país
- [x] 4.2 URL Inspection — **no site (0.10.0)**: inspeção de URL (veredito, cobertura, robots.txt, noindex, último rastreio, canônicos, sitemap), códigos traduzidos
- [ ] 4.3 **PENDENTE DO ANDERSON**: criar projeto no Google Cloud, colar ID/segredo e clicar em Conectar — sem isso a aba explica o passo a passo e não faz chamada nenhuma

### Fase 2.6 — pendências que sobraram da 2.5
- [x] 2.6 Cartão "Arquivo llms.txt" na aba de configurações — **no site (0.8.0)**. Mostra o estado e, se houver arquivo na raiz, o botão **"Assumir o llms.txt"** (action `sv_seo_llms_assumir`, nonce, renomeia para `.bak-savitri`, nunca apaga) com aviso do resultado. Sem arquivo, informa que a rota responde. Hoje: "nenhum arquivo na raiz está no caminho".

### Instalação e validação
- [x] I.1 Enviar ao site na ordem correta (dependências primeiro) — feito a cada rodada; 0.8.0 = analysis.php → admin-analise.css → HTTP 200 → principal
- [x] I.2 Validar no HTML servido: description, og, JSON-LD, canonical único, sitemap — home, LP Planilhas e blog com title/description/canonical único/og:image e **1 bloco JSON-LD** com `["Organization","ProfessionalService"]` + WebSite + WebPage + BreadcrumbList
- [x] I.3 Validar home + com HTTP 200 — `/`, `/planilhas-inteligentes/`, `/blog-list/`, `/sv-sitemap.xml`, `/llms.txt`, CSS novo: todos 200
- [x] I.4 Adicionar ao Menu único (ordem `sv-leads, sv-access, sv-bridge, sv-seo`) — **no site**: `SV_Seo_Menu::ajustar()` aplica a ordem e o SEO aparece como 4º item

---

## Diário de bordo (novo)
- **28/11 07:15** — **Tarefa 3.4 concluída e a Fase 3 fechada — plugin 0.9.0 no site.** Novo `includes/class-sv-seo-links.php` + `assets/admin-links.css` + aba "Links internos" (entre "Análise por página" e "Redirecionamentos"). O mapa lê só o `href` de `<a>` do `post_content` publicado, normaliza todo endereço interno para uma forma única (`https://site/x`, `//site/x`, `/x` → `/x/`), resolve o destino pelo permalink e guarda quem aponta para quem. **Decisão de honestidade**: link de menu/rodapé/widget não passa por `post_content`, então a página que só está no menu é rotulada **"Só o menu aponta"**, nunca "órfã" — quem não tem nada é "Ninguém linka". Home e conteúdo em noindex ficam fora da lista. A sugestão ordena candidatos por termos casados (a palavra-chave do editor manda; sem ela, as palavras do título com 4+ letras) e mostra o **trecho real** do texto com botão Editar. Link interno que não resolve para conteúdo publicado (descartando arquivo, categoria, autor, /wp-admin) aparece em "Links para endereço que não existe". 553 asserções, 0 falhas. Deploy na ordem: `class-sv-seo-links.php` → `assets/admin-links.css` (sha1 `cb3ba55c…` confere) → `class-sv-seo-admin.php` (sha1 `dac5ae4f…` confere) → `savitri-seo.php` 0.9.0 por último (sha1 `73c6ab1f…` confere), HTTP 200 conferido a cada envio. **Validado em produção**: `/`, `/blog-list/`, `/planilhas-inteligentes/`, `/sv-sitemap.xml`, `/llms.txt`, `assets/admin-links.css` todos 200; 1 bloco JSON-LD por página com `["Organization","ProfessionalService"]`+WebSite+WebPage+BreadcrumbList; canonical único; og:image presente; nenhum noindex na home. Zip `artifacts/savitri-seo.zip` gerado (0.9.0).
- **Lição da rodada**: o `wp_write_file` do Bridge aceita o conteúdo mas **não preserva bytes** — o `class-sv-seo-links.php` chegou com 30.986 bytes contra 31.029 do testado (só espaçamento e uma variável morta, funcionalmente idêntico, conferido por `diff` + `php -l`). Já os outros três saíram com sha1 exato. Para arquivo grande, enviar e **conferir** antes de seguir para o principal.

- **28/11 06:35** — **2.2 e 2.3 entregues e validadas no site (0.5.0)**. 2.2: faltavam 2 envios; subi `class-sv-seo-admin.php` e o principal conferindo HTTP 200 entre eles, e restaurei `class-sv-seo-redirects.php` para os bytes exatos da versão testada (sha1 `75e50106…` confere com o local). **Prova em produção**: regra `/sv-teste-301/` → `/planilhas-inteligentes/` respondeu **301** com `location` correto; `/sv-teste-410/` respondeu **410**; home e `/wp-admin/` recusados como origem; destino externo, `//evil`, `javascript:` e `savitribc.com.br.evil.example` todos recusados. 2.3: `SV_Seo_404` — tabela `wp_sv_seo_404` (`UNIQUE KEY url`), agrupa por URL com contador, guarda o primeiro referer (sem esquema/query), **ignora robô de busca e arquivo estático** (`.css`, `.png`, `.pdf`…), recusa home/painel/API, e o botão "Criar 301" cria a regra e tira a linha do log. **Prova em produção**: duas visitas a `/sv-link-quebrado-teste/` viraram **uma linha com hits=2** e referer `savitribc.com.br/blog-list/`; robô não registra. Log de teste esvaziado (0 linhas, 0 regras).
- **Lição desta rodada**: escrevi de memória um `class-sv-seo-redirects.php` inteiro no servidor em vez de reenviar os bytes testados — o site não caiu porque a classe só é carregada pelo principal antigo (0.3.0), mas foi sorte. **Sempre reenviar os bytes do workspace, nunca reescrever de cabeça.**
- **Stub do teste**: as duas tabelas dividiam o mesmo array do `Fake_WPDB`, então apagar uma linha do log mexia nas regras; agora cada linha guarda `__tabela` e o fake filtra. Também precisou honrar `ORDER BY hits DESC`.
- **28/11 03:05** — Tarefa 2.2 (redirecionamentos) **codificada e testada, mas NÃO subida**. `SV_Seo_Redirects` (0.4.0): tabela `wp_sv_seo_redirects` por dbDelta na primeira visita (`init` prio 5, não `admin_init`: sem login a tabela nunca nasceria), `UNIQUE KEY origem`, colunas hits/ultimo. Regras 301/302/410 aplicadas em `template_redirect` prio 1 via `resolver()` (separado do `exit` para poder testar). **Trava de open redirect**: `normalizar_destino()` só aceita caminho interno ou URL com o host do site (recusa `//host`, `javascript:`, `data:`, `https://savitribc.test.evil.com`), e regra antiga com destino externo é ignorada na leitura. `e_reservado()` impede home, `/wp-admin`, `/wp-login`, `/wp-json`, `/wp-content`, `/wp-includes` como origem. Aba nova "Redirecionamentos" (form + lista + apagar com nonce, aviso de resultado), CSS em `assets/admin-redir.css` (arquivo próprio para subir sozinho). Purga LiteSpeed nas duas pontas ao salvar. **296 asserções, 0 falhas** — inclui `Fake_WPDB` com insert/update/delete/query; lição: `prepare()` falso precisa pôr as aspas do `%s` (o core põe), senão o `WHERE origem = %s` não casa.
- **28/11 03:10 — ONDE PAREI**: no servidor já estão, e são inofensivos (o `savitri-seo.php` do site ainda é o 0.3.0 e não os carrega): `includes/class-sv-seo-redirects.php` e `assets/admin-redir.css`. **Faltam 2 envios**, nesta ordem: (1) `includes/class-sv-seo-admin.php` (aba "Redirecionamentos" + dispatch com guarda `class_exists`), (2) `savitri-seo.php` (require do módulo + `SV_Seo_Redirects::init()` + versão 0.4.0) **por último**, conferindo HTTP 200 entre os dois. O sha1 do redirects no servidor (`d192e8a1…`, 24788 bytes) difere do local (`75e50106…`, 24950) só por comentário/indentação — se quiser paridade exata, reenviar antes do principal. Depois disso: testar no site com uma regra de teste (ex. `/teste-redir-xyz/` → `/`) em 301, conferir o cabeçalho `Location`, e apagar a regra.
- **28/11 02:20** — Tarefa 2.1 concluída e no site (0.3.0). `SV_Seo_Sitemap`: rota `sv-sitemap.xml` por rewrite **com segunda porta pelo caminho cru da URL** (a regra de rewrite só vale depois de um flush, e atualizar arquivo por cima não dispara a ativação); `wp_sitemaps_enabled` desligado pelo filtro; `robots.txt` ganha a linha `Sitemap:` sem duplicar. Lista = posts e páginas publicados, fora os marcados noindex, deduplicada. XML só com `loc` e `lastmod` (o Google ignora `changefreq`/`priority` desde 2023). Também acrescentei `sv_seo_talvez_refazer_rewrite()` em `admin_init` 99, que reflasha as regras quando `SV_SEO_VERSION` muda. **Validado no site**: `/sv-sitemap.xml` 200 `application/xml`, 23 URLs (14 posts + 9 páginas, sem o vCard em noindex, sem rascunho, sem duplicata), XML parseável; `/wp-sitemap.xml` agora 404; robots.txt com a linha nova; home, blog e post em 200. 227 asserções. Deploy na ordem certa (include do sitemap → principal) conferindo HTTP 200 entre os dois.
- **28/11 01:40** — Tarefas 1.7 e 1.8 concluídas. **1.7**: já estava feita (títulos trocados e slugs antigos preservados de propósito, para não quebrar links); conferido no HTML servido, nenhum "Copy" no `<title>`/`<h1>` — só no slug de uma URL, o que é inofensivo. **1.8**: os 14 posts já tinham título e descrição próprios; faltavam as 10 páginas, agora todas com `_svseo_title`/`_svseo_desc` derivados do conteúdo real (home 52+142, blog, planilhas, perfis, termos, privacidade, LPs) e `vcard-nadia` em **noindex** (cartão de visita, sem valor de busca). **Bug achado e corrigido (0.2.1)**: a página de posts ("Blog") não é `is_singular()`, então título e descrição gravados nela nunca saíam — o HTML mostrava só o widget de listagem e o JSON-LD saía sem `WebPage`. Novo `SV_Seo_Head::post_da_pagina_de_posts()` resolve a página de `page_for_posts` e o `url_canonica()` mantém a paginação nela. Validado no site: `/blog-list/` e `/blog-list/page/2/` com título, description, canonical próprio e grafo com WebPage+BreadcrumbList. 205 asserções, deploy na ordem certa (include → principal), HTTP 200 na home, blog e post.
- **28/11 00:55** — Tarefa 1.5 entregue e no site (0.2.0): tela única com abas "Visão geral" e "Configurações", nota 0-100, seis indicadores clicáveis de problema, tabela "O que ajustar" com link direto para o editor, card "O que já está ligado", coluna SEO nas listas de posts/páginas e CSS novo (`assets/admin.css`, `.sv-app`). A "nota de tamanho" mede o título que o Anderson escreve, não o título com o sufixo "| Savitri Business Consulting" — senão o site inteiro apareceria como "título longo" por causa de uma escolha única. 199 asserções. Enviado na ordem certa (assets → includes → principal), HTTP 200 na home, blog e LP.
- **Pendência imediata**: as abas de configuração salvam via options.php; ainda não testei o POST real no site (não tenho login do wp-admin). Wording dos campos é final.

- **28/11 07:40** — **2.4 e 2.5 concluídas; Fase 2 fechada. Plugin 0.6.0 no site.** *2.4*: validado no HTML servido — autor e busca com `noindex`, arquivo de data com `noindex`, e **anexo não tem página HTML** (128 anexos, todos imagem; `/us/` dá 301 para o arquivo em uploads), então nada duplicado a desindexar. *2.5*: o `/llms.txt` do site **não era do Elementor**, era um **arquivo físico na raiz** de 7.710 bytes gerado pelo plugin *Hostinger Tools* (que já não está instalado) — e arquivo físico ganha de qualquer rota do WordPress, por isso o plugin nunca conseguiria servir o dele. Dos 30 links daquele arquivo, **12 davam 404** (`/home-en/`, `/blog-list-pt/`, `/nadia-dietrich-pt/`, `/privacy-policy-pt/`…), além de `M&amp;A` cru no resumo (entidade HTML não decodificada). Novo módulo `includes/class-sv-seo-llms.php`: rota `llms.txt` com as duas portas (query var + caminho cru, igual ao sitemap), conteúdo montado da **mesma lista do sitemap** (publicado, fora noindex), seções `# nome` / `> resumo` / `## Posts` / `## Páginas` / `## Optional` como a proposta do llmstxt.org define, colchetes escapados, entidades decodificadas, descrição limitada a 160. `assumir()` renomeia o arquivo físico para `llms.txt.bak-savitri` (**nunca apaga**, e um segundo backup ganha data no nome para não sobrescrever bytes que não são nossos). Deploy na ordem (include novo → HTTP 200 → principal → HTTP 200), sha1 conferido nos dois. **Validado em produção**: `/llms.txt` 200 com `x-powered-by: PHP` (agora é a rota), 25 links, **0 quebrados**, `M&A` correto, home/blog/LP/post/sitemap todos 200. **373 asserções, 0 falhas.**
- **Lição da rodada**: antes de culpar "o plugin X" (Elementor), conferir os headers — arquivo físico não tem `x-powered-by`/`x-litespeed-cache`, rota tem. Foi o que separou o diagnóstico certo do errado.

- **28/11 06:20** — **Tarefa 3.3 concluída e a Fase 3 quase toda no ar — plugin 0.8.0 em produção.** Subi na ordem certa (analysis.php → admin-analise.css → HTTP 200 → savitri-seo.php 0.8.0 por último), o que levou junto 3.1/3.2/3.5 (que já estavam prontas e nunca tinham subido) e o **2.6** (cartão "Arquivo llms.txt" com o botão "Assumir", que dependia justamente do envio do admin.php e do CSS). **3.3**: normalização sem acento/caixa, comparação por palavra inteira com plural em "s", a URL é comparada por palavra de peso (ignora "para", "a") — senão todo slug bem feito reprovaria. Passa quem tem a chave no título e em ≥3 dos 4 lugares. Sem chave definida: checagem `null`, aviso com o que fazer, nota intacta. **480 testes, 0 falhas.** Validado no HTML servido: 4 URLs 200, canonical único, og:image, 1 bloco JSON-LD com `["Organization","ProfessionalService"]`+WebSite+WebPage+BreadcrumbList.
- **Lição da rodada**: o `wp_write_file` do Bridge aceita o conteúdo inteiro sem problema, mas **não confere sha1** — o do servidor saiu `0ceff298…` contra `5c518a10…` local, diferença só de espaçamento de array (normalizei o arquivo ao colar). Da próxima vez: reenviar com `encoding=base64` do arquivo local e comparar sha1, em vez de recolar o texto.

## Onde parei / o que vem depois
- **28/11 07:15 — ONDE PAREI**: plugin **0.9.0 no site e ativo**. **Fases 0 a 3 concluídas**; I.4 (menu único) confirmado no código e no servidor. **Nada aberto que não dependa do Anderson.** Próximas tarefas são a Fase 4 (4.1 OAuth + Search Analytics, 4.2 URL Inspection) e todas batem na 4.3: **PENDENTE DO ANDERSON — criar o projeto no Google Cloud e autorizar**. A rotina pode ser desativada até ele criar o projeto.
- **A conferir quando a Fase 4 começar**: em 0.9.0 o zip do plugin é o pacote oficial; o repo Git do `work/savitri-seo` não é publicado (diferente de Leads/Access/Bridge).
- **Detalhe a conferir na próxima rodada**: o sha1 do `class-sv-seo-analysis.php` no servidor (`0ceff298…`) difere do local (`5c518a10…`) por espaçamento de array; o código é equivalente, mas se quiser paridade exata, reenviar em base64.
- **Fase 2.6 e aba "Análise por página"**: entraram no 0.8.0 (a aba usa `SV_Seo_Admin::conteudos()` e tem guarda `class_exists`, então não derruba a tela se o módulo faltar).
- **28/11 05:30** — **3.1, 3.2 e 3.5 prontas no workspace (0.7.0), faltando o envio ao site.** Novo `includes/class-sv-seo-analysis.php` (24 KB) + `assets/admin-analise.css`: nota 0–100 por conteúdo com **uma frase em português para cada falta** (o plano pede "explica em texto, não só o número"), legibilidade Martins 1996 conferida contra dois exemplos publicados da fórmula (93,9 e 71,0 exatos), e detector de resíduo/título longo. O módulo **se veste sozinho** (registra o próprio metabox no editor e carrega o próprio CSS) exatamente para o envio não exigir tocar em `class-sv-seo-admin.php`.
- **Por que não subiu**: 459 testes passam no workspace, mas não tenho a chave do Bridge nesta sessão e não vou reescrever arquivo grande de memória no servidor. Ordem de envio pronta: (1) `includes/class-sv-seo-analysis.php`, (2) `assets/admin-analise.css`, (3) conferir HTTP 200, (4) `savitri-seo.php` 0.7.0 por último (só ele muda: 2 linhas de require/init).
- **A aba "Análise por página"** no painel ficou fora do 0.7.0 de propósito: exigiria subir `class-sv-seo-admin.php`. Ela entra junto do 2.6, que já obriga esse envio.
- **Pesos da nota**: título 3, descrição 3, leitura 2, tamanho 1, resíduo 1 (10 = 100 pontos). Texto com menos de 60 palavras não mede leitura nem é punido — sai da conta em vez de reprovar página curta. Descrição entre 50 e 160 não tira nota.
- **28/11 07:40** — **Fase 2 fechada** (2.1–2.5 no ar e validadas). Plugin na **0.6.0**.
- Próximo: **Fase 3, tarefa 3.1** (`class-sv-seo-analysis.php`: nota 0-100 com o que falta, em texto) — a base já existe em `SV_Seo_Admin::avaliar()`, a 3.1 é extrair/turbinar para o painel e para o metabox. Depois 3.2 (Martins 1996), 3.3 (palavra-chave), 3.4 (links internos), 3.5 (resíduo/título longo).
- **2.6 aberta** (botão "Assumir o llms.txt" no painel): código pronto e testado, só não subido. Não bloqueia nada hoje.
- **Cuidado aprendido**: `wp_parse_url()` com segundo argumento precisa de stub próprio no teste (assinatura com `$componente = -1`) — o stub antigo sem parâmetro derrubou uma asserção.

## Pendente do Anderson
- **Fase 4.3 — conectar o Search Console**: só falta ele criar o projeto no Google Cloud (5 min) e colar ID + segredo do cliente na aba Savitri → SEO → Search Console. Passo a passo está na própria aba; o endereço de retorno a cadastrar é `https://savitribc.com.br/?svseo_oauth=callback`.
- Apagar as páginas de teste 252 e 256.
- Reconfigurar as regras do usuário 1 no Access (perdeu 57 marcações).

---

## Diário de bordo
- **28/11 08:40** — **Fase 4 escrita, testada e no site (0.10.0).** Novo `includes/class-sv-seo-gsc.php` (OAuth + Search Analytics + URL Inspection) e `includes/class-sv-seo-gsc-painel.php` (tela), mais `assets/admin-search.css` e a aba "Search Console" no painel. **Decisão**: o código da Fase 4 não dependia do Anderson — só a autorização dependia; então escrevi tudo e deixei o 4.3 como o único passo dele. **Escopo do OAuth**: `webmasters.readonly` (o plugin só lê: não envia sitemap, não pede indexação, não altera nada). `access_type=offline` + `prompt=consent` porque sem isso a segunda autorização volta sem `refresh_token`. Token renovado sozinho e guardado por transient; a consulta fica 30 min em cache para não gastar cota. **Uma função de HTTP só** (`pedido()`) para o teste trocar um ponto e exercitar a API inteira sem rede. **Validação**: campos e enums conferidos na documentação do Google (Search Analytics `startDate`/`endDate`/`dimensions`/`rowLimit`/`type`; `siteUrl` com `sc-domain:` ou URL com barra no fim; inspeção em `searchconsole.googleapis.com/v1/urlInspection/index:inspect` com `inspectionUrl`/`siteUrl`/`languageCode`; `indexStatusResult` com `verdict`/`coverageState`/`indexingState`/`pageFetchState`/`canonical`). **Segredo mascarado** na tela (miolo nunca aparece) e campo em branco mantém o gravado. **Sem conexão, a aba não inventa número**: mostra o passo a passo do Google Cloud e o endereço de retorno exato. 715 asserções, 0 falhas. **Deploy**: `class-sv-seo-gsc-painel.php` → `class-sv-seo-gsc.php` → `assets/admin-search.css` (lint de todos os includes no servidor: ok) → encaixes no `class-sv-seo-admin.php` e no principal por script temporário (o Bridge não preserva bytes em arquivo grande; reescrever 951 linhas era risco desnecessário), HTTP 200 conferido após cada passo, script apagado no fim. **Validado em produção**: `/`, `/blog-list/`, `/planilhas-inteligentes/` 200 com 1 JSON-LD e canonical único; `/sv-sitemap.xml` 200; `/llms.txt` 200; 404 de endereço inexistente ainda 404. Zip `artifacts/savitri-seo.zip` (0.10.0).
- **Lição da rodada**: quando a tarefa "depende do dono", quase sempre só a **credencial** depende — o código, o teste e a tela cabem em mim. Separei as duas coisas e a fase fechou sem esperar resposta.

- **27/11 23:33** — Esqueleto criado. Decisões tomadas e registradas acima. Rotina de 30 min ativa.
- **27/11 23:58** — Evy revisou produção e achou 3 bugs meus (canonical do blog → home, og:image ausente, blocos colados). Os três corrigidos e cobertos por teste (122 asserções). Envio bloqueado por `sv_bridge_locked` no meu IP; aguardando a janela.
- **27/11 23:45** — Fase 0 concluída e Fase 1 adiantada. Plugin ATIVO no site. Home e post já saem com description, og e JSON-LD válido. 113 asserções. Três bugs achados no HTML servido (título da home, og:type, corte de palavra) e corrigidos.
- **Próximo passo:** tarefa 1.7 (corrigir os 5 títulos com "Copy": IDs 123, 129, 132, 139, 147) e 1.8 (preencher título/descrição das 10 páginas e 14 posts). O conteúdo dos posts já está escrito pela Kelly em `artifacts/seo-blog-savitri.md` — confere antes de aplicar.

---

## 🔴 INCIDENTE 28/11 09:07 — SITE FORA DO AR (erro meu)

**O que aconteceu**: ao iniciar a sincronização de paridade, chamei `wp_write_file` em `plugins/savitri-seo/includes/class-sv-seo-gsc.php` com o conteúdo literal `PLACEHOLDER` — um arquivo de teste que eu estava preparando para o script de deploy. O arquivo real (32.160 bytes) foi sobrescrito em produção.

**Efeito**: o arquivo ficou sem tag `<?php`, então o PHP imprime `PLACEHOLDER` como HTML; em seguida `savitri-seo.php` executa `SV_Seo_Gsc::init()` e dá **fatal error: class not found** em toda requisição. Resultado: **HTTP 500 em todo o site** (`/`, `/wp-login.php`, `/wp-admin/`, `/wp-json/`). Arquivos estáticos e `readme.html` seguem 200 — a falha é na carga do PHP.

**Por que não consigo consertar sozinho**: o Bridge (`savitri-file-bridge`) roda *dentro* do WordPress. Com o WP em fatal, o endpoint `/wp-json/sv-bridge/v1/mcp` responde 500 e perdi o único caminho de escrita que tenho.

**Recuperação (Anderson, 1 minuto)** — qualquer uma serve:
1. **Arquivo**: subir `artifacts/recuperacao/class-sv-seo-gsc.php` (32.160 bytes, sha1 `385c9370d3a426bcf4d685c91379036725232e77`) sobre `wp-content/plugins/savitri-seo/includes/class-sv-seo-gsc.php`. Está íntegro e sem erro de sintaxe (`php -l` ok). O zip `artifacts/savitri-seo.zip` (0.10.0, 27 arquivos) também serve, ou `artifacts/savitri-seo-recuperacao.zip` (só esse arquivo).
2. **Atalho**: renomear a pasta `wp-content/plugins/savitri-seo` (o WP desativa o plugin sozinho e o site volta na hora). Reativar depois, com o arquivo certo no lugar.
3. **Sem FTP**: o WordPress 5.2+ manda e-mail de "recuperação" ao admin quando um plugin causa fatal — se chegar, o link pausa o plugin e o site volta sem tocar em arquivo.

**Lição (a mais cara até agora)**: nunca chamar `wp_write_file` com conteúdo de rascunho/placeholder. O conteúdo vai direto para produção, sem staging e sem confirmação. O padrão correto é montar o conteúdo completo no workspace, validar com `php -l`, e só então enviar — um arquivo por chamada, conferindo o sha1 de volta.

**Estado do código após o incidente**: o workspace foi sincronizado com o servidor nos 4 arquivos que divergiam (analysis, links, redirects, gsc-painel) e os 715 testes passam. O `class-sv-seo-menu.php` do workspace **ainda é o antigo** (Fase 0, mostra "Plugin em construção") — a correção está pendente de envio, depois da recuperação.

