=== Savitri SEO ===
Contributors: savitribc
Tags: seo, schema, sitemap, redirects, meta description
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 0.11.8
License: GPLv2 or later

SEO para as páginas e posts do site Savitri: títulos, descrições, dados estruturados, sitemap, redirecionamentos, monitor de 404 e análise de conteúdo em português.

== Description ==

Plugin próprio de SEO, feito para o site da Savitri Business Consulting.

Recursos:

* Título e meta description por página, com prévia do resultado no Google
* Open Graph e Twitter Card para compartilhamento em redes
* Dados estruturados JSON-LD em um único grafo (Organization, WebSite, WebPage, Article, Person, Breadcrumb)
* Controle de indexação por página e por tipo de conteúdo
* URL canônica própria, sem duplicar a do WordPress
* Sitemap XML, redirecionamentos 301/302 e monitor de erros 404
* Análise de conteúdo com nota, incluindo legibilidade adaptada ao português brasileiro (Martins et al., 1996)
* Mapa de links internos e detecção de páginas órfãs

== Installation ==

1. Envie a pasta `savitri-seo` para `wp-content/plugins/`, ou instale o zip em Plugins > Adicionar novo > Enviar plugin.
2. Ative o plugin.
3. Acesse Savitri > SEO no painel.

== Changelog ==

= 0.11.8 =
* Atualização pelo GitHub: o plugin passa a conferir o nome da pasta dentro do .zip antes de instalar e a substituir a pasta do plugin instalado, em vez de criar uma nova. Era o que fazia a versão nova aparecer ao lado da antiga, obrigando a desativar e excluir à mão quando o zip vinha com outro nome de pasta.

= 0.11.7 =
* Ícone do menu Savitri: a logo entra como máscara pintada com a cor do item, em 20px, do tamanho dos outros ícones do painel. Antes, quando quem registrava o menu era outro plugin, a logo aparecia grande e escura.

= 0.11.6 =
* Todos os avisos do painel passaram a usar o mesmo componente (.sv-alert), com a bolinha, o fundo e o X para fechar. Antes a aba de redirecionamentos, a de 404 e a de llms.txt imprimiam o .sv-notice em estilo próprio.

= 0.11.5 =
* Correção da conexão com o Google: o "state" do OAuth ficava num transient e, neste servidor, o cache de objeto do LiteSpeed não o guarda de uma requisição para outra — o retorno do Google era sempre recusado com "A sessão de conexão expirou ou não é a mesma." Agora ele mora numa option, que atravessa a ida e a volta. Teste travando o caso.

= 0.11.4 =
* O aviso de resultado (.sv-notice) passou para o admin.css, que carrega em todas as abas: na aba Search Console e na de 404 ele aparecia sem fundo, sem barra e sem margem.
* Mensagem certa quando a autorização do Google morre: o refresh token revogado (invalid_grant) caía na frase de "propriedade em formato diferente" e mandava procurar o problema no lugar errado.

= 0.11.3 =
* Correção: o reordenamento do menu Savitri tirava do registro a tela de configurações do Savitri Leads, e ela passava a responder "The requested page does not exist." para o próprio administrador. O item volta a ficar registrado e continua fora da vista pelo CSS do Leads.

= 0.11.1 =
* Avisos do painel no mesmo desenho do Bridge: os recados de outros plugins (cache, atualizações) sobem para o topo da tela, com X para fechar.
* Pílula de versão no cabeçalho: "Atualizado" / "Atualização pendente" / "Sem verificação" e o botão de verificar agora.

= 0.11.0 =
* Atualização automática pelo GitHub: o painel passa a avisar quando sai versão nova, com o changelog e o botão de atualizar.

= 0.10.0 =
* Aba "Search Console": cliques, impressões, CTR e posição média por consulta, página, dispositivo e país (Search Analytics)
* Inspeção de URL: diz se a página está no índice do Google, se o rastreio funcionou e se algum noindex/robots.txt a barra
* Conexão OAuth só de leitura (webmasters.readonly), com token renovado sozinho; credenciais mascaradas na tela
* Sem conexão, a aba explica o passo a passo do Google Cloud e não faz nenhuma chamada

= 0.9.0 =
* Aba "Links internos": mapa de quem aponta para quem, contagem de links que cada página dá e recebe.
* Lista de páginas sem link de entrada, separando "ninguém linka" de "só o menu aponta" (link de menu nao conta como link de texto).
* Sugestao de onde colocar o link: mostra o trecho real do texto publicado que fala do assunto, com botao Editar.
* Links internos que apontam para endereco que nao e de nenhum conteudo publicado aparecem listados.
* Pagina inicial e conteudo em noindex ficam fora da lista de orfas.

= 0.4.0 =
* Redirecionamentos: origem, destino, 301/302/410, contador de acessos e purga do cache das duas pontas.
* O destino é sempre interno: endereço de outro site é recusado, para não virar open redirect.
* A home e as pastas do painel/API não podem ser origem de regra.
* Tabela própria (`wp_sv_seo_redirects`), criada por dbDelta na primeira visita ao painel.

= 0.3.0 =
* Sitemap próprio em /sv-sitemap.xml: só posts e páginas publicados e fora de noindex, com `loc` e `lastmod`.
* O sitemap do core é desligado enquanto o nosso estiver ligado, e o robots.txt aponta para o nosso.
* As regras de rewrite são refeitas sozinhas quando a versão do plugin muda.


= 0.2.1 =
* Corrigido: a página de posts ("Blog") não recebia o título e a descrição gravados nela, porque não é `is_singular()`. Agora resolve a página configurada em Leitura e mantém a paginação na canônica.

= 0.2.0 =
* Tela do painel: nota geral de 0 a 100, indicadores do que falta e lista com link direto para o editor.
* Aba de configurações com templates de título/descrição e dados da empresa.
* Coluna de SEO nas listas de posts e páginas.
* Purga do cache LiteSpeed ao salvar um conteúdo.

= 0.1.0 =
* Esqueleto do plugin: configuração, metadados, saída no head, dados estruturados e menu.
