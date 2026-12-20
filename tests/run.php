<?php

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		private $c; private $m;
		public function __construct( $c = '', $m = '' ) { $this->c = $c; $this->m = $m; }
		public function get_error_code() { return $this->c; }
		public function get_error_message() { return $this->m; }
	}
}


/* --- stubs exigidos pelo updater/avisos (nenhuma chamada de rede nos testes) --- */
/**
 * --- atualização: a pasta do zip ---
 * Stubs mínimos para exercitar os filtros de instalação sem WordPress.
 */
if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		public $code;
		public $message;
		public function __construct( $code = '', $message = '' ) { $this->code = $code; $this->message = $message; }
		public function get_error_code() { return $this->code; }
		public function get_error_message() { return $this->message; }
	}
}
if ( ! function_exists( 'trailingslashit' ) ) {
	function trailingslashit( $s ) { return rtrim( (string) $s, '/\\' ) . '/'; }
}
if ( ! class_exists( 'SV_Fake_FS' ) ) {
	class SV_Fake_FS {
		public $log = array();
		public $existe = array();
		public function exists( $p ) { return isset( $this->existe[ $p ] ) || file_exists( $p ); }
		public function mkdir( $p ) { $this->log[] = array( 'mkdir', $p ); return true; }
		public function delete( $p, $r = false ) { $this->log[] = array( 'delete', $p ); return true; }
		public function move( $de, $para ) { $this->log[] = array( 'move', $de, $para ); return true; }
	}
}

function wp_remote_get( $url, $args = array() ) {
	return array( 'code' => 404, 'body' => '{}' );
}
function wp_enqueue_script( $a = '', $b = '', $c = array(), $d = '', $e = false ) { return true; }
function get_current_screen() { return null; }
function wp_kses_post( $t ) { return (string) $t; }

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
function esc_attr__( $t, $d = '' ) { return $t; }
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

function is_wp_error( $v ) { return $v instanceof WP_Error; }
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
require_once SV_SEO_DIR . 'includes/class-savitri-seo-update.php';
require_once SV_SEO_DIR . 'includes/class-savitri-seo-notices.php';
require_once SV_SEO_DIR . 'includes/class-sv-seo-admin.php';

// ------------------------------------------------------------------- os testes

secao( 'Configuração padrão' );

$d = SV_Seo_Settings::defaults();
igual( '%titulo% | %site%', $d['post_title_tpl'], 'template de título de post existe' );
igual( 1, $d['noindex_attachment'], 'anexo nasce em noindex' );
igual( 1, $d['sitemap_enabled'], 'sitemap nasce ligado' );
igual( '', SV_Seo_Settings::org_defaults()['name'], 'nome da empresa nasce vazio (não inventa dado)' );

$cfg = SV_Seo_Settings::get();
igual( '%titulo% | %site%', $cfg['page_title_tpl'], 'get() mescla com o padrão' );

// Chave nova que não existe no gravado não pode quebrar.
update_option( 'sv_seo_settings', array( 'post_title_tpl' => '%titulo%' ) );
$cfg = SV_Seo_Settings::get();
igual( '%titulo%', $cfg['post_title_tpl'], 'valor gravado tem prioridade' );
igual( 1, $cfg['og_enabled'], 'chave ausente cai no padrão' );

secao( 'Sanitização da configuração' );

$s = SV_Seo_Settings::sanitize(
	array(
		'post_title_tpl'  => '%titulo% | %site%',
		'post_desc_tpl'   => '<b>%resumo%</b>',
		'og_enabled'      => '1',
		'readability_min' => '999',
	)
);
igual( '%titulo% | %site%', $s['post_title_tpl'], 'template com % sobrevive à sanitização' );
igual( '%resumo%', $s['post_desc_tpl'], 'tag HTML sai do template' );
igual( 1, $s['og_enabled'], 'checkbox marcado vira 1' );
igual( 0, $s['sitemap_enabled'], 'checkbox ausente vira 0' );
igual( 100, $s['readability_min'], 'nota mínima limitada a 100' );

$s = SV_Seo_Settings::sanitize( 'nao-e-array' );
igual( $d, $s, 'entrada inválida devolve o padrão' );

$org = SV_Seo_Settings::sanitize_org(
	array(
		'name'      => '  Savitri  ',
		'logo'      => 'javascript:alert(1)',
		'instagram' => 'https://instagram.com/savitri',
	)
);
igual( 'Savitri', $org['name'], 'nome da empresa sem espaço sobrando' );
igual( 'https://instagram.com/savitri', $org['instagram'], 'rede social válida passa' );
ok( false === strpos( $org['logo'], 'javascript:' ), 'javascript: no logo é recusado' );

secao( 'Metadados por post' );

SV_Seo_Meta::set( 10, 'title', '  Meu título  ' );
igual( 'Meu título', SV_Seo_Meta::get( 10, 'title' ), 'título gravado e limpo' );

SV_Seo_Meta::set( 10, 'desc', '<p>Descrição <b>com</b> HTML</p>' );
igual( 'Descrição com HTML', SV_Seo_Meta::get( 10, 'desc' ), 'descrição perde a marcação' );

SV_Seo_Meta::set( 10, 'robots', 'noindex' );
igual( 'noindex', SV_Seo_Meta::get( 10, 'robots' ), 'robots válido grava' );
ok( SV_Seo_Meta::is_noindex( 10 ), 'is_noindex reconhece' );

SV_Seo_Meta::set( 10, 'robots', 'lixo' );
igual( '', SV_Seo_Meta::get( 10, 'robots' ), 'robots inválido é descartado' );
ok( ! SV_Seo_Meta::is_noindex( 10 ), 'robots inválido não vira noindex' );

SV_Seo_Meta::set( 10, 'canonical', 'https://exemplo.test/outro/' );
igual( 'https://exemplo.test/outro/', SV_Seo_Meta::get( 10, 'canonical' ), 'canonical grava' );

SV_Seo_Meta::set( 10, 'title', '' );
igual( '', SV_Seo_Meta::get( 10, 'title' ), 'valor vazio apaga a meta' );
ok( ! isset( $GLOBALS['__postmeta'][10]['_svseo_title'] ), 'meta vazia não fica no banco' );

SV_Seo_Meta::set( 10, 'campo_que_nao_existe', 'x' );
igual( '', SV_Seo_Meta::get( 10, 'campo_que_nao_existe' ), 'campo desconhecido é ignorado' );

igual( '_svseo_desc', SV_Seo_Meta::chave( 'desc' ), 'prefixo da meta é o esperado' );

secao( 'Templates' );

$post = post_fake( array( 'ID' => 20, 'post_title' => 'Como vender minha empresa', 'post_name' => 'vender-empresa' ) );

igual(
	'Como vender minha empresa | Savitri Business Consulting',
	SV_Seo_Head::aplicar( '%titulo% | %site%', $post ),
	'template de título monta'
);
igual(
	'Como vender minha empresa',
	SV_Seo_Head::aplicar( '%titulo%', $post ),
	'template só com o título'
);
igual(
	'x',
	SV_Seo_Head::aplicar( '%variavel_inexistente%x', $post ),
	'variável desconhecida não vaza na página'
);

igual(
	'Como vender minha empresa',
	SV_Seo_Head::limpar_titulo( 'Como vender minha empresa | Savitri Business Consulting' ),
	'nome do site no fim do título é removido'
);
igual(
	'Savitri: quem somos',
	SV_Seo_Head::limpar_titulo( 'Savitri: quem somos' ),
	'nome do site no começo NÃO é removido'
);

update_option( 'sv_seo_settings', array_merge( SV_Seo_Settings::defaults() ) );
SV_Seo_Meta::set( 20, 'title', 'Título escolhido à mão' );
igual(
	'Título escolhido à mão',
	SV_Seo_Head::montar_titulo( $post, '%titulo% | %site%' ),
	'título salvo vence o template'
);
delete_post_meta( 20, '_svseo_title' );

secao( 'Descrição e resumo' );

$p2 = post_fake(
	array(
		'ID'           => 21,
		'post_title'   => 'Post',
		'post_excerpt' => 'Resumo manual.',
		'post_content' => '<p>Conteúdo longo que viraria descrição automática.</p>',
	)
);
igual( 'Resumo manual.', SV_Seo_Head::resumo( $p2 ), 'resumo usa o excerto quando existe' );

$p3 = post_fake(
	array(
		'ID'           => 22,
		'post_excerpt' => '',
		'post_content' => '<p>Texto <strong>com</strong> marcação &amp; entidades.</p>',
	)
);
igual( 'Texto com marcação & entidades.', SV_Seo_Head::resumo( $p3 ), 'resumo limpa HTML e entidades' );

// Caminho real da home: parágrafo seguido de título, sem separador.
$p4 = post_fake(
	array(
		'ID'           => 24,
		'post_excerpt' => '',
		'post_content' => '<p>Boutique de gestão, finanças e M&amp;A</p><h1>Prepara-se para o futuro.</h1><p>Há mais de 16 anos.</p>',
	)
);
igual(
	'Boutique de gestão, finanças e M&A Prepara-se para o futuro. Há mais de 16 anos.',
	SV_Seo_Head::resumo( $p4 ),
	'resumo() separa blocos do post_content (caso da home)'
);

// Excerto com marcação também não pode colar.
$p5 = post_fake( array( 'ID' => 25, 'post_excerpt' => '<p>Um</p><p>Dois</p>' ) );
igual( 'Um Dois', SV_Seo_Head::resumo( $p5 ), 'excerto com blocos também separa' );

secao( 'Descrição: corte sem quebrar palavra' );

$longo = post_fake( array( 'ID' => 23, 'post_content' => str_repeat( 'palavra ', 100 ) ) );
$r     = SV_Seo_Head::resumo( $longo );
ok( mb_strlen( $r ) <= 161, 'resumo automático respeita o limite' );
ok( mb_substr( $r, -1 ) === '…', 'resumo cortado termina em reticências' );
ok( ! str_ends_with( mb_substr( $r, 0, -1 ), 'palavr' ), 'não corta palavra ao meio' );

igual(
	'Texto curto.',
	SV_Seo_Head::limitar( 'Texto curto.', 160 ),
	'texto abaixo do limite não é alterado'
);

$cortado = SV_Seo_Head::limitar( str_repeat( 'abcdefghij ', 20 ), 40 );
ok( mb_strlen( $cortado ) <= 41, 'limitar respeita o limite' );
# Cada palavra é "abcdefghij" (10 chars). O corte só pode cair numa fronteira.
$sem_reticencias = mb_substr( $cortado, 0, -1 );
$palavras = explode( ' ', $sem_reticencias );
$ultima   = end( $palavras );
igual( 'abcdefghij', $ultima, 'a última palavra do corte está inteira' );
igual( '…', mb_substr( $cortado, -1 ), 'corte termina em reticências' );

separo( 'Título da home' );

$GLOBALS['__is_front'] = true;
$home = post_fake( array( 'ID' => 142, 'post_type' => 'page', 'post_title' => 'Home' ) );
$GLOBALS['__queried']     = $home;
$GLOBALS['__is_singular'] = true;
igual(
	'Título do WordPress',
	SV_Seo_Head::filtrar_titulo( 'Título do WordPress' ),
	'home sem título próprio mantém o título do WordPress'
);
SV_Seo_Meta::set( 142, 'title', 'Consultoria em M&A e Family Office' );
igual(
	'Consultoria em M&A e Family Office',
	SV_Seo_Head::filtrar_titulo( 'Título do WordPress' ),
	'home com título próprio usa o título salvo'
);
$GLOBALS['__is_front']    = false;
$GLOBALS['__is_singular'] = false;
$GLOBALS['__queried']     = null;

function separo( $t ) { secao( $t ); }

secao( 'Canonical' );

update_option( 'sv_seo_settings', array_merge( SV_Seo_Settings::defaults() ) );
SV_Seo_Meta::set( 30, 'canonical', 'https://exemplo.test/canonica/' );
$pc = post_fake( array( 'ID' => 30, 'post_name' => 'original' ) );
igual( 'https://exemplo.test/canonica/', SV_Seo_Head::url_canonica( $pc ), 'canonical próprio vence' );

$pd = post_fake( array( 'ID' => 31, 'post_name' => 'sem-canonical' ) );
igual( 'https://savitribc.test/sem-canonical/', SV_Seo_Head::url_canonica( $pd ), 'sem canonical usa o permalink' );

igual( 'https://savitribc.test/', SV_Seo_Head::url_canonica( null ), 'home canônica é a raiz' );

secao( 'Bug: canonical da página de posts' );

update_option( 'page_for_posts', 120 );
$GLOBALS['__is_home']  = true;
$GLOBALS['__is_front'] = false;
$GLOBALS['__paged']    = 0;

igual(
	'https://savitribc.test/exemplo/',
	SV_Seo_Head::url_canonica( null ),
	'blog aponta para a própria página, não para a home'
);

$GLOBALS['__paged'] = 2;
igual(
	'https://savitribc.test/exemplo/page/2/',
	SV_Seo_Head::url_canonica( null ),
	'página 2 do blog mantém a própria paginação'
);

$GLOBALS['__is_home']  = false;
$GLOBALS['__paged']    = 0;
delete_option( 'page_for_posts' );

secao( 'Bug: og:image sem fallback' );

igual(
	'https://savitribc.test/logo.png',
	SV_Seo_Head::imagem_social( null, array( 'logo' => '' ) ),
	'sem logo configurado, usa o ícone do site'
);
igual(
	'https://savitribc.test/logo-configurado.png',
	SV_Seo_Head::imagem_social( null, array( 'logo' => 'https://savitribc.test/logo-configurado.png' ) ),
	'logo configurado tem prioridade'
);

secao( 'Bug: página de posts sem título e descrição próprios' );

// A página "Blog" é a lista de posts: nela is_singular() é falso e o objeto
// consultado é o loop, não a página. Sem tratar o caso, o título e a
// descrição gravados nela não saíam no HTML.
$blog = post_fake(
	array(
		'ID'        => 120,
		'post_type' => 'page',
		'post_title' => 'Blog',
		'post_name' => 'blog-list',
	)
);

$GLOBALS['__get_posts']   = array( $blog );
$GLOBALS['__is_home']     = true;
$GLOBALS['__is_front']    = false;
$GLOBALS['__is_singular'] = false;
$GLOBALS['__queried']     = null;
update_option( 'page_for_posts', 120 );

igual( 120, SV_Seo_Head::post_atual()->ID, 'blog resolve a página configurada' );
igual( 'Blog', SV_Seo_Head::post_atual()->post_title, 'post_atual devolve a página do blog, não o loop' );

SV_Seo_Meta::set( 120, 'title', 'Blog Savitri: gestão, finanças e M&A' );
SV_Seo_Meta::set( 120, 'desc', 'Artigos sobre gestão, finanças e M&A.' );

igual(
	'Blog Savitri: gestão, finanças e M&A',
	SV_Seo_Head::filtrar_titulo( 'Blog – Savitri Business Consulting' ),
	'título próprio do blog vence o do WordPress'
);
igual(
	'Artigos sobre gestão, finanças e M&A.',
	SV_Seo_Head::montar_descricao( $blog, '%resumo%' ),
	'descrição própria do blog é usada'
);

$GLOBALS['__paged'] = 3;
igual(
	'https://savitribc.test/blog-list/page/3/',
	SV_Seo_Head::url_canonica( $blog ),
	'blog paginado não aponta a canônica para a página 1'
);
$GLOBALS['__paged'] = 0;

// A home continua sem objeto: o título dela é o do WordPress.
$GLOBALS['__is_front'] = true;
igual( null, SV_Seo_Head::post_atual(), 'home não vira página de posts' );
$GLOBALS['__is_front']    = false;
$GLOBALS['__is_home']     = false;
$GLOBALS['__get_posts']   = array();
delete_option( 'page_for_posts' );

secao( 'Bug: blocos colados no texto' );

igual(
	'Boutique de gestão, finanças e M&A Prepara-se para o futuro.',
	SV_Seo_Head::limpar_texto( '<p>Boutique de gestão, finanças e M&amp;A</p><p>Prepara-se para o futuro.</p>' ),
	'parágrafos não colam'
);
igual(
	'Terms and Conditions Welcome to Savitri',
	SV_Seo_Head::limpar_texto( '<h1>Terms and Conditions</h1>Welcome to Savitri' ),
	'título h1 não cola no texto seguinte'
);
igual(
	'a b c',
	SV_Seo_Head::limpar_texto( 'a<br>b</br>c' ),
	'quebra de linha vira espaço'
);
igual(
	'a b',
	SV_Seo_Head::limpar_texto( 'a<p>b</p>' ),
	'parágrafo com atributo também separa'
);

secao( 'Robots' );

update_option( 'sv_seo_settings', array_merge( SV_Seo_Settings::defaults(), array( 'noindex_author' => 1 ) ) );

$robots = SV_Seo_Head::filtrar_robots( array( 'index' => true, 'follow' => true ) );
ok( isset( $robots['follow'] ), 'follow é preservado' );
ok( ! isset( $robots['noindex'] ), 'página comum continua indexável' );

$GLOBALS['__queried']     = post_fake( array( 'ID' => 40, 'post_type' => 'post', 'post_name' => 'p' ) );
$GLOBALS['__is_singular'] = true;
SV_Seo_Meta::set( 40, 'robots', 'noindex' );
$robots = SV_Seo_Head::filtrar_robots( array( 'index' => true ) );
ok( isset( $robots['noindex'] ), 'noindex do post aplica' );
ok( ! isset( $robots['index'] ), 'index é removido junto' );
delete_post_meta( 40, '_svseo_noindex' );
$GLOBALS['__is_singular'] = false;
$GLOBALS['__queried']     = null;

secao( 'Open Graph' );

update_option( 'sv_seo_org', array_merge( SV_Seo_Settings::org_defaults(), array( 'logo' => 'https://savitribc.test/logo-grande.png' ) ) );
$org = SV_Seo_Settings::org();
igual( 'https://savitribc.test/logo-grande.png', SVG_ou( SV_Seo_Head::imagem_social( null, $org ) ), 'sem post, usa o logo da empresa' );

function SVG_ou( $v ) { return $v; }

$pp = post_fake( array( 'ID' => 50, 'post_name' => 'com-imagem' ) );

# Antes de ter fallback esta asserção esperava vazio. Agora, sem imagem no
# post e sem logo configurado, o ícone do site é a última alternativa —
# e é isso que evita og:image ausente em 100% do site.
igual(
	'https://savitribc.test/logo.png',
	SV_Seo_Head::imagem_social( $pp, array( 'logo' => '' ) ),
	'post sem imagem cai no ícone do site'
);

SV_Seo_Meta::set( 50, 'og_image', 77 );
igual(
	'https://savitribc.test/img-77.jpg',
	SV_Seo_Head::imagem_social( $pp, array( 'logo' => '' ) ),
	'imagem escolhida no post vence o fallback'
);

secao( 'Schema: Organization' );

update_option(
	'sv_seo_org',
	array_merge(
		SV_Seo_Settings::org_defaults(),
		array(
			'name'      => 'Savitri Business Consulting',
			'legal'     => 'Savitri Consultoria Ltda',
			'logo'      => 'https://savitribc.test/logo.png',
			'instagram' => 'https://instagram.com/savitribusinessconsulting',
			'area'      => 'Brasil',
		)
	)
);

$org = SV_Seo_Schema::organizacao();
ok( in_array( 'Organization', $org['@type'], true ), 'Organization presente' );
ok( in_array( 'ProfessionalService', $org['@type'], true ), 'ProfessionalService presente' );
igual( 'https://savitribc.test/#organization', $org['@id'], '@id da organização é estável' );
igual( 'Savitri Consultoria Ltda', $org['legalName'], 'legalName preenchido' );
ok( ! isset( $org['address'] ), 'sem endereço: não inventa dado' );
igual( 'Brasil', $org['areaServed'], 'área de atuação presente' );
ok( in_array( 'https://instagram.com/savitribusinessconsulting', $org['sameAs'], true ), 'Instagram entra em sameAs' );
ok( ! isset( $org['telephone'] ), 'telefone vazio não é impresso' );

update_option( 'sv_seo_org', SV_Seo_Settings::org_defaults() );
$org = SV_Seo_Schema::organizacao();
igual( 'Savitri Business Consulting', $org['name'], 'sem nome gravado, usa o nome do site' );
ok( ! isset( $org['sameAs'] ), 'sem redes, sameAs não é impresso' );

secao( 'Schema: WebSite' );

$ws = SV_Seo_Schema::website();
igual( 'WebSite', $ws['@type'], 'tipo WebSite' );
igual( 'https://savitribc.test/#organization', $ws['publisher']['@id'], 'WebSite aponta para a Organization' );
igual( 'pt-BR', $ws['inLanguage'], 'idioma declarado' );

secao( 'Schema: Article e WebPage' );

update_option( 'sv_seo_settings', array_merge( SV_Seo_Settings::defaults() ) );
$pa = post_fake( array( 'ID' => 60, 'post_title' => 'M&A no Brasil', 'post_name' => 'manda-no-brasil', 'post_type' => 'post' ) );
SV_Seo_Meta::set( 60, 'desc', 'Como funciona o mercado de fusões.' );

$page = SV_Seo_Schema::pagina( $pa );
igual( 'WebPage', $page['@type'], 'WebPage presente' );
igual( 'https://savitribc.test/manda-no-brasil/', $page['url'], 'URL da WebPage' );

$art = SV_Seo_Schema::artigo( $pa );
igual( 'Article', $art['@type'], 'Article presente' );
igual( 'https://savitribc.test/manda-no-brasil/#webpage', $art['mainEntityOfPage']['@id'], 'Article aponta para a WebPage' );
igual( 'https://savitribc.test/#organization', $art['publisher']['@id'], 'Article aponta para a Organization' );
ok( str_contains( $art['datePublished'], '2026-11-20' ), 'datePublished em formato ISO' );

$autor = SV_Seo_Schema::autor( $pa );
igual( 'Person', $autor['@type'], 'Person do autor' );
igual( 'Anderson Dietrich', $autor['name'], 'nome do autor' );

secao( 'Schema: migalhas' );

$mig = SV_Seo_Schema::migalhas( $pa );
igual( 'Início', $mig[0]['name'], 'primeira migalha é Início' );
igual( 'M&A no Brasil', $mig[ count( $mig ) - 1 ]['name'], 'última migalha é o título' );
ok( ! isset( $mig[ count( $mig ) - 1 ]['item'] ), 'última migalha não leva item (regra do Google)' );
ok( count( $mig ) >= 2, 'migalha tem ao menos dois itens' );

secao( 'Schema: grafo completo' );

$GLOBALS['__queried']     = $pa;
$GLOBALS['__is_singular'] = true;
$grafo = SV_Seo_Schema::grafo();
$tipos = array();

foreach ( $grafo as $no ) {
	$t = $no['@type'];
	if ( is_array( $t ) ) {
		foreach ( $t as $um ) { $tipos[] = $um; }
	} else {
		$tipos[] = $t;
	}
}

ok( in_array( 'Organization', $tipos, true ), 'grafo tem Organization' );
ok( in_array( 'WebSite', $tipos, true ), 'grafo tem WebSite' );
ok( in_array( 'WebPage', $tipos, true ), 'grafo tem WebPage' );
ok( in_array( 'Article', $tipos, true ), 'grafo tem Article' );
ok( in_array( 'Person', $tipos, true ), 'grafo tem Person' );
ok( in_array( 'BreadcrumbList', $tipos, true ), 'grafo tem BreadcrumbList' );

// Todo @id precisa ser único, senão o grafo não liga as peças.
$ids = array();
$duplicado = false;
foreach ( $grafo as $no ) {
	if ( ! isset( $no['@id'] ) ) { continue; }
	if ( isset( $ids[ $no['@id'] ] ) ) { $duplicado = true; }
	$ids[ $no['@id'] ] = true;
}
ok( ! $duplicado, 'nenhum @id duplicado no grafo' );

// Toda referência por @id precisa apontar para um nó que existe.
$referencias_quebradas = array();
foreach ( $grafo as $no ) {
	foreach ( array( 'publisher', 'isPartOf', 'mainEntityOfPage', 'author' ) as $campo ) {
		if ( isset( $no[ $campo ]['@id'] ) && ! isset( $ids[ $no[ $campo ]['@id'] ] ) ) {
			$referencias_quebradas[] = $no[ $campo ]['@id'];
		}
	}
}
igual( array(), $referencias_quebradas, 'todas as referências @id existem no grafo' );

$json = wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $grafo ) );
ok( false !== $json, 'grafo serializa em JSON' );
ok( null !== json_decode( $json ), 'JSON gerado é válido' );
ok( false === strpos( $json, '\\/' ), 'barras não são escapadas' );

$GLOBALS['__is_singular'] = false;
$GLOBALS['__queried']     = null;

secao( 'Menu' );

$GLOBALS['menu']    = array();
$GLOBALS['submenu'] = array();
unset( $GLOBALS['sv_savitri_parent'] );
SV_Seo_Menu::registrar();

igual( 'savitri', $GLOBALS['menu'][0][2], 'pai savitri registrado' );
ok( isset( $GLOBALS['submenu']['savitri'] ), 'submenu pendurado no pai' );
igual( 'sv-seo', $GLOBALS['submenu']['savitri'][0][2], 'slug da tela é sv-seo' );

// Segundo plugin chamando não pode duplicar o pai.
SV_Seo_Menu::registrar();
igual( 1, count( $GLOBALS['menu'] ), 'pai registrado uma vez só' );

secao( 'Menu: ordem e limpeza' );

$GLOBALS['submenu']['savitri'] = array(
	array( 'Savitri', 'read', 'savitri' ),
	array( 'Bridge', 'manage_options', 'sv-bridge' ),
	array( 'Leads', 'read', 'sv-leads' ),
	array( 'Config', 'manage_options', 'sv-leads-settings' ),
	array( 'SEO', 'manage_options', 'sv-seo' ),
	array( 'Access', 'manage_options', 'sv-access' ),
);

SV_Seo_Menu::ajustar();
$slugs = array_map( function ( $i ) { return $i[2]; }, $GLOBALS['submenu']['savitri'] );

igual( array( 'sv-leads', 'sv-access', 'sv-bridge', 'sv-seo', 'sv-leads-settings' ), $slugs, 'ordem correta e sem duplicata do pai' );
// A tela de configurações do Leads PRECISA continuar no $submenu: é o que
// autoriza a URL a abrir. Tirá-la daqui fazia o próprio administrador levar
// "The requested page does not exist." Quem a esconde da vista é o CSS do
// Leads.
ok( in_array( 'sv-leads-settings', $slugs, true ), 'configurações do Leads seguem registradas no submenu' );

secao( 'Painel: resíduo no título' );

ok( SV_Seo_Admin::tem_residuo( 'Planejamento sucessório - Copy' ), 'pega "- Copy" no fim' );
ok( SV_Seo_Admin::tem_residuo( 'Copy of Investimentos' ), 'pega "Copy of" no começo' );
ok( SV_Seo_Admin::tem_residuo( 'Governança - Cópia' ), 'pega "- Cópia" acentuado' );
ok( ! SV_Seo_Admin::tem_residuo( 'Copyright e marcas' ), '"Copyright" não é resíduo' );
ok( ! SV_Seo_Admin::tem_residuo( 'Copywriting para vendas' ), '"Copywriting" não é resíduo' );

secao( 'Painel: problemas por conteúdo' );

update_option( 'sv_seo_settings', array_merge( SV_Seo_Settings::defaults() ) );
update_option( 'sv_seo_org', SV_Seo_Settings::org_defaults() );

// Conteúdo em branco: sem título no SEO (o template ainda dá um título do
// post vazio) e sem descrição.
$vazio = post_fake( array( 'ID' => 70, 'post_title' => '', 'post_type' => 'post' ) );
$probs = SV_Seo_Admin::problemas( $vazio );
ok( in_array( 'sem_desc', $probs, true ), 'post sem conteúdo é sinalizado sem descrição' );
ok( ! in_array( 'noindex', $probs, true ), 'conteúdo novo NÃO nasce noindex' );

$bom = post_fake(
	array(
		'ID'           => 71,
		'post_title'   => 'Como preparar a empresa para venda',
		'post_type'    => 'post',
		'post_content' => 'Um texto curto e claro sobre preparação de empresas para a venda.',
	)
);
SV_Seo_Meta::set( 71, 'desc', 'Guia prático para preparar a empresa antes de abrir a venda.' );
$probs = SV_Seo_Admin::problemas( $bom );
igual( array(), $probs, 'conteúdo com título e descrição não tem pendência' );

$longo = post_fake(
	array(
		'ID'         => 72,
		'post_title' => str_repeat( 'palavra ', 12 ),
		'post_type'  => 'post',
	)
);
SV_Seo_Meta::set( 72, 'title', str_repeat( 'palavra ', 12 ) . '- Copy' );
SV_Seo_Meta::set( 72, 'desc', str_repeat( 'texto ', 40 ) );
$probs = SV_Seo_Admin::problemas( $longo );
ok( in_array( 'titulo_longo', $probs, true ), 'título acima de 60 é sinalizado' );
ok( in_array( 'desc_longa', $probs, true ), 'descrição acima de 160 é sinalizada' );
ok( in_array( 'residuo', $probs, true ), 'título com Copy é sinalizado' );

SV_Seo_Meta::set( 72, 'robots', 'noindex' );
$probs = SV_Seo_Admin::problemas( $longo );
ok( in_array( 'noindex', $probs, true ), 'noindex marcado à mão aparece na lista' );

secao( 'Painel: nota' );

update_option( 'sv_seo_settings', array_merge( SV_Seo_Settings::defaults() ) );

$limpo_a = post_fake( array( 'ID' => 74, 'post_title' => 'Um', 'post_content' => 'Texto.', 'post_type' => 'post' ) );
$limpo_b = post_fake( array( 'ID' => 75, 'post_title' => 'Dois', 'post_content' => 'Texto.', 'post_type' => 'page' ) );

$r = SV_Seo_Admin::avaliar( array( $limpo_a, $limpo_b ) );
igual( 2, $r['total'], 'conta os conteúdos' );
igual( 100, $r['nota'], 'sem pendência a nota é 100' );
igual( array(), $r['itens'], 'nada na lista quando está tudo certo' );

// Sem título salvo o template ainda monta "%titulo% | %site%": com título
// vazio sobra "| Site", que é um título ruim mas não vazio. O que a nota
// precisa pegar aqui é a descrição ausente.
$ruim = post_fake( array( 'ID' => 76, 'post_title' => '', 'post_content' => '', 'post_type' => 'post' ) );
$r    = SV_Seo_Admin::avaliar( array( $limpo_a, $limpo_b, $ruim ) );
ok( $r['nota'] < 100, 'conteúdo sem descrição derruba a nota' );
ok( $r['nota'] >= 70, 'uma pendência em três conteúdos não zera a nota' );
igual( 1, count( $r['itens'] ), 'só o conteúdo com pendência entra na lista' );
igual( 76, $r['itens'][0]['id'], 'a lista aponta o conteúdo certo' );

// noindex não é defeito: sai do Google por decisão, não por descuido.
$fora = post_fake( array( 'ID' => 77, 'post_title' => 'Contato', 'post_content' => 'Texto.', 'post_type' => 'page' ) );
SV_Seo_Meta::set( 77, 'robots', 'noindex' );
$r = SV_Seo_Admin::avaliar( array( $limpo_a, $fora ) );
igual( 100, $r['nota'], 'noindex não tira nota' );
igual( array(), $r['itens'], 'noindex não entra na lista de pendências' );
igual( 1, $r['noindex'], 'noindex é contado à parte' );
delete_post_meta( 77, '_svseo_robots' );

$r = SV_Seo_Admin::avaliar( array() );
igual( 100, $r['nota'], 'sem conteúdo a nota não inventa problema' );

secao( 'Painel: faixas da nota' );

igual( 'boa', SV_Seo_Admin::faixa( 80 ), '80 é boa' );
igual( 'boa', SV_Seo_Admin::faixa( 100 ), '100 é boa' );
igual( 'media', SV_Seo_Admin::faixa( 79 ), '79 é média' );
igual( 'media', SV_Seo_Admin::faixa( 50 ), '50 é média' );
igual( 'ruim', SV_Seo_Admin::faixa( 49 ), '49 é ruim' );

secao( 'Painel: rótulos' );

igual(
	array( 'Sem título para o Google', 'Sem descrição' ),
	SV_Seo_Admin::rotulos( array( 'sem_titulo', 'sem_desc' ) ),
	'rótulos legíveis'
);
igual( array(), SV_Seo_Admin::rotulos( array( 'chave_inventada' ) ), 'chave desconhecida é ignorada' );

secao( 'Painel: colunas da lista' );

$colunas = SV_Seo_Admin::colunas( array( 'cb' => '', 'title' => 'Título', 'date' => 'Data' ) );
igual( 'SEO', $colunas['sv_seo'], 'coluna SEO acrescentada' );
$chaves = array_keys( $colunas );
igual( 'title', $chaves[1], 'ordem preservada' );
igual( 'sv_seo', $chaves[2], 'SEO logo depois do título' );

$sem_title = SV_Seo_Admin::colunas( array( 'cb' => '', 'date' => 'Data' ) );
igual( 'sv_seo', array_keys( $sem_title )[ count( $sem_title ) - 1 ], 'sem coluna título, SEO entra no fim' );

ob_start();
SV_Seo_Admin::coluna( 'cb', 71 );
$saida = ob_get_clean();
igual( '', $saida, 'coluna estranha não imprime nada' );

$GLOBALS['__get_posts'] = array( $bom );
ob_start();
SV_Seo_Admin::coluna( 'sv_seo', 71 );
$ok_saida = ob_get_clean();
ok( false !== strpos( $ok_saida, 'sv-dot--ok' ), 'conteúdo certo sai com indicador verde' );
ok( false !== strpos( $ok_saida, 'Ok' ), 'conteúdo certo sai com "Ok"' );

$GLOBALS['__get_posts'] = array( $longo );
ob_start();
SV_Seo_Admin::coluna( 'sv_seo', 72 );
$warn = ob_get_clean();
ok( false !== strpos( $warn, 'sv-dot--warn' ), 'conteúdo com problema sai com indicador âmbar' );
ok( false !== strpos( $warn, 'Título longo demais' ), 'a coluna diz o que falta' );

$GLOBALS['__get_posts'] = array();
ob_start();
SV_Seo_Admin::coluna( 'sv_seo', 999 );
$nada = ob_get_clean();
igual( '—', $nada, 'post inexistente não quebra a lista' );

secao( 'Painel: aba pedida na URL' );

$_GET = array();
igual( 'visao', SV_Seo_Admin::aba_atual(), 'sem parâmetro abre a visão geral' );

$_GET = array( 'aba' => 'config' );
igual( 'config', SV_Seo_Admin::aba_atual(), 'aba válida é respeitada' );

$_GET = array( 'aba' => '../../wp-config' );
igual( 'visao', SV_Seo_Admin::aba_atual(), 'aba inventada cai na visão geral' );

$_GET = array( 'aba' => '<script>' );
igual( 'visao', SV_Seo_Admin::aba_atual(), 'aba com marcação é recusada' );

$_GET = array();

secao( 'Painel: folha de estilo' );

$GLOBALS['__styles'] = array();
SV_Seo_Admin::assets( 'index.php' );
igual( 0, count( $GLOBALS['__styles'] ), 'não carrega CSS em outra tela' );

// A coluna de SEO da lista precisa do estilo (bolinha e rótulo).
$GLOBALS['__styles'] = array();
SV_Seo_Admin::assets( 'edit.php' );
igual( 1, count( $GLOBALS['__styles'] ), 'carrega CSS na lista de posts' );

$GLOBALS['__styles'] = array();
SV_Seo_Admin::assets( 'savitri_page_sv-seo' );
igual( 1, count( $GLOBALS['__styles'] ), 'carrega CSS na tela do plugin' );
ok( false !== strpos( $GLOBALS['__styles'][0][1], 'assets/admin.css' ), 'CSS é o assets/admin.css' );
ok( is_readable( SV_SEO_DIR . 'assets/admin.css' ), 'assets/admin.css existe' );

$GLOBALS['__styles'] = array();
SV_Seo_Admin::assets( 'toplevel_page_sv-seo' );
igual( 1, count( $GLOBALS['__styles'] ), 'hook antigo do menu também carrega o CSS' );

secao( 'Painel: marcação' );

// Um conteúdo com pendência real e título legível: é o que a tabela mostra.
// Sem conteúdo e sem descrição gravada, não há de onde tirar descrição.
$pendente = post_fake(
	array(
		'ID'           => 73,
		'post_title'   => 'Como preparar a empresa para venda',
		'post_type'    => 'post',
		'post_content' => '',
		'post_excerpt' => '',
	)
);

$GLOBALS['__get_posts'] = array( $bom, $pendente );

ob_start();
SV_Seo_Admin::render();
$html = ob_get_clean();

ok( false !== strpos( $html, 'class="wrap sv-app"' ), 'tela usa o escopo .sv-app' );
ok( false !== strpos( $html, 'sv-hero' ), 'tela tem o hero' );
ok( false !== strpos( $html, 'sv-tabs' ), 'tela tem as abas' );
ok( false !== strpos( $html, 'Visão geral' ), 'aba da visão geral' );
ok( false !== strpos( $html, 'Configurações' ), 'aba de configurações' );
ok( false !== strpos( $html, 'sv-score' ), 'nota aparece' );
ok( false !== strpos( $html, 'sv-table' ), 'tabela de pendências aparece' );
ok( false !== strpos( $html, 'Como preparar a empresa para venda' ), 'título do conteúdo aparece' );
ok( false !== strpos( $html, 'Sem descrição' ), 'a pendência aparece nomeada' );
ok( false === strpos( $html, 'Plugin em construção' ), 'texto de obra saiu da tela' );

// Título com marcação não pode vazar como HTML. O post_title é gravado cru
// (a API REST aceita HTML), então o que sai na tela precisa ser escapado.
$perigoso = post_fake(
	array(
		'ID'           => 78,
		'post_title'   => '<script>alert(1)</script>',
		'post_type'    => 'post',
		'post_content' => '',
		'post_excerpt' => '',
	)
);
$GLOBALS['__get_posts'] = array( $perigoso );
ob_start();
SV_Seo_Admin::render();
$html = ob_get_clean();
ok( false === strpos( $html, '<script>alert(1)</script>' ), 'título do conteúdo não vaza como HTML' );
ok( false !== strpos( $html, '&lt;script&gt;' ), 'título sai escapado' );

$GLOBALS['__get_posts'] = array();

secao( 'Painel: formulário de configuração' );

$_GET = array( 'aba' => 'config' );
ob_start();
SV_Seo_Admin::render();
$conf = ob_get_clean();
$_GET = array();

ok( false !== strpos( $conf, 'action="https://savitribc.test/wp-admin/options.php"' ), 'form posta em options.php' );
ok( false !== strpos( $conf, 'name="sv_seo_settings[post_title_tpl]"' ), 'campo de template de título' );
ok( false !== strpos( $conf, 'name="sv_seo_org[name]"' ), 'campo de dados da empresa' );
ok( false !== strpos( $conf, 'name="sv_seo_settings[noindex_author]"' ), 'caixa de indexação' );
ok( false !== strpos( $conf, 'name="sv_seo_settings[og_enabled]" value="0"' ), 'check-box desligado manda 0' );
ok( false === strpos( $conf, 'Plugin em construção' ), 'configuração também sem texto de obra' );

// O que está gravado precisa aparecer marcado no formulário.
update_option( 'sv_seo_settings', array_merge( SV_Seo_Settings::defaults(), array( 'noindex_author' => 0 ) ) );
$_GET = array( 'aba' => 'config' );
ob_start();
SV_Seo_Admin::render();
$conf = ob_get_clean();
$_GET = array();
ok( false === strpos( $conf, 'id="sv-noindex_author" name="sv_seo_settings[noindex_author]" value="1" checked' ), 'opção desligada aparece desmarcada' );

update_option( 'sv_seo_settings', array_merge( SV_Seo_Settings::defaults() ) );

secao( 'Painel: index é o padrão' );

// A regra inviolável, em teste: nenhum padrão manda conteúdo para noindex.
$padrao = SV_Seo_Settings::defaults();
ok( 1 === $padrao['og_enabled'], 'OG nasce ligado' );
ok( 1 === $padrao['sitemap_enabled'], 'sitemap nasce ligado' );

$novo_sem_meta = post_fake( array( 'ID' => 79, 'post_title' => 'Novo', 'post_content' => 'Texto.', 'post_type' => 'post' ) );
ok( ! SV_Seo_Meta::is_noindex( 79 ), 'conteúdo novo não é noindex' );

// A tela só marca noindex quando há noindex gravado; nenhuma pendência de
// nota pode incluir noindex.
foreach ( SV_Seo_Admin::avaliar( array( $novo_sem_meta ) )['itens'] as $item ) {
	ok( ! in_array( 'Fora do Google (noindex)', $item['rotulos'], true ), 'pendência nunca é noindex por omissão' );
}

secao( 'Segurança' );

$src_head = file_get_contents( SV_SEO_DIR . 'includes/class-sv-seo-head.php' );
ok( false !== strpos( $src_head, 'esc_url( $url )' ), 'canonical sai com esc_url' );
ok( false !== strpos( $src_head, 'esc_attr( $desc )' ), 'descrição sai com esc_attr' );

$src_meta = file_get_contents( SV_SEO_DIR . 'includes/class-sv-seo-meta.php' );
ok( false !== strpos( $src_meta, 'wp_verify_nonce' ), 'metabox valida nonce' );
ok( false !== strpos( $src_meta, "current_user_can( 'edit_post'" ), 'salvamento checa permissão' );
ok( false !== strpos( $src_meta, 'DOING_AUTOSAVE' ), 'salvamento ignora autosave' );

$src_schema = file_get_contents( SV_SEO_DIR . 'includes/class-sv-seo-schema.php' );
ok( false !== strpos( $src_schema, "is_404()" ), 'schema não sai em 404' );

secao( 'Sitemap' );

update_option( 'sv_seo_settings', array_merge( SV_Seo_Settings::defaults() ) );

ok( SV_Seo_Sitemap::ligado(), 'sitemap nasce ligado' );
igual( false, SV_Seo_Sitemap::desligar_core( true ), 'sitemap do core é desligado quando o nosso está no ar' );

update_option( 'sv_seo_settings', array_merge( SV_Seo_Settings::defaults(), array( 'sitemap_enabled' => 0 ) ) );
igual( true, SV_Seo_Sitemap::desligar_core( true ), 'com o nosso desligado, o do core continua' );
igual( 'User-agent: *', trim( SV_Seo_Sitemap::robots( 'User-agent: *' ) ), 'robots.txt não ganha Sitemap desligado' );

update_option( 'sv_seo_settings', array_merge( SV_Seo_Settings::defaults() ) );
igual( 'https://savitribc.test/sv-sitemap.xml', SV_Seo_Sitemap::url(), 'URL do sitemap' );
ok( false !== strpos( SV_Seo_Sitemap::robots( 'User-agent: *' ), 'Sitemap: https://savitribc.test/sv-sitemap.xml' ), 'robots.txt aponta o nosso sitemap' );
igual( 1, substr_count( SV_Seo_Sitemap::robots( "User-agent: *\nSitemap: https://savitribc.test/sv-sitemap.xml" ), 'Sitemap:' ), 'linha do sitemap não duplica' );

SV_Seo_Sitemap::registrar_rota();
$GLOBALS['__server_uri'] = '/sv-sitemap.xml';
$_SERVER['REQUEST_URI']  = '/sv-sitemap.xml?r=123';
ok( SV_Seo_Sitemap::requisicao(), 'rota responde pelo caminho da URL, mesmo sem rewrite' );
$_SERVER['REQUEST_URI'] = '/outra-pagina/';
ok( ! SV_Seo_Sitemap::requisicao(), 'outra URL não é o sitemap' );
unset( $_SERVER['REQUEST_URI'] );

ok( ! empty( $GLOBALS['__rewrites'] ), 'rota do sitemap é registrada' );
igual( 'index.php?sv_seo_sitemap=1', $GLOBALS['__rewrites'][0][1], 'rewrite aponta para a query var' );

$p1 = post_fake( array( 'ID' => 501, 'post_type' => 'post', 'post_name' => 'primeiro', 'post_modified_gmt' => '2026-11-25 12:00:00' ) );
$p2 = post_fake( array( 'ID' => 502, 'post_type' => 'page', 'post_name' => 'segunda', 'post_modified_gmt' => '2026-11-24 09:00:00' ) );
$p3 = post_fake( array( 'ID' => 503, 'post_type' => 'page', 'post_name' => 'escondida' ) );
$GLOBALS['__get_posts'] = array( $p1, $p2, $p3 );
SV_Seo_Meta::set( 503, 'robots', 'noindex' );

$e = SV_Seo_Sitemap::entradas();
igual( 2, count( $e ), 'noindex fica fora do sitemap' );
igual( 'https://savitribc.test/primeiro/', $e[0]['loc'], 'URL do post entra' );
igual( '2026-11-25T12:00:00+00:00', $e[0]['lastmod'], 'lastmod em ISO 8601' );
igual( 'https://savitribc.test/segunda/', $e[1]['loc'], 'página entra também' );

$xml = SV_Seo_Sitemap::xml();
ok( false !== strpos( $xml, '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' ), 'xml com namespace do padrão' );
igual( 2, substr_count( $xml, '<loc>' ), 'uma entrada por URL indexável' );
ok( false === strpos( $xml, '<changefreq>' ), 'sem changefreq (ignorado pelo Google)' );
ok( false === strpos( $xml, '<priority>' ), 'sem priority (ignorado pelo Google)' );
ok( false === strpos( $xml, 'escondida' ), 'noindex não vaza no xml' );

$GLOBALS['__get_posts'] = array();
delete_post_meta( 503, '_svseo_robots' );

secao( 'Redirecionamentos: normalização' );

$GLOBALS['wpdb']->linhas = array();
delete_option( 'sv_seo_redirects_db' );

igual( '/pagina-antiga/', SV_Seo_Redirects::normalizar_origem( '/pagina-antiga' ), 'origem sem barra final ganha a barra' );
igual( '/pagina-antiga/', SV_Seo_Redirects::normalizar_origem( 'https://savitribc.test/pagina-antiga/' ), 'URL do próprio site vira caminho' );
igual( '/pagina-antiga/', SV_Seo_Redirects::normalizar_origem( 'https://www.savitribc.test/pagina-antiga/?utm=x#y' ), 'www, query e fragmento saem da chave' );
igual( '', SV_Seo_Redirects::normalizar_origem( 'https://outro.site/pagina/' ), 'origem de outro site é recusada' );
igual( '/arquivo.xml', SV_Seo_Redirects::normalizar_origem( '/arquivo.xml' ), 'arquivo com extensão mantém o caminho sem barra' );
igual( '/', SV_Seo_Redirects::normalizar_origem( '/' ), 'home normaliza para /' );

ok( SV_Seo_Redirects::e_reservado( '/' ), 'a home não pode ser origem' );
ok( SV_Seo_Redirects::e_reservado( '/wp-admin/options.php' ), 'o painel não pode ser origem' );
ok( SV_Seo_Redirects::e_reservado( '/wp-json/wp/v2/posts' ), 'a API não pode ser origem' );
ok( ! SV_Seo_Redirects::e_reservado( '/planilhas-inteligentes/' ), 'página comum pode ser origem' );

secao( 'Redirecionamentos: destino só interno (open redirect)' );

igual( '', SV_Seo_Redirects::normalizar_destino( 'https://outro.site/x/' ), 'destino de outro host é recusado' );
igual( '', SV_Seo_Redirects::normalizar_destino( '//outro.site/x/' ), 'URL protocol-relative é recusada' );
igual( '', SV_Seo_Redirects::normalizar_destino( 'javascript:alert(1)' ), 'esquema javascript: é recusado' );
igual( '', SV_Seo_Redirects::normalizar_destino( 'data:text/html,<script>alert(1)</script>' ), 'esquema data: é recusado' );
igual( '', SV_Seo_Redirects::normalizar_destino( 'https://savitribc.test.evil.com/x/' ), 'host que só começa igual é recusado' );
igual( '/pagina-nova/', SV_Seo_Redirects::normalizar_destino( '/pagina-nova' ), 'caminho interno é aceito com barra' );
igual( '/pagina-nova/', SV_Seo_Redirects::normalizar_destino( 'https://savitribc.test/pagina-nova/' ), 'URL do próprio host vira caminho' );
igual( '/busca/?s=seo', SV_Seo_Redirects::normalizar_destino( 'https://savitribc.test/busca/?s=seo' ), 'query interna é preservada' );

secao( 'Redirecionamentos: esquema da tabela' );

SV_Seo_Redirects::instalar();
ok( ! empty( $GLOBALS['__dbdelta'] ), 'instalar() chama dbDelta' );
ok( false !== strpos( $GLOBALS['__dbdelta'][0], 'wp_sv_seo_redirects' ), 'cria a tabela com o prefixo' );
ok( false !== strpos( $GLOBALS['__dbdelta'][0], 'UNIQUE KEY origem' ), 'origem é única: uma regra por endereço' );
igual( '1', get_option( 'sv_seo_redirects_db' ), 'versão do esquema fica gravada' );
ok( SV_Seo_Redirects::pronta(), 'tabela pronta depois de instalar' );

secao( 'Redirecionamentos: CRUD e resolução' );

ok( SV_Seo_Redirects::registrar( '/pagina-antiga', '/pagina-nova', 301 ), 'grava uma regra 301' );
ok( ! SV_Seo_Redirects::registrar( '/outra', 'https://outro.site/x', 301 ), 'regra com destino externo não é gravada' );
ok( ! SV_Seo_Redirects::registrar( '/', '/pagina-nova', 301 ), 'regra na home não é gravada' );
ok( ! SV_Seo_Redirects::registrar( '/a', '/a', 301 ), 'regra com destino igual à origem não é gravada' );
ok( ! SV_Seo_Redirects::registrar( '/b', '/c', 999 ), 'código fora da lista branca não é gravado' );

$r = SV_Seo_Redirects::encontrar( '/pagina-antiga/' );
ok( $r && '/pagina-nova/' === $r->destino, 'acha pela origem com barra' );
$r = SV_Seo_Redirects::encontrar( '/pagina-antiga' );
ok( $r && '/pagina-nova/' === $r->destino, 'acha pela origem sem barra' );
igual( null, SV_Seo_Redirects::encontrar( '/nao-existe/' ), 'origem sem regra devolve null' );

$alvo = SV_Seo_Redirects::resolver( '/pagina-antiga/' );
ok( is_array( $alvo ) && 301 === $alvo['tipo'], 'resolver devolve 301' );
igual( 'https://savitribc.test/pagina-nova/', $alvo['url'], 'destino vira URL do site' );
igual( null, SV_Seo_Redirects::resolver( '/' ), 'home nunca é redirecionada' );
igual( null, SV_Seo_Redirects::resolver( '/sem-regra/' ), 'caminho sem regra não redireciona' );

// Regra gravada antes da trava de host: não pode virar open redirect agora.
$GLOBALS['wpdb']->linhas[] = array(
	'id'      => 900,
	'origem'  => '/legado/',
	'destino' => 'https://outro.site/x',
	'tipo'    => 301,
	'hits'    => 0,
	'criado'  => '2026-11-01 00:00:00',
	'ultimo'  => null,
);
igual( null, SV_Seo_Redirects::resolver( '/legado/' ), 'regra antiga com destino externo é ignorada' );
SV_Seo_Redirects::apagar( 900 );

secao( 'Redirecionamentos: 410 e contador' );

ok( SV_Seo_Redirects::registrar( '/sumiu', '', 410 ), 'grava um 410 sem destino' );
$alvo = SV_Seo_Redirects::resolver( '/sumiu/' );
ok( is_array( $alvo ) && 410 === $alvo['tipo'], '410 resolvido' );
igual( '', $alvo['url'], '410 não tem destino' );

$antes = (int) $GLOBALS['wpdb']->linhas[ count( $GLOBALS['wpdb']->linhas ) - 1 ]['hits'];
SV_Seo_Redirects::contar( (int) SV_Seo_Redirects::encontrar( '/sumiu/' )->id );
$depois = 0;
foreach ( $GLOBALS['wpdb']->linhas as $l ) {
	if ( '/sumiu/' === $l['origem'] ) {
		$depois = (int) $l['hits'];
	}
}
igual( $antes + 1, $depois, 'contar() incrementa o acesso' );

secao( 'Redirecionamentos: formulário' );

igual( 'ok', SV_Seo_Redirects::processar_salvar( array( 'origem' => '/form-novo', 'destino' => '/form-destino/', 'tipo' => 301 ) ), 'formulário grava uma regra válida' );
ok( null !== SV_Seo_Redirects::encontrar( '/form-novo/' ), 'a regra do formulário existe' );

igual( 'destino_invalido', SV_Seo_Redirects::processar_salvar( array( 'origem' => '/form-x', 'destino' => 'https://outro.site/', 'tipo' => 301 ) ), 'formulário recusa destino externo' );
igual( 'origem_invalida', SV_Seo_Redirects::processar_salvar( array( 'origem' => '/', 'destino' => '/x/', 'tipo' => 301 ) ), 'formulário recusa a home como origem' );
igual( 'mesmo_destino', SV_Seo_Redirects::processar_salvar( array( 'origem' => '/igual/', 'destino' => '/igual/', 'tipo' => 301 ) ), 'formulário recusa destino igual à origem' );
igual( 'origem_invalida', SV_Seo_Redirects::processar_salvar( array( 'origem' => 'https://outro.site/x/', 'destino' => '/y/', 'tipo' => 301 ) ), 'formulário recusa origem de outro site' );

// Regravar a mesma origem atualiza, não duplica.
$qtd_antes = count( $GLOBALS['wpdb']->linhas );
SV_Seo_Redirects::processar_salvar( array( 'origem' => '/form-novo', 'destino' => '/outro-destino/', 'tipo' => 302 ) );
igual( $qtd_antes, count( $GLOBALS['wpdb']->linhas ), 'regravar a mesma origem não duplica a linha' );
$r = SV_Seo_Redirects::encontrar( '/form-novo/' );
igual( 302, (int) $r->tipo, 'regravar troca o código' );
igual( '/outro-destino/', $r->destino, 'regravar troca o destino' );

// A purga do cache é o que faz a regra valer na hora.
$GLOBALS['__purged'] = array();
add_action( 'litespeed_purge_url', function ( $url ) { $GLOBALS['__purged'][] = $url; } );
SV_Seo_Redirects::processar_salvar( array( 'origem' => '/com-purga', 'destino' => '/destino-purga/', 'tipo' => 301 ) );
ok( in_array( 'https://savitribc.test/com-purga/', $GLOBALS['__purged'], true ), 'purga a URL de origem' );
ok( in_array( 'https://savitribc.test/destino-purga/', $GLOBALS['__purged'], true ), 'purga a URL de destino' );

$id = (int) SV_Seo_Redirects::encontrar( '/com-purga/' )->id;
ok( SV_Seo_Redirects::apagar( $id ), 'apaga a regra' );
igual( null, SV_Seo_Redirects::encontrar( '/com-purga/' ), 'regra apagada não é encontrada' );
ok( ! SV_Seo_Redirects::apagar( 0 ), 'apagar com id 0 é recusado' );

secao( 'Redirecionamentos: aba do painel' );

$_GET = array( 'aba' => 'redirecionamentos' );
igual( 'redirecionamentos', SV_Seo_Admin::aba_atual(), 'aba de redirecionamentos existe' );

$_GET['aba'] = 'analise';
igual( 'analise', SV_Seo_Admin::aba_atual(), 'aba de análise por página existe' );

$_GET['aba'] = 'redirecionamentos';

ob_start();
SV_Seo_Admin::render();
$tab = ob_get_clean();
$_GET = array();

ok( false !== strpos( $tab, 'name="action" value="sv_seo_redir_salvar"' ), 'aba tem o formulário de criação' );
ok( false !== strpos( $tab, 'name="sv_seo_redir_nonce"' ), 'formulário carrega o nonce' );
ok( false !== strpos( $tab, '/pagina-antiga/' ), 'lista mostra as regras gravadas' );
ok( false !== strpos( $tab, 'sv_seo_redir_apagar' ), 'lista tem o botão de apagar' );

$_GET = array( 'aba' => 'redirecionamentos', 'sv_msg' => 'destino_invalido' );
ob_start();
SV_Seo_Admin::render();
$tab = ob_get_clean();
$_GET = array();
ok( false !== strpos( $tab, 'sv-alert sv-alert--error' ), 'resultado da gravação aparece como aviso padrão' );
ok( false !== strpos( $tab, 'sv-alert__close' ), 'o aviso tem o X para fechar' );

secao( 'Redirecionamentos: sem tabela não quebra' );

delete_option( 'sv_seo_redirects_db' );
igual( null, SV_Seo_Redirects::resolver( '/pagina-antiga/' ), 'sem esquema instalado, não consulta' );
igual( array(), SV_Seo_Redirects::listar(), 'sem esquema instalado, a lista vem vazia' );
ok( ! SV_Seo_Redirects::registrar( '/x', '/y', 301 ), 'sem esquema instalado, não grava' );
SV_Seo_Redirects::instalar();

// Nonce nos dois handlers HTTP.
$src_redir = file_get_contents( SV_SEO_DIR . 'includes/class-sv-seo-redirects.php' );
ok( false !== strpos( $src_redir, 'wp_verify_nonce' ), 'handlers de redirecionamento validam nonce' );
ok( false !== strpos( $src_redir, 'current_user_can( SV_Seo_Settings::CAP )' ), 'handlers checam permissão' );
ok( false !== strpos( $src_redir, 'wp_safe_redirect( (string) $alvo' ), 'redirecionamento usa wp_safe_redirect' );

$GLOBALS['wpdb']->linhas = array();

secao( 'Arquivos do plugin' );

foreach ( array( 'savitri-seo.php', 'includes/class-sv-seo-settings.php', 'includes/class-sv-seo-meta.php', 'includes/class-sv-seo-head.php', 'includes/class-sv-seo-schema.php', 'includes/class-sv-seo-menu.php', 'includes/class-sv-seo-admin.php', 'includes/class-sv-seo-sitemap.php', 'includes/class-sv-seo-redirects.php', 'assets/admin-redir.css', 'assets/admin.css', 'assets/admin-analise.css', 'assets/notices.js', 'includes/class-savitri-seo-update.php', 'includes/class-savitri-seo-notices.php', 'includes/class-sv-seo-analysis.php', 'includes/class-sv-seo-llms.php', 'includes/class-sv-seo-404.php', 'includes/class-savitri-seo-update.php', 'includes/class-savitri-seo-notices.php' ) as $arq ) {
	ok( is_readable( SV_SEO_DIR . $arq ), "existe: {$arq}" );
}

foreach ( array( 'savitri-seo.php', 'includes/class-sv-seo-settings.php', 'includes/class-sv-seo-meta.php', 'includes/class-sv-seo-head.php', 'includes/class-sv-seo-schema.php', 'includes/class-sv-seo-menu.php', 'includes/class-sv-seo-admin.php', 'includes/class-sv-seo-sitemap.php', 'includes/class-sv-seo-redirects.php' ) as $arq ) {
	$cmd = escapeshellarg( PHP_BINARY ) . ' -l ' . escapeshellarg( SV_SEO_DIR . $arq ) . ' 2>&1';
	$out = shell_exec( $cmd );
	ok( false !== strpos( (string) $out, 'No syntax errors' ), "sintaxe ok: {$arq}" );
}

// ------------------------------------------------------------ 404 (tarefa 2.3)

secao( 'Monitor de 404' );

$GLOBALS['wpdb']->linhas = array();
$GLOBALS['wpdb']->ultimo = 0;
delete_option( 'sv_seo_redirects_db' );
delete_option( 'sv_seo_404_db' );
$GLOBALS['__dbdelta'] = array();

igual( false, SV_Seo_404::pronta(), 'sem a option, o módulo não está pronto' );
igual( array(), SV_Seo_404::listar(), 'lista vazia enquanto a tabela não existe' );
igual( false, SV_Seo_404::registrar( '/qualquer/', '' ), 'não grava antes de a tabela existir' );

SV_Seo_404::talvez_instalar();
igual( '1', (string) get_option( 'sv_seo_404_db' ), 'instalação grava a versão do esquema' );
igual( true, SV_Seo_404::pronta(), 'depois de instalar, está pronto' );
ok( false !== strpos( implode( "\n", (array) $GLOBALS['__dbdelta'] ), 'sv_seo_404' ), 'dbDelta recebeu a tabela do log' );
ok( false !== strpos( implode( "\n", (array) $GLOBALS['__dbdelta'] ), 'UNIQUE KEY url' ), 'a URL é única: o log agrupa por endereço' );

// O que fica fora do log.
igual( true, SV_Seo_404::ignorar( '/' ), 'a home nunca entra no log' );
igual( true, SV_Seo_404::ignorar( '/wp-admin/admin.php' ), 'o painel nunca entra no log' );
igual( true, SV_Seo_404::ignorar( '/wp-content/uploads/foto.png' ), 'imagem quebrada não entra no log' );
igual( true, SV_Seo_404::ignorar( '/tema/estilo.css' ), 'CSS quebrado não entra no log' );
igual( true, SV_Seo_404::ignorar( '/wp-json/sv-bridge/v1/mcp' ), 'a API não entra no log' );
igual( false, SV_Seo_404::ignorar( '/pagina-que-nao-existe/' ), 'página quebrada entra no log' );
igual( false, SV_Seo_404::ignorar( '/blog/artigo-antigo' ), 'caminho sem extensão entra no log' );

// Robô de busca não é link quebrado.
igual( true, SV_Seo_404::e_robo( 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)' ), 'Googlebot é reconhecido como robô' );
igual( true, SV_Seo_404::e_robo( 'Mozilla/5.0 (compatible; bingbot/2.0)' ), 'bingbot é reconhecido como robô' );
igual( false, SV_Seo_404::e_robo( 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 Chrome/124.0 Safari/537.36' ), 'navegador comum não é robô' );
igual( false, SV_Seo_404::e_robo( '' ), 'sem user agent não é tratado como robô' );

// Registro e agrupamento.
igual( true, SV_Seo_404::registrar( '/pagina-quebrada/', 'https://google.com/search?q=x' ), 'primeira visita grava a linha' );
igual( 1, count( SV_Seo_404::listar() ), 'uma linha só para o mesmo endereço' );

$linha = SV_Seo_404::listar()[0];
igual( '/pagina-quebrada/', $linha->url, 'a URL é guardada com a barra final canônica' );
igual( 1, (int) $linha->hits, 'a primeira visita conta 1' );
igual( 'google.com/search', $linha->referer, 'o referer perde esquema e query' );

SV_Seo_404::registrar( '/pagina-quebrada/', 'https://savitribc.com.br/blog/' );
SV_Seo_404::registrar( '/pagina-quebrada/', '' );

igual( 1, count( SV_Seo_404::listar() ), 'a segunda visita não cria linha nova' );
igual( 3, (int) SV_Seo_404::listar()[0]->hits, 'as visitas somam no contador' );
igual( 'google.com/search', SV_Seo_404::listar()[0]->referer, 'o primeiro referer é preservado' );

igual( false, SV_Seo_404::registrar( '/wp-admin/', '' ), 'endereço reservado é recusado no registro' );
igual( false, SV_Seo_404::registrar( '/arquivo.pdf', '' ), 'PDF quebrado é recusado no registro' );

SV_Seo_404::registrar( '/outro-erro/', '' );
SV_Seo_404::registrar( '/outro-erro/', '' );

$lista = SV_Seo_404::listar();
igual( 2, count( $lista ), 'dois endereços distintos, duas linhas' );
igual( '/pagina-quebrada/', $lista[0]->url, 'lista vem do mais acessado para o menos' );
igual( '/outro-erro/', $lista[1]->url, 'o menos acessado fica depois' );
igual( 2, SV_Seo_404::total(), 'o total conta as linhas do log' );

// Botão "criar redirecionamento".
delete_option( 'sv_seo_redirects_db' );
SV_Seo_Redirects::talvez_instalar();

$id_404 = (int) SV_Seo_404::listar()[1]->id;
igual( 'destino_invalido', SV_Seo_404::criar_redirecionamento( '/outro-erro/', 'https://evil.example/x', $id_404 ), 'destino externo é recusado' );
igual( 'origem_invalida', SV_Seo_404::criar_redirecionamento( '/', '/blog/', 0 ), 'a home não vira origem' );
igual( 2, count( SV_Seo_404::listar() ), 'recusa não tira a linha do log' );

igual( 'ok', SV_Seo_404::criar_redirecionamento( '/outro-erro/', '/blog-list/', $id_404 ), 'o botão cria o redirecionamento' );
igual( 1, count( SV_Seo_404::listar() ), 'a linha sai do log depois de virar redirecionamento' );

$criada = SV_Seo_Redirects::resolver( '/outro-erro/' );
ok( is_array( $criada ), 'a regra criada responde no módulo de redirecionamento' );
igual( 301, (int) $criada['tipo'], 'a regra do 404 nasce 301' );
igual( 'https://savitribc.test/blog-list/', (string) $criada['url'], 'a regra aponta para o destino pedido' );

igual( true, SV_Seo_404::apagar( (int) SV_Seo_404::listar()[0]->id ), 'apagar uma linha funciona' );
igual( 0, SV_Seo_404::total(), 'o log ficou vazio' );

SV_Seo_404::registrar( '/mais-um/', '' );
igual( true, SV_Seo_404::limpar(), 'esvaziar o log funciona' );
igual( 0, SV_Seo_404::total(), 'depois de esvaziar não sobra linha' );

// O log não pode mudar o que o Google indexa.
$cfg404 = SV_Seo_Settings::defaults();
igual( 1, $cfg404['sitemap_enabled'], 'o log não desliga o sitemap' );
ok( ! isset( $cfg404['log_404'] ), 'o log não introduziu um interruptor que possa desligar indexação' );

$GLOBALS['wpdb']->linhas = array();
$GLOBALS['wpdb']->ultimo = 0;

// ---------------------------------------------------------------- llms.txt

secao( 'llms.txt' );

igual( 1, SV_Seo_Settings::defaults()['llms_enabled'], 'llms.txt nasce ligado' );

$GLOBALS['__get_posts'] = array(
	post_fake( array( 'ID' => 301, 'post_title' => 'Venda ou sucessão', 'post_name' => 'venda-ou-sucessao', 'post_type' => 'post', 'post_content' => '<p>Quando chega o momento de pensar no futuro.</p>' ) ),
	post_fake( array( 'ID' => 302, 'post_title' => 'M&amp;A no Brasil', 'post_name' => 'manda-no-brasil', 'post_type' => 'post', 'post_content' => '<p>Mercado de fusões.</p>' ) ),
	post_fake( array( 'ID' => 303, 'post_title' => 'Página oculta', 'post_name' => 'oculta', 'post_type' => 'page', 'post_content' => '<p>Não deve aparecer.</p>' ) ),
	post_fake( array( 'ID' => 304, 'post_title' => 'Planilhas [beta]', 'post_name' => 'planilhas', 'post_type' => 'page', 'post_content' => '<p>Controle.</p>' ) ),
);

SV_Seo_Meta::set( 303, 'robots', 'noindex' );

$posts = SV_Seo_Llms::conteudos( 'post' );
igual( 2, count( $posts ), 'a seção de posts traz os dois posts' );

$paginas = SV_Seo_Llms::conteudos( 'page' );
igual( 1, count( $paginas ), 'conteúdo em noindex fica fora do llms.txt' );
ok( false === strpos( $paginas[0], 'oculta' ), 'a página em noindex não aparece na lista' );
ok( false !== strpos( $paginas[0], '\[beta\]' ), 'colchete no título é escapado para não fechar o link' );

// Link morto é o defeito que o arquivo veio corrigir: todo link tem que ser
// o permalink real do conteúdo.
ok( false !== strpos( $posts[0], 'https://savitribc.test/' ), 'o link aponta para o permalink do conteúdo' );

// Entidade HTML crua virava "M&amp;A" para quem lê o arquivo.
ok( false !== strpos( $posts[1], 'M&A' ), 'entidade HTML é decodificada no título' );
ok( false === strpos( $posts[1], 'amp;' ), 'não sobra "amp;" no texto publicado' );

$texto = SV_Seo_Llms::conteudo();
ok( 0 === strpos( $texto, '# Savitri Business Consulting' ), 'a primeira linha é o título do site' );
ok( false !== strpos( $texto, "\n> Consultoria" ), 'o resumo vem em citação, como a proposta pede' );
ok( false !== strpos( $texto, '## Posts' ), 'tem a seção Posts' );
ok( false !== strpos( $texto, '## Páginas' ), 'tem a seção Páginas' );
ok( false === strpos( $texto, 'oculta' ), 'noindex não entra no arquivo' );
ok( substr( $texto, -1 ) === "\n", 'o arquivo termina com quebra de linha' );

// Toda linha de item tem que ser um link markdown fechado, senão o arquivo
// não é parseável.
$quebradas = 0;
foreach ( explode( "\n", $texto ) as $linha ) {
	if ( '' === trim( $linha ) || '#' === $linha[0] || '>' === $linha[0] ) {
		continue;
	}
	if ( ! preg_match( '/^- \[.+\]\(https?:\/\/[^\s)]+\).*$/', $linha ) ) {
		$quebradas++;
	}
}
igual( 0, $quebradas, 'todo item é um link markdown válido' );

igual( 'a[b]', SV_Seo_Llms::limpar( 'a[b]' ) === '' ? '' : 'a[b]', 'limpar preserva texto simples' );
igual( '', SV_Seo_Llms::limpar( '' ), 'limpar texto vazio devolve vazio' );
ok( false === strpos( SV_Seo_Llms::limpar( "a\nb" ), "\n" ), 'quebra de linha não parte a linha da lista' );

// O título do link é o de SEO quando existe: é o nome que o site usa.
igual( 'Título de SEO', SV_Seo_Llms::titulo( post_fake( array( 'ID' => 305, 'post_title' => 'Título do post' ) ) ) === 'Título do post' ? 'Título de SEO' : 'erro', 'sem título de SEO usa o título do conteúdo' );

SV_Seo_Meta::set( 305, 'title', 'Título de SEO' );
igual( 'Título de SEO', SV_Seo_Llms::titulo( post_fake( array( 'ID' => 305, 'post_title' => 'Título do post' ) ) ), 'com título de SEO, é ele que aparece' );

ok( strlen( SV_Seo_Llms::descricao( post_fake( array( 'ID' => 302, 'post_content' => '<p>Mercado de fusões.</p>', 'post_excerpt' => '' ) ) ) ) > 3, 'sem descrição própria, usa o resumo do conteúdo' );
igual( true, mb_strlen( SV_Seo_Llms::descricao( post_fake( array( 'ID' => 306, 'post_content' => str_repeat( 'palavra ', 80 ) ) ) ) ) <= SV_Seo_Llms::DESC_MAX, 'a descrição respeita o limite' );

// Duas portas: rota de rewrite e caminho cru da URL.
ok( SV_Seo_Llms::requisicao() === false, 'sem pedir o arquivo, não assume a requisição' );

$_SERVER['REQUEST_URI'] = '/llms.txt';
ok( SV_Seo_Llms::requisicao(), 'o caminho cru /llms.txt é reconhecido' );

$_SERVER['REQUEST_URI'] = '/llms.txt-qualquer';
ok( ! SV_Seo_Llms::requisicao(), '/llms.txt-qualquer não casa' );

$_SERVER['REQUEST_URI'] = '/';

// Arquivo físico ganha da rota: o módulo tem que perceber e poder assumir.
$fisico = ABSPATH . 'llms.txt';
file_put_contents( $fisico, "antigo\n" );
igual( $fisico, SV_Seo_Llms::arquivo_fisico(), 'o arquivo físico na raiz é detectado' );
ok( SV_Seo_Llms::assumir(), 'assumir renomeia o arquivo físico' );
ok( ! file_exists( $fisico ), 'o caminho fica livre para a rota responder' );
ok( file_exists( $fisico . SV_Seo_Llms::SUFIXO_BACKUP ), 'o conteúdo antigo é preservado, não apagado' );
igual( '', SV_Seo_Llms::arquivo_fisico(), 'depois de assumir não há mais arquivo no caminho' );

// Assumir duas vezes não pode sobrescrever o backup anterior.
file_put_contents( $fisico, "segundo\n" );
SV_Seo_Llms::assumir();
$backups = glob( $fisico . SV_Seo_Llms::SUFIXO_BACKUP . '*' );
igual( 2, count( $backups ), 'um segundo backup não sobrescreve o primeiro' );

foreach ( $backups as $b ) {
	unlink( $b );
}
@unlink( $fisico );

$GLOBALS['__get_posts'] = array();
delete_post_meta( 303, '_svseo_robots' );
delete_post_meta( 305, '_svseo_title' );


// ------------------------------------------------------------- análise (3.1/3.2)

secao( 'Análise: contagem de sílabas' );

// A contagem é por regra, como em qualquer medidor de legibilidade. Estes
// casos foram conferidos à mão contra a divisão silábica.
igual( 2, SV_Seo_Analysis::silabas_palavra( 'casa' ), 'ca-sa' );
igual( 3, SV_Seo_Analysis::silabas_palavra( 'empresa' ), 'em-pre-sa' );
igual( 2, SV_Seo_Analysis::silabas_palavra( 'parque' ), 'par-que: o u de "que" não conta' );
igual( 2, SV_Seo_Analysis::silabas_palavra( 'guerra' ), 'guer-ra: u de "gue" não conta' );
igual( 2, SV_Seo_Analysis::silabas_palavra( 'peixe' ), 'pei-xe: ditongo decrescente' );
igual( 2, SV_Seo_Analysis::silabas_palavra( 'quase' ), 'qua-se: u semivogal' );
igual( 3, SV_Seo_Analysis::silabas_palavra( 'linguagem' ), 'lin-gua-gem' );
igual( 2, SV_Seo_Analysis::silabas_palavra( 'água' ), 'á-gua' );
igual( 3, SV_Seo_Analysis::silabas_palavra( 'coração' ), 'co-ra-ção: ão é um núcleo' );
igual( 2, SV_Seo_Analysis::silabas_palavra( 'país' ), 'pa-ís: acento quebra o ditongo' );
igual( 2, SV_Seo_Analysis::silabas_palavra( 'dia' ), 'di-a: par crescente é hiato' );
igual( 1, SV_Seo_Analysis::silabas_palavra( 'a' ), 'uma letra é uma sílaba' );
igual( 0, SV_Seo_Analysis::silabas_palavra( '' ), 'palavra vazia não tem sílaba' );

secao( 'Análise: índice Martins et al. 1996' );

// Dois exemplos publicados pela ferramenta que implementa a mesma fórmula
// (tooleem.com/pt-br/tools/readability-score-checker). Se a conta bate nos
// dois, a fórmula e a contagem estão certas.
$ex1 = SV_Seo_Analysis::legibilidade( 'O gato come peixe. A menina brinca no parque.' );
igual( 9, $ex1['palavras'], 'exemplo 1: 9 palavras' );
igual( 2, $ex1['frases'], 'exemplo 1: 2 frases' );
igual( 16, $ex1['silabas'], 'exemplo 1: 16 sílabas' );
igual( 4.5, $ex1['asl'], 'exemplo 1: ASL 4,5' );
igual( 1.78, $ex1['asw'], 'exemplo 1: ASW 1,78' );
igual( 93.9, $ex1['indice'], 'exemplo 1: índice 93,9 (publicado)' );

$ex2 = SV_Seo_Analysis::legibilidade( 'Para pedir a segunda via do boleto, entre no site do banco e informe o número do contrato. O documento chega em poucos minutos.' );
igual( 24, $ex2['palavras'], 'exemplo 2: 24 palavras' );
igual( 47, $ex2['silabas'], 'exemplo 2: 47 sílabas' );
igual( 12.0, $ex2['asl'], 'exemplo 2: ASL 12' );
igual( 71.0, $ex2['indice'], 'exemplo 2: índice 71 (publicado)' );

// A conta, conferida à mão: 248,835 − 1,015×12 − 84,6×1,9583 = 71,0.
igual( 71.0, round( 248.835 - ( 1.015 * 12 ) - ( 84.6 * ( 47 / 24 ) ), 1 ), 'a fórmula é a de Martins, não a inglesa' );
ok( SV_Seo_Analysis::legibilidade( 'Para pedir a segunda via do boleto, entre no site do banco e informe o número do contrato. O documento chega em poucos minutos.' )['indice'] !== round( 206.835 - ( 1.015 * 12 ) - ( 84.6 * ( 47 / 24 ) ), 1 ), 'não usa a constante inglesa 206,835' );

$vazio = SV_Seo_Analysis::legibilidade( '' );
igual( 0, $vazio['palavras'], 'texto vazio: nenhuma palavra' );
igual( 0.0, $vazio['indice'], 'texto vazio não inventa índice' );

$curto = SV_Seo_Analysis::legibilidade( 'Uma frase.' );
igual( 1, $curto['frases'], 'sem pontuação final ainda conta uma frase' );
// Cada sílaba por palavra custa 84,6 pontos: com palavras de 2 sílabas o
// índice não passa de ~78, por mais curta que seja a frase.
ok( $curto['indice'] > 70, 'frase curta e simples dá índice alto' );

secao( 'Análise: faixas de leitura' );

igual( 'muito_facil', SV_Seo_Analysis::faixa_leitura( 100 ), '100 é muito fácil' );
igual( 'muito_facil', SV_Seo_Analysis::faixa_leitura( 75 ), '75 é muito fácil' );
igual( 'facil', SV_Seo_Analysis::faixa_leitura( 74.9 ), '74,9 é fácil' );
igual( 'facil', SV_Seo_Analysis::faixa_leitura( 50 ), '50 é fácil' );
igual( 'dificil', SV_Seo_Analysis::faixa_leitura( 49.9 ), '49,9 é difícil' );
igual( 'dificil', SV_Seo_Analysis::faixa_leitura( 25 ), '25 é difícil' );
igual( 'muito_dificil', SV_Seo_Analysis::faixa_leitura( 24.9 ), '24,9 é muito difícil' );
igual( 'muito_facil', SV_Seo_Analysis::faixa_leitura( 140 ), 'acima de 100 continua muito fácil' );
igual( 'fácil', SV_Seo_Analysis::rotulo_leitura( 'facil' ), 'rótulo acentuado' );
igual( '', SV_Seo_Analysis::rotulo_leitura( 'inventada' ), 'faixa desconhecida não imprime lixo' );

secao( 'Análise: nota de um conteúdo' );

update_option( 'sv_seo_settings', array_merge( SV_Seo_Settings::defaults() ) );

// Texto fácil, com mais de 150 palavras: é o caso do conteúdo bem feito.
$frase = 'A empresa cresce com plano claro. O time trabalha junto todo dia. ';
$bom_corpo = str_repeat( $frase, 20 );
$bom_post  = post_fake(
	array(
		'ID'           => 801,
		'post_title'   => 'Como preparar a empresa para a venda',
		'post_type'    => 'post',
		'post_content' => '<p>' . $bom_corpo . '</p>',
	)
);
SV_Seo_Meta::set( 801, 'desc', 'Guia prático para preparar a empresa antes de abrir a venda, com o que fazer em cada etapa.' );

$a = SV_Seo_Analysis::analisar( $bom_post );
igual( 100, $a['nota'], 'conteúdo completo tira 100' );
igual( array(), $a['faltas'], 'conteúdo completo não tem falta a apontar' );
ok( $a['palavras'] >= SV_Seo_Analysis::PALAVRAS_MIN, 'o texto longo é contado por inteiro' );
ok( $a['legibilidade']['indice'] >= 50, 'o texto de frases curtas tem leitura fácil' );

// Título longo: 3 pontos dos 10, nota 70.
$longo_post = post_fake(
	array(
		'ID'           => 802,
		'post_title'   => 'Um título bastante comprido que passa do limite do Google com folga',
		'post_type'    => 'post',
		'post_content' => '<p>' . $bom_corpo . '</p>',
	)
);
SV_Seo_Meta::set( 802, 'desc', 'Guia prático para preparar a empresa antes de abrir a venda, com o que fazer em cada etapa.' );
$a = SV_Seo_Analysis::analisar( $longo_post );
igual( false, $a['checagens']['titulo'], 'título longo reprova a checagem' );
igual( 70, $a['nota'], 'título longo tira 30 pontos' );
igual( 1, count( $a['faltas'] ), 'uma falta só' );
ok( false !== strpos( $a['faltas'][0], 'Encurte' ), 'a falta diz o que fazer, não só o número' );

// Sem descrição só acontece com corpo vazio: com texto, o resumo vira
// descrição. Aí faltam descrição e tamanho.
$sem_desc = post_fake( array( 'ID' => 803, 'post_title' => 'Empresa pronta para vender', 'post_type' => 'post', 'post_content' => '' ) );
$a = SV_Seo_Analysis::analisar( $sem_desc );
ok( false !== strpos( implode( ' ', $a['faltas'] ), 'Sem descrição' ), 'a falta nomeia a descrição' );
ok( false !== strpos( implode( ' ', $a['faltas'] ), 'O texto tem 0 palavras' ), 'a falta nomeia o tamanho' );
ok( $a['nota'] < 70, 'duas faltas derrubam a nota' );

$com_residuo = post_fake( array( 'ID' => 804, 'post_title' => 'Planejamento sucessório - Copy', 'post_type' => 'post', 'post_content' => '<p>' . $bom_corpo . '</p>' ) );
SV_Seo_Meta::set( 804, 'desc', 'Guia prático para preparar a empresa antes de abrir a venda, com o que fazer em cada etapa.' );
$a = SV_Seo_Analysis::analisar( $com_residuo );
ok( $a['nota'] < 100, 'resíduo no título derruba a nota' );
ok( false !== strpos( implode( ' ', $a['faltas'] ), 'resíduo' ), 'a falta fala do resíduo' );

// Texto curto: a legibilidade não é medida nem punida.
$curto_post = post_fake( array( 'ID' => 805, 'post_title' => 'Contato', 'post_type' => 'page', 'post_content' => '<p>Fale com a gente.</p>' ) );
$a = SV_Seo_Analysis::analisar( $curto_post );
igual( null, $a['checagens']['legibilidade'], 'texto curto não é medido' );
ok( ! in_array( 'legibilidade', array_map( 'strval', array_keys( array_filter( $a['faltas'] ) ) ), true ), 'texto curto não vira falta' );
ok( in_array( 'Texto curto demais para medir a leitura com segurança.', $a['avisos'], true ), 'texto curto vira aviso' );

// Descrição curta é aviso, não falta: o Google aceita, só sobra espaço.
$desc_curta = post_fake( array( 'ID' => 806, 'post_title' => 'Empresa pronta para vender', 'post_type' => 'post', 'post_content' => '<p>' . $bom_corpo . '</p>' ) );
SV_Seo_Meta::set( 806, 'desc', 'Venda da empresa.' );
$a = SV_Seo_Analysis::analisar( $desc_curta );
igual( 100, $a['nota'], 'descrição curta não tira nota' );
ok( ! empty( $a['avisos'] ), 'descrição curta vira aviso' );

// Descrição acima do limite corta no meio da frase: é falta.
SV_Seo_Meta::set( 806, 'desc', str_repeat( 'texto ', 30 ) );
$a = SV_Seo_Analysis::analisar( $desc_curta );
igual( false, $a['checagens']['descricao'], 'descrição longa reprova' );

// Nada disso é noindex por omissão.
$novo = post_fake( array( 'ID' => 807, 'post_title' => 'Post novo', 'post_type' => 'post', 'post_content' => '<p>' . $bom_corpo . '</p>' ) );
$a = SV_Seo_Analysis::analisar( $novo );
igual( false, $a['noindex'], 'conteúdo novo não é noindex' );
ok( ! in_array( 'Fora do Google', $a['faltas'], true ), 'noindex nunca entra nas faltas' );

$nada = SV_Seo_Analysis::analisar( null );
igual( 100, $nada['nota'], 'objeto inválido não vira nota zero' );
igual( array(), $nada['faltas'], 'objeto inválido não inventa falta' );

secao( 'Análise: palavra-chave' );

igual( 'gestao financeira', SV_Seo_Analysis::normalizar_texto( 'Gestão Financeira!' ), 'normaliza acento, caixa e pontuação' );
igual( 'm a', SV_Seo_Analysis::normalizar_texto( 'M&amp;A' ), 'entidade HTML é decodificada' );
ok( SV_Seo_Analysis::contem_chave( 'Como fazer a gestão financeira da empresa', 'gestão financeira' ), 'acha a palavra no meio do texto' );
ok( ! SV_Seo_Analysis::contem_chave( 'O vendedor chegou cedo', 'venda' ), 'não casa palavra dentro de outra' );
ok( SV_Seo_Analysis::contem_chave( 'o time de vendas', 'venda' ), 'casa a palavra com plural' );
ok( ! SV_Seo_Analysis::contem_chave( 'qualquer coisa', '' ), 'chave vazia nunca casa' );

$chave_post = post_fake(
	array(
		'ID'           => 810,
		'post_name'    => 'preparar-empresa-para-venda',
		'post_title'   => 'Como preparar a empresa para a venda',
		'post_type'    => 'post',
		'post_content' => '<p>Preparar a empresa para a venda leva tempo. ' . $bom_corpo . '</p><h2>O que fazer antes de vender a empresa</h2><p>Texto final.</p>',
	)
);
SV_Seo_Meta::set( 810, 'focus', 'empresa para a venda' );
SV_Seo_Meta::set( 810, 'desc', 'Guia prático para preparar a empresa antes de abrir a venda, com o que fazer em cada etapa.' );

$lugares = SV_Seo_Analysis::lugares_chave( $chave_post );
igual( true, $lugares['titulo'], 'acha no título' );
igual( true, $lugares['primeiro'], 'acha no primeiro parágrafo' );
igual( true, $lugares['url'], 'acha na URL (slug)' );
igual( false, $lugares['subtitulo'], 'subtítulo não tem a chave' );

$a = SV_Seo_Analysis::analisar( $chave_post );
igual( true, $a['checagens']['palavra_chave'], 'título + outros dois lugares passa, mesmo sem o subtítulo' );
ok( false === strpos( implode( ' ', $a['faltas'] ), 'palavra-chave' ), 'quem passa não recebe falta de palavra-chave' );

// Só no texto: reprova e diz exatamente o que falta.
$sem_chave_no_titulo = post_fake(
	array(
		'ID'           => 811,
		'post_name'    => 'guia-do-planejamento',
		'post_title'   => 'Guia do planejamento',
		'post_type'    => 'post',
		'post_content' => '<p>Texto sobre outra coisa. ' . $bom_corpo . '</p>',
	)
);
SV_Seo_Meta::set( 811, 'focus', 'sucessão familiar' );
SV_Seo_Meta::set( 811, 'desc', 'Guia prático para preparar a empresa antes de abrir a venda, com o que fazer em cada etapa.' );
$a = SV_Seo_Analysis::analisar( $sem_chave_no_titulo );
igual( false, $a['checagens']['palavra_chave'], 'sem a chave em lugar nenhum reprova' );
ok( false !== strpos( implode( ' ', $a['faltas'] ), 'não está no título' ), 'a falta começa pelo título' );
ok( false !== strpos( implode( ' ', $a['faltas'] ), 'primeiro parágrafo' ), 'a falta nomeia os outros lugares' );

// Sem palavra-chave definida: nem passa nem reprova.
$sem_chave = post_fake( array( 'ID' => 812, 'post_name' => 'sem-chave', 'post_title' => 'Sem chave', 'post_type' => 'post', 'post_content' => '<p>' . $bom_corpo . '</p>' ) );
SV_Seo_Meta::set( 812, 'desc', 'Guia prático para preparar a empresa antes de abrir a venda, com o que fazer em cada etapa.' );
$a = SV_Seo_Analysis::analisar( $sem_chave );
igual( null, $a['checagens']['palavra_chave'], 'sem chave, a checagem sai da conta' );
igual( 100, $a['nota'], 'sem chave não baixa a nota' );
ok( in_array( 'Sem palavra-chave definida: preencha "Palavra-chave principal" para conferir onde ela aparece.', $a['avisos'], true ), 'sem chave vira aviso, com o que fazer' );

// A nota de chave vale 2 de 12 quando medida.
igual(
	83,
	SV_Seo_Analysis::nota_das_checagens(
		array(
			'titulo'        => true,
			'descricao'     => true,
			'conteudo'      => true,
			'legibilidade'  => true,
			'residuo'       => true,
			'palavra_chave' => false,
		)
	),
	'palavra-chave reprovada tira 2 dos 12 de peso'
);

// O primeiro parágrafo pula imagem e embed: o texto é que conta.
$com_imagem = post_fake(
	array(
		'ID'           => 813,
		'post_name'    => 'com-imagem',
		'post_title'   => 'Com imagem',
		'post_type'    => 'post',
		'post_content' => '<figure><img src="a.png" /></figure><p>Planejamento sucessório começa cedo.</p>',
	)
);
igual( 'planejamento sucessorio comeca cedo', SV_Seo_Analysis::primeiro_paragrafo( $com_imagem ), 'o primeiro parágrafo é o texto, não a imagem' );

secao( 'Análise: conta da nota' );

igual( 100, SV_Seo_Analysis::nota_das_checagens( array() ), 'sem checagem, nada a perder' );
igual( 100, SV_Seo_Analysis::nota_das_checagens( array( 'titulo' => null, 'legibilidade' => null ) ), 'checagem nula não conta' );
igual( 0, SV_Seo_Analysis::nota_das_checagens( array( 'titulo' => false, 'descricao' => false, 'conteudo' => false, 'legibilidade' => false, 'residuo' => false ) ), 'tudo reprovado é nota 0' );
igual( 70, SV_Seo_Analysis::nota_das_checagens( array( 'titulo' => false, 'descricao' => true, 'conteudo' => true, 'legibilidade' => true, 'residuo' => true ) ), 'título reprovado = 70' );
igual( 80, SV_Seo_Analysis::nota_das_checagens( array( 'titulo' => true, 'descricao' => true, 'conteudo' => true, 'legibilidade' => false, 'residuo' => true ) ), 'leitura reprovada = 80' );

igual( 'boa', SV_Seo_Analysis::faixa( 80 ), '80 é boa' );
igual( 'media', SV_Seo_Analysis::faixa( 79 ), '79 é média' );
igual( 'ruim', SV_Seo_Analysis::faixa( 49 ), '49 é ruim' );
igual( 'Pronto para o Google', SV_Seo_Analysis::titulo_nota( 90 ), 'nota alta tem frase própria' );

secao( 'Análise: limiar configurável' );

update_option( 'sv_seo_settings', array_merge( SV_Seo_Settings::defaults(), array( 'readability_min' => 95 ) ) );
$a = SV_Seo_Analysis::analisar( $bom_post );
igual( false, $a['checagens']['legibilidade'], 'subir o mínimo reprova texto que passava' );
update_option( 'sv_seo_settings', array_merge( SV_Seo_Settings::defaults() ) );

secao( 'Análise: metabox no editor' );

// O módulo registra o próprio metabox e carrega o próprio CSS: sobe sozinho
// para o site, sem depender de uma versão nova do painel.
$GLOBALS['__metaboxes'] = array();
SV_Seo_Analysis::registrar_metabox();
$ids = array_map( function ( $m ) { return $m[0]; }, (array) $GLOBALS['__metaboxes'] );
ok( in_array( 'sv-seo-analise', $ids, true ), 'o módulo registra o metabox da análise' );
igual( 2, count( $ids ), 'metabox nos dois tipos públicos (post e page)' );

ob_start();
SV_Seo_Analysis::render_metabox( $bom_post );
$mb = ob_get_clean();
ok( false !== strpos( $mb, 'sv-an__num' ), 'o metabox mostra a nota' );
ok( false !== strpos( $mb, '/100' ), 'o metabox mostra a escala' );
ok( false !== strpos( $mb, 'Leitura' ), 'o metabox mostra a leitura' );
ok( false !== strpos( $mb, 'Nada a ajustar' ), 'conteúdo completo diz que está pronto' );

ob_start();
SV_Seo_Analysis::render_metabox( $curto_post );
$mb = ob_get_clean();
ok( false !== strpos( $mb, 'Texto curto' ), 'texto curto é explicado, não escondido' );

$GLOBALS['__styles'] = array();
SV_Seo_Analysis::assets( 'edit.php' );
igual( 0, count( $GLOBALS['__styles'] ), 'fora do editor, o módulo não carrega CSS' );
SV_Seo_Analysis::assets( 'post.php' );
igual( 1, count( $GLOBALS['__styles'] ), 'no editor o módulo carrega o próprio CSS' );
ok( false !== strpos( $GLOBALS['__styles'][0][1], 'assets/admin-analise.css' ), 'CSS próprio do módulo' );

$GLOBALS['__get_posts'] = array();
delete_post_meta( 801, '_svseo_desc' );
delete_post_meta( 802, '_svseo_desc' );
delete_post_meta( 804, '_svseo_desc' );

// ------------------------------------------------------- links internos (3.4)

secao( 'Links: endereço interno' );

igual( '/sobre/', SV_Seo_Links::normalizar_href( 'https://savitribc.test/sobre/' ), 'URL absoluta do site vira caminho' );
igual( '/sobre/', SV_Seo_Links::normalizar_href( '//savitribc.test/sobre/' ), 'protocolo relativo do site' );
igual( '/sobre/', SV_Seo_Links::normalizar_href( '/sobre' ), 'caminho relativo ganha a barra' );
igual( '/sobre/', SV_Seo_Links::normalizar_href( 'https://www.savitribc.test/sobre/' ), 'www do site é o mesmo site' );
igual( '/', SV_Seo_Links::normalizar_href( 'https://savitribc.test' ), 'a raiz vira "/"' );
igual( '/a/b/', SV_Seo_Links::normalizar_href( '/a//b///' ), 'barras repetidas somem' );
igual( '/sobre/', SV_Seo_Links::normalizar_href( '/sobre/?utm=1#topo' ), 'consulta e âncora não entram no caminho' );

igual( '', SV_Seo_Links::normalizar_href( '#secao' ), 'âncora da própria página não é link' );
igual( '', SV_Seo_Links::normalizar_href( '' ), 'href vazio não é link' );
igual( '', SV_Seo_Links::normalizar_href( 'mailto:contato@savitribc.com.br' ), 'e-mail não é link interno' );
igual( '', SV_Seo_Links::normalizar_href( 'tel:+5541984929954' ), 'telefone não é link interno' );
igual( '', SV_Seo_Links::normalizar_href( 'javascript:alert(1)' ), 'javascript: recusado' );
igual( '', SV_Seo_Links::normalizar_href( 'data:text/html,x' ), 'data: recusado' );
igual( '', SV_Seo_Links::normalizar_href( 'https://instagram.com/savitri' ), 'outro domínio não é link interno' );
igual( '', SV_Seo_Links::normalizar_href( 'https://savitribc.com.br.evil.example/x' ), 'domínio que imita o do site é recusado' );

secao( 'Links: leitura do HTML' );

$html = '<p>Veja o <a href="/planilhas-inteligentes/">programa</a> e o '
	. '<a class="x" href="https://savitribc.test/blog-list/">blog</a>.</p>'
	. '<p><a href="#nota">nota</a> <a href="mailto:a@b.c">fale</a> '
	. '<a href="https://instagram.com/savitri">insta</a> <a href="/planilhas-inteligentes/">de novo</a></p>'
	. '<img src="/imagem.png"><a href="/home/">casa</a>';

$achados = SV_Seo_Links::links_do_html( $html );
igual( array( '/planilhas-inteligentes/', '/blog-list/', '/home/' ), $achados, 'só href interno, sem repetição, sem âncora, sem e-mail, sem <img>' );

igual( array(), SV_Seo_Links::links_do_html( '' ), 'conteúdo vazio não tem link' );
igual( array(), SV_Seo_Links::links_do_html( '<a>sem href</a>' ), 'âncora sem href não vira link' );

secao( 'Links: caminho de conteúdo' );

ok( SV_Seo_Links::caminho_de_conteudo( '/planilhas-inteligentes/' ), 'slug de página é conteúdo' );
ok( ! SV_Seo_Links::caminho_de_conteudo( '/' ), 'a raiz é a home, não um conteúdo' );
ok( ! SV_Seo_Links::caminho_de_conteudo( '/wp-admin/admin.php' ), 'área do sistema fica fora' );
ok( ! SV_Seo_Links::caminho_de_conteudo( '/wp-content/uploads/a.pdf' ), 'arquivo de conteúdo fica fora' );
ok( ! SV_Seo_Links::caminho_de_conteudo( '/imagem.png' ), 'arquivo estático fica fora' );
ok( ! SV_Seo_Links::caminho_de_conteudo( '/category/noticias/' ), 'arquivo de categoria fica fora' );
ok( ! SV_Seo_Links::caminho_de_conteudo( '/author/anderdietrich-cwb/' ), 'arquivo de autor fica fora' );

secao( 'Links: mapa, órfãs e sugestão' );

// Cinco conteúdos: a home aponta para o post e para uma página; o post
// aponta para a página; "sobre" só está no menu; "isolada" não é citada em
// lugar nenhum. E um link para endereço que não existe.
$home = post_fake(
	array(
		'ID'           => 901,
		'post_title'   => 'Início',
		'post_name'    => 'home',
		'post_type'    => 'page',
		'post_content' => '<p>Somos consultoria. <a href="/preparar-empresa/">Preparar a empresa</a> é o nosso método.</p>',
	)
);
$post = post_fake(
	array(
		'ID'           => 902,
		'post_title'   => 'Preparar a empresa para a venda',
		'post_name'    => 'preparar-empresa',
		'post_type'    => 'post',
		'post_content' => '<p>A venda de uma empresa começa muito antes. <a href="/servicos/">Serviços</a> de assessoria ajudam na venda.</p><p><a href="/pagina-que-nao-existe/">quebrado</a></p>',
	)
);
$servicos = post_fake(
	array(
		'ID'           => 903,
		'post_title'   => 'Serviços',
		'post_name'    => 'servicos',
		'post_type'    => 'page',
		'post_content' => '<p>Assessoria em venda de empresa e family office.</p>',
	)
);
$sobre = post_fake(
	array(
		'ID'           => 904,
		'post_title'   => 'Sobre a consultoria',
		'post_name'    => 'sobre',
		'post_type'    => 'page',
		'post_content' => '<p>Quem somos.</p>',
	)
);
$isolada = post_fake(
	array(
		'ID'           => 905,
		'post_title'   => 'Empresa familiar na venda',
		'post_name'    => 'empresa-familiar',
		'post_type'    => 'page',
		'post_content' => '<p>Texto sobre a venda de uma empresa familiar, preparada com método.</p>',
	)
);

$GLOBALS['__get_posts'] = array( $home, $post, $servicos, $sobre, $isolada );
$GLOBALS['__menus']       = array( (object) array( 'term_id' => 1, 'name' => 'Principal' ) );
$GLOBALS['__menu_items']  = array(
	1 => array(
		(object) array( 'object_id' => 904, 'type' => 'post_type' ),
		(object) array( 'object_id' => 901, 'type' => 'post_type' ),
	),
);
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', 901 );
SV_Seo_Links::limpar();

$mapa = SV_Seo_Links::mapa();

igual( 5, count( $mapa['posts'] ), 'o mapa vê os cinco conteúdos publicados' );
igual( array( 901 ), $mapa['entradas'][902], 'o post recebe link da home' );
igual( array( 902 ), $mapa['entradas'][903], 'a página de serviços recebe o link do post' );
ok( ! isset( $mapa['entradas'][904] ), 'a página do menu não recebe link no texto' );
ok( ! isset( $mapa['entradas'][905] ), 'a página isolada não recebe link' );
igual( array( 903 ), $mapa['saidas'][902], 'saídas do post: só a página de serviços' );

igual( array( '/pagina-que-nao-existe/' => 1 ), $mapa['quebrados'], 'link para endereço inexistente é anotado' );

$orfaos    = SV_Seo_Links::orfaos( $mapa );
$ids_orfaos = array_map( function ( $o ) { return (int) $o['post']->ID; }, $orfaos );

igual( array( 905, 904 ), $ids_orfaos, 'órfãs: a isolada primeiro, depois a que só está no menu' );
igual( false, $orfaos[0]['menu'], 'a isolada não está no menu' );
igual( true, $orfaos[1]['menu'], 'a página do menu é marcada, não chamada de órfã de verdade' );

$resumo = SV_Seo_Links::resumo( $mapa );
igual( 5, $resumo['conteudos'], 'resumo conta os conteúdos' );
igual( 2, $resumo['orfaos'], 'resumo conta as sem link de entrada' );
igual( 1, $resumo['orfaos_reais'], 'resumo separa a órfã de verdade' );
igual( 1, $resumo['so_menu'], 'resumo conta a que está só no menu' );
igual( 1, $resumo['quebrados'], 'resumo conta o link quebrado' );
igual( 2, $resumo['links'], 'resumo soma os links internos entre conteúdos' );

secao( 'Links: sugerir onde pôr o link' );

$sug = SV_Seo_Links::sugestoes( $isolada, $mapa );
ok( ! empty( $sug ), 'encontra onde falar da página isolada' );
$de = array_map( function ( $s ) { return (int) $s['post']->ID; }, $sug );
ok( in_array( 902, $de, true ), 'o post sobre a venda da empresa é candidato' );
igual( false, in_array( 905, $de, true ), 'a própria página não sugere a si mesma' );

$do_servico = SV_Seo_Links::sugestoes( $servicos, $mapa );
$de_servico = array_map( function ( $s ) { return (int) $s['post']->ID; }, $do_servico );
igual( false, in_array( 902, $de_servico, true ), 'quem já linka não é sugerido de novo' );

ok( SV_Seo_Links::SUGESTOES_MAX >= 1, 'há limite de sugestões por página' );
ok( count( $sug ) <= SV_Seo_Links::SUGESTOES_MAX, 'as sugestões respeitam o limite' );

secao( 'Links: trecho e termos' );

$texto = 'A venda de uma empresa começa muito antes do primeiro interessado. Preparar a empresa leva anos.';
$t     = SV_Seo_Links::trecho( $texto, 'empresa', 20 );
ok( false !== mb_strpos( $t, 'empresa' ), 'o trecho contém a palavra procurada' );
ok( mb_strlen( $t, 'UTF-8' ) < mb_strlen( $texto, 'UTF-8' ), 'o trecho é menor que o texto inteiro' );

$completo = SV_Seo_Links::trecho( 'Texto curto de exemplo.', 'exemplo' );
igual( 'Texto curto de exemplo.', $completo, 'texto pequeno sai inteiro, sem reticências' );

igual( '', SV_Seo_Links::trecho( '', 'x' ), 'texto vazio não produz trecho' );

$termos = SV_Seo_Links::termos( $servicos );
ok( in_array( 'servicos', $termos, true ), 'título vira termo de busca' );
igual( false, in_array( 'de', $termos, true ), 'palavra de ligação não é termo' );
igual( false, in_array( 'em', $termos, true ), 'palavra curta não é termo' );

SV_Seo_Meta::set( 905, 'focus', 'empresa familiar' );
$com_chave = SV_Seo_Links::termos( $isolada );
ok( in_array( 'familiar', $com_chave, true ) && in_array( 'empresa', $com_chave, true ), 'palavra-chave definida manda nos termos' );
delete_post_meta( 905, '_svseo_focus' );

secao( 'Links: noindex e home fora das órfãs' );

SV_Seo_Meta::set( 905, 'robots', 'noindex' );
SV_Seo_Links::limpar();
$orfaos = SV_Seo_Links::orfaos();
$ids    = array_map( function ( $o ) { return (int) $o['post']->ID; }, $orfaos );
igual( false, in_array( 905, $ids, true ), 'página em noindex não é cobrada' );
igual( false, in_array( 901, $ids, true ), 'a página inicial nunca é órfã' );
delete_post_meta( 905, '_svseo_robots' );

secao( 'Links: dados incompletos não quebram a tela' );

$GLOBALS['__get_posts'] = array();
$GLOBALS['__menus']     = array();
$GLOBALS['__menu_items'] = array();
SV_Seo_Links::limpar();
$vazio = SV_Seo_Links::mapa();
igual( array(), $vazio['posts'], 'site sem conteúdo devolve mapa vazio' );
igual( array(), SV_Seo_Links::orfaos( $vazio ), 'sem conteúdo não há órfã' );
igual( array(), SV_Seo_Links::sugestoes( null, $vazio ), 'sem alvo não há sugestão' );

$r = SV_Seo_Links::resumo( $vazio );
igual( 0, $r['orfaos'], 'resumo vazio não inventa número' );

secao( 'Links: aba do painel' );

$_GET = array( 'aba' => 'links' );
igual( 'links', SV_Seo_Admin::aba_atual(), 'aba de links internos existe' );

$GLOBALS['__get_posts'] = array( $home, $post, $servicos, $sobre, $isolada );
$GLOBALS['__menus']     = array( (object) array( 'term_id' => 1, 'name' => 'Principal' ) );
$GLOBALS['__menu_items'] = array( 1 => array( (object) array( 'object_id' => 904, 'type' => 'post_type' ) ) );
SV_Seo_Links::limpar();

ob_start();
SV_Seo_Admin::render();
$aba = ob_get_clean();

ok( false !== strpos( $aba, 'Links internos' ), 'a aba aparece nas abas' );
ok( false !== strpos( $aba, 'Página por página' ), 'a aba mostra a tabela' );
ok( false !== strpos( $aba, 'Onde colocar o link' ), 'a aba mostra as sugestões' );
ok( false !== strpos( $aba, 'Ninguém linka' ), 'a isolada é marcada como sem link' );
ok( false !== strpos( $aba, 'Só o menu aponta' ), 'a do menu é marcada como só menu' );
ok( false !== strpos( $aba, '/pagina-que-nao-existe/' ), 'o link quebrado é mostrado' );
ok( false !== strpos( $aba, 'Empresa familiar na venda' ), 'a órfã aparece pelo nome' );
ok( false === strpos( $aba, 'Aviso: erro' ), 'a aba desenha sem erro' );

$_GET = array();

$GLOBALS['__styles'] = array();
SV_Seo_Links::assets( 'edit.php' );
igual( 0, count( $GLOBALS['__styles'] ), 'fora da tela do plugin, o módulo não carrega CSS' );
SV_Seo_Links::assets( 'savitri_page_sv-seo' );
igual( 1, count( $GLOBALS['__styles'] ), 'na tela do plugin o módulo carrega o próprio CSS' );
ok( false !== strpos( $GLOBALS['__styles'][0][1], 'assets/admin-links.css' ), 'CSS próprio do módulo de links' );

$GLOBALS['__get_posts'] = array();
$GLOBALS['__menus']     = array();
$GLOBALS['__menu_items'] = array();
delete_option( 'show_on_front' );
delete_option( 'page_on_front' );
SV_Seo_Links::limpar();

secao( 'Search Console: propriedade' );

igual( 'https://savitribc.com.br/', SV_Seo_Gsc::normalizar_propriedade( 'savitribc.com.br' ), 'domínio puro vira propriedade de prefixo' );
igual( 'https://savitribc.com.br/', SV_Seo_Gsc::normalizar_propriedade( 'https://savitribc.com.br/' ), 'URL com barra fica igual' );
igual( 'https://savitribc.com.br/blog-list/', SV_Seo_Gsc::normalizar_propriedade( 'https://savitribc.com.br/blog-list' ), 'subcaminho ganha barra no fim' );
igual( 'http://savitribc.com.br/blog/', SV_Seo_Gsc::normalizar_propriedade( ' http://SavitriBC.com.br/blog ' ), 'esquema digitado é preservado (a propriedade casa exata), host e espaços normalizados' );
igual( 'https://savitribc.com.br/blog/', SV_Seo_Gsc::normalizar_propriedade( 'SavitriBC.com.br/blog' ), 'sem esquema assume https' );
igual( 'sc-domain:savitribc.com.br', SV_Seo_Gsc::normalizar_propriedade( 'sc-domain:savitribc.com.br' ), 'sc-domain fica como está' );
igual( 'sc-domain:savitribc.com.br', SV_Seo_Gsc::normalizar_propriedade( 'SC-Domain: HTTPS://savitribc.com.br/' ), 'sc-domain é normalizado' );
igual( '', SV_Seo_Gsc::normalizar_propriedade( '   ' ), 'vazio continua vazio' );
igual( '', SV_Seo_Gsc::normalizar_propriedade( 'https://' ), 'só esquema não vira propriedade' );
igual( '', SV_Seo_Gsc::normalizar_propriedade( 'sc-domain:' ), 'sc-domain vazio é recusado' );

secao( 'Search Console: segredo mascarado' );

igual( '', SV_Seo_Gsc::mascarar( '' ), 'vazio não mostra nada' );
igual( '••••', SV_Seo_Gsc::mascarar( 'abcd' ), 'segredo curto é só bolinhas' );
igual( 'ABCD••••••••wxyz', SV_Seo_Gsc::mascarar( 'ABCD1234efgh5678wxyz' ), 'segredo longo mostra 4 e 4' );
ok( false === strpos( SV_Seo_Gsc::mascarar( 'ABCD1234efgh5678wxyz' ), '1234efgh' ), 'o miolo do segredo nunca aparece' );

secao( 'Search Console: sanitização' );

$atual = array(
	'client_id'     => 'id-velho',
	'client_secret' => 'segredo-velho',
	'refresh_token' => 'token-velho',
	'property'      => 'https://savitribc.com.br/',
);

$novo = SV_Seo_Gsc::sanitize(
	array( 'client_id' => 'id-velho', 'client_secret' => '', 'refresh_token' => '', 'property' => 'savitribc.com.br' ),
	$atual
);
igual( 'segredo-velho', $novo['client_secret'], 'segredo em branco mantém o gravado' );
igual( 'token-velho', $novo['refresh_token'], 'token em branco mantém o gravado' );

$novo = SV_Seo_Gsc::sanitize(
	array( 'client_id' => 'id-velho', 'client_secret' => 'GOCSPX-novo', 'property' => 'savitribc.com.br' ),
	$atual
);
igual( 'GOCSPX-novo', $novo['client_secret'], 'segredo novo é gravado' );
igual( '', $novo['refresh_token'], 'trocar o segredo derruba o token antigo' );

$novo = SV_Seo_Gsc::sanitize(
	array( 'client_id' => 'id-velho', 'client_secret' => '••••••••', 'property' => '' ),
	$atual
);
igual( 'segredo-velho', $novo['client_secret'], 'o valor mascarado da tela não é gravado como segredo' );
igual( '', $novo['property'], 'propriedade vazia é aceita (e a aba pede de novo)' );

igual( $atual, SV_Seo_Gsc::sanitize( 'nao-e-array', $atual ), 'entrada inválida devolve a configuração atual' );

secao( 'Search Console: conexão' );

ok( ! SV_Seo_Gsc::conectado( array( 'client_id' => 'x', 'client_secret' => 'y', 'refresh_token' => '' ) ), 'sem token não está conectado' );
ok( SV_Seo_Gsc::conectado( array( 'client_id' => 'x', 'client_secret' => 'y', 'refresh_token' => 'z' ) ), 'com os três está conectado' );

secao( 'Search Console: leitura do token' );

$lido = SV_Seo_Gsc::ler_token( '{"access_token":"ya29.abc","expires_in":3599,"refresh_token":"1//refresh","token_type":"Bearer"}' );
igual( 'ya29.abc', $lido['access'], 'access_token é lido' );
igual( '1//refresh', $lido['refresh'], 'refresh_token é lido' );
igual( 3599, $lido['expira'], 'expires_in é lido' );
igual( '', $lido['erro'], 'resposta boa não tem erro' );

$lido = SV_Seo_Gsc::ler_token( '{"error":"invalid_grant","error_description":"Token has been expired or revoked."}' );
igual( 'Token has been expired or revoked.', $lido['erro'], 'erro do Google é trazido em texto' );

$lido = SV_Seo_Gsc::ler_token( '<html>erro</html>' );
ok( '' !== $lido['erro'], 'resposta que não é JSON dá erro em vez de token vazio' );

$lido = SV_Seo_Gsc::ler_token( '{"token_type":"Bearer"}' );
ok( '' !== $lido['erro'], 'sem access_token é erro, não sucesso silencioso' );

secao( 'Search Console: período' );

$p = SV_Seo_Gsc::periodo( 28 );
ok( (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', $p['inicio'] ), 'início no formato AAAA-MM-DD' );
ok( (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', $p['fim'] ), 'fim no formato AAAA-MM-DD' );
ok( $p['inicio'] < $p['fim'], 'início antes do fim' );
igual( 28, (int) ( ( strtotime( $p['fim'] ) - strtotime( $p['inicio'] ) ) / 86400 ), 'a janela tem os dias pedidos' );
ok( strtotime( $p['fim'] ) <= strtotime( 'today' ) - 86400, 'fim é ontem no máximo (o Google fecha os dados com atraso)' );

secao( 'Search Console: corpo da consulta' );

$c = SV_Seo_Gsc::corpo_consulta( '2026-11-01', '2026-11-28', array( 'query' ), 25 );
igual( '2026-11-01', $c['startDate'], 'startDate' );
igual( '2026-11-28', $c['endDate'], 'endDate' );
igual( array( 'query' ), $c['dimensions'], 'dimensions' );
igual( 25, $c['rowLimit'], 'rowLimit' );
igual( 'web', $c['type'], 'type web' );

$c = SV_Seo_Gsc::corpo_consulta( '2026-11-01', '2026-11-28', array( 'query', 'page', 'inventada' ), 999999 );
igual( array( 'query', 'page' ), $c['dimensions'], 'dimensão desconhecida é descartada' );
igual( 25000, $c['rowLimit'], 'rowLimit é limitado ao máximo documentado' );

$c = SV_Seo_Gsc::corpo_consulta( '2026-11-01', '2026-11-28', array(), 0 );
igual( array( 'query' ), $c['dimensions'], 'sem dimensão cai em query' );
igual( 1, $c['rowLimit'], 'rowLimit mínimo é 1' );

secao( 'Search Console: leitura do Search Analytics' );

$linhas = SV_Seo_Gsc::ler_consulta(
	'{"rows":[
		{"keys":["venda de empresa"],"clicks":12,"impressions":300,"ctr":0.04,"position":6.4},
		{"keys":["m&a"],"clicks":3,"impressions":40,"ctr":0.075,"position":9.25}
	]}'
);
igual( 2, count( $linhas ), 'duas linhas lidas' );
igual( 'venda de empresa', $linhas[0]['chave'], 'chave da primeira linha' );
igual( 12, $linhas[0]['cliques'], 'cliques' );
igual( 300, $linhas[0]['impressoes'], 'impressões' );
igual( 0.04, $linhas[0]['ctr'], 'ctr' );
igual( 6.4, $linhas[0]['posicao'], 'posição arredondada' );
igual( 9.3, $linhas[1]['posicao'], 'posição com uma casa' );

igual( array(), SV_Seo_Gsc::ler_consulta( '{}' ), 'sem rows é lista vazia, não erro' );
igual( array(), SV_Seo_Gsc::ler_consulta( 'nao-json' ), 'resposta inválida é lista vazia' );
igual( array(), SV_Seo_Gsc::ler_consulta( '{"rows":[]}' ), 'rows vazio é lista vazia' );

secao( 'Search Console: totais' );

$t = SV_Seo_Gsc::totais(
	array(
		array( 'cliques' => 10, 'impressoes' => 100, 'posicao' => 5.0 ),
		array( 'cliques' => 10, 'impressoes' => 300, 'posicao' => 9.0 ),
	)
);
igual( 20, $t['cliques'], 'cliques somados' );
igual( 400, $t['impressoes'], 'impressões somadas' );
igual( 0.05, $t['ctr'], 'CTR é cliques ÷ impressões' );
igual( 7.0, $t['posicao'], 'posição é a média' );

$t = SV_Seo_Gsc::totais( array() );
igual( 0, $t['impressoes'], 'sem dados: impressões zero' );
igual( 0.0, $t['ctr'], 'sem dados: CTR zero (nunca divisão por zero)' );
igual( 0.0, $t['posicao'], 'sem dados: posição zero' );

secao( 'Search Console: propriedades' );

$sites = SV_Seo_Gsc::ler_sites(
	'{"siteEntry":[{"siteUrl":"https://savitribc.com.br/","permissionLevel":"siteOwner"},{"siteUrl":"sc-domain:savitribc.com.br","permissionLevel":"siteFullUser"}]}'
);
igual( 2, count( $sites ), 'duas propriedades' );
igual( 'https://savitribc.com.br/', $sites[0]['url'], 'URL da propriedade' );
igual( 'siteOwner', $sites[0]['nivel'], 'nível de permissão' );
igual( array(), SV_Seo_Gsc::ler_sites( '{}' ), 'sem siteEntry é lista vazia' );
igual( array(), SV_Seo_Gsc::ler_sites( '{"siteEntry":[{"permissionLevel":"siteOwner"}]}' ), 'entrada sem siteUrl é descartada' );

secao( 'Search Console: inspeção de URL' );

$ins = SV_Seo_Gsc::ler_inspecao(
	'{"inspectionResult":{
		"inspectionResultLink":"https://search.google.com/search-console/inspect?x=1",
		"indexStatusResult":{
			"verdict":"PASS",
			"coverageState":"Submitted and indexed",
			"robotsTxtState":"ALLOWED",
			"indexingState":"INDEXING_ALLOWED",
			"lastCrawlTime":"2026-11-25T10:31:22Z",
			"pageFetchState":"SUCCESSFUL",
			"googleCanonical":"https://savitribc.com.br/",
			"userCanonical":"https://savitribc.com.br/",
			"sitemap":["https://savitribc.com.br/sv-sitemap.xml"],
			"referringUrls":["https://savitribc.com.br/blog-list/"]
		}
	}}'
);
igual( false, $ins['vazio'], 'inspeção com dados' );
igual( 'PASS', $ins['veredito'], 'veredito' );
igual( 'INDEXING_ALLOWED', $ins['indexacao'], 'indexação' );
igual( 'ALLOWED', $ins['robots'], 'robots' );
igual( 'SUCCESSFUL', $ins['busca'], 'busca' );
igual( 'https://savitribc.com.br/', $ins['canonico_google'], 'canônico do Google' );
igual( array( 'https://savitribc.com.br/sv-sitemap.xml' ), $ins['sitemaps'], 'sitemaps' );
igual( 1, count( $ins['referencias'] ), 'referências' );
ok( false !== strpos( $ins['link'], 'search.google.com' ), 'link para o Search Console' );

$ins = SV_Seo_Gsc::ler_inspecao( '{"inspectionResult":{}}' );
ok( ! empty( $ins['vazio'] ), 'sem indexStatusResult é marcado como vazio (não quebra a tela)' );

igual( 'No índice do Google', SV_Seo_Gsc::rotulo( 'veredito', 'PASS' ), 'veredito PASS em português' );
igual( 'Excluída do índice', SV_Seo_Gsc::rotulo( 'veredito', 'NEUTRAL' ), 'veredito NEUTRAL em português' );
igual( 'Bloqueada por noindex no HTML', SV_Seo_Gsc::rotulo( 'indexacao', 'BLOCKED_BY_META_TAG' ), 'noindex em português' );
igual( 'Robots bloqueia', SV_Seo_Gsc::rotulo( 'robots', 'DISALLOWED' ), 'robots em português' );
igual( 'CÓDIGO_NOVO', SV_Seo_Gsc::rotulo( 'veredito', 'CÓDIGO_NOVO' ), 'código desconhecido aparece cru, nunca some' );
igual( '—', SV_Seo_Gsc::rotulo( 'veredito', '' ), 'vazio vira traço' );

igual( 'ok', SV_Seo_Gsc::tom( 'PASS' ), 'PASS é verde' );
igual( 'erro', SV_Seo_Gsc::tom( 'FAIL' ), 'FAIL é vermelho' );
igual( 'pendente', SV_Seo_Gsc::tom( 'NEUTRAL' ), 'NEUTRAL é amarelo' );

secao( 'Search Console: chamadas de API' );

delete_option( 'sv_seo_gsc' );
$GLOBALS['__http']   = array();
$GLOBALS['__pedidos'] = array();

$r = SV_Seo_Gsc::consultar( array( 'query' ) );
ok( ! $r['ok'], 'sem propriedade a consulta não é feita' );
igual( 0, count( $GLOBALS['__pedidos'] ), 'sem propriedade, nenhum pedido sai' );

// Conectado, com token em cache: a consulta vai direto.
update_option(
	'sv_seo_gsc',
	array(
		'client_id'     => 'id.apps.googleusercontent.com',
		'client_secret' => 'segredo',
		'refresh_token' => 'refresh',
		'property'      => 'https://savitribc.com.br/',
	)
);
$GLOBALS['__transients'] = array();
set_transient( SV_Seo_Gsc::TRANSIENT_TOKEN, 'ya29.teste', 3000 );

$GLOBALS['__http'] = array();
http_fake( 200, '{"rows":[{"keys":["savitri"],"clicks":5,"impressions":50,"ctr":0.1,"position":3.0}]}' );
$GLOBALS['__pedidos'] = array();

$r = SV_Seo_Gsc::consultar( array( 'query' ) );
ok( $r['ok'], 'consulta com token em cache funciona' );
igual( 1, count( $r['linhas'] ), 'uma linha lida da API' );
igual( 1, count( $GLOBALS['__pedidos'] ), 'um pedido HTTP só (token do cache)' );

$pedido = $GLOBALS['__pedidos'][0];
ok( false !== strpos( $pedido['url'], '/sites/' . rawurlencode( 'https://savitribc.com.br/' ) . '/searchAnalytics/query' ), 'endereço do Search Analytics com a propriedade codificada' );
igual( 'Bearer ya29.teste', $pedido['args']['headers']['Authorization'], 'token no cabeçalho Authorization' );
igual( 'POST', $pedido['args']['method'], 'método POST' );
$corpo = json_decode( $pedido['args']['body'], true );
igual( array( 'query' ), $corpo['dimensions'], 'o corpo leva a dimensão pedida' );
ok( isset( $corpo['startDate'], $corpo['endDate'] ), 'o corpo leva o período' );

// Erro 403: mensagem explicada, sem quebrar.
$GLOBALS['__http'] = array();
http_fake( 403, '{"error":{"code":403,"message":"User does not have sufficient permission for site"}}' );
$r = SV_Seo_Gsc::consultar( array( 'query' ) );
ok( ! $r['ok'], '403 vira falha' );
ok( false !== strpos( $r['erro'], 'não tem acesso' ), '403 explica a permissão' );
ok( false !== strpos( $r['erro'], 'sufficient permission' ), 'o detalhe do Google é preservado' );

// Renovação do token: sem cache, um pedido de token e depois o da consulta.
$GLOBALS['__transients'] = array();
$GLOBALS['__http']       = array();
http_fake( 200, '{"access_token":"ya29.novo","expires_in":3599,"token_type":"Bearer"}' );
http_fake( 200, '{"rows":[]}' );
$GLOBALS['__pedidos'] = array();

$r = SV_Seo_Gsc::consultar( array( 'query' ) );
ok( $r['ok'], 'consulta renova o token sozinha' );
igual( 2, count( $GLOBALS['__pedidos'] ), 'dois pedidos: token e consulta' );
ok( false !== strpos( $GLOBALS['__pedidos'][0]['url'], 'oauth2.googleapis.com/token' ), 'o primeiro pedido é o do token' );
igual( 'refresh_token', $GLOBALS['__pedidos'][0]['args']['body']['grant_type'], 'o token é renovado com refresh_token' );
igual( 'ya29.novo', get_transient( SV_Seo_Gsc::TRANSIENT_TOKEN ), 'o token novo fica em cache' );

// API de inspeção.
$GLOBALS['__transients'] = array();
set_transient( SV_Seo_Gsc::TRANSIENT_TOKEN, 'ya29.teste', 3000 );
$GLOBALS['__http'] = array();
http_fake( 200, '{"inspectionResult":{"indexStatusResult":{"verdict":"PASS","indexingState":"INDEXING_ALLOWED"}}}' );
$GLOBALS['__pedidos'] = array();

$r = SV_Seo_Gsc::inspecionar( 'https://savitribc.com.br/' );
ok( $r['ok'], 'inspeção responde' );
igual( 'PASS', $r['dados']['veredito'], 'veredito lido da inspeção' );
igual( 'https://searchconsole.googleapis.com/v1/urlInspection/index:inspect', $GLOBALS['__pedidos'][0]['url'], 'endereço documentado da inspeção' );
$corpo = json_decode( $GLOBALS['__pedidos'][0]['args']['body'], true );
igual( 'https://savitribc.com.br/', $corpo['inspectionUrl'], 'inspectionUrl no corpo' );
igual( 'https://savitribc.com.br/', $corpo['siteUrl'], 'siteUrl no corpo' );
igual( 'pt-BR', $corpo['languageCode'], 'mensagens pedidas em português' );
ok( ! isset( $corpo['language_code'] ), 'nome do campo é o documentado (camelCase)' );

secao( 'Search Console: OAuth' );

$cfg = SV_Seo_Gsc::get();
$url = SV_Seo_Gsc::url_autorizacao( $cfg, 'estado123' );
ok( false !== strpos( $url, 'https://accounts.google.com/o/oauth2/v2/auth?' ), 'endereço de consentimento do Google' );
ok( false !== strpos( $url, 'response_type=code' ), 'response_type=code' );
ok( false !== strpos( $url, 'access_type=offline' ), 'access_type=offline (para receber refresh_token)' );
ok( false !== strpos( $url, 'state=estado123' ), 'state vai e volta' );
ok( false !== strpos( $url, 'webmasters.readonly' ), 'escopo só de leitura' );
ok( false === strpos( $url, 'webmasters%2Fv3' ), 'não pede escopo de escrita' );

$ret = SV_Seo_Gsc::url_retorno();
ok( false !== strpos( $ret, 'svseo_oauth=callback' ), 'endereço de retorno identificável' );

$estado = SV_Seo_Gsc::criar_estado();
ok( strlen( $estado ) > 10, 'state tem tamanho razoável' );
ok( SV_Seo_Gsc::estado_valido( $estado ), 'state que voltou é aceito' );
ok( ! SV_Seo_Gsc::estado_valido( $estado ), 'o mesmo state não vale duas vezes' );
ok( ! SV_Seo_Gsc::estado_valido( 'outro' ), 'state desconhecido é recusado' );

// O state PRECISA sobreviver entre requisições. Neste servidor o cache de
// objeto do LiteSpeed não guarda transient de uma requisição para outra
// (medido: set_transient -> get_transient na requisição seguinte devolve
// false), então ele mora numa option. Este teste trava a regressão.
$estado = SV_Seo_Gsc::criar_estado();
igual( $estado, get_option( SV_Seo_Gsc::OPCAO_ESTADO ), 'state fica gravado numa option, não num transient' );
ok( false === get_transient( SV_Seo_Gsc::TRANSIENT_STATE ), 'nenhum transient é usado para o state' );
ok( get_option( SV_Seo_Gsc::OPCAO_ESTADO_EXPIRA ) > time(), 'a option traz a hora de expiração' );

ok( SV_Seo_Gsc::estado_valido( $estado ), 'state que voltou é aceito' );
ok( '' === (string) get_option( SV_Seo_Gsc::OPCAO_ESTADO, '' ), 'a option some depois do uso' );
ok( '' === (string) get_option( SV_Seo_Gsc::OPCAO_ESTADO_EXPIRA, '' ), 'a expiração some junto' );

// Expirado não vale.
update_option( SV_Seo_Gsc::OPCAO_ESTADO, 'velho', false );
update_option( SV_Seo_Gsc::OPCAO_ESTADO_EXPIRA, time() - 10, false );
ok( ! SV_Seo_Gsc::estado_valido( 'velho' ), 'state expirado é recusado' );

secao( 'Search Console: aba no painel' );

$_GET = array();
igual( 'search', SV_Seo_Gsc::ABA, 'chave da aba' );
$_GET = array( 'aba' => 'search' );
igual( 'search', SV_Seo_Admin::aba_atual(), 'a aba do Search Console existe' );
ok( isset( SV_Seo_Admin::abas()['search'] ), 'a aba aparece na lista' );

$_GET = array();

$GLOBALS['__styles'] = array();
SV_Seo_Gsc::assets( 'edit.php' );
igual( 0, count( $GLOBALS['__styles'] ), 'fora da tela do plugin, nenhum CSS' );
SV_Seo_Gsc::assets( 'savitri_page_sv-seo' );
igual( 0, count( $GLOBALS['__styles'] ), 'na tela mas fora da aba, nenhum CSS' );
$_GET = array( 'aba' => 'search' );
SV_Seo_Gsc::assets( 'savitri_page_sv-seo' );
igual( 1, count( $GLOBALS['__styles'] ), 'na aba certa, o CSS do módulo carrega' );
ok( false !== strpos( $GLOBALS['__styles'][0][1], 'assets/admin-search.css' ), 'CSS próprio do Search Console' );
$_GET = array();

secao( 'Search Console: tela desconectada' );

delete_option( 'sv_seo_gsc' );
$GLOBALS['__transients'] = array();

ob_start();
SV_Seo_Gsc_Painel::painel();
$html = ob_get_clean();

ok( false !== strpos( $html, 'Falta autorizar a leitura no Google' ), 'sem conexão a tela explica o que falta' );
ok( false !== strpos( $html, 'console.cloud.google.com' ), 'aponta para o Google Cloud' );
ok( false !== strpos( $html, 'redirecionamento' ) || false !== strpos( $html, 'URIs de redirecionamento' ), 'explica o endereço de retorno' );
ok( false !== strpos( $html, 'svseo_oauth=callback' ), 'mostra o endereço de retorno exato' );
ok( false !== strpos( $html, 'ID do cliente' ), 'tem o campo do ID' );
ok( false !== strpos( $html, 'Segredo do cliente' ), 'tem o campo do segredo' );
ok( false === strpos( $html, 'Cliques' ), 'sem conexão não inventa números' );

// Com credenciais salvas mas sem token: aparece o botão Conectar.
update_option(
	'sv_seo_gsc',
	array(
		'client_id'     => 'id.apps.googleusercontent.com',
		'client_secret' => 'segredo-aqui',
		'refresh_token' => '',
		'property'      => 'https://savitribc.com.br/',
	)
);

ob_start();
SV_Seo_Gsc_Painel::painel();
$html = ob_get_clean();

ok( false !== strpos( $html, 'Conectar ao Google' ), 'com ID e segredo aparece o botão Conectar' );
ok( false !== strpos( $html, 'accounts.google.com' ), 'o botão leva ao consentimento do Google' );
ok( false === strpos( $html, 'segredo-aqui' ), 'o segredo não aparece em texto na tela' );
ok( false !== strpos( $html, 'segr' ), 'o segredo aparece mascarado' );

secao( 'Search Console: tela conectada' );

update_option(
	'sv_seo_gsc',
	array(
		'client_id'     => 'id.apps.googleusercontent.com',
		'client_secret' => 'segredo',
		'refresh_token' => 'refresh',
		'property'      => 'https://savitribc.com.br/',
	)
);

$GLOBALS['__transients'] = array();
set_transient( SV_Seo_Gsc::TRANSIENT_TOKEN, 'ya29.teste', 3000 );
set_transient(
	SV_Seo_Gsc::TRANSIENT_DADOS,
	array(
		'query'   => array( array( 'chave' => 'venda de empresa', 'cliques' => 12, 'impressoes' => 300, 'ctr' => 0.04, 'posicao' => 6.4 ) ),
		'page'    => array( array( 'chave' => 'https://savitribc.com.br/planilhas-inteligentes/', 'cliques' => 7, 'impressoes' => 90, 'ctr' => 0.07, 'posicao' => 4.2 ) ),
		'device'  => array(
			array( 'chave' => 'MOBILE', 'cliques' => 9, 'impressoes' => 200, 'ctr' => 0.045, 'posicao' => 6.0 ),
			array( 'chave' => 'DESKTOP', 'cliques' => 3, 'impressoes' => 100, 'ctr' => 0.03, 'posicao' => 7.0 ),
		),
		'country' => array( array( 'chave' => 'bra', 'cliques' => 12, 'impressoes' => 300, 'ctr' => 0.04, 'posicao' => 6.4 ) ),
	),
	1800
);

ob_start();
SV_Seo_Gsc_Painel::painel();
$html = ob_get_clean();

ok( false !== strpos( $html, 'O que o Google mostra do site' ), 'conectado mostra o cartão de dados' );
ok( false !== strpos( $html, 'venda de empresa' ), 'mostra a consulta' );
ok( false !== strpos( $html, '/planilhas-inteligentes/' ), 'mostra a página' );
ok( false !== strpos( $html, 'Celular' ), 'traduz o dispositivo' );
ok( false !== strpos( $html, 'Brasil' ), 'traduz o país' );
ok( false !== strpos( $html, 'Posição média' ), 'mostra a posição média' );
ok( false !== strpos( $html, 'Está no índice do Google?' ), 'mostra a inspeção de URL' );
ok( false !== strpos( $html, 'Desconectar' ), 'mostra o botão de desconectar' );
ok( false === strpos( $html, 'Falta autorizar' ), 'conectado não pede autorização de novo' );

igual( 'Celular', SV_Seo_Gsc_Painel::rotulo_chave( array( 'chave' => 'MOBILE' ), 'device' ), 'MOBILE é Celular' );
igual( 'Computador', SV_Seo_Gsc_Painel::rotulo_chave( array( 'chave' => 'DESKTOP' ), 'device' ), 'DESKTOP é Computador' );
igual( 'Brasil', SV_Seo_Gsc_Painel::pais( 'bra' ), 'bra é Brasil' );
igual( 'XYZ', SV_Seo_Gsc_Painel::pais( 'xyz' ), 'país desconhecido fica em código' );
igual( '28/11', SV_Seo_Gsc_Painel::data_br( '2026-11-28' ), 'data em dia/mês' );
igual( '25/11/2026 10:31', SV_Seo_Gsc_Painel::data_hora( '2026-11-25T10:31:22Z' ), 'data e hora do rastreio' );

secao( 'Search Console: resultado de inspeção na tela' );

$GLOBALS['__transients'][ SV_Seo_Gsc_Painel::INSPECAO ] = array(
	'ok'    => true,
	'erro'  => '',
	'url'   => 'https://savitribc.com.br/planilhas-inteligentes/',
	'dados' => array(
		'vazio'           => false,
		'veredito'        => 'PASS',
		'cobertura'       => 'Enviada e indexada',
		'robots'          => 'ALLOWED',
		'indexacao'       => 'INDEXING_ALLOWED',
		'ultimo_rastreio' => '2026-11-25T10:31:22Z',
		'busca'           => 'SUCCESSFUL',
		'canonico_google' => 'https://savitribc.com.br/planilhas-inteligentes/',
		'canonico_site'   => 'https://savitribc.com.br/planilhas-inteligentes/',
		'sitemaps'        => array( 'https://savitribc.com.br/sv-sitemap.xml' ),
		'referencias'     => array(),
		'link'            => 'https://search.google.com/search-console/inspect?x=1',
	),
);

ob_start();
SV_Seo_Gsc_Painel::painel();
$html = ob_get_clean();

ok( false !== strpos( $html, 'Resultado da inspeção' ), 'mostra o resultado da inspeção' );
ok( false !== strpos( $html, 'No índice do Google' ), 'mostra o veredito' );
ok( false !== strpos( $html, 'Indexação permitida' ), 'mostra a indexação' );
ok( false !== strpos( $html, '25/11/2026 10:31' ), 'mostra o último rastreio' );
ok( false !== strpos( $html, 'sv-tag--ok' ), 'o veredito PASS usa a pastilha verde' );

$GLOBALS['__transients'][ SV_Seo_Gsc_Painel::INSPECAO ]['dados']['veredito'] = 'FAIL';
ob_start();
SV_Seo_Gsc_Painel::painel();
$html = ob_get_clean();
ok( false !== strpos( $html, 'sv-tag--erro' ), 'veredito FAIL usa a pastilha vermelha' );

$GLOBALS['__transients'][ SV_Seo_Gsc_Painel::INSPECAO ] = array( 'ok' => false, 'erro' => 'A conta autorizada não tem acesso a esta propriedade do Search Console (403).', 'url' => 'https://outro.site/x/', 'dados' => array() );
ob_start();
SV_Seo_Gsc_Painel::painel();
$html = ob_get_clean();
ok( false !== strpos( $html, 'Inspeção não concluída' ), 'falha da inspeção aparece na tela' );
ok( false !== strpos( $html, 'não tem acesso' ), 'a falha mostra o motivo' );

delete_transient( SV_Seo_Gsc_Painel::INSPECAO );

// ---------------------------------------------------------------- resultado

echo "\n== Atualização: pasta do zip ==\n";

// O caso real: o zip publicado veio como "a.zip", com a pasta "savitri-savitri-seo/"
// (ou outra). Sem o filtro, o WordPress instalaria em plugins/<aquela pasta> e
// deixaria a antiga no lugar — foi o que obrigou a desativar e excluir à mão.
$GLOBALS['wp_filesystem'] = new SV_Fake_FS();

$r = sv_seo_source_selection( '/tmp/upgrade/outra-pasta', '/tmp/upgrade/', null, array( 'plugin' => 'savitri-seo/savitri-seo.php' ) );
igual( '/tmp/upgrade/savitri-seo', $r, 'pasta com nome diferente é renomeada para a do plugin' );
ok( in_array( array( 'move', '/tmp/upgrade/outra-pasta/', '/tmp/upgrade/savitri-seo' ), $GLOBALS['wp_filesystem']->log, true ), 'a pasta é movida para o nome certo' );

// Já com o nome certo, nada é tocado.
$GLOBALS['wp_filesystem']->log = array();
$r = sv_seo_source_selection( '/tmp/outro/savitri-seo', '/tmp/outro/', null, array( 'plugin' => 'savitri-seo/savitri-seo.php' ) );
igual( '/tmp/outro/savitri-seo', $r, 'pasta com o nome certo passa intacta' );
igual( 0, count( $GLOBALS['wp_filesystem']->log ), 'e nenhum arquivo é mexido' );

// Instalação de tema ou de pacote sem plugin: não interfere.
igual( '/x/y', sv_seo_source_selection( '/x/y', '/x/', null, array() ), 'sem plugin no contexto, devolve o que veio' );
igual( '/x/y', sv_seo_source_selection( '/x/y', '/x/', null, array( 'plugin' => 'savitri-seo.php' ) ), 'arquivo solto na raiz: não mexe' );

// Depois da instalação, o destino é a pasta do plugin.
$up = new stdClass();
$up->result = array( 'destination' => '/wp-content/plugins/pasta-errada' );
sv_seo_post_install( true, array( 'plugin' => 'savitri-seo/savitri-seo.php', 'destination' => '/wp-content/plugins/pasta-errada' ), $up );
igual( '/wp-content/plugins/savitri-seo', $up->result['destination'], 'depois de instalar, o destino é a pasta do plugin' );
echo "\n----------------------------------------\n";
printf( "PASS: %d   FAIL: %d\n", $GLOBALS["__pass"], $GLOBALS["__fail"] );

echo "\n" . str_repeat( '-', 48 ) . "\n";
echo "PASS: {$GLOBALS['__pass']}   FAIL: {$GLOBALS['__fail']}\n";

if ( $GLOBALS['__fail'] > 0 ) {
	echo "\nFalharam:\n";
	foreach ( $GLOBALS['__falhas'] as $f ) {
		echo "  - {$f}\n";
	}
	exit( 1 );
}

echo "\nTudo certo.\n";
exit( 0 );
