# savitri-seo — Estado do desenvolvimento

Plugin de SEO para savitribc.com.br. Quarto item do menu Savitri.
Plano completo em `artifacts/plano-plugin-seo.pdf`.

**Última atualização:** 28/11/2026 00:55
**Versão atual:** 0.2.0 (instalada e ATIVA no site)
**Status:** Fase 0 concluída. Fase 1 em andamento.
**Testes:** 199 asserções, 0 falhas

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
- [ ] 1.7 Corrigir os 5 títulos com "Copy" (IDs 123, 129, 132, 139, 147)
- [ ] 1.8 Preencher título e descrição das 10 páginas e 14 posts (valores iniciais sensatos, derivados do conteúdo)

### Fase 2 — Indexação e endereços
- [ ] 2.1 `class-sv-seo-sitemap.php`: `/sv-sitemap.xml`, só URLs indexáveis, desligar o do core
- [ ] 2.2 `class-sv-seo-redirects.php`: tabela, CRUD no painel, `template_redirect` prio 1, **só destino interno** (evitar open redirect)
- [ ] 2.3 `class-sv-seo-404.php`: log de 404 (agrupado por URL, com contagem) + botão "criar redirecionamento"
- [ ] 2.4 noindex de anexo e de autor; desligar páginas de anexo
- [ ] 2.5 llms.txt do plugin (corrigido, sem links mortos) + desligar o do Elementor

### Fase 3 — Análise de conteúdo
- [ ] 3.1 `class-sv-seo-analysis.php`: nota 0-100 com o que falta, em texto
- [ ] 3.2 Legibilidade Martins et al. 1996: `248,835 − 1,015×ASL − 84,6×ASW`
- [ ] 3.3 Checagem de palavra-chave: título, primeiro parágrafo, subtítulos, URL
- [ ] 3.4 `class-sv-seo-links.php`: mapa de links internos + páginas órfãs + sugestão
- [ ] 3.5 Detector de resíduo no título ("Copy", "- Cópia") e de título longo

### Fase 4 — Search Console (depende do Anderson)
- [ ] 4.1 OAuth + Search Analytics
- [ ] 4.2 URL Inspection
- [ ] 4.3 **PENDENTE DO ANDERSON**: criar projeto no Google Cloud e autorizar

### Instalação e validação
- [ ] I.1 Enviar ao site na ordem correta (dependências primeiro)
- [ ] I.2 Validar no HTML servido: description, og, JSON-LD, canonical único, sitemap
- [ ] I.3 Validar home + 3 páginas com HTTP 200
- [ ] I.4 Adicionar ao Menu único (ordem `sv-leads, sv-access, sv-bridge, sv-seo`)

---

## Diário de bordo (novo)
- **28/11 00:55** — Tarefa 1.5 entregue e no site (0.2.0): tela única com abas "Visão geral" e "Configurações", nota 0-100, seis indicadores clicáveis de problema, tabela "O que ajustar" com link direto para o editor, card "O que já está ligado", coluna SEO nas listas de posts/páginas e CSS novo (`assets/admin.css`, `.sv-app`). A "nota de tamanho" mede o título que o Anderson escreve, não o título com o sufixo "| Savitri Business Consulting" — senão o site inteiro apareceria como "título longo" por causa de uma escolha única. 199 asserções. Enviado na ordem certa (assets → includes → principal), HTTP 200 na home, blog e LP.
- **Pendência imediata**: as abas de configuração salvam via options.php; ainda não testei o POST real no site (não tenho login do wp-admin). Wording dos campos é final.

## Pendente do Anderson
- Projeto no Google Cloud para a Fase 4 (Search Console no painel).
- Apagar as páginas de teste 252 e 256.
- Reconfigurar as regras do usuário 1 no Access (perdeu 57 marcações).

---

## Diário de bordo
- **27/11 23:33** — Esqueleto criado. Decisões tomadas e registradas acima. Rotina de 30 min ativa.
- **27/11 23:58** — Evy revisou produção e achou 3 bugs meus (canonical do blog → home, og:image ausente, blocos colados). Os três corrigidos e cobertos por teste (122 asserções). Envio bloqueado por `sv_bridge_locked` no meu IP; aguardando a janela.
- **27/11 23:45** — Fase 0 concluída e Fase 1 adiantada. Plugin ATIVO no site. Home e post já saem com description, og e JSON-LD válido. 113 asserções. Três bugs achados no HTML servido (título da home, og:type, corte de palavra) e corrigidos.
- **Próximo passo:** tarefa 1.7 (corrigir os 5 títulos com "Copy": IDs 123, 129, 132, 139, 147) e 1.8 (preencher título/descrição das 10 páginas e 14 posts). O conteúdo dos posts já está escrito pela Kelly em `artifacts/seo-blog-savitri.md` — confere antes de aplicar.
