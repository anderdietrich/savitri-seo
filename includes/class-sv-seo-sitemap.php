<?php
/**
 * Sitemap próprio em /sv-sitemap.xml.
 *
 * O core já gera /wp-sitemap.xml, mas ele lista tudo o que é público — e o
 * Google reclamou no Search Console de URL que não deveria estar lá (anexo,
 * página em noindex). Aqui a lista é uma só: o que o plugin considera
 * indexável. Menos URL, todas boas.
 *
 * @package Savitri_Seo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Gera e serve o sitemap.
 */
class SV_Seo_Sitemap {

	/** Caminho relativo do sitemap. */
	const SLUG = 'sv-sitemap.xml';

	/** Nome da query var que marca a rota. */
	const VAR_QUERY = 'sv_seo_sitemap';

	/**
	 * Registra os hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'registrar_rota' ) );
		add_filter( 'wp_sitemaps_enabled', array( __CLASS__, 'desligar_core' ) );
		add_action( 'template_redirect', array( __CLASS__, 'servir' ), 1 );
		add_filter( 'robots_txt', array( __CLASS__, 'robots' ), 10, 2 );
	}

	/**
	 * Diz se o sitemap está ligado na configuração.
	 *
	 * Nasce ligado: sitemap é ganho, não risco.
	 *
	 * @return bool
	 */
	public static function ligado() {
		$cfg = SV_Seo_Settings::get();

		return ! empty( $cfg['sitemap_enabled'] );
	}

	/**
	 * Cria a regra de rewrite da rota própria.
	 *
	 * @return void
	 */
	public static function registrar_rota() {
		add_rewrite_rule( '^' . preg_quote( self::SLUG, '/' ) . '$', 'index.php?' . self::VAR_QUERY . '=1', 'top' );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
	}

	/**
	 * Autoriza a query var.
	 *
	 * @param array $vars Vars existentes.
	 * @return array
	 */
	public static function query_vars( $vars ) {
		$vars[] = self::VAR_QUERY;

		return $vars;
	}

	/**
	 * Desliga o sitemap do core quando o nosso está no ar.
	 *
	 * Dois sitemaps no robots.txt confundem o rastreador e dividem os dados
	 * de cobertura entre duas propriedades.
	 *
	 * @param bool $ligado Estado atual.
	 * @return bool
	 */
	public static function desligar_core( $ligado ) {
		if ( self::ligado() ) {
			return false;
		}

		return $ligado;
	}

	/**
	 * URL pública do sitemap.
	 *
	 * @return string
	 */
	public static function url() {
		return home_url( '/' . self::SLUG );
	}

	/**
	 * Diz se a requisição atual pede o sitemap.
	 *
	 * Duas portas: a query var (rota de rewrite, o caminho normal) e o
	 * caminho cru da URL. A segunda existe porque a regra de rewrite só vale
	 * depois de um flush_rewrite_rules(); sem ela, um plugin atualizado por
	 * cima responderia 404 até alguém salvar os permalinks.
	 *
	 * @return bool
	 */
	public static function requisicao() {
		if ( get_query_var( self::VAR_QUERY ) ) {
			return true;
		}

		$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
		$uri = (string) wp_parse_url( $uri, PHP_URL_PATH );

		return (bool) preg_match( '#/' . preg_quote( self::SLUG, '#' ) . '$#', $uri );
	}

	/**
	 * Responde a rota com o XML.
	 *
	 * @return void
	 */
	public static function servir() {
		if ( ! self::requisicao() ) {
			return;
		}

		if ( ! self::ligado() ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			return;
		}

		$xml = self::xml();

		status_header( 200 );
		header( 'Content-Type: application/xml; charset=UTF-8' );
		header( 'X-Robots-Tag: noindex, follow', true );

		echo $xml; // phpcs:ignore WordPress.Security.EscapeOutput -- XML já escapado.
		exit;
	}

	/**
	 * Acrescenta a linha do sitemap ao robots.txt.
	 *
	 * @param string $saida   Conteúdo atual.
	 * @param bool   $publico Se o site é público.
	 * @return string
	 */
	public static function robots( $saida, $publico = true ) {
		if ( ! self::ligado() || ! $publico ) {
			return $saida;
		}

		if ( false !== strpos( $saida, self::SLUG ) ) {
			return $saida;
		}

		return rtrim( (string) $saida ) . "\nSitemap: " . self::url() . "\n";
	}

	/**
	 * Lista de URLs indexáveis, com a data da última alteração.
	 *
	 * Fonte: posts e páginas publicados. Anexo fica de fora (o core já os
	 * marcava como noindex), e quem estiver marcado noindex no plugin também.
	 *
	 * @return array Lista de array( 'loc' => string, 'lastmod' => string ).
	 */
	public static function entradas() {
		$itens = get_posts(
			array(
				'post_type'              => array( 'post', 'page' ),
				'post_status'            => 'publish',
				'posts_per_page'         => -1,
				'orderby'                => 'modified',
				'order'                  => 'DESC',
				'no_found_rows'          => true,
				'ignore_sticky_posts'    => true,
				'update_post_term_cache' => false,
				'update_post_meta_cache' => false,
			)
		);

		$entradas = array();
		$vistos   = array();

		foreach ( (array) $itens as $post ) {
			if ( ! $post instanceof WP_Post ) {
				continue;
			}

			if ( SV_Seo_Meta::is_noindex( $post->ID ) ) {
				continue;
			}

			// A página de posts aparece na lista de páginas; ela é indexável.
			$loc = (string) get_permalink( $post );

			if ( '' === $loc || isset( $vistos[ $loc ] ) ) {
				continue;
			}

			$vistos[ $loc ] = true;

			$entradas[] = array(
				'loc'     => $loc,
				'lastmod' => mysql2date( 'c', $post->post_modified_gmt, false ),
			);
		}

		/**
		 * Permite acrescentar ou remover URLs do sitemap.
		 *
		 * @param array $entradas Lista já filtrada.
		 */
		return (array) apply_filters( 'sv_seo_sitemap_entradas', $entradas );
	}

	/**
	 * Monta o XML.
	 *
	 * Só `loc` e `lastmod`: o Google ignora `changefreq` e `priority` desde
	 * 2023, e publicá-los passa a impressão de que valem algo.
	 *
	 * @return string
	 */
	public static function xml() {
		$linhas   = array();
		$linhas[] = '<?xml version="1.0" encoding="UTF-8"?>';
		$linhas[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

		foreach ( self::entradas() as $e ) {
			$linhas[] = "\t<url>";
			$linhas[] = "\t\t<loc>" . esc_url( $e['loc'] ) . '</loc>';

			if ( ! empty( $e['lastmod'] ) ) {
				$linhas[] = "\t\t<lastmod>" . esc_html( $e['lastmod'] ) . '</lastmod>';
			}

			$linhas[] = "\t</url>";
		}

		$linhas[] = '</urlset>';

		return implode( "\n", $linhas ) . "\n";
	}
}
