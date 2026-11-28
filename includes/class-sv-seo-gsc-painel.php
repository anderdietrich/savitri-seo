<?php
/**
 * Tela da aba "Search Console".
 *
 * Separado do módulo que fala com a API para a tela poder ser lida sem
 * disparar nenhuma chamada de rede: as duas partes têm arquivo próprio
 * porque têm públicos diferentes — um desenha, o outro conversa com o Google.
 *
 * @package Savitri_Seo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Aba "Search Console" do painel.
 */
class SV_Seo_Gsc_Painel {

	/** Transient com o resultado da última inspeção. */
	const INSPECAO = 'sv_seo_gsc_inspecao';

	/**
	 * Desenha a aba inteira.
	 *
	 * @return void
	 */
	public static function painel() {
		$cfg  = SV_Seo_Gsc::get();
		$msg  = isset( $_GET['sv_msg'] ) ? sanitize_key( wp_unslash( $_GET['sv_msg'] ) ) : '';
		$tem  = SV_Seo_Gsc::conectado( $cfg );

		self::aviso( $msg );

		if ( ! $tem ) {
			self::desconectado( $cfg );

			return;
		}

		self::dados( $cfg );
		self::inspecao( $cfg );
		self::credenciais( $cfg, true );
	}

	/**
	 * Mensagem de retorno das ações.
	 *
	 * @param string $msg Chave.
	 * @return void
	 */
	private static function aviso( $msg ) {
		$avisos = array(
			'salvo'            => array( 'ok', 'Credenciais salvas. Falta conectar para o Google liberar a leitura.' ),
			'salvo_trocou'     => array( 'ok', 'Credenciais salvas. Como o cliente mudou, a conexão anterior foi desfeita: clique em Conectar.' ),
			'conectado'        => array( 'ok', 'Conta conectada ao Search Console.' ),
			'desconectado'     => array( 'ok', 'Conta desconectada. Nada foi apagado do Search Console.' ),
			'atualizado'       => array( 'ok', 'Dados atualizados agora, direto da API.' ),
			'negado'           => array( 'erro', 'Você recusou a permissão no Google. Sem ela o plugin não consegue ler os dados.' ),
			'sem_codigo'       => array( 'erro', 'O Google não devolveu o código de autorização. Tente conectar de novo.' ),
			'estado'           => array( 'erro', 'A sessão de conexão expirou ou não é a mesma. Clique em Conectar de novo.' ),
			'falhou'           => array( 'erro', 'Não foi possível concluir a conexão. Confira o ID e o segredo do cliente e o endereço de retorno cadastrado no Google Cloud.' ),
			'url_vazia'        => array( 'erro', 'Escreva o endereço que quer inspecionar.' ),
			'inspecionado'     => array( 'ok', 'Inspeção concluída.' ),
			'inspecao_falhou'  => array( 'erro', 'A inspeção não foi concluída. O motivo está no cartão abaixo.' ),
		);

		if ( ! isset( $avisos[ $msg ] ) ) {
			return;
		}

		printf(
			'<div class="sv-notice sv-notice--%s">%s</div>',
			esc_attr( $avisos[ $msg ][0] ),
			esc_html( $avisos[ $msg ][1] )
		);
	}

	/**
	 * Passo a passo quando ainda não há autorização.
	 *
	 * O plugin não pode criar o projeto no Google Cloud pelo Anderson: só
	 * ele tem a conta. Então a tela diz exatamente o que fazer e onde colar.
	 *
	 * @param array $cfg Configuração.
	 * @return void
	 */
	private static function desconectado( $cfg ) {
		$pronto = '' !== (string) $cfg['client_id'] && '' !== (string) $cfg['client_secret'];
		?>
		<section class="sv-score sv-score--media">
			<div class="sv-score__num">
				<span>4.3</span>
				<small>passo do Anderson</small>
			</div>
			<div class="sv-score__text">
				<h2><?php esc_html_e( 'Falta autorizar a leitura no Google', 'savitri-seo' ); ?></h2>
				<p><?php esc_html_e( 'O Search Console só entrega os dados de cliques e de indexação para quem o dono do site autorizar. É uma vez só: depois o plugin renova sozinho.', 'savitri-seo' ); ?></p>
			</div>
		</section>

		<div class="sv-grid">
			<div class="sv-main">
				<section class="sv-card">
					<div class="sv-card__head">
						<div>
							<h2 class="sv-card__title"><?php esc_html_e( 'Como autorizar', 'savitri-seo' ); ?></h2>
							<p class="sv-card__hint"><?php esc_html_e( 'Cinco minutos no Google Cloud, uma vez.', 'savitri-seo' ); ?></p>
						</div>
					</div>
					<div class="sv-card__body">
						<ol class="sv-gsc-passos">
							<li>
								<?php esc_html_e( 'Crie um projeto em console.cloud.google.com e ative a "Google Search Console API" em APIs e serviços.', 'savitri-seo' ); ?>
							</li>
							<li>
								<?php esc_html_e( 'Em "Tela de consentimento OAuth", escolha Externo e preencha só o nome do app e o e-mail de suporte.', 'savitri-seo' ); ?>
							</li>
							<li>
								<?php esc_html_e( 'Em "Credenciais", crie um ID de cliente OAuth do tipo "Aplicativo da Web".', 'savitri-seo' ); ?>
							</li>
							<li>
								<?php esc_html_e( 'Cole este endereço em "URIs de redirecionamento autorizados" (é sempre o mesmo):', 'savitri-seo' ); ?>
								<code class="sv-code"><?php echo esc_html( SV_Seo_Gsc::url_retorno() ); ?></code>
							</li>
							<li>
								<?php esc_html_e( 'Copie o ID e o segredo do cliente para os campos abaixo e clique em Salvar.', 'savitri-seo' ); ?>
							</li>
							<li>
								<?php esc_html_e( 'Clique em Conectar, entre com a conta que administra o Search Console e aceite a leitura.', 'savitri-seo' ); ?>
							</li>
						</ol>
						<p class="sv-help">
							<?php esc_html_e( 'O plugin pede só leitura (webmasters.readonly): ele não envia sitemap, não pede indexação e não altera nada no Search Console.', 'savitri-seo' ); ?>
						</p>
					</div>
				</section>
			</div>

			<aside class="sv-side">
				<?php self::credenciais( $cfg, $pronto ); ?>
			</aside>
		</div>
		<?php
	}

	/**
	 * Formulário das credenciais e o botão de conectar.
	 *
	 * @param array $cfg    Configuração.
	 * @param bool  $pronto Tem ID e segredo salvos.
	 * @return void
	 */
	private static function credenciais( $cfg, $pronto ) {
		$estado = '';

		if ( $pronto && SV_Seo_Gsc::conectado( $cfg ) ) {
			$estado = '';
		}

		?>
		<section class="sv-card">
			<div class="sv-card__head">
				<div>
					<h2 class="sv-card__title"><?php esc_html_e( 'Credenciais do Google', 'savitri-seo' ); ?></h2>
					<p class="sv-card__hint"><?php esc_html_e( 'Ficam gravadas só neste site.', 'savitri-seo' ); ?></p>
				</div>
			</div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sv-card__body sv-form">
				<input type="hidden" name="action" value="sv_seo_gsc_salvar" />
				<?php wp_nonce_field( 'sv_seo_gsc_salvar' ); ?>

				<p class="sv-field">
					<label for="sv-gsc-id"><?php esc_html_e( 'ID do cliente', 'savitri-seo' ); ?></label>
					<input type="text" id="sv-gsc-id" name="client_id" value="<?php echo esc_attr( (string) $cfg['client_id'] ); ?>" autocomplete="off" placeholder="1234567890-abc.apps.googleusercontent.com" />
				</p>

				<p class="sv-field">
					<label for="sv-gsc-secret"><?php esc_html_e( 'Segredo do cliente', 'savitri-seo' ); ?></label>
					<input type="text" id="sv-gsc-secret" name="client_secret" value="<?php echo esc_attr( SV_Seo_Gsc::mascarar( (string) $cfg['client_secret'] ) ); ?>" autocomplete="off" placeholder="GOCSPX-…" />
					<span class="sv-hint"><?php esc_html_e( 'Deixar como está mantém o segredo gravado. Só preencha para trocar.', 'savitri-seo' ); ?></span>
				</p>

				<p class="sv-field">
					<label for="sv-gsc-prop"><?php esc_html_e( 'Propriedade', 'savitri-seo' ); ?></label>
					<input type="text" id="sv-gsc-prop" name="property" value="<?php echo esc_attr( (string) $cfg['property'] ); ?>" autocomplete="off" placeholder="savitribc.com.br" />
					<span class="sv-hint"><?php esc_html_e( 'Só o domínio basta. Também aceita sc-domain:savitribc.com.br ou a URL inteira.', 'savitri-seo' ); ?></span>
				</p>

				<p class="sv-submit">
					<button type="submit" class="sv-btn"><?php esc_html_e( 'Salvar', 'savitri-seo' ); ?></button>
				</p>
			</form>

			<?php if ( $pronto && ! SV_Seo_Gsc::conectado( $cfg ) ) : ?>
				<div class="sv-card__foot">
					<a class="sv-btn" href="<?php echo esc_url( self::url_conectar( $cfg ) ); ?>"><?php esc_html_e( 'Conectar ao Google', 'savitri-seo' ); ?></a>
				</div>
			<?php elseif ( SV_Seo_Gsc::conectado( $cfg ) ) : ?>
				<div class="sv-card__foot sv-gsc-rodape">
					<span class="sv-tag sv-tag--ok"><?php esc_html_e( 'Conectado', 'savitri-seo' ); ?></span>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="sv_seo_gsc_desconectar" />
						<?php wp_nonce_field( 'sv_seo_gsc_desconectar' ); ?>
						<button type="submit" class="sv-btn sv-btn--quiet sv-btn--sm"><?php esc_html_e( 'Desconectar', 'savitri-seo' ); ?></button>
					</form>
				</div>
			<?php endif; ?>
		</section>
		<?php
	}

	/**
	 * Endereço do botão Conectar.
	 *
	 * @param array $cfg Configuração.
	 * @return string
	 */
	public static function url_conectar( $cfg ) {
		return SV_Seo_Gsc::url_autorizacao( $cfg, SV_Seo_Gsc::criar_estado() );
	}

	/**
	 * Cliques, impressões, CTR e posição das últimas semanas.
	 *
	 * @param array $cfg Configuração.
	 * @return void
	 */
	private static function dados( $cfg ) {
		$cache = get_transient( SV_Seo_Gsc::TRANSIENT_DADOS );

		$falhou = false;
		$erro   = '';

		if ( ! is_array( $cache ) ) {
			$consultas = self::consultas();

			$cache = array();

			foreach ( $consultas as $chave => $rotulo ) {
				$r = SV_Seo_Gsc::consultar( array( $chave ) );

				if ( ! $r['ok'] ) {
					$falhou = true;
					$erro   = $r['erro'];
					$cache  = null;
					break;
				}

				$cache[ $chave ] = $r['linhas'];
			}

			if ( is_array( $cache ) ) {
				set_transient( SV_Seo_Gsc::TRANSIENT_DADOS, $cache, SV_Seo_Gsc::CACHE );
			}
		}

		if ( $falhou ) {
			printf(
				'<div class="sv-notice sv-notice--erro">%s %s</div>',
				esc_html__( 'Não foi possível ler os dados do Search Console.', 'savitri-seo' ),
				esc_html( $erro )
			);
		}

		$consultas = self::consultas();

		$totais = is_array( $cache ) && isset( $cache['query'] ) ? SV_Seo_Gsc::totais( $cache['query'] ) : null;

		$periodo = SV_Seo_Gsc::periodo();
		?>
		<section class="sv-card sv-gsc-topo">
			<div class="sv-card__head">
				<div>
					<h2 class="sv-card__title"><?php esc_html_e( 'O que o Google mostra do site', 'savitri-seo' ); ?></h2>
					<p class="sv-card__hint">
						<?php
						printf(
							/* translators: 1: data inicial, 2: data final */
							esc_html__( 'Últimos 28 dias com dados (%1$s a %2$s), propriedade %3$s.', 'savitri-seo' ),
							esc_html( self::data_br( $periodo['inicio'] ) ),
							esc_html( self::data_br( $periodo['fim'] ) ),
							esc_html( (string) $cfg['property'] )
						);
						?>
					</p>
				</div>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sv-inline-form">
					<input type="hidden" name="action" value="sv_seo_gsc_limpar" />
					<?php wp_nonce_field( 'sv_seo_gsc_limpar' ); ?>
					<button type="submit" class="sv-btn sv-btn--quiet sv-btn--sm"><?php esc_html_e( 'Atualizar', 'savitri-seo' ); ?></button>
				</form>
			</div>
		</section>

		<?php if ( is_array( $totais ) ) : ?>
			<section class="sv-stats sv-gsc-stats">
				<?php
				self::numero( 'Cliques', number_format_i18n( $totais['cliques'] ) );
				self::numero( 'Impressões', number_format_i18n( $totais['impressoes'] ) );
				self::numero( 'CTR', number_format_i18n( $totais['ctr'] * 100, 1 ) . '%' );
				self::numero( 'Posição média', $totais['posicao'] > 0 ? number_format_i18n( $totais['posicao'], 1 ) : '—' );
				?>
			</section>
		<?php endif; ?>

		<div class="sv-grid">
			<div class="sv-main">
				<?php if ( is_array( $cache ) ) : ?>
					<?php
					self::tabela( 'Consultas que trazem visitas', $consultas['query'], isset( $cache['query'] ) ? $cache['query'] : array(), 'query' );
					self::tabela( 'Páginas que o Google mostra', $consultas['page'], isset( $cache['page'] ) ? $cache['page'] : array(), 'page' );
					?>
					<div class="sv-gsc-duas">
						<?php
						self::tabela( 'Por dispositivo', $consultas['device'], isset( $cache['device'] ) ? $cache['device'] : array(), 'device', false );
						self::tabela( 'Por país', $consultas['country'], isset( $cache['country'] ) ? $cache['country'] : array(), 'country', false );
						?>
					</div>
				<?php else : ?>
					<section class="sv-card">
						<div class="sv-card__body">
							<p class="sv-empty"><?php esc_html_e( 'Sem dados agora: a leitura falhou. Corrija o aviso acima e clique em Atualizar.', 'savitri-seo' ); ?></p>
						</div>
					</section>
				<?php endif; ?>
			</div>

			<aside class="sv-side">
				<section class="sv-card">
					<div class="sv-card__head">
						<div>
							<h2 class="sv-card__title"><?php esc_html_e( 'Como ler', 'savitri-seo' ); ?></h2>
						</div>
					</div>
					<div class="sv-card__body">
						<p class="sv-help">
							<?php esc_html_e( 'Cliques são as visitas vindas da busca do Google. Impressões são quantas vezes um link do site apareceu. CTR é a fatia de quem clicou, e posição média é o lugar médio no resultado.', 'savitri-seo' ); ?>
						</p>
						<p class="sv-help">
							<?php esc_html_e( 'Consulta com muita impressão e pouco clique costuma ser título ou descrição fracos. Consulta na segunda página é onde um link interno ajuda a subir.', 'savitri-seo' ); ?>
						</p>
					</div>
				</section>
			</aside>
		</div>
		<?php
	}

	/**
	 * Consultas feitas na API: chave da dimensão => rótulo.
	 *
	 * @return array
	 */
	public static function consultas() {
		return array(
			'query'   => 'Consultas',
			'page'    => 'Páginas',
			'device'  => 'Dispositivo',
			'country' => 'País',
		);
	}

	/**
	 * Um indicador grande.
	 *
	 * @param string $rotulo Rótulo.
	 * @param string $valor  Valor já formatado.
	 * @return void
	 */
	private static function numero( $rotulo, $valor ) {
		printf(
			'<div class="sv-stat"><span class="sv-stat__num">%s</span><span class="sv-stat__label">%s</span></div>',
			esc_html( $valor ),
			esc_html( $rotulo )
		);
	}

	/**
	 * Data AAAA-MM-DD para dd/mm.
	 *
	 * @param string $iso Data.
	 * @return string
	 */
	public static function data_br( $iso ) {
		$iso = (string) $iso;

		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $iso, $m ) ) {
			return $iso;
		}

		return $m[3] . '/' . $m[2];
	}

	/**
	 * Uma tabela de resultados.
	 *
	 * @param string $titulo   Título do cartão.
	 * @param string $rotulo   Rótulo da primeira coluna.
	 * @param array  $linhas   Linhas da API.
	 * @param string $dimensao Dimensão (para formatar a chave).
	 * @param bool   $cheia    Ocupa a largura toda.
	 * @return void
	 */
	private static function tabela( $titulo, $rotulo, $linhas, $dimensao = '', $cheia = true ) {
		?>
		<section class="sv-card<?php echo $cheia ? '' : ' sv-gsc-meia'; ?>">
			<div class="sv-card__head">
				<div>
					<h2 class="sv-card__title"><?php echo esc_html( $titulo ); ?></h2>
				</div>
			</div>

			<?php if ( empty( $linhas ) ) : ?>
				<div class="sv-card__body">
					<p class="sv-empty"><?php esc_html_e( 'Nada registrado no período.', 'savitri-seo' ); ?></p>
				</div>
			<?php else : ?>
				<table class="sv-table">
					<thead>
						<tr>
							<th><?php echo esc_html( $rotulo ); ?></th>
							<th class="sv-col-num"><?php esc_html_e( 'Cliques', 'savitri-seo' ); ?></th>
							<th class="sv-col-num"><?php esc_html_e( 'Impressões', 'savitri-seo' ); ?></th>
							<th class="sv-col-num"><?php esc_html_e( 'CTR', 'savitri-seo' ); ?></th>
							<th class="sv-col-num"><?php esc_html_e( 'Posição', 'savitri-seo' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $linhas as $linha ) : ?>
							<tr>
								<td><?php echo esc_html( self::rotulo_chave( $linha, $dimensao ) ); ?></td>
								<td class="sv-col-num"><?php echo esc_html( number_format_i18n( $linha['cliques'] ) ); ?></td>
								<td class="sv-col-num"><?php echo esc_html( number_format_i18n( $linha['impressoes'] ) ); ?></td>
								<td class="sv-col-num"><?php echo esc_html( number_format_i18n( $linha['ctr'] * 100, 1 ) . '%' ); ?></td>
								<td class="sv-col-num"><?php echo esc_html( number_format_i18n( $linha['posicao'], 1 ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</section>
		<?php
	}

	/**
	 * A chave da linha, pronta para mostrar.
	 *
	 * Dispositivo vem em código (`MOBILE`); país vem em código ISO (`bra`).
	 *
	 * @param array  $linha    Linha.
	 * @param string $dimensao Dimensão.
	 * @return string
	 */
	public static function rotulo_chave( $linha, $dimensao ) {
		$chave = isset( $linha['chave'] ) ? (string) $linha['chave'] : '';

		if ( 'device' === $dimensao ) {
			$d = array(
				'MOBILE'  => 'Celular',
				'DESKTOP' => 'Computador',
				'TABLET'  => 'Tablet',
			);

			return isset( $d[ $chave ] ) ? $d[ $chave ] : $chave;
		}

		if ( 'country' === $dimensao ) {
			return self::pais( $chave );
		}

		return '' === $chave ? '—' : $chave;
	}

	/**
	 * Código de país ISO-3166 (minúsculo e de 3 letras, como a API devolve)
	 * para o nome em português. Só os que o site recebe; o resto fica em código.
	 *
	 * @param string $iso Código.
	 * @return string
	 */
	public static function pais( $iso ) {
		$mapa = array(
			'bra' => 'Brasil',
			'prt' => 'Portugal',
			'usa' => 'Estados Unidos',
			'arg' => 'Argentina',
			'chl' => 'Chile',
			'col' => 'Colômbia',
			'mex' => 'México',
			'ury' => 'Uruguai',
			'par' => 'Paraguai',
			'per' => 'Peru',
			'esp' => 'Espanha',
			'can' => 'Canadá',
			'gbr' => 'Reino Unido',
			'deu' => 'Alemanha',
			'ita' => 'Itália',
			'fra' => 'França',
			'jpn' => 'Japão',
			'chn' => 'China',
			'ind' => 'Índia',
			'aus' => 'Austrália',
		);

		return isset( $mapa[ $iso ] ) ? $mapa[ $iso ] : strtoupper( (string) $iso );
	}

	/**
	 * Inspeção de uma URL no índice do Google.
	 *
	 * @param array $cfg Configuração.
	 * @return void
	 */
	private static function inspecao( $cfg ) {
		$resultado = get_transient( self::INSPECAO );

		$padrao = (string) $cfg['property'];

		// Sugere a home da propriedade, que é a URL mais útil para começar.
		$exemplo = 0 === strpos( $padrao, 'sc-domain:' )
			? 'https://' . substr( $padrao, 10 ) . '/'
			: $padrao;
		?>
		<div class="sv-grid">
			<div class="sv-main">
				<section class="sv-card">
					<div class="sv-card__head">
						<div>
							<h2 class="sv-card__title"><?php esc_html_e( 'Está no índice do Google?', 'savitri-seo' ); ?></h2>
							<p class="sv-card__hint"><?php esc_html_e( 'Consulta a API de inspeção: diz se a página está indexada, se o Google conseguiu buscá-la e se algum noindex a barra.', 'savitri-seo' ); ?></p>
						</div>
					</div>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sv-card__body sv-form">
						<input type="hidden" name="action" value="sv_seo_gsc_inspecionar" />
						<?php wp_nonce_field( 'sv_seo_gsc_inspecionar' ); ?>

						<p class="sv-field">
							<label for="sv-gsc-url"><?php esc_html_e( 'Endereço', 'savitri-seo' ); ?></label>
							<input type="url" id="sv-gsc-url" name="sv_url" value="<?php echo esc_attr( $exemplo ); ?>" />
						</p>

						<p class="sv-submit">
							<button type="submit" class="sv-btn"><?php esc_html_e( 'Inspecionar', 'savitri-seo' ); ?></button>
						</p>
					</form>
				</section>

				<?php if ( is_array( $resultado ) ) : ?>
					<?php self::resultado_inspecao( $resultado ); ?>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Cartão com o resultado da inspeção.
	 *
	 * @param array $r Resultado guardado.
	 * @return void
	 */
	private static function resultado_inspecao( $r ) {
		$url = isset( $r['url'] ) ? (string) $r['url'] : '';

		if ( empty( $r['ok'] ) ) {
			?>
			<section class="sv-card">
				<div class="sv-card__head">
					<div>
						<h2 class="sv-card__title"><?php esc_html_e( 'Inspeção não concluída', 'savitri-seo' ); ?></h2>
					</div>
				</div>
				<div class="sv-card__body">
					<p class="sv-help"><code class="sv-code"><?php echo esc_html( $url ); ?></code></p>
					<div class="sv-notice sv-notice--erro"><?php echo esc_html( isset( $r['erro'] ) ? $r['erro'] : '' ); ?></div>
				</div>
			</section>
			<?php

			return;
		}

		$d = isset( $r['dados'] ) ? (array) $r['dados'] : array();

		if ( ! empty( $d['vazio'] ) ) {
			?>
			<section class="sv-card">
				<div class="sv-card__body">
					<p class="sv-empty"><?php esc_html_e( 'O Google não devolveu dados de indexação para este endereço. Costuma ser URL recém-publicada, ainda sem rastreio.', 'savitri-seo' ); ?></p>
				</div>
			</section>
			<?php

			return;
		}
		?>
		<section class="sv-card">
			<div class="sv-card__head">
				<div>
					<h2 class="sv-card__title"><?php esc_html_e( 'Resultado da inspeção', 'savitri-seo' ); ?></h2>
					<p class="sv-card__hint"><code class="sv-code"><?php echo esc_html( $url ); ?></code></p>
				</div>
				<span class="sv-tag sv-tag--<?php echo esc_attr( SV_Seo_Gsc::tom( isset( $d['veredito'] ) ? $d['veredito'] : '' ) ); ?>">
					<?php echo esc_html( SV_Seo_Gsc::rotulo( 'veredito', isset( $d['veredito'] ) ? $d['veredito'] : '' ) ); ?>
				</span>
			</div>

			<table class="sv-table">
				<tbody>
					<?php
					$linhas = array(
						'Cobertura'           => isset( $d['cobertura'] ) ? $d['cobertura'] : '',
						'Indexação'           => SV_Seo_Gsc::rotulo( 'indexacao', isset( $d['indexacao'] ) ? $d['indexacao'] : '' ),
						'Robots.txt'          => SV_Seo_Gsc::rotulo( 'robots', isset( $d['robots'] ) ? $d['robots'] : '' ),
						'Busca da página'     => SV_Seo_Gsc::rotulo( 'busca', isset( $d['busca'] ) ? $d['busca'] : '' ),
						'Canônico do site'    => isset( $d['canonico_site'] ) ? $d['canonico_site'] : '',
						'Canônico do Google'  => isset( $d['canonico_google'] ) ? $d['canonico_google'] : '',
					);

					if ( ! empty( $d['ultimo_rastreio'] ) ) {
						$linhas['Último rastreio'] = self::data_hora( $d['ultimo_rastreio'] );
					}

					if ( ! empty( $d['sitemaps'] ) ) {
						$linhas['Sitemap'] = implode( ', ', array_map( 'strval', $d['sitemaps'] ) );
					}

					foreach ( $linhas as $nome => $valor ) :
						?>
						<tr>
							<th scope="row" class="sv-gsc-chave"><?php echo esc_html( $nome ); ?></th>
							<td><?php echo '' === (string) $valor ? '—' : esc_html( (string) $valor ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<?php if ( ! empty( $d['link'] ) ) : ?>
				<div class="sv-card__foot">
					<a class="sv-link" href="<?php echo esc_url( $d['link'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Abrir no Search Console', 'savitri-seo' ); ?></a>
				</div>
			<?php endif; ?>
		</section>
		<?php
	}

	/**
	 * Data e hora ISO para dd/mm/aaaa hh:mm.
	 *
	 * @param string $iso Texto ISO-8601.
	 * @return string
	 */
	public static function data_hora( $iso ) {
		$ts = strtotime( (string) $iso );

		if ( false === $ts ) {
			return (string) $iso;
		}

		return gmdate( 'd/m/Y H:i', $ts );
	}
}
