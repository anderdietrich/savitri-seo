<?php
/**
 * Testes do savitri-seo, sem WordPress.
 *
 * Stubs mínimos das funções do core que o plugin usa e de um $wpdb falso.
 * Roda com: php tests/run.php
 *
 * @package Savitri_Seo
 */

// phpcs:disable

$GLOBALS['__pass'] = 0;
$GLOBALS['__fail'] = 0;
$GLOBALS['__falhas'] = array();

function ok( $cond, $nome ) {
	if ( $cond ) {
		$GLOBALS['__pass']++;
		echo "  ok   {$nome}\n";
		return true;
	}

	$GLOBALS['__fail']++;
	$GLOBALS['__falhas'][] = $nome;
	echo "  FAIL {$nome}\n";
	return false;
}

function igual( $esperado, $obtido, $nome ) {
	$passou = ( $esperado === $obtido );

	if ( ! $passou ) {
		echo "       esperado: " . var_export( $esperado, true ) . "\n";
		echo "       obtido:   " . var_export( $obtido, true ) . "\n";
	}

	return ok( $passou, $nome );
}

function secao( $titulo ) {
	echo "\n== {$titulo}\n";
}

// ---------------------------------------------------------------- stubs do WP

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['__options']  = array();
$GLOBALS['__postmeta'] = array();
$GLOBALS['__actions']  = array();
$GLOBALS['__filters']  = array();

function get_option( $chave, $padrao = false ) {
	return array_key_exists( $chave, $GLOBALS['__options'] ) ? $GLOBALS['__options'][ $chave ] : $padrao;
}

function add_option( $chave, $valor ) {
	if ( array_key_exists( $chave, $GLOBALS['__options'] ) ) {
		return false;
	}
	$GLOBALS['__options'][ $chave ] = $valor;
	return true;
}

function update_option( $chave, $valor ) {
	$GLOBALS['__options'][ $chave ] = $valor;
	return true;
}

function delete_option( $chave ) {
	unset( $GLOBALS['__options'][ $chave ] );
	return true;
}

function get_post_meta( $post_id, $chave, $single = false ) {
	if ( isset( $GLOBALS['__postmeta'][ $post_id ][ $chave ] ) ) {
		return $GLOBALS['__postmeta'][ $post_id ][ $chave ];
	}
	return $single ? '' : array();
}

function update_post_meta( $post_id, $chave, $valor ) {
	$GLOBALS['__postmeta'][ $post_id ][ $chave ] = $valor;
	return true;
}

function delete_post_meta( $post_id, $chave ) {
	unset( $GLOBALS['__postmeta'][ $post_id ][ $chave ] );
	return true;
}

function add_action( $hook, $cb, $prio = 10, $args = 1 ) {
	$GLOBALS['__actions'][ $hook ][] = $cb;
	return true;
}

function add_filter( $hook, $cb, $prio = 10, $args = 1 ) {
	$GLOBALS['__filters'][ $hook ][] = $cb;
	return true;
}

function remove_action( $hook, $cb, $prio = 10 ) {
	$GLOBALS['__actions'][ $hook ] = array();
	return true;
}

function do_action( $hook ) {
	$args = array_slice( func_get_args(), 1 );

	if ( empty( $GLOBALS['__actions'][ $hook ] ) ) {
		return;
	}

	foreach ( $GLOBALS['__actions'][ $hook ] as $cb ) {
		if ( is_callable( $cb ) ) {
			call_user_func_array( $cb, $args );
		}
	}
}

function apply_filters( $hook, $valor ) {
	$args = array_slice( func_get_args(), 1 );

	if ( empty( $GLOBALS['__filters'][ $hook ] ) ) {
		return $valor;
	}

	$atual = $valor;

	foreach ( $GLOBALS['__filters'][ $hook ] as $cb ) {
		if ( is_callable( $cb ) ) {
			$args[0] = $atual;
			$atual   = call_user_func_array( $cb, $args );
		}
	}

	return $atual;
}

function register_setting( $grupo, $nome, $args = array() ) {
	return true;
}

function register_activation_hook( $file, $cb ) {}
function register_deactivation_hook( $file, $cb ) {}
function plugin_dir_path( $file ) { return dirname( $file ) . '/'; }
function plugin_dir_url( $file ) { return 'https://exemplo.test/wp-content/plugins/' . basename( dirname( $file ) ) . '/'; }

function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $u ) { return (string) $u; }
function esc_url_raw( $u ) {
	$u = trim( (string) $u );
	// O core recusa protocolos fora da lista branca (javascript:, data:, etc.).
	if ( preg_match( '/^\s*([a-z][a-z0-9+.\-]*):/i', $u, $m ) ) {
		$proto = strtolower( $m[1] );
		if ( ! in_array( $proto, array( 'http', 'https', 'mailto', 'tel', 'ftp' ), true ) ) {
			return '';
		}
	}
	return $u;
}
function esc_textarea( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_html__( $t, $d = '' ) { return $t; }
function esc_html_e( $t, $d = '' ) { echo $t; }
function esc_attr_e( $t, $d = '' ) { echo $t; }
function __( $t, $d = '' ) { return $t; }
function selected( $a, $b, $echo = true ) { return (string) $a === (string) $b ? ' selected="selected"' : ''; }

function sanitize_text_field( $t ) {
	$t = strip_tags( (string) $t );
	return trim( preg_replace( '/[\r\n\t]+/', ' ', $t ) );
}

function wp_strip_all_tags( $t ) {
	return trim( strip_tags( (string) $t ) );
}

function wp_unslash( $v ) { return $v; }

function home_url( $path = '' ) {
	return 'https://savitribc.test' . ( '' === $path ? '' : ( '/' . ltrim( $path, '/' ) ) );
}

function get_bloginfo( $chave = 'name' ) {
	if ( 'description' === $chave ) {
		return 'Consultoria empresarial, Family Office e M&amp;A.';
	}

	return 'Savitri Business Consulting';
}

function get_site_icon_url( $tamanho = 512 ) {
	return 'https://savitribc.test/logo.png';
}

function get_permalink( $post = null ) {
	if ( is_object( $post ) ) {
		return 'https://savitribc.test/' . $post->post_name . '/';
	}
	return 'https://savitribc.test/exemplo/';
}

function get_author_posts_url( $id ) {
	return 'https://savitribc.test/autor/' . $id . '/';
}

function get_the_category( $id ) { return array(); }

function wp_get_nav_menus() { return $GLOBALS['__menus'] ?? array(); }

function wp_get_nav_menu_items( $menu ) { return $GLOBALS['__menu_items'][ $menu->term_id ] ?? array(); }

function get_posts( $args = array() ) {
	$todos = $GLOBALS['__get_posts'] ?? array();
	$tipo  = $args['post_type'] ?? '';

	if ( '' === $tipo ) {
		return $todos;
	}

	$aceitos = (array) $tipo;
	$status  = isset( $args['post_status'] ) ? (array) $args['post_status'] : array();
	$saida   = array();

	foreach ( $todos as $p ) {
		if ( ! in_array( $p->post_type, $aceitos, true ) ) {
			continue;
		}

		// Só filtra por status quando o pedido pede status: os testes antigos
		// não declaravam post_status e continuam recebendo a lista inteira.
		if ( ! empty( $status ) && ! in_array( $p->post_status, $status, true ) ) {
			continue;
		}

		$saida[] = $p;
	}

	return $saida;
}

function get_post( $id ) {
	$todos = $GLOBALS['__get_posts'] ?? array();

	foreach ( $todos as $p ) {
		if ( (int) $p->ID === (int) $id ) {
			return $p;
		}
	}

	return null;
}

function get_edit_post_link( $id, $ctx = 'display' ) {
	return 'https://savitribc.test/wp-admin/post.php?post=' . (int) $id . '&action=edit';
}

function settings_fields( $grupo ) {
	echo '<input type="hidden" name="option_page" value="' . esc_attr( $grupo ) . '" />';
}

function wp_enqueue_style( $nome, $url = '', $deps = array(), $versao = '' ) {
	$GLOBALS['__styles'][] = array( $nome, $url, $versao );
	return true;
}

function add_query_arg( $args, $url = '', $url2 = '' ) {
	// Forma do core: (chave, valor, url).
	if ( 3 === func_num_args() ) {
		$args = array( $args => $url );
		$url  = (string) $url2;
	}

	$partes = array();

	foreach ( (array) $args as $k => $v ) {
		if ( '' === $v || null === $v ) {
			continue;
		}
		$partes[] = rawurlencode( $k ) . '=' . rawurlencode( (string) $v );
	}

	if ( empty( $partes ) ) {
		return $url;
	}

	return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . implode( '&', $partes );
}

function sanitize_key( $k ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) );
}

function number_format_i18n( $n, $dec = 0 ) {
	return number_format( (float) $n, (int) $dec, ',', '.' );
}

function _n( $single, $plural, $n, $d = '' ) {
	return ( 1 === (int) $n ) ? $single : $plural;
}

function is_wp_error( $v ) { return false; }
function has_post_thumbnail( $post ) { return false; }
function get_the_post_thumbnail_url( $post, $tam = '' ) { return ''; }
function wp_get_attachment_image_url( $id, $tam = '' ) { return 'https://savitribc.test/img-' . $id . '.jpg'; }
function strip_shortcodes( $t ) { return (string) $t; }

function wp_json_encode( $d, $flags = 0 ) {
	return json_encode( $d, $flags | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
}

function mysql2date( $formato, $data, $utc = false ) {
	if ( empty( $data ) ) {
		return '';
	}
	return gmdate( $formato, strtotime( $data ) );
}

function wp_parse_url( $url, $componente = -1 ) { return ( -1 === $componente ) ? parse_url( $url ) : parse_url( $url, $componente ); }

function get_post_types( $args = array(), $out = 'names' ) {
	return array( 'post', 'page', 'attachment' );
}

function add_meta_box( $id, $titulo, $cb, $tela, $ctx, $prio ) {
	$GLOBALS['__metaboxes'][] = array( $id, $tela );
}

function wp_nonce_field( $acao = -1, $nome = '_wpnonce', $ref = true, $mostrar = true ) {
	echo '<input type="hidden" name="' . $nome . '" value="nonce-falso" />';
}

function wp_verify_nonce( $nonce, $acao ) { return true; }
function current_user_can( $cap, $obj = null ) { return true; }
function wp_is_post_revision( $id ) { return false; }
function wp_get_document_title() { return 'Título do WordPress'; }

function is_singular() { return $GLOBALS['__is_singular'] ?? false; }
function is_admin() { return $GLOBALS['__is_admin'] ?? false; }
function current_time( $tipo = 'mysql', $gmt = false ) {
	return 'mysql' === $tipo ? gmdate( 'Y-m-d H:i:s' ) : time();
}
function dbDelta( $sql ) {
	$GLOBALS['__dbdelta'][] = $sql;
	return array();
}
function is_front_page() { return $GLOBALS['__is_front'] ?? false; }
function is_home() { return $GLOBALS['__is_home'] ?? false; }
function get_query_var( $k ) { return ( 'paged' === $k ) ? ( $GLOBALS['__paged'] ?? 0 ) : ''; }
function trailingslashit( $u ) { return rtrim( (string) $u, '/' ) . '/'; }
function is_404() { return false; }
function is_feed() { return false; }
function is_robots() { return false; }
function is_trackback() { return false; }
function is_attachment() { return false; }
function is_author() { return false; }
function is_search() { return false; }
function is_date() { return false; }
function is_category() { return false; }
function is_tag() { return false; }
function get_queried_object() { return $GLOBALS['__queried'] ?? null; }
function category_description() { return ''; }
function get_term_link( $term ) { return 'https://savitribc.test/categoria/'; }
function get_category_link( $cat ) { return 'https://savitribc.test/categoria/'; }
function get_userdata( $id ) {
	$u              = new stdClass();
	$u->display_name = 'Anderson Dietrich';
	$u->description  = 'Sócio da Savitri.';
	$u->user_url     = 'https://savitribc.test/anderson/';
	return $u;
}

function wp_nonce_url( $url, $action ) {
	return $url . '&_wpnonce=teste';
}

function check_admin_referer( $action ) { return true; }

function admin_url( $path = '' ) { return 'https://savitribc.test/wp-admin/' . $path; }
$GLOBALS['__redirect'] = '';

function wp_safe_redirect( $url ) { $GLOBALS['__redirect'] = (string) $url; }

function is_user_logged_in() { return true; }
function wp_die( $msg = '', $titulo = '', $args = array() ) {}
function flush_rewrite_rules( $hard = true ) {}
function add_rewrite_rule( $regex, $query, $pos = 'bottom' ) {
	$GLOBALS['__rewrites'][] = array( $regex, $query, $pos );
	return true;
}
function status_header( $codigo ) { $GLOBALS['__status'] = $codigo; }
function nocache_headers() { $GLOBALS['__nocache'] = true; }
function add_menu_page( $t, $m, $cap, $slug, $cb, $icone = '', $pos = null ) {
	if ( ! isset( $GLOBALS['menu'] ) || ! is_array( $GLOBALS['menu'] ) ) {
		$GLOBALS['menu'] = array();
	}
	$GLOBALS['menu'][] = array( $m, $cap, $slug, $t, 'menu-top', 'toplevel_page_' . $slug, $icone );
}
function add_submenu_page( $pai, $t, $m, $cap, $slug, $cb ) {
	if ( ! isset( $GLOBALS['submenu'] ) || ! is_array( $GLOBALS['submenu'] ) ) {
		$GLOBALS['submenu'] = array();
	}
	$GLOBALS['submenu'][ $pai ][] = array( $t, $cap, $slug );
}

class WP_Post {
	public $ID = 0;
	public $post_title = '';
	public $post_name = '';
	public $post_type = 'post';
	public $post_content = '';
	public $post_excerpt = '';
	public $post_author = 1;
	public $post_date_gmt = '2026-11-20 10:00:00';
	public $post_modified_gmt = '2026-11-25 12:00:00';
	public $post_status = 'publish';
}

class WP_Term {}
class WP_User {}

/**
 * $wpdb falso.
 *
 * Guarda as linhas em memória e entende o subconjunto de SQL que o plugin
 * usa: SELECT ... WHERE origem = %s / ORDER BY id DESC LIMIT %d, INSERT,
 * UPDATE ... SET hits = hits + 1, DELETE. O prepare só troca os placeholders,
 * na ordem — nada de preg_replace, que interpreta a barra invertida.
 */
class Fake_WPDB {

	public $prefix = 'wp_';
	public $linhas = array();
	public $ultimo  = 0;
	public $consultas = array();

	public function get_charset_collate() {
		return 'DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci';
	}

	public function prepare( $sql, ...$args ) {
		if ( 1 === count( $args ) && is_array( $args[0] ) ) {
			$args = $args[0];
		}

		$partes = explode( '%', $sql );
		$saida  = $partes[0];
		$i      = 0;

		for ( $n = 1; $n < count( $partes ); $n++ ) {
			$p = $partes[ $n ];
			$tipo = substr( $p, 0, 1 );

			if ( in_array( $tipo, array( 's', 'd', 'f' ), true ) ) {
				$valor = isset( $args[ $i ] ) ? $args[ $i ] : '';
				$i++;
				// O core põe aspas em %s (e escapa o conteúdo); %d sai cru.
				$saida .= ( 's' === $tipo ) ? "'" . addslashes( (string) $valor ) . "'" : (string) $valor;
				$saida .= substr( $p, 1 );
			} else {
				$saida .= '%' . $p;
			}
		}

		return $saida;
	}

	public function query( $sql ) {
		$this->consultas[] = $sql;
		$tabela            = $this->tabela_do_sql( $sql );

		if ( preg_match( "/UPDATE\s+(\S+)\s+SET\s+hits\s*=\s*hits\s*\+\s*1.*WHERE\s+id\s*=\s*(\d+)/i", $sql, $m ) ) {
			$id = (int) $m[2];
			foreach ( $this->linhas as $k => $l ) {
				if ( isset( $l['__tabela'] ) && $l['__tabela'] !== $tabela ) {
					continue;
				}
				if ( (int) $l['id'] === $id ) {
					$this->linhas[ $k ]['hits'] = (int) $l['hits'] + 1;
					if ( preg_match( "/ultimo\s*=\s*'([^']*)'/", $sql, $mm ) ) {
						$this->linhas[ $k ]['ultimo'] = $mm[1];
					}
					return 1;
				}
			}
			return 1;
		}

		if ( preg_match( '/^\s*DELETE\s+FROM\s+\S+\s+WHERE\s+id\s*=\s*(\d+)/i', $sql, $m ) ) {
			$id = (int) $m[1];
			foreach ( $this->linhas as $k => $l ) {
				if ( (int) $l['id'] === $id ) {
					unset( $this->linhas[ $k ] );
					$this->linhas = array_values( $this->linhas );
					return 1;
				}
			}
			return 0;
		}

		if ( preg_match( '/^\s*DELETE\s+FROM\s+\S+\s*$/i', $sql ) ) {
			$this->linhas = array();
			return 1;
		}

		return 1;
	}

	/**
	 * Nome da tabela citado no SQL, para o fake separar as tabelas.
	 *
	 * @param string $sql Consulta.
	 * @return string
	 */
	public function tabela_do_sql( $sql ) {
		if ( preg_match( '/(?:FROM|UPDATE|INTO|DELETE\s+FROM)\s+(\S+)/i', $sql, $m ) ) {
			return trim( $m[1], '`' );
		}

		return '';
	}

	public function get_row( $sql ) {
		$this->consultas[] = $sql;
		$tabela = $this->tabela_do_sql( $sql );

		if ( preg_match( "/WHERE\s+origem\s*=\s*'((?:[^'\\\\]|\\\\.)*)'/i", $sql, $m ) ) {
			$origem = stripcslashes( $m[1] );
			foreach ( $this->linhas as $l ) {
				if ( isset( $l['__tabela'] ) && $l['__tabela'] !== $tabela ) {
					continue;
				}
				if ( isset( $l['origem'] ) && $l['origem'] === $origem ) {
					return (object) $l;
				}
			}
		}

		if ( preg_match( "/WHERE\s+url\s*=\s*'((?:[^'\\\\]|\\\\.)*)'/i", $sql, $m ) ) {
			$url = stripcslashes( $m[1] );
			foreach ( $this->linhas as $l ) {
				if ( isset( $l['__tabela'] ) && $l['__tabela'] !== $tabela ) {
					continue;
				}
				if ( isset( $l['url'] ) && $l['url'] === $url ) {
					return (object) $l;
				}
			}
		}

		return null;
	}

	public function get_results( $sql ) {
		$this->consultas[] = $sql;

		$tabela = $this->tabela_do_sql( $sql );
		$linhas = array_values(
			array_filter(
				$this->linhas,
				function ( $l ) use ( $tabela ) {
					return ! isset( $l['__tabela'] ) || $l['__tabela'] === $tabela;
				}
			)
		);

		if ( preg_match( '/ORDER\s+BY\s+hits\s+DESC/i', $sql ) ) {
			usort( $linhas, function ( $a, $b ) {
				$ha = isset( $a['hits'] ) ? (int) $a['hits'] : 0;
				$hb = isset( $b['hits'] ) ? (int) $b['hits'] : 0;
				return ( $hb <=> $ha ) ?: ( (int) $b['id'] <=> (int) $a['id'] );
			} );
		} else {
			usort( $linhas, function ( $a, $b ) { return $b['id'] <=> $a['id']; } );
		}

		if ( preg_match( '/LIMIT\s+(\d+)/i', $sql, $m ) ) {
			$linhas = array_slice( $linhas, 0, (int) $m[1] );
		}

		return array_map( function ( $l ) { return (object) $l; }, $linhas );
	}

	public function insert( $tabela, $dados, $formatos = null ) {
		$this->ultimo = $this->ultimo + 1;
		$linha        = array( 'id' => $this->ultimo );

		foreach ( array( 'origem', 'destino', 'tipo', 'hits', 'criado', 'ultimo', 'url', 'referer', 'primeiro' ) as $campo ) {
			$linha[ $campo ] = array_key_exists( $campo, $dados ) ? $dados[ $campo ] : null;
		}

		$linha['__tabela'] = (string) $tabela;

		$this->linhas[] = $linha;

		return 1;
	}

	public function update( $tabela, $dados, $onde, $f = null, $wf = null ) {
		$id = isset( $onde['id'] ) ? (int) $onde['id'] : 0;

		foreach ( $this->linhas as $k => $l ) {
			if ( isset( $l['__tabela'] ) && $l['__tabela'] !== (string) $tabela ) {
				continue;
			}
			if ( (int) $l['id'] === $id ) {
				foreach ( $dados as $campo => $valor ) {
					$this->linhas[ $k ][ $campo ] = $valor;
				}
				return 1;
			}
		}

		return 0;
	}

	public function delete( $tabela, $onde, $formatos = null ) {
		$id = isset( $onde['id'] ) ? (int) $onde['id'] : 0;

		foreach ( $this->linhas as $k => $l ) {
			if ( isset( $l['__tabela'] ) && $l['__tabela'] !== (string) $tabela ) {
				continue;
			}
			if ( (int) $l['id'] === $id ) {
				unset( $this->linhas[ $k ] );
				$this->linhas = array_values( $this->linhas );
				return 1;
			}
		}

		return 0;
	}
}

$GLOBALS['wpdb'] = new Fake_WPDB();

function post_fake( $dados = array() ) {
	$p = new WP_Post();
	foreach ( $dados as $k => $v ) {
		$p->$k = $v;
	}
	return $p;
}


// ---------------------------------------------- stubs de transients e HTTP (Search Console)

$GLOBALS['__transients'] = array();

function get_transient( $chave ) {
	return array_key_exists( $chave, $GLOBALS['__transients'] ) ? $GLOBALS['__transients'][ $chave ] : false;
}

function set_transient( $chave, $valor, $ttl = 0 ) {
	$GLOBALS['__transients'][ $chave ] = $valor;
	return true;
}

function delete_transient( $chave ) {
	unset( $GLOBALS['__transients'][ $chave ] );
	return true;
}

function wp_generate_password( $tam = 12, $especial = true, $extra = false ) {
	$abc = 'abcdefghijklmnopqrstuvwxyz0123456789';
	$saida = '';
	for ( $i = 0; $i < $tam; $i++ ) {
		$saida .= $abc[ $i % strlen( $abc ) ];
	}
	return $saida;
}

/** Fila de respostas de HTTP: cada pedido consome uma. */
$GLOBALS['__http'] = array();

/**
 * Registra uma resposta para o próximo pedido HTTP.
 *
 * @param int    $code Código.
 * @param string $body Corpo.
 */
function http_fake( $code, $body ) {
	$GLOBALS['__http'][] = array( 'code' => $code, 'body' => $body );
}

$GLOBALS['__pedidos'] = array();

function wp_remote_request( $url, $args = array() ) {
	$GLOBALS['__pedidos'][] = array( 'url' => $url, 'args' => $args );

	if ( empty( $GLOBALS['__http'] ) ) {
		return array( 'code' => 200, 'body' => '{}' );
	}

	return array_shift( $GLOBALS['__http'] );
}

function wp_remote_retrieve_response_code( $r ) { return isset( $r['code'] ) ? (int) $r['code'] : 0; }
function wp_remote_retrieve_body( $r ) { return isset( $r['body'] ) ? (string) $r['body'] : ''; }

if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}

// ------------------------------------------------------------------- o plugin

define( 'SV_SEO_VERSION', '0.1.0' );
define( 'SV_SEO_FILE', dirname( __DIR__ ) . '/savitri-seo.php' );
define( 'SV_SEO_DIR', dirname( __DIR__ ) . '/' );
define( 'SV_SEO_URL', 'https://savitribc.test/wp-content/plugins/savitri-seo/' );
define( 'SV_SEO_META_PREFIX', '_svseo_' );

require_once SV_SEO_DIR . 'includes/class-sv-seo-settings.php';
require_once SV_SEO_DIR . 'includes/class-sv-seo-meta.php';
require_once SV_SEO_DIR . 'includes/class-sv-seo-head.php';
require_once SV_SEO_DIR . 'includes/class-sv-seo-schema.php';
require_once SV_SEO_DIR . 'includes/class-sv-seo-sitemap.php';
require_once SV_SEO_DIR . 'includes/class-sv-seo-redirects.php';
require_once SV_SEO_DIR . 'includes/class-sv-seo-404.php';
require_once SV_SEO_DIR . 'includes/class-sv-seo-llms.php';
require_once SV_SEO_DIR . 'includes/class-sv-seo-analysis.php';
require_once SV_SEO_DIR . 'includes/class-sv-seo-links.php';
require_once SV_SEO_DIR . 'includes/class-sv-seo-gsc.php';
require_once SV_SEO_DIR . 'includes/class-sv-seo-gsc-painel.php';
require_once SV_SEO_DIR . 'includes/class-sv-seo-menu.php';
require_once SV_SEO_DIR . 'includes/class-sv-seo-admin.php';

// ------------------------------------------------------------------- os testes

secao( 'Configuração padrão' );
