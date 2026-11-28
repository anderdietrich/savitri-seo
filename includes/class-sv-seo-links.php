<?php
/**
 * Mapa de links internos, páginas órfãs e sugestão de link.
 *
 * O que o módulo faz, em uma frase: lê o texto de todas as páginas
 * publicadas, anota quem aponta para quem e devolve a lista de páginas que
 * ninguém linka — com uma sugestão de onde colocar o link, tirada do próprio
 * texto do site.
 *
 * Duas honestidades importantes, que o painel também declara:
 *
 * 1. Só o texto das páginas entra na conta. Link que vive no menu, no
 *    rodapé ou num widget não passa por `post_content`, então não é lido.
 *    Por isso a página que está no menu não é chamada de órfã: ela aparece
 *    em "só o menu aponta", que é outra coisa.
 * 2. O conteúdo do Elementor mora em `_elementor_data`, não no texto. Nas
 *    páginas deste site o conteúdo está no `post_content` (é HTML herdado
 *    do site antigo), então o mapa as enxerga. Numa página montada só no
 *    Elementor o módulo não vê link nenhum — e prefere dizer isso a chutar.
 *
 * @package Savitri_Seo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Links internos entre os conteúdos do site.
 */
class SV_Seo_Links {

	/** Quantas sugestões, no máximo, por página órfã. */
	const SUGESTOES_MAX = 3;

	/** Quantos caracteres de contexto em cada lado do trecho sugerido. */
	const JANELA_TRECHO = 90;

	/** Quantas páginas órfãs o painel examina por vez. */
	const ORFAS_MAX = 40;

	/** Resultado do mapa nesta requisição (a tela chama mais de uma vez). */
	private static $mapa = null;

	/** Texto limpo por conteúdo, para não repetir o trabalho a cada sugestão. */
	private static $textos = array();

	/** Texto normalizado por conteúdo, pelo mesmo motivo. */
	private static $normalizados = array();

	/**
	 * Registra os hooks.
	 *
	 * O módulo se veste sozinho, como o de análise: carrega a própria folha
	 * de estilo. Assim ele entra no site sem exigir mudança no CSS do painel.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Telas que recebem a folha de estilo deste módulo.
	 *
	 * @return array
	 */
	public static function telas() {
		return array(
			'savitri_page_sv-seo',
			'toplevel_page_sv-seo',
			'admin_page_sv-seo',
		);
	}

	/**
	 * Folha de estilo própria (assets/admin-links.css).
	 *
	 * @param string $hook Tela atual.
	 * @return void
	 */
	public static function assets( $hook ) {
		if ( ! in_array( $hook, self::telas(), true ) ) {
			return;
		}

		wp_enqueue_style(
			'sv-seo-links',
			SV_SEO_URL . 'assets/admin-links.css',
			array(),
			( defined( 'SV_SEO_VERSION' ) ? SV_SEO_VERSION : '1' )
		);
	}

	// ------------------------------------------------------------------ dados

	/**
	 * Conteúdos que entram no mapa: posts e páginas publicados.
	 *
	 * Rascunho fica de fora de propósito: link de rascunho não existe para
	 * quem visita o site, e contá-lo esconderia uma página órfã de verdade.
	 * Anexo também fica fora (não é conteúdo editorial).
	 *
	 * @return array Lista de WP_Post.
	 */
	public static function conteudos() {
		if ( ! function_exists( 'get_posts' ) ) {
			return array();
		}

		$itens = get_posts(
			array(
				'post_type'        => array( 'post', 'page' ),
				'post_status'      => 'publish',
				'posts_per_page'   => -1,
				'orderby'          => 'title',
				'order'            => 'ASC',
				'suppress_filters' => true,
			)
		);

		$saida = array();

		foreach ( (array) $itens as $post ) {
			if ( ! $post instanceof WP_Post ) {
				continue;
			}

			if ( 'publish' !== (string) $post->post_status ) {
				continue;
			}

			if ( ! in_array( (string) $post->post_type, array( 'post', 'page' ), true ) ) {
				continue;
			}

			$saida[] = $post;
		}

		return $saida;
	}

	/**
	 * Host do site, sem "www." e em minúsculas.
	 *
	 * @return string
	 */
	public static function host_do_site() {
		$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );

		return (string) preg_replace( '/^www\./', '', $host );
	}

	/**
	 * Endereço de um link interno, reduzido a um caminho comparável.
	 *
	 * Devolve '' quando o link não é interno ou não aponta para conteúdo:
	 * âncora (#secao), mailto:, tel:, javascript:, data: e outro domínio.
	 * "https://site/x/", "//site/x" e "/x" viram todos "/x".
	 *
	 * @param string $href Endereço cru do href.
	 * @param string $host Host do site (opcional).
	 * @return string Caminho normalizado, ou '' se não for interno.
	 */
	public static function normalizar_href( $href, $host = '' ) {
		$href = trim( html_entity_decode( (string) $href, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );

		if ( '' === $href || 0 === strpos( $href, '#' ) ) {
			return '';
		}

		if ( preg_match( '#^(mailto|tel|javascript|data|sms|whatsapp):#i', $href ) ) {
			return '';
		}

		$host = '' !== $host ? $host : self::host_do_site();

		$partes = wp_parse_url( $href );

		if ( false === $partes || ! is_array( $partes ) ) {
			return '';
		}

		if ( ! empty( $partes['host'] ) ) {
			$h = strtolower( (string) $partes['host'] );
			$h = (string) preg_replace( '/^www\./', '', $h );

			if ( '' !== $host && $h !== $host ) {
				return '';
			}
		}

		$caminho = isset( $partes['path'] ) ? (string) $partes['path'] : '/';

		return self::normalizar_caminho( $caminho );
	}

	/**
	 * Forma única de um caminho, para comparar e para exibir.
	 *
	 * Começa com barra, sem barra repetida e com a barra final do permalink
	 * do WordPress ("/sobre" e "/sobre/" são a mesma página). A raiz fica "/".
	 *
	 * @param string $caminho Caminho cru.
	 * @return string
	 */
	public static function normalizar_caminho( $caminho ) {
		$caminho = rawurldecode( (string) $caminho );
		$caminho = (string) preg_replace( '#/+#', '/', '/' . ltrim( $caminho, '/' ) );

		if ( '/' === $caminho ) {
			return '/';
		}

		// Arquivo com extensão não ganha barra final: "/a.pdf/" é outro endereço.
		if ( preg_match( '#\.[a-z0-9]{2,5}$#i', $caminho ) ) {
			return rtrim( $caminho, '/' );
		}

		return rtrim( $caminho, '/' ) . '/';
	}

	/**
	 * Endereços internos citados no HTML de um conteúdo.
	 *
	 * Só o atributo href de <a>: um <img src="/x.png"> não é link interno.
	 *
	 * @param string $html Conteúdo bruto.
	 * @return array Lista de caminhos normalizados, sem repetição.
	 */
	public static function links_do_html( $html ) {
		$html = (string) $html;

		if ( '' === trim( $html ) ) {
			return array();
		}

		preg_match_all( '/<a\b[^>]*?href\s*=\s*(["\'])(.*?)\1/is', $html, $m );

		$host  = self::host_do_site();
		$saida = array();

		foreach ( (array) ( $m[2] ?? array() ) as $href ) {
			$caminho = self::normalizar_href( $href, $host );

			if ( '' !== $caminho ) {
				$saida[ $caminho ] = true;
			}
		}

		return array_keys( $saida );
	}

	/**
	 * Índice caminho => ID de conteúdo.
	 *
	 * Duas chaves por conteúdo (com e sem barra final) porque o mesmo destino
	 * é escrito das duas formas no site. Se dois conteúdos disputarem a mesma
	 * URL, o primeiro fica: URL repetida é problema de conteúdo, não do mapa.
	 *
	 * @param array $posts Conteúdos.
	 * @return array
	 */
	public static function indice_permalinks( $posts ) {
		$indice = array();

		foreach ( (array) $posts as $post ) {
			$link = (string) get_permalink( $post );

			if ( '' === $link ) {
				continue;
			}

			$caminho = (string) wp_parse_url( $link, PHP_URL_PATH );

			if ( '' === $caminho ) {
				continue;
			}

			$chave = self::normalizar_caminho( $caminho );

			if ( ! isset( $indice[ $chave ] ) ) {
				$indice[ $chave ] = (int) $post->ID;
			}
		}

		return $indice;
	}

	/**
	 * Descobre o conteúdo de destino de um caminho.
	 *
	 * Aceita também link no formato "?p=123" / "?page_id=123", que é como o
	 * WordPress escreve endereço de conteúdo em alguns lugares.
	 *
	 * @param string $caminho Caminho normalizado.
	 * @param array  $indice  Índice caminho => ID.
	 * @param array  $por_id  Conteúdos por ID.
	 * @return int|null
	 */
	public static function resolver( $caminho, $indice, $por_id ) {
		$caminho = (string) $caminho;

		if ( '' === $caminho ) {
			return null;
		}

		if ( isset( $indice[ $caminho ] ) ) {
			return (int) $indice[ $caminho ];
		}

		// Link para a raiz do site cai na página inicial, que normalmente tem
		// permalink próprio ("/home/") e por isso não está no índice.
		if ( '/' === $caminho || '' === $caminho ) {
			$inicial = (int) get_option( 'page_on_front' );

			if ( $inicial > 0 && isset( $por_id[ $inicial ] ) ) {
				return $inicial;
			}
		}

		// "?p=12": o caminho chega como "/" e o ID vem na consulta original,
		// por isso esta segunda tentativa olha o formato cru.
		if ( preg_match( '/[?&](?:p|page_id)=(\d+)/', $caminho, $m ) ) {
			$id = (int) $m[1];

			if ( isset( $por_id[ $id ] ) ) {
				return $id;
			}
		}

		return null;
	}

	/**
	 * IDs de conteúdo que aparecem em algum menu do site.
	 *
	 * Existe para não chamar de órfã a página que está no menu: o link é
	 * real, só não está no texto. Quando a função do WordPress não existe
	 * (teste sem WordPress), devolve vazio e toda órfã é órfã.
	 *
	 * @return array
	 */
	public static function ids_do_menu() {
		if ( ! function_exists( 'wp_get_nav_menus' ) || ! function_exists( 'wp_get_nav_menu_items' ) ) {
			return array();
		}

		$ids = array();

		foreach ( (array) wp_get_nav_menus() as $menu ) {
			$itens = wp_get_nav_menu_items( $menu );

			foreach ( (array) $itens as $item ) {
				$alvo = isset( $item->object_id ) ? (int) $item->object_id : 0;

				if ( $alvo > 0 && 'post_type' === (string) ( $item->type ?? '' ) ) {
					$ids[ $alvo ] = true;
				}
			}
		}

		return array_keys( $ids );
	}

	/**
	 * O mapa inteiro: quem aponta para quem.
	 *
	 * @return array {
	 *     @type array $posts    ID => WP_Post.
	 *     @type array $entradas ID => lista de IDs que linkam para ele.
	 *     @type array $saidas   ID => lista de IDs para onde ele linka.
	 *     @type array $menu     IDs que estão em algum menu.
	 *     @type array $quebrados Caminho interno => quantos conteúdos o citam (destino não publicado).
	 * }
	 */
	public static function mapa() {
		if ( null !== self::$mapa ) {
			return self::$mapa;
		}

		$posts  = self::conteudos();
		$por_id = array();

		foreach ( $posts as $post ) {
			$por_id[ (int) $post->ID ] = $post;
		}

		$indice    = self::indice_permalinks( $posts );
		$entradas  = array();
		$saidas    = array();
		$quebrados = array();

		foreach ( $posts as $post ) {
			$id    = (int) $post->ID;
			$alvos = array();

			foreach ( self::links_do_html( (string) $post->post_content ) as $caminho ) {
				$destino = self::resolver( $caminho, $indice, $por_id );

				if ( null === $destino ) {
					// Pode ser link para conteúdo não publicado, para arquivo
					// de categoria ou para página que não existe. Só conta se
					// o caminho não for de arquivo nem de área do sistema.
					if ( self::caminho_de_conteudo( $caminho ) ) {
						$quebrados[ $caminho ] = ( $quebrados[ $caminho ] ?? 0 ) + 1;
					}

					continue;
				}

				if ( $destino === $id ) {
					continue;
				}

				$alvos[ $destino ] = true;

				if ( ! isset( $entradas[ $destino ] ) || ! in_array( $id, $entradas[ $destino ], true ) ) {
					$entradas[ $destino ][] = $id;
				}
			}

			$saidas[ $id ] = array_keys( $alvos );
		}

		foreach ( $entradas as $destino => $origens ) {
			sort( $origens );
			$entradas[ $destino ] = array_values( array_unique( $origens ) );
		}

		ksort( $quebrados );

		self::$mapa = array(
			'posts'     => $por_id,
			'entradas'  => $entradas,
			'saidas'    => $saidas,
			'menu'      => self::ids_do_menu(),
			'quebrados' => $quebrados,
		);

		return self::$mapa;
	}

	/**
	 * Zera o mapa guardado na memória.
	 *
	 * Serve para o teste: cada cenário precisa de um mapa novo.
	 *
	 * @return void
	 */
	public static function limpar() {
		self::$mapa          = null;
		self::$textos        = array();
		self::$normalizados  = array();
	}

	/**
	 * Diz se um caminho deveria ser um conteúdo do site.
	 *
	 * Fica de fora o que é arquivo (categoria, tag, autor, data), área do
	 * sistema (/wp-admin, /wp-content) e arquivo estático com extensão.
	 *
	 * @param string $caminho Caminho normalizado.
	 * @return bool
	 */
	public static function caminho_de_conteudo( $caminho ) {
		$caminho = (string) $caminho;

		if ( '' === $caminho || '/' === $caminho ) {
			return false;
		}

		if ( preg_match( '#^/(wp-admin|wp-login|wp-json|wp-content|wp-includes|feed|comments|cart|checkout)(/|$)#i', $caminho ) ) {
			return false;
		}

		if ( preg_match( '#\.[a-z0-9]{2,5}$#i', $caminho ) ) {
			return false;
		}

		if ( preg_match( '#^/(category|categoria|tag|tagged|author|autor|page|search|busca)(/|$)#i', $caminho ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Páginas sem nenhum link interno no texto.
	 *
	 * Fica de fora: a página inicial (alcançável por qualquer endereço do
	 * site) e o que está em noindex (não precisa de link, precisa sair do
	 * índice ou virar conteúdo).
	 *
	 * @param array $mapa Mapa já calculado (opcional).
	 * @return array Lista de ['post','menu','entradas','saidas'].
	 */
	public static function orfaos( $mapa = null ) {
		$mapa = is_array( $mapa ) ? $mapa : self::mapa();

		$inicial = 0;

		if ( 'page' === (string) get_option( 'show_on_front' ) ) {
			$inicial = (int) get_option( 'page_on_front' );
		}

		$saida = array();

		foreach ( $mapa['posts'] as $id => $post ) {
			$id = (int) $id;

			if ( $id === $inicial ) {
				continue;
			}

			if ( class_exists( 'SV_Seo_Meta' ) && SV_Seo_Meta::is_noindex( $id ) ) {
				continue;
			}

			$entradas = isset( $mapa['entradas'][ $id ] ) ? (array) $mapa['entradas'][ $id ] : array();

			if ( ! empty( $entradas ) ) {
				continue;
			}

			$saida[] = array(
				'post'     => $post,
				'menu'     => in_array( $id, (array) $mapa['menu'], true ),
				'saidas'   => isset( $mapa['saidas'][ $id ] ) ? count( (array) $mapa['saidas'][ $id ] ) : 0,
				'entradas' => 0,
			);
		}

		// Primeiro as que ninguém alcança de jeito nenhum.
		usort(
			$saida,
			function ( $a, $b ) {
				if ( $a['menu'] !== $b['menu'] ) {
					return $a['menu'] ? 1 : -1;
				}

				return strcasecmp( (string) $a['post']->post_title, (string) $b['post']->post_title );
			}
		);

		return $saida;
	}

	/**
	 * Palavras que identificam um conteúdo, para achar quem fala dele.
	 *
	 * Com palavra-chave definida no editor, ela manda: é a escolha do autor.
	 * Sem ela, usa as palavras do título com quatro letras ou mais, sem as
	 * de ligação — "Preparar a empresa para a venda" vira preparar/empresa/venda.
	 *
	 * @param WP_Post $post Conteúdo.
	 * @return array Lista de palavras normalizadas.
	 */
	public static function termos( $post ) {
		if ( ! is_object( $post ) || ! isset( $post->ID ) ) {
			return array();
		}

		$chave = '';

		if ( class_exists( 'SV_Seo_Meta' ) ) {
			$chave = trim( (string) SV_Seo_Meta::get( (int) $post->ID, 'focus' ) );
		}

		$fonte = '' !== $chave ? $chave : (string) $post->post_title;

		if ( ! class_exists( 'SV_Seo_Analysis' ) ) {
			return array();
		}

		$limpo = SV_Seo_Analysis::normalizar_texto( $fonte );

		if ( '' === $limpo ) {
			return array();
		}

		$ligacoes = SV_Seo_Analysis::ligacoes();
		$termos   = array();

		foreach ( explode( ' ', $limpo ) as $palavra ) {
			if ( in_array( $palavra, $ligacoes, true ) ) {
				continue;
			}

			if ( mb_strlen( $palavra, 'UTF-8' ) < 4 ) {
				continue;
			}

			$termos[ $palavra ] = true;
		}

		return array_keys( $termos );
	}

	/**
	 * Trecho do texto em volta da primeira ocorrência de uma palavra.
	 *
	 * O trecho é o que o Anderson lê para decidir onde pôr o link: mostrar
	 * a frase real vale mais que mostrar "encontrado no parágrafo 3".
	 *
	 * @param string $texto  Texto limpo (sem HTML).
	 * @param string $agulha Palavra ou frase procurada.
	 * @param int    $janela Quantos caracteres de cada lado.
	 * @return string
	 */
	public static function trecho( $texto, $agulha, $janela = self::JANELA_TRECHO ) {
		$texto  = trim( (string) preg_replace( '/\s+/u', ' ', (string) $texto ) );
		$agulha = trim( (string) $agulha );

		if ( '' === $texto ) {
			return '';
		}

		$pos = '' !== $agulha ? mb_stripos( $texto, $agulha, 0, 'UTF-8' ) : false;

		if ( false === $pos ) {
			// Sem a palavra exata (o texto pode estar noutra flexão), usa o
			// começo do conteúdo: ainda dá o contexto de onde olhar.
			$inicio = 0;
			$fim    = min( mb_strlen( $texto, 'UTF-8' ), ( $janela * 2 ) + 40 );
		} else {
			$inicio = max( 0, $pos - $janela );
			$fim    = min( mb_strlen( $texto, 'UTF-8' ), $pos + mb_strlen( $agulha, 'UTF-8' ) + $janela );
		}

		$pedaco = mb_substr( $texto, $inicio, $fim - $inicio, 'UTF-8' );

		if ( $inicio > 0 ) {
			// Recua até o primeiro espaço para não começar no meio da palavra.
			$espaco = mb_strpos( $pedaco, ' ', 0, 'UTF-8' );

			if ( false !== $espaco && $espaco < 20 ) {
				$pedaco = mb_substr( $pedaco, $espaco + 1, null, 'UTF-8' );
			}

			$pedaco = '…' . $pedaco;
		}

		if ( $fim < mb_strlen( $texto, 'UTF-8' ) ) {
			$ultimo = mb_strrpos( $pedaco, ' ', 0, 'UTF-8' );

			if ( false !== $ultimo && ( mb_strlen( $pedaco, 'UTF-8' ) - $ultimo ) < 20 ) {
				$pedaco = mb_substr( $pedaco, 0, $ultimo, 'UTF-8' );
			}

			$pedaco .= '…';
		}

		return trim( $pedaco );
	}

	/**
	 * Sugestões de onde colocar um link para esta página.
	 *
	 * Critério: o conteúdo de origem fala do assunto (tem a palavra-chave,
	 * quando existe; ou pelo menos duas palavras do título), ainda não linka
	 * para a página, e é outra página. Ordena por número de termos casados e
	 * por data de modificação — o texto mais recente é mais provável de ser
	 * editado.
	 *
	 * @param WP_Post $alvo Conteúdo sem link de entrada.
	 * @param array   $mapa Mapa já calculado.
	 * @return array Lista de ['post','trecho','termos'].
	 */
	public static function sugestoes( $alvo, $mapa = null ) {
		$mapa = is_array( $mapa ) ? $mapa : self::mapa();

		if ( ! is_object( $alvo ) || ! isset( $alvo->ID ) ) {
			return array();
		}

		$id_alvo = (int) $alvo->ID;
		$termos  = self::termos( $alvo );

		if ( empty( $termos ) || ! class_exists( 'SV_Seo_Analysis' ) ) {
			return array();
		}

		$chave = class_exists( 'SV_Seo_Meta' ) ? trim( (string) SV_Seo_Meta::get( $id_alvo, 'focus' ) ) : '';

		// Quantos termos precisam aparecer. Com palavra-chave, a frase
		// inteira é exigida (comparação frouxa, sem as ligações); sem ela,
		// duas palavras do título já dizem que o texto fala do assunto — e
		// título de uma palavra só exige aquela.
		$exigido = count( $termos ) > 1 ? 2 : 1;

		$candidatos = array();

		foreach ( $mapa['posts'] as $id => $post ) {
			$id = (int) $id;

			if ( $id === $id_alvo ) {
				continue;
			}

			$origem_saidas = isset( $mapa['saidas'][ $id ] ) ? (array) $mapa['saidas'][ $id ] : array();

			if ( in_array( $id_alvo, $origem_saidas, true ) ) {
				continue;
			}

			$texto = self::texto( $post );

			if ( '' === $texto ) {
				continue;
			}

			$normalizado = self::normalizado( $post );

			$casados = 0;

			foreach ( $termos as $termo ) {
				if ( SV_Seo_Analysis::contem_palavra( $normalizado, $termo ) ) {
					$casados++;
				}
			}

			if ( $casados < $exigido ) {
				continue;
			}

			if ( '' !== $chave && ! SV_Seo_Analysis::contem_palavras_da_chave( $normalizado, $chave ) ) {
				continue;
			}

			// A agulha do trecho: a palavra-chave quando existe (é a frase
			// que o autor reconhece), senão o termo que casou primeiro.
			$agulha = '' !== $chave ? $chave : '';

			if ( '' === $agulha ) {
				foreach ( $termos as $termo ) {
					if ( SV_Seo_Analysis::contem_palavra( $normalizado, $termo ) ) {
						$agulha = $termo;
						break;
					}
				}
			}

			$candidatos[] = array(
				'post'   => $post,
				'trecho' => self::trecho( $texto, $agulha ),
				'termos' => $casados,
				'quando' => (string) $post->post_modified_gmt,
			);
		}

		usort(
			$candidatos,
			function ( $a, $b ) {
				if ( $a['termos'] !== $b['termos'] ) {
					return $b['termos'] <=> $a['termos'];
				}

				return strcmp( (string) $b['quando'], (string) $a['quando'] );
			}
		);

		return array_slice( $candidatos, 0, self::SUGESTOES_MAX );
	}

	/**
	 * Texto puro de um conteúdo.
	 *
	 * @param WP_Post $post Conteúdo.
	 * @return string
	 */
	public static function texto( $post ) {
		if ( ! is_object( $post ) || ! isset( $post->post_content ) ) {
			return '';
		}

		$id = (int) ( $post->ID ?? 0 );

		if ( $id > 0 && isset( self::$textos[ $id ] ) ) {
			return self::$textos[ $id ];
		}

		if ( class_exists( 'SV_Seo_Head' ) ) {
			$texto = (string) SV_Seo_Head::limpar_texto( strip_shortcodes( (string) $post->post_content ) );
		} else {
			$texto = trim( (string) wp_strip_all_tags( (string) $post->post_content ) );
		}

		if ( $id > 0 ) {
			self::$textos[ $id ] = $texto;
		}

		return $texto;
	}

	/**
	 * Texto normalizado de um conteúdo (sem acento, minúsculo), com cache.
	 *
	 * A aba de links normaliza o mesmo texto uma vez por página órfã; sem o
	 * cache isso viraria dezenas de varreduras do mesmo conteúdo.
	 *
	 * @param WP_Post $post Conteúdo.
	 * @return string
	 */
	public static function normalizado( $post ) {
		$id = (int) ( is_object( $post ) ? ( $post->ID ?? 0 ) : 0 );

		if ( $id > 0 && isset( self::$normalizados[ $id ] ) ) {
			return self::$normalizados[ $id ];
		}

		$texto = self::texto( $post );

		$saida = class_exists( 'SV_Seo_Analysis' ) ? SV_Seo_Analysis::normalizar_texto( $texto ) : $texto;

		if ( $id > 0 ) {
			self::$normalizados[ $id ] = $saida;
		}

		return $saida;
	}

	/**
	 * Quantos links internos de texto cada página recebe, em resumo.
	 *
	 * @param array $mapa Mapa já calculado.
	 * @return array
	 */
	public static function resumo( $mapa = null ) {
		$mapa = is_array( $mapa ) ? $mapa : self::mapa();

		$total    = count( $mapa['posts'] );
		$orfaos   = self::orfaos( $mapa );
		$sem_menu = 0;

		foreach ( $orfaos as $o ) {
			if ( ! $o['menu'] ) {
				$sem_menu++;
			}
		}

		$links = 0;

		foreach ( $mapa['saidas'] as $destinos ) {
			$links += count( (array) $destinos );
		}

		return array(
			'conteudos'    => $total,
			'orfaos'       => count( $orfaos ),
			'orfaos_reais' => $sem_menu,
			'so_menu'      => count( $orfaos ) - $sem_menu,
			'links'        => $links,
			'quebrados'    => count( $mapa['quebrados'] ),
		);
	}

	// ------------------------------------------------------------------- tela

	/**
	 * Aba "Links internos" do painel.
	 *
	 * @return void
	 */
	public static function painel() {
		$mapa   = self::mapa();
		$resumo = self::resumo( $mapa );
		$orfaos = self::orfaos( $mapa );
		?>
		<section class="sv-score sv-score--<?php echo esc_attr( $resumo['orfaos_reais'] > 0 ? 'media' : 'boa' ); ?>">
			<div class="sv-score__num">
				<span><?php echo esc_html( (string) $resumo['orfaos_reais'] ); ?></span>
				<small><?php echo esc_html( $resumo['orfaos_reais'] > 0 ? 'sem link' : 'sem órfã' ); ?></small>
			</div>
			<div class="sv-score__text">
				<h2>
					<?php
					if ( 0 === $resumo['orfaos_reais'] ) {
						esc_html_e( 'Toda página recebe pelo menos um link no texto', 'savitri-seo' );
					} else {
						esc_html_e( 'Páginas que ninguém linka no texto', 'savitri-seo' );
					}
					?>
				</h2>
				<p>
					<?php
					printf(
						/* translators: 1: conteúdos, 2: links internos */
						esc_html__( 'Li o texto de %1$s conteúdos publicados e encontrei %2$s links internos entre eles. Link de menu e de rodapé não entram nesta conta: eles aparecem à parte.', 'savitri-seo' ),
						esc_html( number_format_i18n( $resumo['conteudos'] ) ),
						esc_html( number_format_i18n( $resumo['links'] ) )
					);
					?>
				</p>
			</div>
		</section>

		<?php if ( ! empty( $mapa['quebrados'] ) ) : ?>
			<section class="sv-card sv-lk-aviso">
				<div class="sv-card__head">
					<div>
						<h2 class="sv-card__title"><?php esc_html_e( 'Links para endereço que não existe', 'savitri-seo' ); ?></h2>
						<p class="sv-card__hint"><?php esc_html_e( 'Estes caminhos aparecem no texto, mas não são de nenhuma página publicada. Ou o link está errado, ou a página saiu do ar.', 'savitri-seo' ); ?></p>
					</div>
				</div>
				<div class="sv-card__body">
					<ul class="sv-lk-lista">
						<?php foreach ( $mapa['quebrados'] as $caminho => $vezes ) : ?>
							<li>
								<code><?php echo esc_html( (string) $caminho ); ?></code>
								<span class="sv-sub">
									<?php
									printf(
										/* translators: %s: quantidade de conteúdos */
										esc_html( _n( 'citado em %s conteúdo', 'citado em %s conteúdos', (int) $vezes, 'savitri-seo' ) ),
										esc_html( number_format_i18n( (int) $vezes ) )
									);
									?>
								</span>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			</section>
		<?php endif; ?>

		<section class="sv-card">
			<div class="sv-card__head">
				<div>
					<h2 class="sv-card__title"><?php esc_html_e( 'Página por página', 'savitri-seo' ); ?></h2>
					<p class="sv-card__hint"><?php esc_html_e( 'Quantos links cada página dá e quantos recebe. As que recebem zero vêm primeiro.', 'savitri-seo' ); ?></p>
				</div>
			</div>
			<?php if ( empty( $mapa['posts'] ) ) : ?>
				<div class="sv-card__body">
					<p class="sv-empty"><?php esc_html_e( 'Nenhum conteúdo publicado ainda.', 'savitri-seo' ); ?></p>
				</div>
			<?php else : ?>
				<table class="sv-table sv-table--links">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Página', 'savitri-seo' ); ?></th>
							<th class="sv-col-num"><?php esc_html_e( 'Recebe', 'savitri-seo' ); ?></th>
							<th class="sv-col-num"><?php esc_html_e( 'Dá', 'savitri-seo' ); ?></th>
							<th><?php esc_html_e( 'Situação', 'savitri-seo' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php
						$linhas = array();

						foreach ( $mapa['posts'] as $id => $post ) {
							$id       = (int) $id;
							$entradas = isset( $mapa['entradas'][ $id ] ) ? count( (array) $mapa['entradas'][ $id ] ) : 0;
							$saidas   = isset( $mapa['saidas'][ $id ] ) ? count( (array) $mapa['saidas'][ $id ] ) : 0;

							$linhas[] = array(
								'post'     => $post,
								'entradas' => $entradas,
								'saidas'   => $saidas,
								'menu'     => in_array( $id, (array) $mapa['menu'], true ),
							);
						}

						usort(
							$linhas,
							function ( $a, $b ) {
								if ( $a['entradas'] !== $b['entradas'] ) {
									return $a['entradas'] <=> $b['entradas'];
								}

								return strcmp( (string) $a['post']->post_title, (string) $b['post']->post_title );
							}
						);

						foreach ( $linhas as $linha ) :
							$id = (int) $linha['post']->ID;

							if ( $linha['entradas'] > 0 ) {
								$situacao = '<span class="sv-tag sv-tag--ok">' . esc_html__( 'Linkada', 'savitri-seo' ) . '</span>';
							} elseif ( $linha['menu'] ) {
								$situacao = '<span class="sv-tag sv-tag--pendente">' . esc_html__( 'Só o menu aponta', 'savitri-seo' ) . '</span>';
							} else {
								$situacao = '<span class="sv-tag sv-tag--ruim">' . esc_html__( 'Ninguém linka', 'savitri-seo' ) . '</span>';
							}
							?>
							<tr>
								<td>
									<a class="sv-name" href="<?php echo esc_url( (string) get_permalink( $linha['post'] ) ); ?>"><?php echo esc_html( (string) $linha['post']->post_title ); ?></a>
									<span class="sv-sub"><?php echo esc_html( 'page' === $linha['post']->post_type ? 'Página' : 'Post' ); ?></span>
								</td>
								<td class="sv-col-num"><?php echo esc_html( (string) $linha['entradas'] ); ?></td>
								<td class="sv-col-num"><?php echo esc_html( (string) $linha['saidas'] ); ?></td>
								<td><?php echo $situacao; // phpcs:ignore WordPress.Security.EscapeOutput -- marcado acima. ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</section>

		<?php if ( ! empty( $orfaos ) ) : ?>
			<section class="sv-card">
				<div class="sv-card__head">
					<div>
						<h2 class="sv-card__title"><?php esc_html_e( 'Onde colocar o link', 'savitri-seo' ); ?></h2>
						<p class="sv-card__hint">
							<?php
							printf(
								/* translators: %d: limite de páginas examinadas */
								esc_html__( 'Para cada página sem link de entrada, os textos que já falam do assunto — até %d páginas por vez. O trecho é do texto publicado: abra a página e ponha o link ali.', 'savitri-seo' ),
								(int) self::ORFAS_MAX
							);
							?>
						</p>
					</div>
				</div>
				<div class="sv-card__body">
					<?php
					$examinadas = 0;

					foreach ( $orfaos as $orfa ) :
						if ( $examinadas >= self::ORFAS_MAX ) {
							break;
						}

						$examinadas++;
						$sugestoes = self::sugestoes( $orfa['post'], $mapa );
						?>
						<div class="sv-lk-bloco">
							<div class="sv-lk-alvo">
								<a class="sv-lk-alvo__nome" href="<?php echo esc_url( (string) get_permalink( $orfa['post'] ) ); ?>"><?php echo esc_html( (string) $orfa['post']->post_title ); ?></a>
								<span class="sv-sub">
									<?php
									if ( $orfa['menu'] ) {
										esc_html_e( 'Sem link no texto — está no menu', 'savitri-seo' );
									} else {
										esc_html_e( 'Sem link no texto e fora do menu', 'savitri-seo' );
									}
									?>
								</span>
							</div>

							<?php if ( empty( $sugestoes ) ) : ?>
								<p class="sv-lk-vazio"><?php esc_html_e( 'Nenhum texto publicado fala deste assunto. O caminho aqui é outro: ou a página vira conteúdo de verdade, ou sai do índice.', 'savitri-seo' ); ?></p>
							<?php else : ?>
								<ul class="sv-lk-sug">
									<?php foreach ( $sugestoes as $sugestao ) : ?>
										<li>
											<div class="sv-lk-sug__top">
												<span class="sv-lk-sug__de"><?php esc_html_e( 'em', 'savitri-seo' ); ?></span>
												<a href="<?php echo esc_url( (string) get_permalink( $sugestao['post'] ) ); ?>"><?php echo esc_html( (string) $sugestao['post']->post_title ); ?></a>
												<a class="sv-link sv-lk-sug__abrir" href="<?php echo esc_url( (string) get_edit_post_link( (int) $sugestao['post']->ID ) ); ?>"><?php esc_html_e( 'Editar', 'savitri-seo' ); ?></a>
											</div>
											<?php if ( '' !== $sugestao['trecho'] ) : ?>
												<p class="sv-lk-trecho"><?php echo esc_html( $sugestao['trecho'] ); ?></p>
											<?php endif; ?>
										</li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<p class="sv-help sv-lk-nota">
			<?php esc_html_e( 'Como esta conta é feita: o módulo lê o texto do conteúdo publicado e reconhece link para endereço do próprio site. Link de menu, de rodapé, de widget e link montado por JavaScript não entram — página que só aparece neles é mostrada como "só o menu aponta", nunca como órfã.', 'savitri-seo' ); ?>
		</p>
		<?php
	}
}
