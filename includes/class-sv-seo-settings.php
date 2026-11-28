<?php
/**
 * Configuração do plugin: templates de título e descrição, e os dados da empresa.
 *
 * Tudo em duas options. Os templates usam variáveis simples (%titulo%, %site%)
 * no lugar de uma linguagem própria — quem edita precisa entender de primeira.
 *
 * @package Savitri_Seo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Leitura e gravação das options do plugin.
 */
class SV_Seo_Settings {

	/** Nome da option de configuração. */
	const OPTION = 'sv_seo_settings';

	/** Nome da option com os dados da empresa. */
	const ORG = 'sv_seo_org';

	/** Capability exigida nas telas. */
	const CAP = 'manage_options';

	/**
	 * Registra os hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Registra as options no WordPress.
	 *
	 * @return void
	 */
	public static function register() {
		register_setting(
			'sv_seo_settings_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);

		register_setting(
			'sv_seo_settings_group',
			self::ORG,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_org' ),
				'default'           => self::org_defaults(),
			)
		);
	}

	/**
	 * Configuração padrão.
	 *
	 * As metas dos tipos de conteúdo nascem vazias de propósito: vazio quer
	 * dizer "usa o padrão do WordPress", e assim o plugin nunca piora o que
	 * já funcionava antes de ser configurado.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			// Título: o do WordPress continua valendo se isto ficar vazio.
			'post_title_tpl'     => '%titulo% | %site%',
			'post_desc_tpl'      => '%resumo%',
			'page_title_tpl'     => '%titulo% | %site%',
			'page_desc_tpl'      => '%resumo%',
			'separator'          => '|',
			// Índice de anexo e de autor: desligados por padrão por gerarem URL duplicada.
			'noindex_attachment' => 1,
			'noindex_author'     => 1,
			'noindex_search'     => 1,
			'noindex_date'       => 1,
			// Open Graph.
			'og_enabled'         => 1,
			'twitter_enabled'    => 1,
			// Sitemap.
			'sitemap_enabled'    => 1,
			// Llms.txt.
			'llms_enabled'       => 1,
			// Análise.
			'readability_min'    => 50,
		);
	}

	/**
	 * Dados da empresa (schema Organization).
	 *
	 * Sem endereço: a Savitri não publicou endereço em lugar nenhum do site,
	 * e o Google exige endereço real para LocalBusiness. Organization com
	 * ProfessionalService atende sem inventar dado.
	 *
	 * @return array
	 */
	public static function org_defaults() {
		return array(
			'name'      => '',
			'legal'     => '',
			'logo'      => '',
			'phone'     => '',
			'email'     => '',
			'instagram' => '',
			'linkedin'  => '',
			'whatsapp'  => '',
			'area'      => '',
			'founding'  => '',
		);
	}

	/**
	 * Lê a configuração mesclada com o padrão.
	 *
	 * Mescla em vez de confiar no que está gravado: assim um plugin
	 * atualizado que ganhou uma chave nova não quebra na leitura.
	 *
	 * @return array
	 */
	public static function get() {
		$salvo = get_option( self::OPTION, array() );

		if ( ! is_array( $salvo ) ) {
			$salvo = array();
		}

		return array_merge( self::defaults(), $salvo );
	}

	/**
	 * Lê os dados da empresa, mesclados com o padrão.
	 *
	 * @return array
	 */
	public static function org() {
		$salvo = get_option( self::ORG, array() );

		if ( ! is_array( $salvo ) ) {
			$salvo = array();
		}

		return array_merge( self::org_defaults(), $salvo );
	}

	/**
	 * Verifica se uma opção de índice está ligada.
	 *
	 * @param string $chave Nome da chave.
	 * @return bool
	 */
	public static function ligado( $chave ) {
		$cfg = self::get();

		return ! empty( $cfg[ $chave ] );
	}

	/**
	 * Sanitiza a configuração.
	 *
	 * @param mixed $entrada Valor recebido do formulário.
	 * @return array
	 */
	public static function sanitize( $entrada ) {
		$padrao = self::defaults();

		if ( ! is_array( $entrada ) ) {
			return $padrao;
		}

		$saida = array();

		foreach ( array( 'post_title_tpl', 'page_title_tpl', 'post_desc_tpl', 'page_desc_tpl', 'separator' ) as $campo ) {
			$valor           = isset( $entrada[ $campo ] ) ? (string) $entrada[ $campo ] : $padrao[ $campo ];
			$saida[ $campo ] = self::limpar_template( $valor );
		}

		foreach ( array( 'noindex_attachment', 'noindex_author', 'noindex_search', 'noindex_date', 'og_enabled', 'twitter_enabled', 'sitemap_enabled', 'llms_enabled' ) as $campo ) {
			$saida[ $campo ] = empty( $entrada[ $campo ] ) ? 0 : 1;
		}

		$min                   = isset( $entrada['readability_min'] ) ? (int) $entrada['readability_min'] : $padrao['readability_min'];
		$saida['readability_min'] = max( 0, min( 100, $min ) );

		return $saida;
	}

	/**
	 * Sanitiza os dados da empresa.
	 *
	 * @param mixed $entrada Valor recebido do formulário.
	 * @return array
	 */
	public static function sanitize_org( $entrada ) {
		$padrao = self::org_defaults();

		if ( ! is_array( $entrada ) ) {
			return $padrao;
		}

		$saida = array();

		foreach ( $padrao as $campo => $vazio ) {
			$valor = isset( $entrada[ $campo ] ) ? (string) $entrada[ $campo ] : '';
			$valor = sanitize_text_field( $valor );

			// Estes são URLs e precisam passar por esc_url, não por texto.
			if ( in_array( $campo, array( 'logo', 'instagram', 'linkedin', 'whatsapp' ), true ) ) {
				$saida[ $campo ] = esc_url_raw( $valor );
			} else {
				$saida[ $campo ] = $valor;
			}
		}

		return $saida;
	}

	/**
	 * Limpa um template de título/descrição.
	 *
	 * Não usa sanitize_text_field porque ela remove % — e % faz parte da
	 * sintaxe das variáveis. Aqui só se remove marcação.
	 *
	 * @param string $valor Template cru.
	 * @return string
	 */
	private static function limpar_template( $valor ) {
		$valor = wp_strip_all_tags( $valor );
		$valor = str_replace( array( "\r", "\n", "\t" ), ' ', $valor );

		return trim( $valor );
	}

	/**
	 * Regrava as regras de rewrite.
	 *
	 * @return void
	 */
	public static function flush_rewrite() {
		if ( function_exists( 'flush_rewrite_rules' ) ) {
			flush_rewrite_rules( false );
		}
	}
}
