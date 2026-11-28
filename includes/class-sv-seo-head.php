<?php
/**
 * Saída no <head>: título, descrição, canonical, robots e Open Graph.
 *
 * Cada peça assume um filtro do WordPress em vez de imprimir direto no HTML,
 * porque assim outro plugin (ou um tema) consegue conviver sem duplicar meta.
 *
 * @package Savitri_Seo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Monta o <head> do site.
 */
class SV_Seo_Head {

	/**
	 * Registra os hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'pre_get_document_title', array( __CLASS__, 'filtrar_titulo' ), 20 );
		add_filter( 'wp_robots', array( __CLASS__, 'filtrar_robots' ), 20 );
		add_action( 'wp_head', array( __CLASS__, 'imprimir' ), 1 );
		add_action( 'template_redirect', array( __CLASS__, 'assumir_canonical' ), 1 );
	}

	/**
	 * Remove o canonical do core.
	 *
	 * Dois canonicals na página e o Google ignora os dois. O core imprime
	 * `rel_canonical` em wp_head; tiramos o dele antes de imprimir o nosso.
	 *
	 * @return void
	 */
	public static function assumir_canonical() {
		remove_action( 'wp_head', 'rel_canonical' );
	}

	/**
	 * Troca variáveis de um template pelos valores reais.
	 *
	 * @param string  $tpl   Template com %variaveis%.
	 * @param WP_Post $post  Post em contexto.
	 * @param array   $extra Valores adicionais (ex.: %termo%).
	 * @return string
	 */
	public static function aplicar( $tpl, $post = null, $extra = array() ) {
		$cfg = SV_Seo_Settings::get();

		$valores = array(
			'%titulo%' => $post ? self::limpar_titulo( $post->post_title ) : '',
			'%site%'   => (string) get_bloginfo( 'name' ),
			'%resumo%' => $post ? self::resumo( $post ) : '',
			'%ano%'    => gmdate( 'Y' ),
		);

		foreach ( $extra as $chave => $valor ) {
			$valores[ '%' . $chave . '%' ] = (string) $valor;
		}

		$saida = strtr( (string) $tpl, $valores );

		// Variável desconhecida não deve vazar na página.
		$saida = preg_replace( '/%[a-z_]+%/', '', $saida );

		unset( $cfg );

		return trim( preg_replace( '/\s+/', ' ', $saida ) );
	}

	/**
	 * Título montado de um post, sem a parte de SEO gravada.
	 *
	 * @param WP_Post $post Post.
	 * @param string  $tpl  Template.
	 * @return string
	 */
	public static function montar_titulo( $post, $tpl ) {
		if ( ! $post ) {
			return '';
		}

		$salvo = SV_Seo_Meta::get( $post->ID, 'title' );

		if ( '' !== $salvo ) {
			return $salvo;
		}

		return self::aplicar( $tpl, $post );
	}

	/**
	 * Descrição montada de um post, sem a parte gravada.
	 *
	 * @param WP_Post $post Post.
	 * @param string  $tpl  Template.
	 * @return string
	 */
	public static function montar_descricao( $post, $tpl ) {
		if ( ! $post ) {
			return '';
		}

		$salvo = SV_Seo_Meta::get( $post->ID, 'desc' );

		if ( '' !== $salvo ) {
			return $salvo;
		}

		return self::aplicar( $tpl, $post );
	}

	/**
	 * Filtra o título do documento.
	 *
	 * Só atua em conteúdo com SEO próprio. Arquivos, busca e a home ficam
	 * com o título do WordPress — mexer neles sem necessidade é como se
	 * ganha bug de título duplicado.
	 *
	 * @param string $titulo Título já montado pelo core.
	 * @return string
	 */
	public static function filtrar_titulo( $titulo ) {
		$post = self::post_atual();

		if ( ! $post ) {
			return $titulo;
		}

		// A home tem título próprio do WordPress: o nome do site com a
		// descrição. Trocar por "Home | Site" seria piorar o que já existe.
		if ( is_front_page() && '' === SV_Seo_Meta::get( $post->ID, 'title' ) ) {
			return $titulo;
		}

		$cfg = SV_Seo_Settings::get();
		$tpl = ( 'page' === $post->post_type ) ? $cfg['page_title_tpl'] : $cfg['post_title_tpl'];

		$novo = self::montar_titulo( $post, $tpl );

		return '' !== $novo ? $novo : $titulo;
	}

	/**
	 * Ajusta os diretivas de robots.
	 *
	 * @param array $robots Diretivas atuais.
	 * @return array
	 */
	public static function filtrar_robots( $robots ) {
		$post = self::post_atual();

		if ( $post && SV_Seo_Meta::is_noindex( $post->ID ) ) {
			$robots['noindex'] = true;
			unset( $robots['index'] );
		}

		if ( self::tipo_noindex_por_config() ) {
			$robots['noindex'] = true;
			unset( $robots['index'] );
		}

		return $robots;
	}

	/**
	 * Diz se a tela atual é de um tipo marcado como noindex na configuração.
	 *
	 * @return bool
	 */
	public static function tipo_noindex_por_config() {
		$cfg = SV_Seo_Settings::get();

		if ( is_attachment() && ! empty( $cfg['noindex_attachment'] ) ) {
			return true;
		}

		if ( is_author() && ! empty( $cfg['noindex_author'] ) ) {
			return true;
		}

		if ( is_search() && ! empty( $cfg['noindex_search'] ) ) {
			return true;
		}

		if ( is_date() && ! empty( $cfg['noindex_date'] ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Imprime as metas que o WordPress não tem filtro próprio.
	 *
	 * @return void
	 */
	public static function imprimir() {
		$cfg  = SV_Seo_Settings::get();
		$post = self::post_atual();

		if ( self::esta_bloqueado() ) {
			return;
		}

		$desc = '';

		if ( $post ) {
			$tpl  = ( 'page' === $post->post_type ) ? $cfg['page_desc_tpl'] : $cfg['post_desc_tpl'];
			$desc = self::montar_descricao( $post, $tpl );
		} elseif ( is_category() ) {
			$desc = (string) category_description();
			$desc = trim( wp_strip_all_tags( $desc ) );
		}

		$desc = self::limpar_texto( $desc );

		if ( '' !== $desc ) {
			printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $desc ) );
		}

		self::imprimir_canonical( $post );

		if ( ! empty( $cfg['og_enabled'] ) ) {
			self::imprimir_og( $post, $desc, $cfg );
		}
	}

	/**
	 * Não imprimir em telas que não são conteúdo.
	 *
	 * Comentar isso e deixar tudo em todo lugar é como se ganha meta
	 * description em página de 404.
	 *
	 * @return bool
	 */
	private static function esta_bloqueado() {
		return is_404() || is_feed() || is_robots() || is_trackback();
	}

	/**
	 * Imprime a URL canônica.
	 *
	 * @param WP_Post|null $post Post em contexto.
	 * @return void
	 */
	public static function imprimir_canonical( $post ) {
		$url = self::url_canonica( $post );

		if ( '' !== $url ) {
			printf( '<link rel="canonical" href="%s" />' . "\n", esc_url( $url ) );
		}
	}

	/**
	 * Calcula a URL canônica da tela.
	 *
	 * @param WP_Post|null $post Post em contexto.
	 * @return string
	 */
	public static function url_canonica( $post ) {
		if ( $post ) {
			$salvo = SV_Seo_Meta::get( $post->ID, 'canonical' );

			if ( '' !== $salvo ) {
				return $salvo;
			}

			// A página de posts chega aqui como objeto (para ter título e
			// descrição próprios), mas continua paginada: /page/2/ não pode
			// apontar como canônica para /page/1/.
			if ( is_home() && ! is_front_page() && (int) $post->ID === (int) get_option( 'page_for_posts' ) ) {
				return self::com_paginacao( (string) get_permalink( $post ) );
			}

			return (string) get_permalink( $post );
		}

		// Página de posts (o "blog"): é uma página, mas os posts aparecem
		// nela, então is_singular() é falso e o fallback da home daria
		// canonical errado — o Google desindexaria o blog inteiro.
		if ( is_home() && ! is_front_page() ) {
			$id = (int) get_option( 'page_for_posts' );

			if ( $id > 0 ) {
				$base = (string) get_permalink( $id );

				return self::com_paginacao( $base );
			}
		}

		// Arquivo paginado mantém a própria URL, não a do arquivo limpo.
		if ( is_category() || is_tag() || is_author() || is_date() ) {
			$obj = get_queried_object();

			if ( $obj instanceof WP_Term ) {
				$link = get_term_link( $obj );
				return is_string( $link ) ? $link : '';
			}

			if ( $obj instanceof WP_User ) {
				return (string) get_author_posts_url( $obj->ID );
			}
		}

		// Home e demais telas sem objeto próprio.
		$home = home_url( '/' );

		return (string) apply_filters( 'sv_seo_canonical', $home, $post );
	}

	/**
	 * Acrescenta a página atual quando a URL é paginada.
	 *
	 * O core já resolve isso em get_pagenum_link(); aqui só se evita que a
	 * página 2 aponte como canônica para a página 1.
	 *
	 * @param string $base URL base.
	 * @return string
	 */
	public static function com_paginacao( $base ) {
		$paged = (int) get_query_var( 'paged' );

		if ( $paged > 1 && '' !== $base ) {
			return trailingslashit( $base ) . 'page/' . $paged . '/';
		}

		return $base;
	}

	/**
	 * Imprime Open Graph e Twitter Card.
	 *
	 * @param WP_Post|null $post Post em contexto.
	 * @param string       $desc Descrição já limpa.
	 * @param array        $cfg  Configuração.
	 * @return void
	 */
	private static function imprimir_og( $post, $desc, $cfg ) {
		$org   = SV_Seo_Settings::org();
		$site  = (string) get_bloginfo( 'name' );
		$url   = self::url_canonica( $post );
		$titulo = $post ? self::montar_titulo( $post, ( 'page' === $post->post_type ? $cfg['page_title_tpl'] : $cfg['post_title_tpl'] ) ) : wp_get_document_title();

		if ( '' === $titulo ) {
			$titulo = $site;
		}

		$tipo  = ( $post && 'post' === $post->post_type && ! is_front_page() ) ? 'article' : 'website';
		$imagem = self::imagem_social( $post, $org );

		printf( '<meta property="og:locale" content="pt_BR" />' . "\n" );
		printf( '<meta property="og:type" content="%s" />' . "\n", esc_attr( $tipo ) );
		printf( '<meta property="og:site_name" content="%s" />' . "\n", esc_attr( $site ) );
		printf( '<meta property="og:title" content="%s" />' . "\n", esc_attr( $titulo ) );
		printf( '<meta property="og:url" content="%s" />' . "\n", esc_url( $url ) );

		if ( '' !== $desc ) {
			printf( '<meta property="og:description" content="%s" />' . "\n", esc_attr( $desc ) );
		}

		if ( '' !== $imagem ) {
			printf( '<meta property="og:image" content="%s" />' . "\n", esc_url( $imagem ) );
		}

		if ( ! empty( $cfg['twitter_enabled'] ) ) {
			printf( '<meta name="twitter:card" content="summary_large_image" />' . "\n" );
			printf( '<meta name="twitter:title" content="%s" />' . "\n", esc_attr( $titulo ) );

			if ( '' !== $desc ) {
				printf( '<meta name="twitter:description" content="%s" />' . "\n", esc_attr( $desc ) );
			}

			if ( '' !== $imagem ) {
				printf( '<meta name="twitter:image" content="%s" />' . "\n", esc_url( $imagem ) );
			}
		}
	}

	/**
	 * Escolhe a imagem de compartilhamento.
	 *
	 * Ordem: imagem escolhida no post, imagem destacada, logo da empresa.
	 * Melhor uma imagem da empresa do que nenhuma.
	 *
	 * @param WP_Post|null $post Post em contexto.
	 * @param array        $org  Dados da empresa.
	 * @return string
	 */
	public static function imagem_social( $post, $org ) {
		if ( $post ) {
			$id = (int) SV_Seo_Meta::get( $post->ID, 'og_image' );

			if ( $id > 0 ) {
				$url = wp_get_attachment_image_url( $id, 'large' );

				if ( $url ) {
					return $url;
				}
			}

			if ( has_post_thumbnail( $post ) ) {
				$url = get_the_post_thumbnail_url( $post, 'large' );

				if ( $url ) {
					return $url;
				}
			}
		}

		if ( ! empty( $org['logo'] ) ) {
			return (string) $org['logo'];
		}

		// Sem logo configurado, usa o ícone do site: é a mesma imagem que o
		// schema já usa, e é melhor uma imagem da marca do que nenhuma.
		$icone = get_site_icon_url( 512 );

		return $icone ? (string) $icone : '';
	}

	/**
	 * Post em contexto, só quando é um conteúdo de verdade.
	 *
	 * @return WP_Post|null
	 */
	public static function post_atual() {
		if ( is_singular() ) {
			$post = get_queried_object();

			return ( $post instanceof WP_Post ) ? $post : null;
		}

		$post = self::post_da_pagina_de_posts();

		return $post ? $post : null;
	}

	/**
	 * Página configurada como lista de posts ("Blog"), quando é a tela atual.
	 *
	 * A página de posts não é is_singular(): o objeto consultado é o loop de
	 * posts, não ela. Sem isto, o título e a descrição gravados nela nunca
	 * apareciam, e o HTML saía só com o widget de listagem. O canonical já
	 * tratava esse caso; o resto do <head> não.
	 *
	 * @return WP_Post|null
	 */
	public static function post_da_pagina_de_posts() {
		if ( ! is_home() || is_front_page() ) {
			return null;
		}

		$id = (int) get_option( 'page_for_posts' );

		if ( $id <= 0 ) {
			return null;
		}

		$post = get_post( $id );

		return ( $post instanceof WP_Post ) ? $post : null;
	}

	/**
	 * Remove o nome do site do título que já o contém.
	 *
	 * Título salvo como "Serviço | Savitri Business Consulting" e template
	 * "%titulo% | %site%" vira "Serviço | Savitri | Savitri". Isto evita.
	 *
	 * @param string $titulo Título cru.
	 * @return string
	 */
	public static function limpar_titulo( $titulo ) {
		$site = (string) get_bloginfo( 'name' );

		$titulo = trim( (string) $titulo );

		if ( '' !== $site ) {
			$pos = mb_stripos( $titulo, $site );

			// Só corta quando o nome está no fim, que é o caso do " | Site".
			if ( false !== $pos && $pos > 0 ) {
				$titulo = trim( mb_substr( $titulo, 0, $pos ), " \t\n\r\0\x0B|-–—:·" );
			}
		}

		return $titulo;
	}

	/**
	 * Resumo do conteúdo, para usar em descrição.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function resumo( $post ) {
		if ( ! empty( $post->post_excerpt ) ) {
			return self::limitar( self::limpar_texto( $post->post_excerpt ) );
		}

		// limpar_texto() já tira as tags — e precisa ver os blocos ANTES de
		// tirá-las para virá-los em espaço. Passar wp_strip_all_tags aqui
		// antes colava "M&A" de um parágrafo no título seguinte.
		$texto = strip_shortcodes( (string) $post->post_content );

		return self::limitar( self::limpar_texto( $texto ) );
	}

	/**
	 * Corta um texto no limite de caracteres, sem quebrar palavra.
	 *
	 * O corte seco do PHP parte palavra ao meio ("geração de val|or"). Aqui
	 * recua até o último espaço antes do limite.
	 *
	 * @param string $texto Texto já limpo.
	 * @param int    $limite Limite de caracteres.
	 * @return string
	 */
	public static function limitar( $texto, $limite = 160 ) {
		$texto = trim( (string) $texto );

		if ( mb_strlen( $texto ) <= $limite ) {
			return $texto;
		}

		$corte = mb_substr( $texto, 0, $limite );
		$pos   = mb_strrpos( $corte, ' ' );

		// Só recua se sobrou texto suficiente; senão corta no limite mesmo.
		if ( false !== $pos && $pos > (int) ( $limite * 0.6 ) ) {
			$corte = mb_substr( $corte, 0, $pos );
		}

		return rtrim( $corte, " ,.;:-–—" ) . '…';
	}

	/**
	 * Limpa texto para uso em atributo.
	 *
	 * @param string $texto Texto cru.
	 * @return string
	 */
	public static function limpar_texto( $texto ) {
		// Fecha de bloco vira espaço ANTES de tirar as tags: sem isso o
		// strip cola o fim de um parágrafo no começo do outro
		// ("finanças e M&A Prepara-se para o futuro").
		$texto = (string) $texto;
		$texto = preg_replace( '/<\/?(p|h[1-6]|li|div|blockquote|tr|td|th|br)(\s[^>]*)?\/?>/i', ' ', $texto );

		$texto = wp_strip_all_tags( $texto );
		$texto = html_entity_decode( $texto, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$texto = preg_replace( '/\s+/u', ' ', $texto );

		return trim( (string) $texto );
	}
}
