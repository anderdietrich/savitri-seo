<?php
/**
 * Monitor de 404.
 *
 * Guarda os endereços que alguém tentou abrir e não existem, agrupados pela
 * URL: é a lista de links quebrados que o Google e os visitantes encontram.
 * Cada linha tem o botão que cria o redirecionamento para o lugar certo.
 *
 * O log nunca muda o que o Google indexa: só registra o que já deu erro.
 *
 * @package Savitri_Seo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registro e tela dos 404.
 */
class SV_Seo_404 {

	/** Nome da tabela, sem o prefixo. */
	const TABELA = 'sv_seo_404';

	/** Versão do esquema. */
	const DB_VERSION = '1';

	/** Option que guarda a versão instalada. */
	const OPTION_DB = 'sv_seo_404_db';

	/**
	 * Registra os hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'talvez_instalar' ), 6 );
		add_action( 'template_redirect', array( __CLASS__, 'talvez_registrar' ), 2 );
		add_action( 'admin_post_sv_seo_404_redir', array( __CLASS__, 'tratar_redir' ) );
		add_action( 'admin_post_sv_seo_404_apagar', array( __CLASS__, 'tratar_apagar' ) );
		add_action( 'admin_post_sv_seo_404_limpar', array( __CLASS__, 'tratar_limpar' ) );
	}

	/**
	 * Nome completo da tabela.
	 *
	 * @return string
	 */
	public static function tabela() {
		global $wpdb;

		return $wpdb->prefix . self::TABELA;
	}

	/**
	 * Instala a tabela quando o esquema muda.
	 *
	 * @return void
	 */
	public static function talvez_instalar() {
		if ( get_option( self::OPTION_DB ) === self::DB_VERSION ) {
			return;
		}

		self::instalar();
	}

	/**
	 * Cria a tabela.
	 *
	 * @return void
	 */
	public static function instalar() {
		global $wpdb;

		if ( ! function_exists( 'dbDelta' ) ) {
			$arquivo = ABSPATH . 'wp-admin/includes/upgrade.php';

			if ( is_readable( $arquivo ) ) {
				require_once $arquivo;
			}
		}

		if ( ! function_exists( 'dbDelta' ) ) {
			return;
		}

		$tabela  = self::tabela();
		$collate = method_exists( $wpdb, 'get_charset_collate' ) ? $wpdb->get_charset_collate() : '';

		$sql = "CREATE TABLE {$tabela} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			url varchar(255) NOT NULL,
			hits bigint(20) unsigned NOT NULL DEFAULT 1,
			referer varchar(255) NOT NULL DEFAULT '',
			primeiro datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			ultimo datetime NULL DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY url (url),
			KEY hits (hits)
		) {$collate};";

		dbDelta( $sql );

		update_option( self::OPTION_DB, self::DB_VERSION );
	}

	/**
	 * A tabela já existe nesta versão?
	 *
	 * @return bool
	 */
	public static function pronta() {
		return get_option( self::OPTION_DB ) === self::DB_VERSION;
	}

	// -------------------------------------------------------------- filtros

	/**
	 * Extensões que não são página e não interessam no log.
	 *
	 * Arquivo estático ausente é problema de servidor ou de tema, não link
	 * quebrado de conteúdo — e encheria a lista com ruído.
	 *
	 * @return array
	 */
	public static function extensoes_ignoradas() {
		return array(
			'.css', '.js', '.mjs', '.map', '.json', '.xml', '.txt', '.ico', '.png', '.jpg', '.jpeg',
			'.gif', '.svg', '.webp', '.avif', '.woff', '.woff2', '.ttf', '.eot', '.otf', '.pdf',
			'.zip', '.gz', '.mp4', '.webm', '.mp3', '.wav',
		);
	}

	/**
	 * Diz se a visita é de robô de busca.
	 *
	 * O log serve para consertar link quebrado. Robô varrendo endereço
	 * inventado não é link quebrado e afogaria a lista.
	 *
	 * @param string $agente User agent.
	 * @return bool
	 */
	public static function e_robo( $agente ) {
		$agente = strtolower( (string) $agente );

		if ( '' === $agente ) {
			return false;
		}

		return 1 === preg_match( '/(bot|crawl|spider|slurp|bingpreview|facebookexternalhit|semrush|ahrefs|mj12|petalbot|yandex|uptime|monitor)/i', $agente );
	}

	/**
	 * Diz se um caminho deve ficar fora do log.
	 *
	 * @param string $caminho Caminho normalizado.
	 * @return bool
	 */
	public static function ignorar( $caminho ) {
		$caminho = (string) $caminho;

		if ( '' === $caminho || '/' === $caminho ) {
			return true;
		}

		if ( class_exists( 'SV_Seo_Redirects' ) && SV_Seo_Redirects::e_reservado( $caminho ) ) {
			return true;
		}

		$minusculo = strtolower( $caminho );
		$partes    = explode( '/', trim( $minusculo, '/' ) );
		$ultimo    = (string) end( $partes );

		foreach ( self::extensoes_ignoradas() as $ext ) {
			if ( '' !== $ultimo && substr( $ultimo, -strlen( $ext ) ) === $ext ) {
				return true;
			}
		}

		return false;
	}

	// --------------------------------------------------------------- registro

	/**
	 * Grava a visita quando a página não existe.
	 *
	 * @return void
	 */
	public static function talvez_registrar() {
		if ( is_admin() || ! is_404() ) {
			return;
		}

		$metodo = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) : 'GET';

		if ( 'GET' !== $metodo && 'HEAD' !== $metodo ) {
			return;
		}

		$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';

		if ( '' === $uri ) {
			return;
		}

		$agente = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';

		if ( self::e_robo( $agente ) ) {
			return;
		}

		$referer = isset( $_SERVER['HTTP_REFERER'] ) ? (string) $_SERVER['HTTP_REFERER'] : '';

		self::registrar( (string) wp_parse_url( $uri, PHP_URL_PATH ), $referer );
	}

	/**
	 * Soma uma visita à URL.
	 *
	 * @param string $caminho Caminho pedido.
	 * @param string $referer De onde veio.
	 * @return bool
	 */
	public static function registrar( $caminho, $referer = '' ) {
		if ( ! self::pronta() ) {
			return false;
		}

		$caminho = class_exists( 'SV_Seo_Redirects' )
			? SV_Seo_Redirects::normalizar_caminho( $caminho )
			: '/' . ltrim( (string) $caminho, '/' );

		if ( self::ignorar( $caminho ) ) {
			return false;
		}

		if ( mb_strlen( $caminho ) > 255 ) {
			return false;
		}

		global $wpdb;

		$tabela = self::tabela();
		$agora  = current_time( 'mysql', true );
		$ref    = self::referer_limpo( $referer );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nome da tabela é constante.
		$existe = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tabela} WHERE url = %s LIMIT 1", $caminho ) );

		if ( $existe && isset( $existe->id ) ) {
			$dados = array(
				'ultimo' => $agora,
			);

			// Guarda o referer só quando veio um novo: o primeiro costuma ser
			// o que denuncia de onde saiu o link quebrado.
			if ( '' !== $ref && ( ! isset( $existe->referer ) || '' === (string) $existe->referer ) ) {
				$dados['referer'] = $ref;
			}

			$ok = $wpdb->update( $tabela, $dados, array( 'id' => (int) $existe->id ) );

			if ( false === $ok ) {
				return false;
			}

			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nome da tabela é constante.
			$wpdb->query( $wpdb->prepare( "UPDATE {$tabela} SET hits = hits + 1 WHERE id = %d", (int) $existe->id ) );

			return true;
		}

		$ok = $wpdb->insert(
			$tabela,
			array(
				'url'      => $caminho,
				'hits'     => 1,
				'referer'  => $ref,
				'primeiro' => $agora,
				'ultimo'   => $agora,
			),
			array( '%s', '%d', '%s', '%s', '%s' )
		);

		return false !== $ok && $ok > 0;
	}

	/**
	 * Reduz o referer a um endereço curto e seguro para guardar.
	 *
	 * @param string $referer Referer cru.
	 * @return string
	 */
	public static function referer_limpo( $referer ) {
		$referer = trim( (string) $referer );

		if ( '' === $referer ) {
			return '';
		}

		$pedacos = wp_parse_url( $referer );

		if ( ! is_array( $pedacos ) || empty( $pedacos['host'] ) ) {
			return '';
		}

		$saida = strtolower( (string) $pedacos['host'] );

		if ( ! empty( $pedacos['path'] ) ) {
			$saida .= (string) $pedacos['path'];
		}

		return substr( $saida, 0, 255 );
	}

	// ------------------------------------------------------------------ banco

	/**
	 * Lista os 404, mais visitados primeiro.
	 *
	 * @param int $limite Quantos trazer.
	 * @return array
	 */
	public static function listar( $limite = 100 ) {
		if ( ! self::pronta() ) {
			return array();
		}

		global $wpdb;

		$limite = max( 1, min( 500, (int) $limite ) );
		$tabela = self::tabela();

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- limite é inteiro validado acima.
		$linhas = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$tabela} ORDER BY hits DESC, ultimo DESC LIMIT %d", $limite ) );

		return is_array( $linhas ) ? $linhas : array();
	}

	/**
	 * Apaga uma linha do log.
	 *
	 * @param int $id ID da linha.
	 * @return bool
	 */
	public static function apagar( $id ) {
		if ( ! self::pronta() ) {
			return false;
		}

		$id = (int) $id;

		if ( $id <= 0 ) {
			return false;
		}

		global $wpdb;

		return false !== $wpdb->delete( self::tabela(), array( 'id' => $id ), array( '%d' ) );
	}

	/**
	 * Esvazia o log.
	 *
	 * @return bool
	 */
	public static function limpar() {
		if ( ! self::pronta() ) {
			return false;
		}

		global $wpdb;

		$tabela = self::tabela();

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nome da tabela é constante.
		return false !== $wpdb->query( "DELETE FROM {$tabela}" );
	}

	/**
	 * Quantas linhas o log tem.
	 *
	 * @return int
	 */
	public static function total() {
		if ( ! self::pronta() ) {
			return 0;
		}

		return count( self::listar( 500 ) );
	}

	// ------------------------------------------------------------ formulários

	/**
	 * Cria o redirecionamento a partir de um 404 e tira a linha do log.
	 *
	 * @param string $url     Endereço quebrado.
	 * @param string $destino Para onde mandar.
	 * @param int    $id      ID da linha (0 = só cria a regra).
	 * @return string ok|origem_invalida|destino_invalido|sem_modulo|banco
	 */
	public static function criar_redirecionamento( $url, $destino, $id = 0 ) {
		if ( ! class_exists( 'SV_Seo_Redirects' ) ) {
			return 'sem_modulo';
		}

		$origem = SV_Seo_Redirects::normalizar_origem( $url );

		if ( '' === $origem || SV_Seo_Redirects::e_reservado( $origem ) ) {
			return 'origem_invalida';
		}

		if ( '' === SV_Seo_Redirects::normalizar_destino( $destino ) ) {
			return 'destino_invalido';
		}

		if ( ! SV_Seo_Redirects::registrar( $origem, $destino, 301 ) ) {
			return 'banco';
		}

		if ( (int) $id > 0 ) {
			self::apagar( (int) $id );
		}

		return 'ok';
	}

	/**
	 * Recebe o POST do botão "criar redirecionamento".
	 *
	 * @return void
	 */
	public static function tratar_redir() {
		$dados = wp_unslash( $_POST );

		if ( ! isset( $dados['sv_seo_404_nonce'] ) || ! wp_verify_nonce( $dados['sv_seo_404_nonce'], 'sv_seo_404' ) || ! current_user_can( SV_Seo_Settings::CAP ) ) {
			self::voltar( 'sem_permissao' );
		}

		$url     = isset( $dados['url'] ) ? (string) $dados['url'] : '';
		$destino = isset( $dados['destino'] ) ? (string) $dados['destino'] : '';
		$id      = isset( $dados['id'] ) ? (int) $dados['id'] : 0;

		self::voltar( self::criar_redirecionamento( $url, $destino, $id ) );
	}

	/**
	 * Recebe o POST de apagar uma linha.
	 *
	 * @return void
	 */
	public static function tratar_apagar() {
		$dados = wp_unslash( $_POST );

		if ( ! isset( $dados['sv_seo_404_nonce'] ) || ! wp_verify_nonce( $dados['sv_seo_404_nonce'], 'sv_seo_404' ) || ! current_user_can( SV_Seo_Settings::CAP ) ) {
			self::voltar( 'sem_permissao' );
		}

		self::apagar( isset( $dados['id'] ) ? (int) $dados['id'] : 0 );

		self::voltar( 'apagado' );
	}

	/**
	 * Recebe o POST de esvaziar o log.
	 *
	 * @return void
	 */
	public static function tratar_limpar() {
		$dados = wp_unslash( $_POST );

		if ( ! isset( $dados['sv_seo_404_nonce'] ) || ! wp_verify_nonce( $dados['sv_seo_404_nonce'], 'sv_seo_404' ) || ! current_user_can( SV_Seo_Settings::CAP ) ) {
			self::voltar( 'sem_permissao' );
		}

		self::limpar();

		self::voltar( 'limpo' );
	}

	/**
	 * Volta para a aba de 404 com o resultado.
	 *
	 * @param string $codigo Código do resultado.
	 * @return void
	 */
	private static function voltar( $codigo ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => SV_Seo_Menu::SLUG,
					'aba'    => '404',
					'sv_msg' => rawurlencode( (string) $codigo ),
				),
				admin_url( 'admin.php' )
			)
		);

		exit;
	}

	// --------------------------------------------------------------- interface

	/**
	 * Aba "404": lista agrupada e o botão que cria o redirecionamento.
	 *
	 * @return void
	 */
	public static function render() {
		$linhas = self::listar( 200 );
		$msg    = isset( $_GET['sv_msg'] ) ? sanitize_key( wp_unslash( $_GET['sv_msg'] ) ) : '';

		$avisos = array(
			'ok'               => array( 'ok', 'Redirecionamento criado. O endereço saiu do log.' ),
			'apagado'          => array( 'ok', 'Linha apagada do log.' ),
			'limpo'            => array( 'ok', 'Log esvaziado.' ),
			'origem_invalida'  => array( 'erro', 'Endereço de origem inválido: a home e o painel não podem ser redirecionados.' ),
			'destino_invalido' => array( 'erro', 'O destino precisa ser um endereço deste site.' ),
			'sem_modulo'       => array( 'erro', 'O módulo de redirecionamentos não está carregado.' ),
			'banco'            => array( 'erro', 'Não foi possível gravar no banco.' ),
			'sem_permissao'    => array( 'erro', 'Sessão expirada ou sem permissão. Tente de novo.' ),
		);
		?>
		<?php if ( isset( $avisos[ $msg ] ) ) : ?>
			<?php
			// Mesma caixa de aviso do resto do painel, com o X para fechar.
			sv_seo_render_alert( 'erro' === $avisos[ $msg ][0] ? 'error' : 'ok', $avisos[ $msg ][1] );
			?>
		<?php endif; ?>

		<section class="sv-card">
			<div class="sv-card__head">
				<div>
					<h2 class="sv-card__title"><?php esc_html_e( 'Endereços não encontrados', 'savitri-seo' ); ?></h2>
					<p class="sv-card__hint"><?php esc_html_e( 'Cada linha é um endereço que alguém tentou abrir e não existe. Escreva para onde ele deve ir e o redirecionamento é criado.', 'savitri-seo' ); ?></p>
				</div>
				<?php if ( ! empty( $linhas ) ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sv-inline-form">
						<input type="hidden" name="action" value="sv_seo_404_limpar" />
						<?php wp_nonce_field( 'sv_seo_404', 'sv_seo_404_nonce' ); ?>
						<button type="submit" class="sv-btn sv-btn--ghost sv-btn--sm"><?php esc_html_e( 'Esvaziar log', 'savitri-seo' ); ?></button>
					</form>
				<?php endif; ?>
			</div>

			<?php if ( empty( $linhas ) ) : ?>
				<div class="sv-card__body">
					<p class="sv-empty"><?php esc_html_e( 'Nenhum endereço quebrado registrado. Robô de busca e arquivo estático não entram nesta lista.', 'savitri-seo' ); ?></p>
				</div>
			<?php else : ?>
				<table class="sv-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Endereço', 'savitri-seo' ); ?></th>
							<th class="sv-col-num"><?php esc_html_e( 'Acessos', 'savitri-seo' ); ?></th>
							<th><?php esc_html_e( 'Redirecionar para', 'savitri-seo' ); ?></th>
							<th class="sv-col-actions"><span class="screen-reader-text"><?php esc_html_e( 'Ações', 'savitri-seo' ); ?></span></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $linhas as $linha ) : ?>
							<tr>
								<td>
									<code class="sv-code"><?php echo esc_html( (string) $linha->url ); ?></code>
									<?php if ( ! empty( $linha->referer ) ) : ?>
										<span class="sv-sub"><?php echo esc_html( (string) $linha->referer ); ?></span>
									<?php endif; ?>
									<?php if ( ! empty( $linha->ultimo ) ) : ?>
										<span class="sv-sub"><?php echo esc_html( mysql2date( 'd/m/Y H:i', (string) $linha->ultimo ) ); ?></span>
									<?php endif; ?>
								</td>
								<td class="sv-col-num"><?php echo esc_html( number_format_i18n( (int) $linha->hits ) ); ?></td>
								<td>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sv-inline-form sv-404-form">
										<input type="hidden" name="action" value="sv_seo_404_redir" />
										<input type="hidden" name="id" value="<?php echo esc_attr( (string) (int) $linha->id ); ?>" />
										<input type="hidden" name="url" value="<?php echo esc_attr( (string) $linha->url ); ?>" />
										<?php wp_nonce_field( 'sv_seo_404', 'sv_seo_404_nonce' ); ?>
										<input type="text" name="destino" placeholder="/pagina-certa/" class="sv-404-input" required />
										<button type="submit" class="sv-btn sv-btn--sm"><?php esc_html_e( 'Criar 301', 'savitri-seo' ); ?></button>
									</form>
								</td>
								<td class="sv-col-actions">
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sv-inline-form">
										<input type="hidden" name="action" value="sv_seo_404_apagar" />
										<input type="hidden" name="id" value="<?php echo esc_attr( (string) (int) $linha->id ); ?>" />
										<?php wp_nonce_field( 'sv_seo_404', 'sv_seo_404_nonce' ); ?>
										<button type="submit" class="sv-link sv-link--danger"><?php esc_html_e( 'Apagar', 'savitri-seo' ); ?></button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</section>
		<?php
	}
}
