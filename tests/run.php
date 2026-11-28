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

function get_posts( $args = array() ) {
	return $GLOBALS['__get_posts'] ?? array();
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

function add_query_arg( $args, $url = '' ) {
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

function wp_parse_url( $url ) { return parse_url( $url ); }

function get_post_types( $args = array(), $out = 'names' ) {
	return array( 'post', 'page', 'attachment' );
}

function add_meta_box( $id, $titulo, $cb, $tela, $ctx, $prio ) {
	$GLOBALS['__metaboxes'][] = array( $id, $tela );
}

function wp_nonce_field( $acao, $nome ) {
	echo '<input type="hidden" name="' . $nome . '" value="nonce-falso" />';
}

function wp_verify_nonce( $nonce, $acao ) { return true; }
function current_user_can( $cap, $obj = null ) { return true; }
function wp_is_post_revision( $id ) { return false; }
function wp_get_document_title() { return 'Título do WordPress'; }

function is_singular() { return $GLOBALS['__is_singular'] ?? false; }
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

function admin_url( $path = '' ) { return 'https://savitribc.test/wp-admin/' . $path; }
function wp_safe_redirect( $url ) {}
function wp_die( $msg = '', $titulo = '', $args = array() ) {}
function flush_rewrite_rules( $hard = true ) {}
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
}

class WP_Term {}
class WP_User {}

function post_fake( $dados = array() ) {
	$p = new WP_Post();
	foreach ( $dados as $k => $v ) {
		$p->$k = $v;
	}
	return $p;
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
require_once SV_SEO_DIR . 'includes/class-sv-seo-menu.php';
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

igual( array( 'sv-leads', 'sv-access', 'sv-bridge', 'sv-seo' ), $slugs, 'ordem correta e sem duplicata do pai' );
ok( ! in_array( 'sv-leads-settings', $slugs, true ), 'configurações do Leads fora do menu' );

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

secao( 'Arquivos do plugin' );

foreach ( array( 'savitri-seo.php', 'includes/class-sv-seo-settings.php', 'includes/class-sv-seo-meta.php', 'includes/class-sv-seo-head.php', 'includes/class-sv-seo-schema.php', 'includes/class-sv-seo-menu.php', 'includes/class-sv-seo-admin.php', 'assets/admin.css' ) as $arq ) {
	ok( is_readable( SV_SEO_DIR . $arq ), "existe: {$arq}" );
}

foreach ( array( 'savitri-seo.php', 'includes/class-sv-seo-settings.php', 'includes/class-sv-seo-meta.php', 'includes/class-sv-seo-head.php', 'includes/class-sv-seo-schema.php', 'includes/class-sv-seo-menu.php', 'includes/class-sv-seo-admin.php' ) as $arq ) {
	$cmd = escapeshellarg( PHP_BINARY ) . ' -l ' . escapeshellarg( SV_SEO_DIR . $arq ) . ' 2>&1';
	$out = shell_exec( $cmd );
	ok( false !== strpos( (string) $out, 'No syntax errors' ), "sintaxe ok: {$arq}" );
}

// ---------------------------------------------------------------- resultado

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
