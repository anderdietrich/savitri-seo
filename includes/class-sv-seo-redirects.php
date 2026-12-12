<?php
/**
 * Redirecionamentos.
 *
 * Tabela própria com pares origem → destino. A regra é aplicada em
 * `template_redirect` prio 1, antes de qualquer template decidir o que fazer.
 *
 * O destino é sempre interno: aceitar endereço de outro site aqui vira open
 * redirect — qualquer um cria um link do savitribc.com.br que joga o visitante
 * num site de terceiro. Por isso o destino passa por uma lista branca de host.
 *
 * @package Savitri_Seo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Regras de redirecionamento.
 */
class SV_Seo_Redirects {

	/** Nome da tabela, sem o prefixo. */
	const TABELA = 'sv_seo_redirects';

	/** Versão do esquema da tabela. */
	const DB_VERSION = '1';

	/** Option que guarda a versão instalada do esquema. */
	const OPTION_DB = 'sv_seo_redirects_db';

	/** Códigos de destino aceitos. */
	const TIPOS = array( 301, 302, 410 );

	/**
	 * Registra os hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'talvez_redirecionar' ), 1 );
		// `init` além de `admin_init` de propósito: sem login no painel a tabela
		// nunca nasceria, e a regra salva não teria onde morar. A leitura da
		// option (autoload) sai barata e a instalação acontece uma vez só.
		add_action( 'init', array( __CLASS__, 'talvez_instalar' ), 5 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_sv_seo_redir_salvar', array( __CLASS__, 'tratar_salvar' ) );
		add_action( 'admin_post_sv_seo_redir_apagar', array( __CLASS__, 'tratar_apagar' ) );
	}

	/**
	 * Folha de estilo da aba, com o resto do painel.
	 *
	 * Arquivo próprio para a aba poder ser enviada sozinha, sem regravar o
	 * CSS grande que as outras abas já usam.
	 *
	 * @param string $hook Tela atual.
	 * @return void
	 */
	public static function assets( $hook ) {
		if ( 'savitri_page_' . SV_Seo_Menu::SLUG !== $hook && 'toplevel_page_' . SV_Seo_Menu::SLUG !== $hook ) {
			return;
		}

		$aba = isset( $_GET['aba'] ) ? sanitize_key( wp_unslash( $_GET['aba'] ) ) : '';

		if ( ! in_array( $aba, array( 'redirecionamentos', '404' ), true ) ) {
			return;
		}

		wp_enqueue_style( 'sv-seo-redir', SV_SEO_URL . 'assets/admin-redir.css', array(), SV_SEO_VERSION );
	}

	// ------------------------------------------------------------- esquema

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
	 * Instala a tabela se o esquema mudou.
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
	 * Cria ou atualiza a tabela.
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
			origem varchar(255) NOT NULL,
			destino varchar(255) NOT NULL DEFAULT '',
			tipo smallint(4) NOT NULL DEFAULT 301,
			hits bigint(20) unsigned NOT NULL DEFAULT 0,
			criado datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			ultimo datetime NULL DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY origem (origem),
			KEY hits (hits)
		) {$collate};";

		dbDelta( $sql );

		update_option( self::OPTION_DB, self::DB_VERSION );
	}

	/**
	 * Diz se a tabela já foi instalada nesta versão.
	 *
	 * Sem isso, um plugin atualizado por cima consultaria uma tabela que
	 * ainda não existe e encheria o log de erro do banco na primeira visita.
	 *
	 * @return bool
	 */
	public static function pronta() {
		return get_option( self::OPTION_DB ) === self::DB_VERSION;
	}

	// ------------------------------------------------------------ normalização

	/**
	 * Host do site, sem `www.` e em minúsculas.
	 *
	 * @return string
	 */
	public static function host() {
		$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );

		return (string) preg_replace( '#^www\.#', '', $host );
	}

	/**
	 * Dá ao caminho a forma canônica que o site usa.
	 *
	 * Barra na frente e uma só no fim — menos quando o último trecho tem
	 * extensão (`/arquivo.xml`), caso em que a barra mudaria o endereço.
	 *
	 * @param string $caminho Caminho cru.
	 * @return string
	 */
	public static function normalizar_caminho( $caminho ) {
		$caminho = rawurldecode( (string) $caminho );
		$caminho = '/' . ltrim( $caminho, '/' );
		$caminho = (string) preg_replace( '#/{2,}#', '/', $caminho );

		$partes = explode( '/', trim( $caminho, '/' ) );
		$ultimo = (string) end( $partes );

		if ( '' === $ultimo ) {
			return '/';
		}

		if ( false === strpos( $ultimo, '.' ) ) {
			return rtrim( $caminho, '/' ) . '/';
		}

		return $caminho;
	}

	/**
	 * Transforma o que foi digitado no caminho canônico de comparação.
	 *
	 * Regras: sem query, sem fragmento, sem host, com barra na frente e uma só
	 * no fim — menos quando o último trecho tem extensão (`/arquivo.xml`), caso
	 * em que a barra mudaria o endereço.
	 *
	 * @param string $valor Caminho ou URL digitada.
	 * @return string Caminho normalizado, ou '' quando não é do site.
	 */
	public static function normalizar_origem( $valor ) {
		$valor = trim( (string) $valor );

		if ( '' === $valor ) {
			return '';
		}

		// URL completa ou protocol-relative: só vale se for do próprio site.
		if ( preg_match( '#^[a-z][a-z0-9+.\-]*://#i', $valor ) || 0 === strpos( $valor, '//' ) ) {
			$partes = wp_parse_url( $valor );
			$host   = isset( $partes['host'] ) ? strtolower( (string) $partes['host'] ) : '';
			$host   = (string) preg_replace( '#^www\.#', '', $host );

			if ( '' === $host || $host !== self::host() ) {
				return '';
			}

			$valor = isset( $partes['path'] ) ? (string) $partes['path'] : '/';
		}

		// Query e fragmento não fazem parte da chave.
		$valor = preg_replace( '/[?#].*$/', '', $valor );

		return self::normalizar_caminho( (string) $valor );
	}

	/**
	 * Valida o destino e devolve o caminho interno.
	 *
	 * Devolve '' quando o destino aponta para fora do site. É a trava contra
	 * open redirect: sem ela, `https://savitribc.com.br/x` viraria uma ponte
	 * assinada pelo domínio para qualquer site.
	 *
	 * @param string $valor Destino digitado.
	 * @return string Caminho interno (com eventual query), ou ''.
	 */
	public static function normalizar_destino( $valor ) {
		$valor = trim( (string) $valor );

		if ( '' === $valor ) {
			return '';
		}

		// `//outro.site/x` é URL absoluta disfarçada de caminho.
		if ( 0 === strpos( $valor, '//' ) ) {
			return '';
		}

		if ( preg_match( '#^[a-z][a-z0-9+.\-]*:#i', $valor ) ) {
			$partes = wp_parse_url( $valor );

			$esquema = isset( $partes['scheme'] ) ? strtolower( (string) $partes['scheme'] ) : '';
			$host    = isset( $partes['host'] ) ? strtolower( (string) $partes['host'] ) : '';
			$host    = (string) preg_replace( '#^www\.#', '', $host );

			if ( ! in_array( $esquema, array( 'http', 'https' ), true ) ) {
				return '';
			}

			if ( '' === $host || $host !== self::host() ) {
				return '';
			}

			$caminho = isset( $partes['path'] ) && '' !== $partes['path'] ? (string) $partes['path'] : '/';
			$query   = isset( $partes['query'] ) && '' !== $partes['query'] ? '?' . $partes['query'] : '';

			return self::normalizar_caminho( $caminho ) . $query;
		}

		$query = '';

		if ( false !== strpos( $valor, '?' ) ) {
			list( $caminho, $query ) = explode( '?', $valor, 2 );
			$valor                   = $caminho;
			$query                   = '?' . $query;
		}

		return self::normalizar_caminho( $valor ) . $query;
	}

	/**
	 * Endereços que nunca podem virar origem.
	 *
	 * Redirecionar a home derruba o site inteiro; o painel e a API precisam
	 * responder. Nenhum desses é caso de SEO.
	 *
	 * @param string $origem Caminho normalizado.
	 * @return bool
	 */
	public static function e_reservado( $origem ) {
		$origem = (string) $origem;

		if ( '/' === $origem ) {
			return true;
		}

		foreach ( array( '/wp-admin', '/wp-login', '/wp-json', '/wp-content', '/wp-includes' ) as $prefixo ) {
			if ( 0 === strpos( $origem, $prefixo ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Endereço público de um destino interno.
	 *
	 * @param string $destino Caminho validado.
	 * @return string
	 */
	public static function url_destino( $destino ) {
		$destino = (string) $destino;

		if ( '' === $destino ) {
			return home_url( '/' );
		}

		if ( 0 === strpos( $destino, '/' ) ) {
			return home_url( $destino );
		}

		return $destino;
	}

	// ------------------------------------------------------------- banco

	/**
	 * Lista as regras, mais novas primeiro.
	 *
	 * @param int $limite Quantas trazer.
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
		$linhas = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$tabela} ORDER BY id DESC LIMIT %d", $limite ) );

		return is_array( $linhas ) ? $linhas : array();
	}

	/**
	 * Acha a regra de um caminho.
	 *
	 * Tenta a forma exata e também a variante com/sem barra final: quem
	 * digita o endereço no painel raramente acerta a barra.
	 *
	 * @param string $caminho Caminho da requisição.
	 * @return object|null
	 */
	public static function encontrar( $caminho ) {
		if ( ! self::pronta() ) {
			return null;
		}

		$caminho = self::normalizar_origem( $caminho );

		if ( '' === $caminho ) {
			return null;
		}

		global $wpdb;

		$tabela = self::tabela();

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nome da tabela é constante.
		$sql = $wpdb->prepare( "SELECT * FROM {$tabela} WHERE origem = %s LIMIT 1", $caminho );
		$row = $wpdb->get_row( $sql );

		if ( $row ) {
			return $row;
		}

		// Último trecho com extensão não ganha barra: `/x.xml` ≠ `/x.xml/`.
		$partes = explode( '/', trim( $caminho, '/' ) );
		$ultimo = (string) end( $partes );

		if ( false !== strpos( $ultimo, '.' ) ) {
			return null;
		}

		$alternativo = ( '/' === substr( $caminho, -1 ) ) ? rtrim( $caminho, '/' ) : $caminho . '/';

		if ( '' === $alternativo ) {
			return null;
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nome da tabela é constante.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tabela} WHERE origem = %s LIMIT 1", $alternativo ) );

		return $row ? $row : null;
	}

	/**
	 * Grava uma regra, substituindo a que já existir para a mesma origem.
	 *
	 * @param string $origem  Caminho normalizado.
	 * @param string $destino Caminho interno, ou '' no 410.
	 * @param int    $tipo    301, 302 ou 410.
	 * @return bool
	 */
	public static function registrar( $origem, $destino, $tipo ) {
		if ( ! self::pronta() ) {
			return false;
		}

		$origem = self::normalizar_origem( $origem );
		$tipo   = (int) $tipo;

		if ( '' === $origem || self::e_reservado( $origem ) ) {
			return false;
		}

		if ( ! in_array( $tipo, self::TIPOS, true ) ) {
			return false;
		}

		if ( 410 !== $tipo ) {
			$destino = self::normalizar_destino( $destino );

			if ( '' === $destino || $destino === $origem ) {
				return false;
			}
		} else {
			$destino = '';
		}

		global $wpdb;

		$tabela  = self::tabela();
		$agora   = current_time( 'mysql', true );
		$existiu = self::encontrar( $origem );

		if ( $existiu && isset( $existiu->id ) ) {
			$ok = $wpdb->update(
				$tabela,
				array(
					'destino' => $destino,
					'tipo'    => $tipo,
				),
				array( 'id' => (int) $existiu->id ),
				array( '%s', '%d' ),
				array( '%d' )
			);

			return false !== $ok;
		}

		$ok = $wpdb->insert(
			$tabela,
			array(
				'origem'  => $origem,
				'destino' => $destino,
				'tipo'    => $tipo,
				'hits'    => 0,
				'criado'  => $agora,
				'ultimo'  => null,
			),
			array( '%s', '%s', '%d', '%d', '%s', '%s' )
		);

		return false !== $ok && $ok > 0;
	}

	/**
	 * Apaga uma regra.
	 *
	 * @param int $id ID da regra.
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
	 * Conta um acesso na regra.
	 *
	 * Incremento no banco, na mesma consulta: duas visitas simultâneas não se
	 * perdem, e o endereço de origem não precisa ser lido antes.
	 *
	 * @param int $id ID da regra.
	 * @return void
	 */
	public static function contar( $id ) {
		$id = (int) $id;

		if ( $id <= 0 || ! self::pronta() ) {
			return;
		}

		global $wpdb;

		$tabela = self::tabela();

		$wpdb->query(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nome da tabela é constante.
				"UPDATE {$tabela} SET hits = hits + 1, ultimo = %s WHERE id = %d",
				current_time( 'mysql', true ),
				$id
			)
		);
	}

	// ------------------------------------------------------------- aplicação

	/**
	 * Caminho pedido nesta requisição.
	 *
	 * @return string
	 */
	public static function caminho_pedido() {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';

		if ( '' === $uri ) {
			return '';
		}

		$caminho = (string) wp_parse_url( $uri, PHP_URL_PATH );

		return self::normalizar_origem( $caminho );
	}

	/**
	 * Decide o que fazer com um caminho pedido.
	 *
	 * Separado da aplicação porque o teste precisa cobrir a decisão sem passar
	 * pelo `exit` do redirecionamento.
	 *
	 * @param string $caminho Caminho da requisição.
	 * @return array|null array( 'id' => int, 'tipo' => int, 'url' => string ), ou null.
	 */
	public static function resolver( $caminho ) {
		if ( ! self::pronta() ) {
			return null;
		}

		$caminho = self::normalizar_origem( $caminho );

		if ( '' === $caminho || self::e_reservado( $caminho ) ) {
			return null;
		}

		$regra = self::encontrar( $caminho );

		if ( ! $regra || ! isset( $regra->id ) ) {
			return null;
		}

		$tipo = isset( $regra->tipo ) ? (int) $regra->tipo : 301;

		if ( ! in_array( $tipo, self::TIPOS, true ) ) {
			return null;
		}

		if ( 410 === $tipo ) {
			return array(
				'id'   => (int) $regra->id,
				'tipo' => 410,
				'url'  => '',
			);
		}

		$destino = self::normalizar_destino( isset( $regra->destino ) ? (string) $regra->destino : '' );

		// Destino vazio (gravado antes da trava) ou igual à origem: ignora, senão
		// a página entra em laço de redirecionamento.
		if ( '' === $destino || $destino === $caminho ) {
			return null;
		}

		return array(
			'id'   => (int) $regra->id,
			'tipo' => $tipo,
			'url'  => self::url_destino( $destino ),
		);
	}

	/**
	 * Aplica a regra, se houver, e encerra a requisição.
	 *
	 * @return void
	 */
	public static function talvez_redirecionar() {
		if ( is_admin() ) {
			return;
		}

		// Feed, robots e afins não são endereço de página.
		if ( is_feed() || is_robots() || is_trackback() ) {
			return;
		}

		$alvo = self::resolver( self::caminho_pedido() );

		if ( null === $alvo ) {
			return;
		}

		self::contar( (int) $alvo['id'] );

		if ( 410 === (int) $alvo['tipo'] ) {
			status_header( 410 );
			nocache_headers();

			exit;
		}

		wp_safe_redirect( (string) $alvo['url'], (int) $alvo['tipo'] );

		exit;
	}

	// ------------------------------------------------------------- formulário

	/**
	 * Diz se o usuário atual pode mexer nas regras.
	 *
	 * @return bool
	 */
	public static function usuario_pode() {
		return current_user_can( SV_Seo_Settings::CAP );
	}

	/**
	 * Valida e grava os campos do formulário.
	 *
	 * Separado do handler HTTP de propósito: assim o teste cobre a validação
	 * sem precisar de `exit` no meio.
	 *
	 * @param array $dados Campos crus.
	 * @return string Código do resultado ('ok' ou o motivo da recusa).
	 */
	public static function processar_salvar( $dados ) {
		if ( ! self::usuario_pode() ) {
			return 'sem_permissao';
		}

		$dados   = is_array( $dados ) ? $dados : array();
		$origem  = self::normalizar_origem( isset( $dados['origem'] ) ? $dados['origem'] : '' );
		$tipo    = isset( $dados['tipo'] ) ? (int) $dados['tipo'] : 301;
		$destino = isset( $dados['destino'] ) ? (string) $dados['destino'] : '';

		if ( ! in_array( $tipo, self::TIPOS, true ) ) {
			$tipo = 301;
		}

		if ( '' === $origem || self::e_reservado( $origem ) ) {
			return 'origem_invalida';
		}

		if ( 410 !== $tipo ) {
			$limpo = self::normalizar_destino( $destino );

			if ( '' === $limpo ) {
				return 'destino_invalido';
			}

			if ( $limpo === $origem ) {
				return 'mesmo_destino';
			}
		}

		if ( ! self::registrar( $origem, $destino, $tipo ) ) {
			return 'banco';
		}

		self::purgar( $origem, $destino );

		return 'ok';
	}

	/**
	 * Purga o cache das duas pontas.
	 *
	 * O LiteSpeed serve HTML do cache antes do PHP rodar, então uma regra nova
	 * só passa a valer depois de limpar a URL que estava em cache.
	 *
	 * @param string $origem  Caminho de origem.
	 * @param string $destino Caminho de destino.
	 * @return void
	 */
	public static function purgar( $origem, $destino ) {
		do_action( 'litespeed_purge_url', home_url( (string) $origem ) );

		if ( '' !== (string) $destino ) {
			do_action( 'litespeed_purge_url', self::url_destino( (string) $destino ) );
		}
	}

	/**
	 * Recebe o POST de criação/edição.
	 *
	 * @return void
	 */
	public static function tratar_salvar() {
		$dados = wp_unslash( $_POST );

		if ( ! isset( $dados['sv_seo_redir_nonce'] ) || ! wp_verify_nonce( $dados['sv_seo_redir_nonce'], 'sv_seo_redir' ) ) {
			self::voltar( 'sem_permissao' );
		}

		self::voltar( self::processar_salvar( $dados ) );
	}

	/**
	 * Recebe o POST de exclusão.
	 *
	 * @return void
	 */
	public static function tratar_apagar() {
		$dados = wp_unslash( $_POST );

		if ( ! isset( $dados['sv_seo_redir_nonce'] ) || ! wp_verify_nonce( $dados['sv_seo_redir_nonce'], 'sv_seo_redir' ) ) {
			self::voltar( 'sem_permissao' );
		}

		if ( ! self::usuario_pode() ) {
			self::voltar( 'sem_permissao' );
		}

		$id = isset( $dados['id'] ) ? (int) $dados['id'] : 0;

		if ( ! self::apagar( $id ) ) {
			self::voltar( 'banco' );
		}

		do_action( 'litespeed_purge_all' );

		self::voltar( 'apagado' );
	}

	/**
	 * Aba "Redirecionamentos": formulário de regra e lista do que existe.
	 *
	 * @return void
	 */
	public static function render() {
		$regras = SV_Seo_Redirects::listar( 200 );
		$msg    = isset( $_GET['sv_msg'] ) ? sanitize_key( wp_unslash( $_GET['sv_msg'] ) ) : '';

		$avisos = array(
			'ok'              => array( 'ok', 'Redirecionamento salvo.' ),
			'apagado'         => array( 'ok', 'Redirecionamento apagado.' ),
			'origem_invalida' => array( 'erro', 'Endereço de origem inválido. Use um caminho do site, como /pagina-antiga/. A home e o painel não podem ser redirecionados.' ),
			'destino_invalido' => array( 'erro', 'O destino precisa ser um endereço deste site. Endereço de outro site é recusado.' ),
			'mesmo_destino'   => array( 'erro', 'O destino é o próprio endereço de origem.' ),
			'sem_permissao'   => array( 'erro', 'Sessão expirada ou sem permissão. Tente de novo.' ),
			'banco'           => array( 'erro', 'Não foi possível gravar no banco.' ),
		);
		?>
		<?php if ( isset( $avisos[ $msg ] ) ) : ?>
			<?php
			// Mesma caixa de aviso do resto do painel, com o X para fechar.
			sv_seo_render_alert( 'erro' === $avisos[ $msg ][0] ? 'error' : 'ok', $avisos[ $msg ][1] );
			?>
		<?php endif; ?>

		<div class="sv-grid">
			<div class="sv-main">
				<section class="sv-card">
					<div class="sv-card__head">
						<div>
							<h2 class="sv-card__title"><?php esc_html_e( 'Endereços que mudaram', 'savitri-seo' ); ?></h2>
							<p class="sv-card__hint"><?php esc_html_e( 'Quem chega no endereço antigo vai direto para o novo, sem passar por uma página de erro.', 'savitri-seo' ); ?></p>
						</div>
					</div>
					<?php if ( empty( $regras ) ) : ?>
						<div class="sv-card__body">
							<p class="sv-empty"><?php esc_html_e( 'Nenhum redirecionamento ainda. Crie o primeiro no formulário ao lado.', 'savitri-seo' ); ?></p>
						</div>
					<?php else : ?>
						<table class="sv-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'De', 'savitri-seo' ); ?></th>
									<th><?php esc_html_e( 'Para', 'savitri-seo' ); ?></th>
									<th class="sv-col-num"><?php esc_html_e( 'Acessos', 'savitri-seo' ); ?></th>
									<th class="sv-col-actions"><span class="screen-reader-text"><?php esc_html_e( 'Ações', 'savitri-seo' ); ?></span></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $regras as $r ) : ?>
									<tr>
										<td>
											<code class="sv-code"><?php echo esc_html( (string) $r->origem ); ?></code>
										</td>
										<td>
											<?php if ( 410 === (int) $r->tipo ) : ?>
												<span class="sv-tag sv-tag--gone"><?php esc_html_e( '410 — não existe mais', 'savitri-seo' ); ?></span>
											<?php else : ?>
												<code class="sv-code"><?php echo esc_html( (string) $r->destino ); ?></code>
												<span class="sv-sub"><?php echo esc_html( (string) (int) $r->tipo ); ?></span>
											<?php endif; ?>
										</td>
										<td class="sv-col-num"><?php echo esc_html( number_format_i18n( (int) $r->hits ) ); ?></td>
										<td class="sv-col-actions">
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sv-inline-form">
												<input type="hidden" name="action" value="sv_seo_redir_apagar" />
												<input type="hidden" name="id" value="<?php echo esc_attr( (string) (int) $r->id ); ?>" />
												<?php wp_nonce_field( 'sv_seo_redir', 'sv_seo_redir_nonce' ); ?>
												<button type="submit" class="sv-link sv-link--danger"><?php esc_html_e( 'Apagar', 'savitri-seo' ); ?></button>
											</form>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</section>
			</div>

			<aside class="sv-side">
				<section class="sv-card">
					<div class="sv-card__head">
						<h2 class="sv-card__title"><?php esc_html_e( 'Novo redirecionamento', 'savitri-seo' ); ?></h2>
					</div>
					<div class="sv-card__body">
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sv-form sv-form--tight">
							<input type="hidden" name="action" value="sv_seo_redir_salvar" />
							<?php wp_nonce_field( 'sv_seo_redir', 'sv_seo_redir_nonce' ); ?>

							<p class="sv-field">
								<label for="sv-redir-origem"><?php esc_html_e( 'Endereço antigo', 'savitri-seo' ); ?></label>
								<input type="text" id="sv-redir-origem" name="origem" placeholder="/pagina-antiga/" class="widefat" required />
							</p>

							<p class="sv-field">
								<label for="sv-redir-tipo"><?php esc_html_e( 'O que acontece', 'savitri-seo' ); ?></label>
								<select id="sv-redir-tipo" name="tipo">
									<option value="301"><?php esc_html_e( '301 — mudou de endereço (permanente)', 'savitri-seo' ); ?></option>
									<option value="302"><?php esc_html_e( '302 — temporário', 'savitri-seo' ); ?></option>
									<option value="410"><?php esc_html_e( '410 — não existe mais (sem destino)', 'savitri-seo' ); ?></option>
								</select>
							</p>

							<p class="sv-field">
								<label for="sv-redir-destino"><?php esc_html_e( 'Endereço novo', 'savitri-seo' ); ?></label>
								<input type="text" id="sv-redir-destino" name="destino" placeholder="/pagina-nova/" class="widefat" />
								<span class="sv-hint"><?php esc_html_e( 'Só endereço deste site. Para tirar uma página do ar sem destino, escolha 410.', 'savitri-seo' ); ?></span>
							</p>

							<p class="sv-submit">
								<button type="submit" class="sv-btn"><?php esc_html_e( 'Salvar', 'savitri-seo' ); ?></button>
							</p>
						</form>
					</div>
				</section>
			</aside>
		</div>
		<?php
	}

	/**
	 * Volta para a tela de redirecionamentos com o resultado.
	 *
	 * @param string $codigo Código do resultado.
	 * @return void
	 */
	private static function voltar( $codigo ) {
		$url = add_query_arg(
			array(
				'page'   => SV_Seo_Menu::SLUG,
				'aba'    => 'redirecionamentos',
				'sv_msg' => rawurlencode( (string) $codigo ),
			),
			admin_url( 'admin.php' )
		);

		wp_safe_redirect( $url );
		exit;
	}
}
