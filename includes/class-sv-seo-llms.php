<?php
/**
 * llms.txt gerado pelo plugin.
 *
 * Segue a proposta de llmstxt.org: um `# Nome`, um `>` com o resumo, e
 * seções `##` com listas `- [título](url): descrição`. O arquivo é gerado a
 * partir da mesma lista do sitemap, então todo link dele existe e é
 * indexável — link morto é o defeito que veio corrigir.
 *
 * Detalhe que decidiu o desenho: o WordPress não ganha de arquivo físico. Se
 * existir um `llms.txt` na raiz do site, o Apache o serve e esta rota nunca
 * roda. Por isso o módulo detecta o arquivo e oferece assumir o controle
 * (renomeando o antigo para backup, sem apagar nada).
 *
 * @package Savitri_Seo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Gera e serve o /llms.txt.
 */
class SV_Seo_Llms {

	/** Caminho relativo do arquivo. */
	const SLUG = 'llms.txt';

	/** Nome da query var que marca a rota. */
	const VAR_QUERY = 'sv_seo_llms';

	/** Sufixo dado ao arquivo físico que sai de cena. */
	const SUFIXO_BACKUP = '.bak-savitri';

	/** Quantos caracteres cabem na descrição de cada link. */
	const DESC_MAX = 160;

	/** Action que renomeia o arquivo físico. */
	const ACAO_ASSUMIR = 'sv_seo_llms_assumir';

	/**
	 * Registra os hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'registrar_rota' ) );
		add_action( 'template_redirect', array( __CLASS__, 'servir' ), 1 );
		add_action( 'admin_post_' . self::ACAO_ASSUMIR, array( __CLASS__, 'tratar_assumir' ) );
		add_action( 'save_post', array( __CLASS__, 'purgar' ), 20 );
	}

	/**
	 * Diz se o llms.txt está ligado na configuração.
	 *
	 * Nasce ligado: um arquivo de contexto não tira nada de ninguém.
	 *
	 * @return bool
	 */
	public static function ligado() {
		$cfg = SV_Seo_Settings::get();

		return ! empty( $cfg['llms_enabled'] );
	}

	/**
	 * Cria a regra de rewrite da rota.
	 *
	 * @return void
	 */
	public static function registrar_rota() {
		add_rewrite_rule( '^' . preg_quote( self::SLUG, '/' ) . '$', 'index.php?' . self::VAR_QUERY . '=1', 'top' );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
	}

	/**
	 * Autoriza a query var.
	 *
	 * @param array $vars Vars existentes.
	 * @return array
	 */
	public static function query_vars( $vars ) {
		$vars[] = self::VAR_QUERY;

		return $vars;
	}

	/**
	 * URL pública do arquivo.
	 *
	 * @return string
	 */
	public static function url() {
		return home_url( '/' . self::SLUG );
	}

	/**
	 * Caminho do arquivo físico que ganharia da rota.
	 *
	 * @return string Vazio quando não existe arquivo no caminho.
	 */
	public static function arquivo_fisico() {
		$caminho = ABSPATH . self::SLUG;

		return file_exists( $caminho ) ? $caminho : '';
	}

	/**
	 * Diz se a requisição atual pede o arquivo.
	 *
	 * Duas portas, como no sitemap: a query var (rota de rewrite, o caminho
	 * normal) e o caminho cru da URL. A segunda existe porque a regra de
	 * rewrite só vale depois de um flush, e atualizar arquivo por cima não
	 * dispara a ativação.
	 *
	 * @return bool
	 */
	public static function requisicao() {
		if ( get_query_var( self::VAR_QUERY ) ) {
			return true;
		}

		$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
		$uri = (string) wp_parse_url( $uri, PHP_URL_PATH );

		return (bool) preg_match( '#/' . preg_quote( self::SLUG, '#' ) . '$#', $uri );
	}

	/**
	 * Responde a rota com o texto.
	 *
	 * @return void
	 */
	public static function servir() {
		if ( ! self::requisicao() ) {
			return;
		}

		if ( ! self::ligado() ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			return;
		}

		$texto = self::conteudo();

		status_header( 200 );
		header( 'Content-Type: text/plain; charset=UTF-8' );
		header( 'X-Robots-Tag: noindex, follow', true );
		header( 'Content-Length: ' . strlen( $texto ), true );

		echo $texto; // phpcs:ignore WordPress.Security.EscapeOutput -- texto já limpo.
		exit;
	}

	/**
	 * Título que vai no link.
	 *
	 * Usa o título de SEO quando existe, senão o do conteúdo — o mesmo que
	 * aparece no resultado do Google, para o agente ver o nome que o site usa.
	 *
	 * @param WP_Post $post Conteúdo.
	 * @return string
	 */
	public static function titulo( $post ) {
		$salvo = trim( (string) SV_Seo_Meta::get( $post->ID, 'title' ) );
		$titulo = '' !== $salvo ? $salvo : trim( wp_strip_all_tags( (string) $post->post_title ) );

		return self::limpar( $titulo );
	}

	/**
	 * Descrição curta do conteúdo.
	 *
	 * Vazia quando o conteúdo não tem texto aproveitável: melhor um link sem
	 * descrição do que uma frase inventada.
	 *
	 * @param WP_Post $post Conteúdo.
	 * @return string
	 */
	public static function descricao( $post ) {
		$desc = trim( (string) SV_Seo_Meta::get( $post->ID, 'desc' ) );

		if ( '' === $desc ) {
			$desc = SV_Seo_Head::resumo( $post );
		}

		$desc = self::limpar( $desc );

		if ( mb_strlen( $desc ) > self::DESC_MAX ) {
			$desc = SV_Seo_Head::limitar( $desc, self::DESC_MAX );
		}

		return $desc;
	}

	/**
	 * Deixa o texto seguro dentro de um link markdown.
	 *
	 * Colchete no título fecharia o link no meio; quebra de linha partiria a
	 * linha da lista em duas.
	 *
	 * @param string $texto Texto cru.
	 * @return string
	 */
	public static function limpar( $texto ) {
		$texto = (string) $texto;
		$texto = html_entity_decode( $texto, ENT_QUOTES, 'UTF-8' );
		$texto = str_replace( array( "\r\n", "\r", "\n" ), ' ', $texto );
		$texto = str_replace( array( '[', ']' ), array( '\[', '\]' ), $texto );
		$texto = preg_replace( '/\s+/u', ' ', $texto );

		return trim( (string) $texto );
	}

	/**
	 * Linhas de uma seção, a partir dos conteúdos.
	 *
	 * @param array $posts Lista de conteúdos.
	 * @return array
	 */
	public static function linhas( array $posts ) {
		$linhas = array();

		foreach ( $posts as $post ) {
			if ( ! $post instanceof WP_Post ) {
				continue;
			}

			$titulo = self::titulo( $post );
			$link   = (string) get_permalink( $post );

			if ( '' === $titulo || '' === $link ) {
				continue;
			}

			$desc  = self::descricao( $post );
			$linha = '- [' . $titulo . '](' . $link . ')';

			if ( '' !== $desc ) {
				$linha .= ': ' . $desc;
			}

			$linhas[] = $linha;
		}

		return $linhas;
	}

	/**
	 * Monta o texto inteiro.
	 *
	 * @return string
	 */
	public static function conteudo() {
		$org  = SV_Seo_Settings::org();
		$nome = '' !== trim( (string) $org['name'] ) ? trim( (string) $org['name'] ) : get_bloginfo( 'name' );

		// A descrição do site vem gravada com entidade HTML (`M&amp;A`); sem
		// decodificar, o texto publicado mostra o `amp;` para quem lê.
		$desc = html_entity_decode( (string) get_bloginfo( 'description' ), ENT_QUOTES, 'UTF-8' );

		$posts = self::conteudos( 'post' );
		$paginas = self::conteudos( 'page' );

		$linhas   = array();
		$linhas[] = '# ' . self::limpar( $nome );

		if ( '' !== trim( $desc ) ) {
			$linhas[] = '';
			$linhas[] = '> ' . self::limpar( $desc );
		}

		$linhas[] = '';

		if ( $posts ) {
			$linhas[] = '## Posts';
			$linhas[] = '';

			foreach ( $posts as $l ) {
				$linhas[] = $l;
			}

			$linhas[] = '';
		}

		if ( $paginas ) {
			$linhas[] = '## Páginas';
			$linhas[] = '';

			foreach ( $paginas as $l ) {
				$linhas[] = $l;
			}

			$linhas[] = '';
		}

		// "Optional" é a seção que a proposta define como dispensável quando o
		// contexto é curto — por isso ela vem por último e não carrega conteúdo
		// que só exista ali.
		$opcionais = array();

		if ( SV_Seo_Sitemap::ligado() ) {
			$opcionais[] = '- [Sitemap](' . SV_Seo_Sitemap::url() . '): lista completa e atualizada das páginas indexáveis.';
		}

		$blog = get_option( 'page_for_posts' );

		if ( $blog ) {
			$link = get_permalink( (int) $blog );

			if ( $link ) {
				$opcionais[] = '- [Blog](' . $link . '): todos os artigos em ordem de publicação.';
			}
		}

		if ( $opcionais ) {
			$linhas[] = '## Optional';
			$linhas[] = '';

			foreach ( $opcionais as $l ) {
				$linhas[] = $l;
			}

			$linhas[] = '';
		}

		/**
		 * Permite ajustar o llms.txt gerado.
		 *
		 * @param string $texto Conteúdo pronto.
		 */
		return (string) apply_filters( 'sv_seo_llms_conteudo', implode( "\n", $linhas ) . "\n" );
	}

	/**
	 * Conteúdos de um tipo que entram na lista.
	 *
	 * Mesma regra do sitemap: publicado, fora o marcado noindex. Assim todo
	 * link do llms.txt aponta para uma URL que existe e é indexável.
	 *
	 * @param string $tipo post ou page.
	 * @return array
	 */
	public static function conteudos( $tipo ) {
		$itens = get_posts(
			array(
				'post_type'              => $tipo,
				'post_status'            => 'publish',
				'posts_per_page'         => -1,
				'orderby'                => 'modified',
				'order'                  => 'DESC',
				'no_found_rows'          => true,
				'ignore_sticky_posts'    => true,
				'update_post_term_cache' => false,
				'update_post_meta_cache' => false,
			)
		);

		$lista = array();

		foreach ( (array) $itens as $post ) {
			if ( ! $post instanceof WP_Post ) {
				continue;
			}

			if ( SV_Seo_Meta::is_noindex( $post->ID ) ) {
				continue;
			}

			$lista[] = $post;
		}

		return self::linhas( $lista );
	}

	/**
	 * URL protegida que assume o controle do arquivo físico.
	 *
	 * @return string
	 */
	public static function url_assumir() {
		return wp_nonce_url(
			admin_url( 'admin-post.php?action=' . self::ACAO_ASSUMIR ),
			self::ACAO_ASSUMIR
		);
	}

	/**
	 * Renomeia o arquivo físico para backup, liberando a rota.
	 *
	 * Não apaga: o conteúdo antigo continua no disco com outro nome, e
	 * renomear de volta é o desfazer.
	 *
	 * @return bool
	 */
	public static function assumir() {
		$caminho = self::arquivo_fisico();

		if ( '' === $caminho ) {
			return false;
		}

		$destino = $caminho . self::SUFIXO_BACKUP;

		// Um backup anterior é preservado com a data no nome, para jamais
		// sobrescrever bytes que não são nossos.
		if ( file_exists( $destino ) ) {
			$destino .= '-' . gmdate( 'Ymd-His' );
		}

		return (bool) @rename( $caminho, $destino ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}

	/**
	 * Trata o clique em "Assumir o llms.txt".
	 *
	 * @return void
	 */
	public static function tratar_assumir() {
		if ( ! current_user_can( SV_Seo_Settings::CAP ) ) {
			wp_die( esc_html__( 'Acesso negado.', 'savitri-seo' ) );
		}

		check_admin_referer( self::ACAO_ASSUMIR );

		$ok = self::assumir();

		self::purgar();

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'        => SV_Seo_Menu::SLUG,
					'aba'         => 'config',
					'llms_assume' => $ok ? '1' : '0',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Manda o LiteSpeed esquecer o arquivo.
	 *
	 * O texto é montado a cada visita; sem purgar, o cache entrega a lista
	 * antiga depois de publicar um post.
	 *
	 * @param int $post_id Conteúdo salvo (não usado, assinatura do hook).
	 * @return void
	 */
	public static function purgar( $post_id = 0 ) {
		do_action( 'litespeed_purge_url', self::url() );
	}
}
