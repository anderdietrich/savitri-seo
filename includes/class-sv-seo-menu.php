<?php
/**
 * Menu do plugin no painel.
 *
 * Mesmo padrão de registro colaborativo dos outros plugins da Savitri: o pai
 * `savitri` só é criado se ninguém o criou ainda e se ele ainda não existe em
 * $menu. Assim funciona em qualquer ordem de carregamento e com um dos
 * plugins desativado.
 *
 * @package Savitri_Seo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Entrada do plugin no menu Savitri.
 */
class SV_Seo_Menu {

	/** Slug do menu pai, compartilhado entre os plugins. */
	const PAI = 'savitri';

	/** Slug desta tela. */
	const SLUG = 'sv-seo';

	/**
	 * Registra os hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'registrar' ), 9 );
		add_action( 'admin_menu', array( __CLASS__, 'ajustar' ), 9999 );
	}

	/**
	 * Cria o pai (se preciso) e o item deste plugin.
	 *
	 * @return void
	 */
	public static function registrar() {
		global $menu;

		$pai_existe = false;

		if ( is_array( $menu ) ) {
			foreach ( $menu as $item ) {
				if ( isset( $item[2] ) && self::PAI === $item[2] ) {
					$pai_existe = true;
					break;
				}
			}
		}

		if ( ! $pai_existe && empty( $GLOBALS['sv_savitri_parent'] ) ) {
			add_menu_page(
				'Savitri',
				'Savitri',
				'read',
				self::PAI,
				array( __CLASS__, 'redirecionar_pai' ),
				self::icone(),
				58
			);

			$GLOBALS['sv_savitri_parent'] = true;
		}

		add_submenu_page(
			self::PAI,
			'Savitri SEO',
			'SEO',
			SV_Seo_Settings::CAP,
			self::SLUG,
			array( __CLASS__, 'render_tela' )
		);
	}

	/**
	 * Ajusta a ordem e remove o item duplicado do pai.
	 *
	 * O WordPress cria um submenu com o próprio slug do pai. Como a tela pai
	 * é só um atalho, esse item não tem razão de existir.
	 *
	 * @return void
	 */
	public static function ajustar() {
		global $submenu;

		if ( ! isset( $submenu[ self::PAI ] ) || ! is_array( $submenu[ self::PAI ] ) ) {
			return;
		}

		$ordem = array( 'sv-leads', 'sv-access', 'sv-bridge', self::SLUG );
		$itens = array();
		$por_slug = array();

		foreach ( $submenu[ self::PAI ] as $item ) {
			$slug = isset( $item[2] ) ? $item[2] : '';

			// Descarta só o item do próprio pai.
			//
			// A tela de configurações do Leads NÃO pode sair daqui: o WordPress
			// só autoriza abrir uma página de plugin se o slug estiver no
			// $submenu — fora dele, até o administrador leva "The requested
			// page does not exist." Ela some da vista pelo CSS do próprio
			// Leads, que é só apresentação.
			if ( self::PAI === $slug ) {
				continue;
			}

			$por_slug[ $slug ] = $item;
		}

		foreach ( $ordem as $slug ) {
			if ( isset( $por_slug[ $slug ] ) ) {
				$itens[] = $por_slug[ $slug ];
				unset( $por_slug[ $slug ] );
			}
		}

		// O que não está na lista conhecida vai para o fim, sem sumir.
		foreach ( $por_slug as $item ) {
			$itens[] = $item;
		}

		$submenu[ self::PAI ] = $itens;

		if ( ! empty( $GLOBALS['sv_savitri_parent'] ) ) {
			// Já registrado por outro plugin; nada a fazer.
			return;
		}
	}

	/**
	 * Leva quem clica no pai para a primeira tela que consegue abrir.
	 *
	 * @return void
	 */
	public static function redirecionar_pai() {
		$alvos = array(
			'sv-leads'  => defined( 'SV_LEADS_CAP' ) ? SV_LEADS_CAP : 'manage_options',
			'sv-access' => 'manage_options',
			'sv-bridge' => 'manage_options',
			self::SLUG  => SV_Seo_Settings::CAP,
		);

		foreach ( $alvos as $pagina => $cap ) {
			if ( current_user_can( $cap ) ) {
				wp_safe_redirect( admin_url( 'admin.php?page=' . rawurlencode( $pagina ) ) );
				exit;
			}
		}

		wp_die(
			esc_html__( 'Você não tem acesso a nenhuma tela do Savitri.', 'savitri-seo' ),
			'',
			array( 'response' => 403 )
		);
	}

	/**
	 * Ícone do menu pai: a logo da Savitri.
	 *
	 * Se outro plugin já registrou o pai, este valor não é usado. O arquivo
	 * vem do próprio plugin para não depender de outro estar ativo.
	 *
	 * @return string
	 */
	public static function icone() {
		$svg = SV_SEO_DIR . 'assets/img/savitri.svg';

		if ( is_readable( $svg ) ) {
			return SV_SEO_URL . 'assets/img/savitri.svg';
		}

		return SV_SEO_URL . 'assets/img/savitri.png';
	}

	/**
	 * Tela principal do plugin.
	 *
	 * A marcação mora em SV_Seo_Admin; aqui só se mantém o ponto de entrada
	 * que o add_submenu_page() conhece.
	 *
	 * @return void
	 */
	public static function render_tela() {
		SV_Seo_Admin::render();
	}
}
