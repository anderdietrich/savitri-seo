<?php
/**
 * Plugin Name:       Savitri SEO
 * Plugin URI:        https://savitribc.com.br
 * Description:       SEO para as páginas e posts do site: títulos, descrições, dados estruturados, sitemap, redirecionamentos, monitor de 404 e análise de conteúdo em português.
 * Version:           0.11.8
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Author:            Savitri Business Consulting
 * License:           GPL-2.0-or-later
 * Text Domain:       savitri-seo
 */

defined( 'ABSPATH' ) || exit;

define( 'SV_SEO_VERSION', '0.11.8' );
define( 'SV_SEO_FILE', __FILE__ );
define( 'SV_SEO_DIR', plugin_dir_path( __FILE__ ) );
define( 'SV_SEO_URL', plugin_dir_url( __FILE__ ) );

/** Prefixo das metas. Um lugar só, para não errar em nenhum arquivo. */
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
require_once SV_SEO_DIR . 'includes/class-sv-seo-menu-icon.php';
require_once SV_SEO_DIR . 'includes/class-sv-seo-admin.php';

// Atualização pelo GitHub (repositório público anderdietrich/savitri-seo).
require_once SV_SEO_DIR . 'includes/class-savitri-seo-update.php';
require_once SV_SEO_DIR . 'includes/class-savitri-seo-notices.php';

/**
 * Roda na ativação do plugin.
 *
 * Grava a configuração padrão só se ainda não existir nada, para não
 * sobrescrever o que o usuário já ajustou ao reativar.
 *
 * @return void
 */
function sv_seo_activate() {
	if ( false === get_option( 'sv_seo_settings', false ) ) {
		add_option( 'sv_seo_settings', SV_Seo_Settings::defaults() );
	}

	if ( false === get_option( 'sv_seo_org', false ) ) {
		add_option( 'sv_seo_org', SV_Seo_Settings::org_defaults() );
	}

	SV_Seo_Settings::flush_rewrite();
}
register_activation_hook( __FILE__, 'sv_seo_activate' );

/**
 * Roda na desativação.
 *
 * Não apaga dados: desativar não é desinstalar. As regras de rewrite ficam
 * fora do cache para que as nossas rotas deixem de responder.
 *
 * @return void
 */
function sv_seo_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'sv_seo_deactivate' );

/**
 * Sobe os módulos que precisam de hook.
 *
 * @return void
 */
function sv_seo_init() {
	SV_Seo_Settings::init();
	SV_Seo_Meta::init();
	SV_Seo_Head::init();
	SV_Seo_Schema::init();
	SV_Seo_Sitemap::init();
	SV_Seo_Redirects::init();
	SV_Seo_404::init();
	SV_Seo_Llms::init();
	SV_Seo_Analysis::init();
	SV_Seo_Links::init();
	SV_Seo_Gsc::init();
	SV_Seo_Menu::init();
	SV_Seo_Admin::init();
}
add_action( 'plugins_loaded', 'sv_seo_init', 5 );

/**
 * Refaz as regras de rewrite quando a versão muda.
 *
 * A rota do sitemap nasce numa versão nova; sem reflashes as regras
 * gravadas seguem as antigas e a URL responde 404. A ativação já faz isso,
 * mas atualizar arquivo por cima não dispara a ativação.
 *
 * @return void
 */
function sv_seo_talvez_refazer_rewrite() {
	if ( get_option( 'sv_seo_rewrite_versao' ) === SV_SEO_VERSION ) {
		return;
	}

	SV_Seo_Settings::flush_rewrite();
	update_option( 'sv_seo_rewrite_versao', SV_SEO_VERSION );
}
add_action( 'admin_init', 'sv_seo_talvez_refazer_rewrite', 99 );
