<?php
/**
 * Metadados por post e página.
 *
 * Um campo por informação, todos com o mesmo prefixo. A leitura sempre cai
 * para vazio quando não há nada gravado, e vazio significa "usa o padrão" —
 * assim o plugin nunca impõe valor a conteúdo que ninguém configurou.
 *
 * @package Savitri_Seo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Campos de SEO de cada conteúdo.
 */
class SV_Seo_Meta {

	/** Campos aceitos, com o tipo de sanitização de cada um. */
	const CAMPOS = array(
		'title'     => 'texto',
		'desc'      => 'textarea',
		'focus'     => 'texto',
		'robots'    => 'robots',
		'canonical' => 'url',
		'og_image'  => 'inteiro',
	);

	/**
	 * Registra os hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'registrar_metabox' ) );
		add_action( 'save_post', array( __CLASS__, 'salvar' ), 10, 2 );
	}

	/**
	 * Nome completo da meta no banco.
	 *
	 * @param string $campo Campo curto.
	 * @return string
	 */
	public static function chave( $campo ) {
		return SV_SEO_META_PREFIX . $campo;
	}

	/**
	 * Lê um campo de um post.
	 *
	 * @param int    $post_id ID do post.
	 * @param string $campo   Campo curto.
	 * @return mixed Valor cru, ou vazio.
	 */
	public static function get( $post_id, $campo ) {
		if ( ! isset( self::CAMPOS[ $campo ] ) ) {
			return '';
		}

		$valor = get_post_meta( (int) $post_id, self::chave( $campo ), true );

		return ( '' === $valor || null === $valor ) ? '' : $valor;
	}

	/**
	 * Grava um campo de um post.
	 *
	 * @param int    $post_id ID do post.
	 * @param string $campo   Campo curto.
	 * @param mixed  $valor   Valor cru.
	 * @return void
	 */
	public static function set( $post_id, $campo, $valor ) {
		if ( ! isset( self::CAMPOS[ $campo ] ) ) {
			return;
		}

		$limpo = self::sanitizar( $campo, $valor );

		if ( '' === $limpo ) {
			delete_post_meta( (int) $post_id, self::chave( $campo ) );
			return;
		}

		update_post_meta( (int) $post_id, self::chave( $campo ), $limpo );
	}

	/**
	 * Sanitiza um valor conforme o tipo do campo.
	 *
	 * @param string $campo Campo curto.
	 * @param mixed  $valor Valor cru.
	 * @return mixed Valor limpo.
	 */
	public static function sanitizar( $campo, $valor ) {
		$tipo = isset( self::CAMPOS[ $campo ] ) ? self::CAMPOS[ $campo ] : 'texto';

		switch ( $tipo ) {
			case 'textarea':
				return trim( wp_strip_all_tags( (string) $valor ) );
			case 'url':
				return esc_url_raw( trim( (string) $valor ) );
			case 'inteiro':
				$n = (int) $valor;
				return $n > 0 ? $n : '';
			case 'robots':
				$valor = (string) $valor;
				return in_array( $valor, array( 'index', 'noindex' ), true ) ? $valor : '';
			case 'texto':
			default:
				return trim( sanitize_text_field( (string) $valor ) );
		}
	}

	/**
	 * Decide se um conteúdo está marcado como noindex.
	 *
	 * Ausente quer dizer indexar — o padrão do site é aparecer.
	 *
	 * @param int $post_id ID do post.
	 * @return bool
	 */
	public static function is_noindex( $post_id ) {
		return 'noindex' === self::get( $post_id, 'robots' );
	}

	/**
	 * Registra o metabox no editor.
	 *
	 * Fica no contexto "normal" e no topo: no Elementor o editor cobre a
	 * tela, e um metabox na coluna lateral pode ficar escondido.
	 *
	 * @return void
	 */
	public static function registrar_metabox() {
		$tipos = get_post_types( array( 'public' => true ), 'names' );

		foreach ( $tipos as $tipo ) {
			if ( 'attachment' === $tipo ) {
				continue;
			}

			add_meta_box(
				'sv-seo-metabox',
				__( 'Savitri SEO', 'savitri-seo' ),
				array( __CLASS__, 'render_metabox' ),
				$tipo,
				'normal',
				'high'
			);
		}
	}

	/**
	 * Desenha o metabox.
	 *
	 * @param WP_Post $post Post em edição.
	 * @return void
	 */
	public static function render_metabox( $post ) {
		wp_nonce_field( 'sv_seo_save_' . $post->ID, 'sv_seo_nonce' );

		$title     = self::get( $post->ID, 'title' );
		$desc      = self::get( $post->ID, 'desc' );
		$focus     = self::get( $post->ID, 'focus' );
		$robots    = self::get( $post->ID, 'robots' );
		$canonical = self::get( $post->ID, 'canonical' );

		$cfg   = SV_Seo_Settings::get();
		$dica  = ( 'page' === $post->post_type ) ? $cfg['page_title_tpl'] : $cfg['post_title_tpl'];
		$ddesc = ( 'page' === $post->post_type ) ? $cfg['page_desc_tpl'] : $cfg['post_desc_tpl'];

		// O miss mostra o que apareceria se o campo ficasse vazio.
		$prev_title = '' !== $title ? $title : SV_Seo_Head::montar_titulo( $post, $dica );
		$prev_desc  = '' !== $desc ? $desc : SV_Seo_Head::montar_descricao( $post, $ddesc );

		echo '<div class="sv-seo-mb">';

		echo '<p class="sv-seo-mb__row"><label for="sv-seo-title"><strong>' . esc_html__( 'Título no Google', 'savitri-seo' ) . '</strong></label>';
		echo '<input type="text" id="sv-seo-title" name="sv_seo_title" class="widefat" value="' . esc_attr( $title ) . '" placeholder="' . esc_attr( $prev_title ) . '" />';
		echo '<span class="sv-seo-mb__hint">' . esc_html( self::contador( mb_strlen( $prev_title ), 60 ) ) . '</span></p>';

		echo '<p class="sv-seo-mb__row"><label for="sv-seo-desc"><strong>' . esc_html__( 'Descrição', 'savitri-seo' ) . '</strong></label>';
		echo '<textarea id="sv-seo-desc" name="sv_seo_desc" class="widefat" rows="3" placeholder="' . esc_attr( mb_substr( $prev_desc, 0, 300 ) ) . '">' . esc_textarea( $desc ) . '</textarea>';
		echo '<span class="sv-seo-mb__hint">' . esc_html( self::contador( mb_strlen( $prev_desc ), 155 ) ) . '</span></p>';

		// Prévia do resultado, para não publicar no escuro.
		echo '<div class="sv-seo-prev" aria-hidden="true">';
		echo '<div class="sv-seo-prev__url">' . esc_html( self::url_bonita( $post ) ) . '</div>';
		echo '<div class="sv-seo-prev__title">' . esc_html( $prev_title ) . '</div>';
		echo '<div class="sv-seo-prev__desc">' . esc_html( mb_substr( $prev_desc, 0, 155 ) ) . '</div>';
		echo '</div>';

		echo '<p class="sv-seo-mb__row"><label for="sv-seo-focus"><strong>' . esc_html__( 'Palavra-chave principal', 'savitri-seo' ) . '</strong></label>';
		echo '<input type="text" id="sv-seo-focus" name="sv_seo_focus" class="widefat" value="' . esc_attr( $focus ) . '" />';
		echo '<span class="sv-seo-mb__hint">' . esc_html__( 'O termo que alguém digitaria no Google para chegar nesta página.', 'savitri-seo' ) . '</span></p>';

		echo '<p class="sv-seo-mb__row"><label for="sv-seo-robots"><strong>' . esc_html__( 'Indexação', 'savitri-seo' ) . '</strong></label>';
		echo '<select id="sv-seo-robots" name="sv_seo_robots">';
		echo '<option value=""' . selected( '', $robots, false ) . '>' . esc_html__( 'Padrão (indexar)', 'savitri-seo' ) . '</option>';
		echo '<option value="index"' . selected( 'index', $robots, false ) . '>' . esc_html__( 'Indexar', 'savitri-seo' ) . '</option>';
		echo '<option value="noindex"' . selected( 'noindex', $robots, false ) . '>' . esc_html__( 'Não indexar (noindex)', 'savitri-seo' ) . '</option>';
		echo '</select></p>';

		echo '<p class="sv-seo-mb__row"><label for="sv-seo-canonical"><strong>' . esc_html__( 'URL canônica', 'savitri-seo' ) . '</strong></label>';
		echo '<input type="url" id="sv-seo-canonical" name="sv_seo_canonical" class="widefat" value="' . esc_attr( $canonical ) . '" placeholder="' . esc_attr( get_permalink( $post ) ) . '" />';
		echo '<span class="sv-seo-mb__hint">' . esc_html__( 'Deixe vazio. Só preencha se este conteúdo tiver uma versão principal em outro endereço.', 'savitri-seo' ) . '</span></p>';

		self::render_analise( $post );

		echo '</div>';
	}

	/**
	 * Nota do conteúdo, com o que falta escrito em português.
	 *
	 * Fica no fim do metabox, depois dos campos: é o resumo do que os campos
	 * acima precisam ter. Sem a nota, o Anderson só descobre o problema
	 * quando a página não aparece no Google.
	 *
	 * @param WP_Post $post Post em edição.
	 * @return void
	 */
	public static function render_analise( $post ) {
		if ( ! class_exists( 'SV_Seo_Analysis' ) ) {
			return;
		}

		$analise = SV_Seo_Analysis::analisar( $post );
		$nota    = (int) $analise['nota'];
		$faixa   = SV_Seo_Analysis::faixa( $nota );

		echo '<div class="sv-seo-nota sv-seo-nota--' . esc_attr( $faixa ) . '">';

		echo '<div class="sv-seo-nota__head">';
		echo '<span class="sv-seo-nota__num">' . esc_html( (string) $nota ) . '<small>/100</small></span>';
		echo '<div class="sv-seo-nota__text">';
		echo '<strong>' . esc_html( SV_Seo_Analysis::titulo_nota( $nota ) ) . '</strong>';

		$leitura = $analise['legibilidade'];

		if ( $leitura['palavras'] >= SV_Seo_Analysis::PALAVRAS_LEGIBILIDADE ) {
			echo '<span class="sv-seo-nota__sub">';
			printf(
				/* translators: 1: índice, 2: faixa da leitura, 3: palavras por frase */
				esc_html__( 'Leitura %1$s (%2$s), %3$s palavras por frase.', 'savitri-seo' ),
				esc_html( SV_Seo_Analysis::numero( $leitura['indice'] ) ),
				esc_html( SV_Seo_Analysis::rotulo_leitura( $leitura['faixa'] ) ),
				esc_html( SV_Seo_Analysis::numero( $leitura['asl'] ) )
			);
			echo '</span>';
		} else {
			echo '<span class="sv-seo-nota__sub">' . esc_html__( 'Texto curto: a leitura não é medida com segurança.', 'savitri-seo' ) . '</span>';
		}

		echo '</div></div>';

		if ( ! empty( $analise['faltas'] ) ) {
			echo '<ul class="sv-seo-nota__list">';

			foreach ( $analise['faltas'] as $falta ) {
				echo '<li>' . esc_html( $falta ) . '</li>';
			}

			echo '</ul>';
		}

		if ( ! empty( $analise['avisos'] ) ) {
			echo '<ul class="sv-seo-nota__list sv-seo-nota__list--aviso">';

			foreach ( $analise['avisos'] as $aviso ) {
				echo '<li>' . esc_html( $aviso ) . '</li>';
			}

			echo '</ul>';
		}

		echo '</div>';
	}

	/**
	 * Texto do contador de caracteres.
	 *
	 * @param int $atual  Quantidade atual.
	 * @param int $limite Limite recomendado.
	 * @return string
	 */
	private static function contador( $atual, $limite ) {
		/* translators: 1: caracteres usados, 2: limite recomendado */
		return sprintf( __( '%1$d caracteres (recomendado até %2$d)', 'savitri-seo' ), (int) $atual, (int) $limite );
	}

	/**
	 * Endereço mostrado na prévia, encurtado como o Google faz.
	 *
	 * @param WP_Post $post Post em edição.
	 * @return string
	 */
	private static function url_bonita( $post ) {
		$url   = (string) get_permalink( $post );
		$parte = wp_parse_url( $url );

		$host = isset( $parte['host'] ) ? $parte['host'] : '';
		$path = isset( $parte['path'] ) ? $parte['path'] : '/';

		return $host . ' › ' . trim( str_replace( '/', ' › ', trim( $path, '/' ) ) );
	}

	/**
	 * Salva os campos ao gravar o post.
	 *
	 * @param int     $post_id ID do post.
	 * @param WP_Post $post    Objeto do post.
	 * @return void
	 */
	public static function salvar( $post_id, $post ) {
		// Salvamento automático não tem os campos do formulário.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! isset( $_POST['sv_seo_nonce'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['sv_seo_nonce'] ) );

		if ( ! wp_verify_nonce( $nonce, 'sv_seo_save_' . $post_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		foreach ( array( 'title', 'desc', 'focus', 'robots', 'canonical' ) as $campo ) {
			$enviado = isset( $_POST[ 'sv_seo_' . $campo ] ) ? wp_unslash( $_POST[ 'sv_seo_' . $campo ] ) : '';
			self::set( $post_id, $campo, $enviado );
		}

		// Sem isso a página continua servindo as metas antigas pelo cache.
		if ( function_exists( 'do_action' ) ) {
			do_action( 'litespeed_purge_post', $post_id );
		}

		unset( $post );
	}
}
