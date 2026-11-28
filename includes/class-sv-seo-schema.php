<?php
/**
 * Dados estruturados (JSON-LD).
 *
 * Um único grafo por página, com @id ligando as peças. É o formato que o
 * Google recomenda e evita o problema clássico de três plugins imprimindo
 * três blocos soltos que não se conhecem.
 *
 * @package Savitri_Seo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Monta o JSON-LD do site.
 */
class SV_Seo_Schema {

	/**
	 * Registra o hook de saída.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'imprimir' ), 20 );
	}

	/**
	 * Imprime o grafo da página atual.
	 *
	 * @return void
	 */
	public static function imprimir() {
		if ( is_404() || is_feed() || is_robots() || is_trackback() ) {
			return;
		}

		$grafo = self::grafo();

		if ( empty( $grafo ) ) {
			return;
		}

		$dados = array(
			'@context' => 'https://schema.org',
			'@graph'   => $grafo,
		);

		$json = wp_json_encode(
			$dados,
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
		);

		if ( false === $json ) {
			return;
		}

		printf( '<script type="application/ld+json">%s</script>' . "\n", $json );
	}

	/**
	 * Monta as peças do grafo para a tela atual.
	 *
	 * @return array
	 */
	public static function grafo() {
		$no = array();

		$no[] = self::organizacao();
		$no[] = self::website();

		$post = SV_Seo_Head::post_atual();

		if ( $post ) {
			$no[] = self::pagina( $post );

			if ( in_array( $post->post_type, array( 'post' ), true ) ) {
				$no[] = self::artigo( $post );
				$autor = self::autor( $post );

				if ( ! empty( $autor ) ) {
					$no[] = $autor;
				}
			}

			$migalhas = self::migalhas( $post );

			if ( count( $migalhas ) > 1 ) {
				$no[] = array(
					'@type'           => 'BreadcrumbList',
					'@id'             => get_permalink( $post ) . '#breadcrumb',
					'itemListElement' => $migalhas,
				);
			}
		}

		return array_values( array_filter( $no ) );
	}

	/**
	 * Organization da empresa.
	 *
	 * Sem endereço, porque a Savitri não publica um. O Google exige endereço
	 * para LocalBusiness, então usar o tipo genérico é o correto — melhor
	 * Organization sem endereço do que LocalBusiness com dado inventado.
	 *
	 * @return array
	 */
	public static function organizacao() {
		$org  = SV_Seo_Settings::org();
		$home = home_url( '/' );

		$nome = '' !== $org['name'] ? $org['name'] : (string) get_bloginfo( 'name' );

		$no = array(
			'@type' => array( 'Organization', 'ProfessionalService' ),
			'@id'   => $home . '#organization',
			'name'  => $nome,
			'url'   => $home,
		);

		if ( '' !== $org['legal'] ) {
			$no['legalName'] = $org['legal'];
		}

		$logo = self::url_logo( $org );

		if ( '' !== $logo ) {
			$no['logo'] = array(
				'@type' => 'ImageObject',
				'url'   => $logo,
			);
		}

		if ( '' !== $org['phone'] ) {
			$no['telephone'] = $org['phone'];
		}

		if ( '' !== $org['email'] ) {
			$no['email'] = $org['email'];
		}

		$redes = array();

		foreach ( array( 'instagram', 'linkedin', 'whatsapp' ) as $campo ) {
			if ( ! empty( $org[ $campo ] ) ) {
				$redes[] = $org[ $campo ];
			}
		}

		if ( ! empty( $redes ) ) {
			$no['sameAs'] = array_values( array_unique( $redes ) );
		}

		if ( '' !== $org['area'] ) {
			$no['areaServed'] = $org['area'];
		}

		if ( '' !== $org['founding'] ) {
			$no['foundingDate'] = $org['founding'];
		}

		return $no;
	}

	/**
	 * WebSite do site, ligado à Organization.
	 *
	 * @return array
	 */
	public static function website() {
		$home = home_url( '/' );

		return array(
			'@type'      => 'WebSite',
			'@id'        => $home . '#website',
			'url'        => $home,
			'name'       => (string) get_bloginfo( 'name' ),
			'publisher'  => array( '@id' => $home . '#organization' ),
			'inLanguage' => 'pt-BR',
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => array(
					'@type'       => 'EntryPoint',
					'urlTemplate' => $home . '?s={search_term_string}',
				),
				'query-input' => 'required name=search_term_string',
			),
		);
	}

	/**
	 * WebPage da tela atual.
	 *
	 * @param WP_Post $post Post em contexto.
	 * @return array
	 */
	public static function pagina( $post ) {
		$url   = (string) get_permalink( $post );
		$home  = home_url( '/' );
		$cfg   = SV_Seo_Settings::get();
		$tpl   = ( 'page' === $post->post_type ) ? $cfg['page_title_tpl'] : $cfg['post_title_tpl'];
		$titulo = SV_Seo_Head::montar_titulo( $post, $tpl );

		$no = array(
			'@type'      => 'WebPage',
			'@id'        => $url . '#webpage',
			'url'        => $url,
			'name'       => $titulo,
			'isPartOf'   => array( '@id' => $home . '#website' ),
			'inLanguage' => 'pt-BR',
		);

		$desc = (string) SV_Seo_Meta::get( $post->ID, 'desc' );

		if ( '' !== $desc ) {
			$no['description'] = $desc;
		}

		$imagem = SV_Seo_Head::imagem_social( $post, SV_Seo_Settings::org() );

		if ( '' !== $imagem ) {
			$no['primaryImageOfPage'] = array(
				'@type' => 'ImageObject',
				'url'   => $imagem,
			);
		}

		$no['datePublished'] = mysql2date( 'c', $post->post_date_gmt, false );
		$no['dateModified']  = mysql2date( 'c', $post->post_modified_gmt, false );

		return $no;
	}

	/**
	 * Article do post.
	 *
	 * @param WP_Post $post Post em contexto.
	 * @return array
	 */
	public static function artigo( $post ) {
		$url  = (string) get_permalink( $post );
		$home = home_url( '/' );
		$cfg  = SV_Seo_Settings::get();
		$no   = array(
			'@type'            => 'Article',
			'@id'              => $url . '#article',
			'isPartOf'         => array( '@id' => $url . '#webpage' ),
			'mainEntityOfPage' => array( '@id' => $url . '#webpage' ),
			'headline'         => SV_Seo_Head::montar_titulo( $post, $cfg['post_title_tpl'] ),
			'datePublished'    => mysql2date( 'c', $post->post_date_gmt, false ),
			'dateModified'     => mysql2date( 'c', $post->post_modified_gmt, false ),
			'inLanguage'       => 'pt-BR',
			'publisher'        => array( '@id' => $home . '#organization' ),
		);

		$desc = (string) SV_Seo_Meta::get( $post->ID, 'desc' );

		if ( '' !== $desc ) {
			$no['description'] = $desc;
		}

		$imagem = SV_Seo_Head::imagem_social( $post, SV_Seo_Settings::org() );

		if ( '' !== $imagem ) {
			$no['image'] = $imagem;
		}

		$autor_id = (int) $post->post_author;

		if ( $autor_id > 0 ) {
			$no['author'] = array( '@id' => get_author_posts_url( $autor_id ) . '#person' );
		}

		return $no;
	}

	/**
	 * Person do autor do post.
	 *
	 * @param WP_Post $post Post em contexto.
	 * @return array
	 */
	public static function autor( $post ) {
		$autor_id = (int) $post->post_author;

		if ( $autor_id <= 0 ) {
			return array();
		}

		$user = get_userdata( $autor_id );

		if ( ! $user ) {
			return array();
		}

		$no = array(
			'@type' => 'Person',
			'@id'   => get_author_posts_url( $autor_id ) . '#person',
			'name'  => $user->display_name,
		);

		if ( ! empty( $user->description ) ) {
			$no['description'] = wp_strip_all_tags( (string) $user->description );
		}

		$site = (string) $user->user_url;

		if ( '' !== $site ) {
			$no['url'] = $site;
		}

		return $no;
	}

	/**
	 * Migalhas de navegação do conteúdo.
	 *
	 * Recomendação do Google: seguir o caminho do usuário, não o da URL.
	 * O último item não leva "item", porque é a própria página.
	 *
	 * @param WP_Post $post Post em contexto.
	 * @return array
	 */
	public static function migalhas( $post ) {
		$lista = array(
			array(
				'@type'    => 'ListItem',
				'position' => 1,
				'name'     => 'Início',
				'item'     => home_url( '/' ),
			),
		);

		if ( 'post' === $post->post_type ) {
			$categorias = get_the_category( $post->ID );

			if ( ! empty( $categorias ) ) {
				$cat  = $categorias[0];
				$link = get_category_link( $cat );

				if ( ! is_wp_error( $link ) ) {
					$lista[] = array(
						'@type'    => 'ListItem',
						'position' => 2,
						'name'     => $cat->name,
						'item'     => $link,
					);
				}
			}
		}

		$lista[] = array(
			'@type'    => 'ListItem',
			'position' => count( $lista ) + 1,
			'name'     => (string) $post->post_title,
		);

		return $lista;
	}

	/**
	 * URL do logo da empresa.
	 *
	 * @param array $org Dados da empresa.
	 * @return string
	 */
	private static function url_logo( $org ) {
		if ( ! empty( $org['logo'] ) ) {
			return (string) $org['logo'];
		}

		$icone = get_site_icon_url( 512 );

		return $icone ? (string) $icone : '';
	}
}
