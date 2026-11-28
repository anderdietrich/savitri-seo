<?php
/**
 * Telas do plugin no painel.
 *
 * Uma tela só, com abas: a visão geral (o que está bom, o que falta) e a
 * configuração. Os mesmos componentes visuais dos outros plugins da Savitri
 * (hero escuro, pills, cards), escopados em .sv-app.
 *
 * @package Savitri_Seo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Painel do Savitri SEO.
 */
class SV_Seo_Admin {

	/** Limite recomendado de caracteres no título do Google. */
	const TITULO_MAX = 60;

	/** Limite recomendado de caracteres na descrição. */
	const DESC_MAX = 160;

	/** Quantos conteúdos a visão geral examina. */
	const AMOSTRA = 200;

	/** Chaves de problema, com o rótulo e o peso na nota. */
	const PROBLEMAS = array(
		'sem_titulo'   => array( 'Sem título para o Google', 2 ),
		'titulo_longo' => array( 'Título longo demais', 1 ),
		'sem_desc'     => array( 'Sem descrição', 2 ),
		'desc_longa'   => array( 'Descrição longa demais', 1 ),
		'residuo'      => array( 'Resíduo no título ("Copy")', 2 ),
		'noindex'      => array( 'Fora do Google (noindex)', 0 ),
	);

	/** Quantas checagens de qualidade cada conteúdo tem. */
	const CHECAGENS = 8;

	/**
	 * Registra os hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );

		$tipos = get_post_types( array( 'public' => true ), 'names' );

		if ( is_array( $tipos ) ) {
			foreach ( $tipos as $tipo ) {
				if ( 'attachment' === $tipo ) {
					continue;
				}

				add_filter( 'manage_' . $tipo . '_posts_columns', array( __CLASS__, 'colunas' ) );
				add_action( 'manage_' . $tipo . '_posts_custom_column', array( __CLASS__, 'coluna' ), 10, 2 );
			}
		}
	}

	/**
	 * Folha de estilo da tela.
	 *
	 * O hook do submenu começa pelo slug do pai ("savitri_page_"), mas o
	 * hook antigo continua aceito caso o menu mude de nome. A lista de posts
	 * também recebe o CSS, por causa da coluna de SEO.
	 *
	 * @param string $hook Tela atual.
	 * @return void
	 */
	public static function assets( $hook ) {
		$telas = array( 'savitri_page_sv-seo', 'toplevel_page_sv-seo', 'admin_page_sv-seo' );

		// O metabox aparece no editor: a folha de estilo também precisa ir
		// para lá, senão a nota sai sem forma nenhuma.
		if ( ! in_array( $hook, $telas, true ) && 'edit.php' !== $hook && 'post.php' !== $hook && 'post-new.php' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'sv-seo-admin',
			SV_SEO_URL . 'assets/admin.css',
			array(),
			SV_SEO_VERSION
		);
	}

	// ------------------------------------------------------------ diagnóstico

	/**
	 * Conteúdos que a visão geral examina.
	 *
	 * Rascunho entra na conta: é o conteúdo que está sendo escrito, e é
	 * melhor ver o que falta antes de publicar.
	 *
	 * @param int $limite Quantos trazer (0 = todos os da amostra).
	 * @return array
	 */
	public static function conteudos( $limite = 0 ) {
		$limite = $limite > 0 ? (int) $limite : self::AMOSTRA;

		if ( ! function_exists( 'get_posts' ) ) {
			return array();
		}

		$posts = get_posts(
			array(
				'post_type'        => array( 'post', 'page' ),
				'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page'   => $limite,
				'orderby'          => 'modified',
				'order'            => 'DESC',
				'suppress_filters' => true,
			)
		);

		if ( ! is_array( $posts ) ) {
			return array();
		}

		return array_values( array_filter( $posts, array( __CLASS__, 'e_conteudo' ) ) );
	}

	/**
	 * Descarta o que não é conteúdo editável.
	 *
	 * @param mixed $post Candidato.
	 * @return bool
	 */
	private static function e_conteudo( $post ) {
		return is_object( $post )
			&& isset( $post->ID )
			&& isset( $post->post_type )
			&& in_array( (string) $post->post_type, array( 'post', 'page' ), true );
	}

	/**
	 * Título que vai aparecer no Google, já com o nome do site.
	 *
	 * @param WP_Post $post Conteúdo.
	 * @return string
	 */
	public static function titulo_de( $post ) {
		$salvo = (string) SV_Seo_Meta::get( $post->ID, 'title' );

		if ( '' !== $salvo ) {
			return trim( $salvo );
		}

		$cfg = SV_Seo_Settings::get();
		$tpl = ( 'page' === $post->post_type ) ? $cfg['page_title_tpl'] : $cfg['post_title_tpl'];

		return trim( SV_Seo_Head::montar_titulo( $post, $tpl ) );
	}

	/**
	 * Título que o Anderson escreve: o do campo SEO ou o título do conteúdo.
	 *
	 * A checagem de tamanho olha esta parte, não o título inteiro: o sufixo
	 * " | Savitri Business Consulting" é uma escolha única, aplicada a todas
	 * as páginas. Medir o resultado inteiro marcaria o site todo como "título
	 * longo" por causa dele, e a lista viraria ruído em vez de tarefa.
	 *
	 * @param WP_Post $post Conteúdo.
	 * @return string
	 */
	public static function titulo_base( $post ) {
		$salvo = trim( (string) SV_Seo_Meta::get( $post->ID, 'title' ) );

		if ( '' !== $salvo ) {
			return $salvo;
		}

		return trim( wp_strip_all_tags( (string) $post->post_title ) );
	}

	/**
	 * Descrição que vai aparecer no Google.
	 *
	 * @param WP_Post $post Conteúdo.
	 * @return string
	 */
	public static function descricao_de( $post ) {
		return trim( (string) SV_Seo_Head::montar_descricao( $post, '%resumo%' ) );
	}

	/**
	 * Diz se o título tem resíduo de cópia.
	 *
	 * "Copyright" e "copywriting" são palavras, não resíduo: por isso o
	 * padrão exige a palavra isolada ou o hífen antes dela.
	 *
	 * @param string $titulo Título.
	 * @return bool
	 */
	public static function tem_residuo( $titulo ) {
		return 1 === preg_match( '/(^|\s|[-–—:|])copy(\s|$)|c[óo]pia/iu', (string) $titulo );
	}

	/**
	 * O que falta em um conteúdo.
	 *
	 * Devolve as chaves de self::PROBLEMAS na ordem em que importam.
	 *
	 * @param WP_Post $post Conteúdo.
	 * @return array
	 */
	public static function problemas( $post ) {
		$lista  = array();
		$titulo = self::titulo_base( $post );
		$desc   = self::descricao_de( $post );

		if ( '' === $titulo ) {
			$lista[] = 'sem_titulo';
		} elseif ( mb_strlen( $titulo ) > self::TITULO_MAX ) {
			$lista[] = 'titulo_longo';
		}

		if ( '' === $desc ) {
			$lista[] = 'sem_desc';
		} elseif ( mb_strlen( $desc ) > self::DESC_MAX ) {
			$lista[] = 'desc_longa';
		}

		if ( self::tem_residuo( $titulo ) ) {
			$lista[] = 'residuo';
		}

		if ( SV_Seo_Meta::is_noindex( $post->ID ) ) {
			$lista[] = 'noindex';
		}

		return $lista;
	}

	/**
	 * Resume um conjunto de conteúdos.
	 *
	 * A nota é a proporção de checagens de qualidade que passaram. Problemas
	 * sem peso (noindex) não entram na conta: tirar uma página do Google é
	 * decisão editorial, não defeito.
	 *
	 * @param array $posts Conteúdos.
	 * @return array
	 */
	public static function avaliar( array $posts ) {
		$resumo = array(
			'total'    => 0,
			'noindex'  => 0,
			'contagem' => array(),
			'itens'    => array(),
			'nota'     => 100,
		);

		foreach ( self::PROBLEMAS as $chave => $info ) {
			$resumo['contagem'][ $chave ] = 0;
		}

		$perdido = 0;

		foreach ( $posts as $post ) {
			if ( ! self::e_conteudo( $post ) ) {
				continue;
			}

			$resumo['total']++;

			$problemas = self::problemas( $post );

			foreach ( $problemas as $chave ) {
				$resumo['contagem'][ $chave ]++;
				$perdido += (int) self::PROBLEMAS[ $chave ][1];
			}

			if ( in_array( 'noindex', $problemas, true ) ) {
				$resumo['noindex']++;
			}

			$reais = array_values( array_diff( $problemas, array( 'noindex' ) ) );

			if ( ! empty( $reais ) ) {
				$resumo['itens'][] = array(
					'id'        => (int) $post->ID,
					'titulo'    => (string) $post->post_title,
					'tipo'      => (string) $post->post_type,
					'problemas' => $reais,
					'rotulos'   => self::rotulos( $reais ),
				);
			}
		}

		if ( $resumo['total'] > 0 ) {
			$total_checks   = $resumo['total'] * self::CHECAGENS;
			$nota           = (int) round( 100 * max( 0, $total_checks - $perdido ) / $total_checks );
			$resumo['nota'] = max( 0, min( 100, $nota ) );
		}

		return $resumo;
	}

	/**
	 * Rótulos legíveis de uma lista de problemas.
	 *
	 * @param array $chaves Chaves de problema.
	 * @return array
	 */
	public static function rotulos( array $chaves ) {
		$saida = array();

		foreach ( $chaves as $chave ) {
			if ( isset( self::PROBLEMAS[ $chave ] ) ) {
				$saida[] = self::PROBLEMAS[ $chave ][0];
			}
		}

		return $saida;
	}

	/**
	 * Cor da nota: verde, âmbar ou vermelho.
	 *
	 * @param int $nota Nota de 0 a 100.
	 * @return string boa|media|ruim
	 */
	public static function faixa( $nota ) {
		if ( $nota >= 80 ) {
			return 'boa';
		}

		if ( $nota >= 50 ) {
			return 'media';
		}

		return 'ruim';
	}

	// ---------------------------------------------------------------- colunas

	/**
	 * Acrescenta a coluna de SEO na lista de posts.
	 *
	 * @param array $colunas Colunas atuais.
	 * @return array
	 */
	public static function colunas( $colunas ) {
		if ( ! is_array( $colunas ) ) {
			return $colunas;
		}

		$novas = array();

		foreach ( $colunas as $chave => $rotulo ) {
			$novas[ $chave ] = $rotulo;

			if ( 'title' === $chave ) {
				$novas['sv_seo'] = 'SEO';
			}
		}

		// Sem coluna title (lista customizada), entra no fim.
		if ( ! isset( $novas['sv_seo'] ) ) {
			$novas['sv_seo'] = 'SEO';
		}

		return $novas;
	}

	/**
	 * Conteúdo da coluna de SEO.
	 *
	 * @param string $coluna  Coluna sendo impressa.
	 * @param int    $post_id ID do conteúdo.
	 * @return void
	 */
	public static function coluna( $coluna, $post_id ) {
		if ( 'sv_seo' !== $coluna ) {
			return;
		}

		$post = get_post( $post_id );

		if ( ! $post ) {
			echo '—';
			return;
		}

		$problemas = self::problemas( $post );
		$reais     = array_values( array_diff( $problemas, array( 'noindex' ) ) );

		if ( empty( $reais ) ) {
			if ( in_array( 'noindex', $problemas, true ) ) {
				echo '<span class="sv-dot sv-dot--muted" aria-hidden="true"></span>';
				echo '<span class="sv-col-seo">Fora do Google</span>';
				return;
			}

			echo '<span class="sv-dot sv-dot--ok" aria-hidden="true"></span>';
			echo '<span class="sv-col-seo">Ok</span>';
			return;
		}

		$rotulos = self::rotulos( $reais );

		echo '<span class="sv-dot sv-dot--warn" aria-hidden="true"></span>';
		echo '<span class="sv-col-seo">' . esc_html( implode( ' · ', $rotulos ) ) . '</span>';
	}

	// ------------------------------------------------------------------ telas

	/**
	 * Abas disponíveis.
	 *
	 * @return array chave => rótulo
	 */
	public static function abas() {
		return array(
			'visao'           => 'Visão geral',
			'analise'         => 'Análise por página',
			'redirecionamentos' => 'Redirecionamentos',
			'404'             => 'Endereços não encontrados',
			'config'          => 'Configurações',
		);
	}

	/**
	 * Aba pedida na URL, sempre dentro da lista branca.
	 *
	 * @return string
	 */
	public static function aba_atual() {
		$aba = isset( $_GET['aba'] ) ? sanitize_key( wp_unslash( $_GET['aba'] ) ) : '';

		return array_key_exists( $aba, self::abas() ) ? $aba : 'visao';
	}

	/**
	 * Endereço da tela, opcionalmente numa aba.
	 *
	 * @param array $args Argumentos extras.
	 * @return string
	 */
	public static function url( $args = array() ) {
		return add_query_arg(
			array_merge( array( 'page' => SV_Seo_Menu::SLUG ), $args ),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Desenha a tela inteira.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( SV_Seo_Settings::CAP ) ) {
			wp_die( esc_html__( 'Acesso negado.', 'savitri-seo' ) );
		}

		$aba = self::aba_atual();

		// Uma conta só: o cabeçalho e o corpo mostram o mesmo resultado.
		$resumo = self::avaliar( self::conteudos() );

		echo '<div class="wrap sv-app">';

		self::render_hero( $aba, $resumo );

		echo '<nav class="sv-tabs" aria-label="Seções do Savitri SEO">';

		foreach ( self::abas() as $chave => $rotulo ) {
			printf(
				'<a class="sv-tab%s" href="%s">%s</a>',
				$chave === $aba ? ' is-active' : '',
				esc_url( self::url( array( 'aba' => $chave ) ) ),
				esc_html( $rotulo )
			);
		}

		echo '</nav>';

		if ( 'config' === $aba ) {
			self::render_config();
		} elseif ( 'analise' === $aba ) {
			if ( class_exists( 'SV_Seo_Analysis' ) ) {
				self::render_analise();
			} else {
				echo '<div class="sv-notice sv-notice--erro">O módulo de análise ainda não foi enviado para o servidor.</div>';
			}
		} elseif ( 'redirecionamentos' === $aba ) {
			// Guarda de propósito: se o arquivo do módulo ainda não estiver no
			// servidor (janela entre um envio e outro), a aba avisa em vez de
			// derrubar a tela inteira com erro fatal.
			if ( class_exists( 'SV_Seo_Redirects' ) ) {
				SV_Seo_Redirects::render();
			} else {
				echo '<div class="sv-notice sv-notice--erro">O módulo de redirecionamentos ainda não foi enviado para o servidor.</div>';
			}
		} elseif ( '404' === $aba ) {
			if ( class_exists( 'SV_Seo_404' ) ) {
				SV_Seo_404::render();
			} else {
				echo '<div class="sv-notice sv-notice--erro">O módulo de registro de 404 ainda não foi enviado para o servidor.</div>';
			}
		} else {
			self::render_visao( $resumo );
		}

		echo '</div>';
	}

	/**
	 * Cabeçalho da tela.
	 *
	 * @param string $aba    Aba atual.
	 * @param array  $resumo Diagnóstico já calculado.
	 * @return void
	 */
	private static function render_hero( $aba, $resumo ) {
		$falhas = count( $resumo['itens'] );
		?>
		<header class="sv-hero">
			<div class="sv-hero__text">
				<p class="sv-hero__eyebrow">Savitri SEO</p>
				<h1>SEO do site</h1>
				<p>Como o site aparece no Google: títulos, descrições, dados estruturados e indexação.</p>
			</div>
			<div class="sv-hero__meta">
				<span class="sv-pill <?php echo $falhas > 0 ? 'sv-pill--pending' : 'sv-pill--current'; ?>">
					<span class="sv-pill__dot"></span>
					<?php
					printf(
						/* translators: %s: quantidade de conteúdos com pendência */
						esc_html__( '%s para ajustar', 'savitri-seo' ),
						esc_html( number_format_i18n( $falhas ) )
					);
					?>
				</span>
				<span class="sv-pill">
					<span class="sv-pill__dot"></span>
					<?php
					printf(
						/* translators: %s: quantidade de conteúdos */
						esc_html__( '%s conteúdos', 'savitri-seo' ),
						esc_html( number_format_i18n( (int) $resumo['total'] ) )
					);
					?>
				</span>
				<a class="sv-hero__btn<?php echo 'config' === $aba ? ' sv-hero__btn--ghost' : ''; ?>" href="<?php echo esc_url( self::url( array( 'aba' => 'config' ) ) ); ?>">
					<?php esc_html_e( 'Configurações', 'savitri-seo' ); ?>
				</a>
			</div>
		</header>
		<?php
	}

	/**
	 * Aba "Visão geral": nota, indicadores e a lista do que falta.
	 *
	 * @param array $resumo Diagnóstico já calculado.
	 * @return void
	 */
	private static function render_visao( $resumo ) {
		$faixa = self::faixa( (int) $resumo['nota'] );
		$cfg   = SV_Seo_Settings::get();
		?>
		<section class="sv-score sv-score--<?php echo esc_attr( $faixa ); ?>">
			<div class="sv-score__num">
				<span><?php echo esc_html( (string) $resumo['nota'] ); ?></span>
				<small>/100</small>
			</div>
			<div class="sv-score__text">
				<h2><?php echo esc_html( self::titulo_nota( (int) $resumo['nota'] ) ); ?></h2>
				<p>
					<?php
					printf(
						/* translators: 1: conteúdos com pendência, 2: total de conteúdos */
						esc_html__( '%1$s de %2$s conteúdos têm algo a ajustar. A conta é título, descrição e tamanho de cada um.', 'savitri-seo' ),
						esc_html( number_format_i18n( count( $resumo['itens'] ) ) ),
						esc_html( number_format_i18n( (int) $resumo['total'] ) )
					);
					?>
				</p>
			</div>
		</section>

		<ul class="sv-stats">
			<?php
			$cards = array(
				'sem_titulo'   => 'Sem título',
				'sem_desc'     => 'Sem descrição',
				'titulo_longo' => 'Título longo',
				'desc_longa'   => 'Descrição longa',
				'residuo'      => 'Título com "Copy"',
				'noindex'      => 'Fora do Google',
			);

			foreach ( $cards as $chave => $rotulo ) :
				$qtd = (int) $resumo['contagem'][ $chave ];
				?>
				<li class="sv-stat sv-stat--<?php echo esc_attr( $chave ); ?><?php echo 0 === $qtd ? ' is-zero' : ''; ?>">
					<span class="sv-stat__num"><?php echo esc_html( number_format_i18n( $qtd ) ); ?></span>
					<span class="sv-stat__label"><?php echo esc_html( $rotulo ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>

		<div class="sv-grid">
			<section class="sv-card">
				<div class="sv-card__head">
					<div>
						<h2 class="sv-card__title"><?php esc_html_e( 'O que ajustar', 'savitri-seo' ); ?></h2>
						<p class="sv-card__hint"><?php esc_html_e( 'Comece pelo topo: são os conteúdos editados por último.', 'savitri-seo' ); ?></p>
					</div>
				</div>
				<?php if ( empty( $resumo['itens'] ) ) : ?>
					<div class="sv-card__body">
						<p class="sv-empty"><?php esc_html_e( 'Nada pendente. Todo conteúdo tem título e descrição dentro do tamanho.', 'savitri-seo' ); ?></p>
					</div>
				<?php else : ?>
					<table class="sv-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Conteúdo', 'savitri-seo' ); ?></th>
								<th><?php esc_html_e( 'O que falta', 'savitri-seo' ); ?></th>
								<th class="sv-col-actions"><span class="screen-reader-text"><?php esc_html_e( 'Abrir', 'savitri-seo' ); ?></span></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( array_slice( $resumo['itens'], 0, 12 ) as $item ) : ?>
								<tr>
									<td>
										<span class="sv-name"><?php echo esc_html( $item['titulo'] ); ?></span>
										<span class="sv-sub"><?php echo esc_html( 'page' === $item['tipo'] ? 'Página' : 'Post' ); ?></span>
									</td>
									<td>
										<?php foreach ( $item['rotulos'] as $rotulo ) : ?>
											<span class="sv-tag sv-tag--pendente"><?php echo esc_html( $rotulo ); ?></span>
										<?php endforeach; ?>
									</td>
									<td class="sv-col-actions">
										<a class="sv-link" href="<?php echo esc_url( (string) get_edit_post_link( $item['id'] ) ); ?>">
											<?php esc_html_e( 'Abrir', 'savitri-seo' ); ?>
										</a>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
					<?php if ( count( $resumo['itens'] ) > 12 ) : ?>
						<p class="sv-card__foot">
							<?php
							printf(
								/* translators: %s: quantidade restante */
								esc_html__( 'E mais %s conteúdos. Abra a lista de posts ou de páginas para ver todos.', 'savitri-seo' ),
								esc_html( number_format_i18n( count( $resumo['itens'] ) - 12 ) )
							);
							?>
						</p>
					<?php endif; ?>
				<?php endif; ?>
			</section>

			<aside class="sv-side">
				<section class="sv-card">
					<div class="sv-card__head">
						<h2 class="sv-card__title"><?php esc_html_e( 'O que já está ligado', 'savitri-seo' ); ?></h2>
					</div>
					<div class="sv-card__body">
						<ul class="sv-checks">
							<?php
							$ligados = array(
								'og_enabled'         => 'Open Graph e Twitter Card',
								'sitemap_enabled'    => 'Sitemap XML',
								'llms_enabled'       => 'llms.txt para ferramentas de IA',
								'noindex_attachment' => 'Anexos fora do Google',
								'noindex_author'     => 'Arquivos de autor fora do Google',
								'noindex_date'       => 'Arquivos de data fora do Google',
								'noindex_search'     => 'Busca interna fora do Google',
							);

							foreach ( $ligados as $chave => $rotulo ) :
								$ligado = ! empty( $cfg[ $chave ] );
								?>
								<li class="sv-check<?php echo $ligado ? ' is-on' : ' is-off'; ?>">
									<span class="sv-check__mark" aria-hidden="true"></span>
									<?php echo esc_html( $rotulo ); ?>
								</li>
							<?php endforeach; ?>
						</ul>
						<p class="sv-help">
							<?php esc_html_e( 'Conteúdo novo nasce indexável. Só fica fora do Google se você marcar no editor.', 'savitri-seo' ); ?>
						</p>
					</div>
				</section>

				<section class="sv-card">
					<div class="sv-card__head">
						<h2 class="sv-card__title"><?php esc_html_e( 'Atalhos', 'savitri-seo' ); ?></h2>
					</div>
					<div class="sv-card__body">
						<p><a class="sv-link" href="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>">Posts</a></p>
						<p><a class="sv-link" href="<?php echo esc_url( admin_url( 'edit.php?post_type=page' ) ); ?>">Páginas</a></p>
						<p><a class="sv-link" href="<?php echo esc_url( self::url( array( 'aba' => 'config' ) ) ); ?>">Configurações de SEO</a></p>
					</div>
				</section>
			</aside>
		</div>
		<?php
	}

	/**
	 * Aba "Análise por página": a nota de cada conteúdo e o que fazer.
	 *
	 * A ordenação é por nota, do pior para o melhor: a tela é uma fila de
	 * trabalho, não um relatório de vaidade. Conteúdo em noindex fica no fim,
	 * porque tirá-lo do Google foi decisão, não descuido.
	 *
	 * @return void
	 */
	private static function render_analise() {
		$posts = self::conteudos();

		$linhas = array();

		foreach ( $posts as $post ) {
			$analise = SV_Seo_Analysis::analisar( $post );

			$linhas[] = array(
				'post'    => $post,
				'id'      => (int) $post->ID,
				'titulo'  => (string) $post->post_title,
				'tipo'    => (string) $post->post_type,
				'nota'    => (int) $analise['nota'],
				'faltas'  => $analise['faltas'],
				'leitura' => $analise['legibilidade'],
				'noindex' => (bool) $analise['noindex'],
			);
		}

		usort(
			$linhas,
			function ( $a, $b ) {
				if ( $a['noindex'] !== $b['noindex'] ) {
					return $a['noindex'] ? 1 : -1;
				}

				return $a['nota'] <=> $b['nota'];
			}
		);

		$soma  = 0;
		$media = 0;

		foreach ( $linhas as $linha ) {
			$soma += $linha['nota'];
		}

		if ( ! empty( $linhas ) ) {
			$media = (int) round( $soma / count( $linhas ) );
		}
		?>
		<section class="sv-score sv-score--<?php echo esc_attr( SV_Seo_Analysis::faixa( $media ) ); ?>">
			<div class="sv-score__num">
				<span><?php echo esc_html( (string) $media ); ?></span>
				<small>/100</small>
			</div>
			<div class="sv-score__text">
				<h2><?php echo esc_html( 'Média das ' . number_format_i18n( count( $linhas ) ) . ' páginas' ); ?></h2>
				<p><?php esc_html_e( 'A nota olha título, descrição, tamanho do texto e facilidade de leitura. Comece pela primeira da lista: é a que mais precisa.', 'savitri-seo' ); ?></p>
			</div>
		</section>

		<section class="sv-card" style="margin-top:18px">
			<div class="sv-card__head">
				<div>
					<h2 class="sv-card__title"><?php esc_html_e( 'Página por página', 'savitri-seo' ); ?></h2>
					<p class="sv-card__hint"><?php esc_html_e( 'Da pior nota para a melhor. O que fazer está escrito ao lado de cada uma.', 'savitri-seo' ); ?></p>
				</div>
			</div>
			<?php if ( empty( $linhas ) ) : ?>
				<div class="sv-card__body">
					<p class="sv-empty"><?php esc_html_e( 'Nenhum conteúdo publicado ainda.', 'savitri-seo' ); ?></p>
				</div>
			<?php else : ?>
				<table class="sv-table sv-table--analise">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Conteúdo', 'savitri-seo' ); ?></th>
							<th class="sv-col-nota"><?php esc_html_e( 'Nota', 'savitri-seo' ); ?></th>
							<th><?php esc_html_e( 'O que fazer', 'savitri-seo' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $linhas as $linha ) : ?>
							<tr>
								<td>
									<span class="sv-name"><?php echo esc_html( $linha['titulo'] ); ?></span>
									<span class="sv-sub">
										<?php echo esc_html( 'page' === $linha['tipo'] ? 'Página' : 'Post' ); ?>
										<?php if ( $linha['noindex'] ) : ?>
											· <?php esc_html_e( 'fora do Google', 'savitri-seo' ); ?>
										<?php endif; ?>
									</span>
								</td>
								<td class="sv-col-nota">
									<span class="sv-nota sv-nota--<?php echo esc_attr( SV_Seo_Analysis::faixa( $linha['nota'] ) ); ?>">
										<?php echo esc_html( (string) $linha['nota'] ); ?>
									</span>
								</td>
								<td>
									<?php if ( empty( $linha['faltas'] ) ) : ?>
										<span class="sv-tag sv-tag--ok"><?php esc_html_e( 'Nada a ajustar', 'savitri-seo' ); ?></span>
									<?php else : ?>
										<ul class="sv-faltas">
											<?php foreach ( $linha['faltas'] as $falta ) : ?>
												<li><?php echo esc_html( $falta ); ?></li>
											<?php endforeach; ?>
										</ul>
									<?php endif; ?>
								</td>
								<td class="sv-col-actions">
									<a class="sv-link" href="<?php echo esc_url( (string) get_edit_post_link( $linha['id'] ) ); ?>">
										<?php esc_html_e( 'Abrir', 'savitri-seo' ); ?>
									</a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</section>
		<?php
	}

	/**
	 * Frase que acompanha a nota.
	 *
	 * @param int $nota Nota de 0 a 100.
	 * @return string
	 */
	public static function titulo_nota( $nota ) {
		if ( $nota >= 80 ) {
			return 'O site está bem configurado';
		}

		if ( $nota >= 50 ) {
			return 'Falta pouco para o site ficar redondo';
		}

		return 'Há bastante coisa para ajustar';
	}

	/**
	 * Aba "Configurações": templates, indexação e dados da empresa.
	 *
	 * O formulário posta em options.php; quem salva é a Settings API, com o
	 * nonce e a permissão do próprio WordPress.
	 *
	 * @return void
	 */
	private static function render_config() {
		$cfg = SV_Seo_Settings::get();
		$org = SV_Seo_Settings::org();
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" class="sv-form">
			<?php settings_fields( 'sv_seo_settings_group' ); ?>

			<div class="sv-grid">
				<div class="sv-main">
					<section class="sv-card">
						<div class="sv-card__head">
							<div>
								<h2 class="sv-card__title"><?php esc_html_e( 'Título e descrição', 'savitri-seo' ); ?></h2>
								<p class="sv-card__hint"><?php esc_html_e( 'Valem para os conteúdos que não têm valor próprio no editor.', 'savitri-seo' ); ?></p>
							</div>
						</div>
						<div class="sv-card__body">
							<?php
							self::campo( 'post_title_tpl', 'Título dos posts', $cfg['post_title_tpl'], '%titulo% | %site%', 'Variáveis: %titulo%, %site%, %ano%.' );
							self::campo( 'page_title_tpl', 'Título das páginas', $cfg['page_title_tpl'], '%titulo% | %site%', 'Variáveis: %titulo%, %site%, %ano%.' );
							self::campo( 'post_desc_tpl', 'Descrição dos posts', $cfg['post_desc_tpl'], '%resumo%', 'Variáveis: %titulo%, %resumo%.' );
							self::campo( 'page_desc_tpl', 'Descrição das páginas', $cfg['page_desc_tpl'], '%resumo%', 'Variáveis: %titulo%, %resumo%.' );
							?>
						</div>
					</section>

					<section class="sv-card">
						<div class="sv-card__head">
							<div>
								<h2 class="sv-card__title"><?php esc_html_e( 'Dados da empresa', 'savitri-seo' ); ?></h2>
								<p class="sv-card__hint"><?php esc_html_e( 'Alimentam os dados estruturados que o Google lê.', 'savitri-seo' ); ?></p>
							</div>
						</div>
						<div class="sv-card__body">
							<?php
							self::campo_org( 'name', 'Nome', $org['name'], 'Savitri Business Consulting' );
							self::campo_org( 'legal', 'Razão social', $org['legal'], 'Opcional' );
							self::campo_org( 'logo', 'Logo (URL)', $org['logo'], 'https://savitribc.com.br/logo.png' );
							self::campo_org( 'phone', 'Telefone', $org['phone'], '+55 41 98492-9954' );
							self::campo_org( 'email', 'E-mail', $org['email'], 'contato@savitribc.com.br' );
							self::campo_org( 'instagram', 'Instagram (URL)', $org['instagram'], 'https://instagram.com/savitribusinessconsulting' );
							self::campo_org( 'linkedin', 'LinkedIn (URL)', $org['linkedin'], 'https://linkedin.com/company/exemplo' );
							self::campo_org( 'whatsapp', 'WhatsApp (URL)', $org['whatsapp'], 'https://wa.me/5541984929954' );
							self::campo_org( 'area', 'Área de atuação', $org['area'], 'Brasil' );
							self::campo_org( 'founding', 'Ano de fundação', $org['founding'], '2010' );
							?>
						</div>
					</section>
				</div>

				<aside class="sv-side">
					<section class="sv-card">
						<div class="sv-card__head">
							<div>
								<h2 class="sv-card__title"><?php esc_html_e( 'Indexação', 'savitri-seo' ); ?></h2>
								<p class="sv-card__hint"><?php esc_html_e( 'Desmarcar tira do Google. Conteúdo continua indexado por padrão.', 'savitri-seo' ); ?></p>
							</div>
						</div>
						<div class="sv-card__body">
							<?php
							self::toggle( 'og_enabled', 'Open Graph', ! empty( $cfg['og_enabled'] ) );
							self::toggle( 'twitter_enabled', 'Twitter Card', ! empty( $cfg['twitter_enabled'] ) );
							self::toggle( 'sitemap_enabled', 'Sitemap XML', ! empty( $cfg['sitemap_enabled'] ) );
							self::toggle( 'llms_enabled', 'llms.txt', ! empty( $cfg['llms_enabled'] ) );
							self::toggle( 'noindex_author', 'Arquivos de autor fora do Google', ! empty( $cfg['noindex_author'] ) );
							self::toggle( 'noindex_date', 'Arquivos de data fora do Google', ! empty( $cfg['noindex_date'] ) );
							self::toggle( 'noindex_search', 'Busca interna fora do Google', ! empty( $cfg['noindex_search'] ) );
							self::toggle( 'noindex_attachment', 'Anexos fora do Google', ! empty( $cfg['noindex_attachment'] ) );
							?>
							<p class="sv-help">
								<?php esc_html_e( 'O WordPress mostra a página de anexo de cada imagem; com isso fora do Google, só a imagem que aparece no post é indexada.', 'savitri-seo' ); ?>
							</p>
						</div>
					</section>

					<section class="sv-card">
						<div class="sv-card__head">
							<h2 class="sv-card__title"><?php esc_html_e( 'Análise', 'savitri-seo' ); ?></h2>
						</div>
						<div class="sv-card__body">
							<p class="sv-field">
								<label for="sv-readability"><?php esc_html_e( 'Nota mínima de legibilidade', 'savitri-seo' ); ?></label>
								<input type="number" id="sv-readability" name="<?php echo esc_attr( SV_Seo_Settings::OPTION ); ?>[readability_min]" min="0" max="100" step="1" value="<?php echo esc_attr( (string) $cfg['readability_min'] ); ?>" />
								<span class="sv-hint"><?php esc_html_e( 'Abaixo disso, o conteúdo é sinalizado como difícil de ler.', 'savitri-seo' ); ?></span>
							</p>
						</div>
					</section>
				</aside>
			</div>

			<p class="sv-submit">
				<button type="submit" class="sv-btn"><?php esc_html_e( 'Salvar configurações', 'savitri-seo' ); ?></button>
			</p>
		</form>
		<?php
	}

	/**
	 * Um campo de template.
	 *
	 * @param string $chave   Chave da option.
	 * @param string $rotulo  Rótulo.
	 * @param string $valor   Valor atual.
	 * @param string $exemplo Exemplo no placeholder.
	 * @param string $dica    Texto de ajuda.
	 * @return void
	 */
	private static function campo( $chave, $rotulo, $valor, $exemplo, $dica ) {
		printf(
			'<p class="sv-field"><label for="sv-%1$s">%2$s</label>'
			. '<input type="text" id="sv-%1$s" name="%3$s[%1$s]" value="%4$s" placeholder="%5$s" class="widefat" />'
			. '<span class="sv-hint">%6$s</span></p>',
			esc_attr( $chave ),
			esc_html( $rotulo ),
			esc_attr( SV_Seo_Settings::OPTION ),
			esc_attr( (string) $valor ),
			esc_attr( $exemplo ),
			esc_html( $dica )
		);
	}

	/**
	 * Um campo dos dados da empresa.
	 *
	 * @param string $chave   Chave da option.
	 * @param string $rotulo  Rótulo.
	 * @param string $valor   Valor atual.
	 * @param string $exemplo Exemplo no placeholder.
	 * @return void
	 */
	private static function campo_org( $chave, $rotulo, $valor, $exemplo ) {
		printf(
			'<p class="sv-field"><label for="sv-org-%1$s">%2$s</label>'
			. '<input type="text" id="sv-org-%1$s" name="%3$s[%1$s]" value="%4$s" placeholder="%5$s" class="widefat" /></p>',
			esc_attr( $chave ),
			esc_html( $rotulo ),
			esc_attr( SV_Seo_Settings::ORG ),
			esc_attr( (string) $valor ),
			esc_attr( $exemplo )
		);
	}

	/**
	 * Uma caixa de marcar.
	 *
	 * O WordPress só envia a chave quando a caixa está marcada; por isso o
	 * campo escondido com 0, que é o que permite desligar.
	 *
	 * @param string $chave  Chave da option.
	 * @param string $rotulo Rótulo.
	 * @param bool   $ligado Estado atual.
	 * @return void
	 */
	private static function toggle( $chave, $rotulo, $ligado ) {
		printf(
			'<p class="sv-toggle"><label for="sv-%1$s">'
			. '<input type="hidden" name="%2$s[%1$s]" value="0" />'
			. '<input type="checkbox" id="sv-%1$s" name="%2$s[%1$s]" value="1"%3$s />'
			. '<span>%4$s</span></label></p>',
			esc_attr( $chave ),
			esc_attr( SV_Seo_Settings::OPTION ),
			$ligado ? ' checked="checked"' : '',
			esc_html( $rotulo )
		);
	}
}
