<?php
/**
 * Search Console: o que o Google mostra do site.
 *
 * Duas coisas, uma aba só:
 *  - Search Analytics (4.1): cliques, impressões, CTR e posição média por
 *    consulta, página e país, direto da API oficial;
 *  - URL Inspection (4.2): se uma URL está no índice, se o Google conseguiu
 *    buscá-la e se algum noindex/robots.txt a barra (API de inspeção).
 *
 * A autorização é do dono do site: ele cria o projeto no Google Cloud, cola
 * o ID e o segredo do cliente e clica em "Conectar". Sem isso, a aba explica
 * o que falta e não faz nenhuma chamada.
 *
 * Nenhuma configuração daqui muda o que o Google indexa: o módulo só LÊ.
 *
 * @package Savitri_Seo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Integração com o Google Search Console.
 */
class SV_Seo_Gsc {

	/** Option com as credenciais e a propriedade escolhida. */
	const OPTION = 'sv_seo_gsc';

	/** Transient do token de acesso (curto, ~1 h). */
	const TRANSIENT_TOKEN = 'sv_seo_gsc_token';

	/** Transient do resultado da consulta (para não gastar cota a cada F5). */
	const TRANSIENT_DADOS = 'sv_seo_gsc_dados';

	/** Transient do "state" do OAuth (proteção contra CSRF). */
	const TRANSIENT_STATE = 'sv_seo_gsc_state';

	/**
	 * Options do "state" do OAuth.
	 *
	 * Option, não transient: o cache de objeto deste servidor não sobrevive
	 * entre requisições, e o state precisa atravessar a ida e a volta ao Google.
	 */
	const OPCAO_ESTADO        = 'sv_seo_gsc_estado';
	const OPCAO_ESTADO_EXPIRA = 'sv_seo_gsc_estado_expira';

	/** Capability exigida. */
	const CAP = 'manage_options';

	/** Chave da aba no painel. */
	const ABA = 'search';

	/** Escopo de leitura: o plugin nunca escreve no Search Console. */
	const ESCOPO = 'https://www.googleapis.com/auth/webmasters.readonly';

	/** Endereço da tela de consentimento do Google. */
	const AUTH_URI = 'https://accounts.google.com/o/oauth2/v2/auth';

	/** Endereço que troca código por token e renova o token. */
	const TOKEN_URI = 'https://oauth2.googleapis.com/token';

	/** Base da API do Search Console. */
	const API = 'https://www.googleapis.com/webmasters/v3';

	/** Endereço da inspeção de URL. */
	const INSPECT_URI = 'https://searchconsole.googleapis.com/v1/urlInspection/index:inspect';

	/** Parâmetro da rota de retorno do OAuth. */
	const ROTA = 'svseo_oauth';

	/** Quantos dias a consulta olha para trás (o Google fecha os dados com ~3 dias). */
	const DIAS = 28;

	/** Quantas linhas trazer por consulta. */
	const LINHAS = 25;

	/** Quanto tempo o resultado fica em cache, em segundos. */
	const CACHE = 1800;

	/**
	 * Registra os hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'talvez_callback' ), 5 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_sv_seo_gsc_salvar', array( __CLASS__, 'tratar_salvar' ) );
		add_action( 'admin_post_sv_seo_gsc_desconectar', array( __CLASS__, 'tratar_desconectar' ) );
		add_action( 'admin_post_sv_seo_gsc_limpar', array( __CLASS__, 'tratar_limpar_cache' ) );
		add_action( 'admin_post_sv_seo_gsc_inspecionar', array( __CLASS__, 'tratar_inspecionar' ) );
	}

	/**
	 * Telas que recebem a folha de estilo deste módulo.
	 *
	 * @return array
	 */
	public static function telas() {
		return array(
			'savitri_page_sv-seo',
			'toplevel_page_sv-seo',
			'admin_page_sv-seo',
		);
	}

	/**
	 * Folha de estilo própria (assets/admin-search.css).
	 *
	 * @param string $hook Tela atual.
	 * @return void
	 */
	public static function assets( $hook ) {
		if ( ! in_array( $hook, self::telas(), true ) ) {
			return;
		}

		$aba = isset( $_GET['aba'] ) ? sanitize_key( wp_unslash( $_GET['aba'] ) ) : '';

		if ( self::ABA !== $aba ) {
			return;
		}

		wp_enqueue_style(
			'sv-seo-search',
			SV_SEO_URL . 'assets/admin-search.css',
			array(),
			( defined( 'SV_SEO_VERSION' ) ? SV_SEO_VERSION : '1' )
		);
	}

	// ------------------------------------------------------------ configuração

	/**
	 * Valores padrão: tudo vazio, integração desligada.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'client_id'     => '',
			'client_secret' => '',
			'refresh_token' => '',
			'property'      => '',
		);
	}

	/**
	 * Configuração mesclada com o padrão.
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
	 * Está conectado? (tem credencial e token de renovação)
	 *
	 * @param array|null $cfg Configuração opcional.
	 * @return bool
	 */
	public static function conectado( $cfg = null ) {
		$cfg = null === $cfg ? self::get() : $cfg;

		return '' !== (string) $cfg['client_id']
			&& '' !== (string) $cfg['client_secret']
			&& '' !== (string) $cfg['refresh_token'];
	}

	/**
	 * Esconde o miolo de um segredo na tela.
	 *
	 * O valor continua guardado inteiro: isto é só para exibição, para o
	 * segredo não ficar à vista de quem passa atrás do ombro.
	 *
	 * @param string $valor Segredo.
	 * @return string
	 */
	public static function mascarar( $valor ) {
		$valor = (string) $valor;
		$tam   = strlen( $valor );

		if ( '' === $valor ) {
			return '';
		}

		if ( $tam <= 8 ) {
			return str_repeat( '•', $tam );
		}

		return substr( $valor, 0, 4 ) . str_repeat( '•', 8 ) . substr( $valor, -4 );
	}

	/**
	 * Endereço de retorno do OAuth.
	 *
	 * Fixo de propósito: é o que precisa ser cadastrado no Google Cloud, e
	 * um valor que não muda evita erro de "redirect_uri_mismatch".
	 *
	 * @return string
	 */
	public static function url_retorno() {
		return add_query_arg( self::ROTA, 'callback', home_url( '/' ) );
	}

	/**
	 * Endereço da tela de consentimento.
	 *
	 * @param array  $cfg    Configuração.
	 * @param string $estado Valor do "state".
	 * @return string
	 */
	public static function url_autorizacao( $cfg, $estado ) {
		return add_query_arg(
			array(
				'client_id'     => rawurlencode( (string) $cfg['client_id'] ),
				'redirect_uri'  => rawurlencode( self::url_retorno() ),
				'response_type' => 'code',
				'scope'         => rawurlencode( self::ESCOPO ),
				'access_type'   => 'offline',
				// "consent" força a devolver refresh_token também na reconexão;
				// sem ele, uma segunda autorização vem sem token de renovação.
				'prompt'        => 'consent',
				'state'         => rawurlencode( (string) $estado ),
			),
			self::AUTH_URI
		);
	}

	/**
	 * Propriedade no formato aceito pela API.
	 *
	 * Aceita o que o Anderson colar: `savitribc.com.br`, `sc-domain:...` ou a
	 * URL inteira. Devolve no formato que a API exige (URL com barra no fim,
	 * ou `sc-domain:dominio`).
	 *
	 * @param string $bruta Valor digitado.
	 * @return string
	 */
	public static function normalizar_propriedade( $bruta ) {
		$bruta = trim( (string) $bruta );

		if ( '' === $bruta ) {
			return '';
		}

		if ( 0 === stripos( $bruta, 'sc-domain:' ) ) {
			$dominio = strtolower( trim( substr( $bruta, 10 ) ) );
			$dominio = preg_replace( '#^https?://#i', '', $dominio );
			$dominio = rtrim( $dominio, '/' );

			return '' === $dominio ? '' : 'sc-domain:' . $dominio;
		}

		// Sem esquema: assume https e trata como propriedade de prefixo.
		if ( ! preg_match( '#^https?://#i', $bruta ) ) {
			$bruta = 'https://' . $bruta;
		}

		$partes = wp_parse_url( $bruta );

		if ( empty( $partes['host'] ) ) {
			return '';
		}

		$caminho = isset( $partes['path'] ) ? $partes['path'] : '/';
		$caminho = '/' . ltrim( $caminho, '/' );

		if ( '/' !== substr( $caminho, -1 ) ) {
			$caminho .= '/';
		}

		return strtolower( $partes['scheme'] ) . '://' . strtolower( $partes['host'] ) . $caminho;
	}

	/**
	 * Sanitiza o que vem do formulário.
	 *
	 * Campo de segredo deixado em branco mantém o valor gravado — assim o
	 * Anderson pode trocar só a propriedade sem redigitar o segredo.
	 *
	 * @param mixed $entrada Dados do formulário.
	 * @param array $atual   Configuração atual.
	 * @return array
	 */
	public static function sanitize( $entrada, $atual ) {
		$saida = self::defaults();

		if ( ! is_array( $entrada ) ) {
			return $atual;
		}

		$saida['client_id'] = isset( $entrada['client_id'] ) ? trim( sanitize_text_field( (string) $entrada['client_id'] ) ) : '';
		$saida['property']  = isset( $entrada['property'] ) ? self::normalizar_propriedade( $entrada['property'] ) : '';

		$segredo = isset( $entrada['client_secret'] ) ? trim( (string) $entrada['client_secret'] ) : '';

		if ( '' === $segredo || preg_match( '/^[•\s]+$/u', $segredo ) ) {
			$saida['client_secret'] = (string) $atual['client_secret'];
		} else {
			$saida['client_secret'] = sanitize_text_field( $segredo );
		}

		$token = isset( $entrada['refresh_token'] ) ? trim( (string) $entrada['refresh_token'] ) : '';

		if ( '' === $token || preg_match( '/^[•\s]+$/u', $token ) ) {
			$saida['refresh_token'] = (string) $atual['refresh_token'];
		} else {
			$saida['refresh_token'] = sanitize_text_field( $token );
		}

		// Trocou o cliente ou o segredo: o token antigo não vale mais.
		if ( $saida['client_id'] !== (string) $atual['client_id']
			|| $saida['client_secret'] !== (string) $atual['client_secret'] ) {
			if ( '' !== $saida['client_secret'] ) {
				$saida['refresh_token'] = '';
			}
		}

		return $saida;
	}

	// ------------------------------------------------------------------ OAuth

	/**
	 * Cria e guarda o "state" do OAuth.
	 *
	 * Não usa transient de propósito: neste servidor o cache de objeto do
	 * LiteSpeed não persiste entre requisições (o `_transient_*` some do banco
	 * e o `get_transient()` devolve false na requisição seguinte), e o
	 * "state" precisa exatamente atravessar a ida e a volta ao Google. Uma
	 * option comum sobrevive — foi medida, não suposta.
	 *
	 * Guarda o valor e a hora de expiração em duas options; a limpeza é feita
	 * na leitura, sem cron.
	 *
	 * @return string
	 */
	public static function criar_estado() {
		$estado = 'sv' . strtolower( wp_generate_password( 24, false, false ) );

		self::gravar_estado( $estado, time() + 600 );

		return $estado;
	}

	/**
	 * Grava o estado numa option (sobrevive ao cache de objeto).
	 *
	 * @param string $estado Valor.
	 * @param int    $expira Quando expira (timestamp).
	 * @return void
	 */
	private static function gravar_estado( $estado, $expira ) {
		update_option( self::OPCAO_ESTADO, (string) $estado, false );
		update_option( self::OPCAO_ESTADO_EXPIRA, (int) $expira, false );
	}

	/**
	 * O "state" que voltou é o mesmo que saiu?
	 *
	 * @param string $recebido Valor recebido no retorno.
	 * @return bool
	 */
	public static function estado_valido( $recebido ) {
		$guardado = (string) get_option( self::OPCAO_ESTADO, '' );
		$expira   = (int) get_option( self::OPCAO_ESTADO_EXPIRA, 0 );

		// Uso único: some daqui, dê certo ou não.
		delete_option( self::OPCAO_ESTADO );
		delete_option( self::OPCAO_ESTADO_EXPIRA );

		if ( '' === (string) $recebido || '' === $guardado ) {
			return false;
		}

		if ( $expira > 0 && $expira < time() ) {
			return false;
		}

		return hash_equals( $guardado, (string) $recebido );
	}

	/**
	 * Lê a resposta de token do Google.
	 *
	 * Formato documentado: `access_token`, `expires_in`, `refresh_token`
	 * (só na primeira autorização) e `token_type`. Em erro vem
	 * `error` + `error_description`.
	 *
	 * @param string $json Corpo da resposta.
	 * @return array {access, refresh, expira, erro}
	 */
	public static function ler_token( $json ) {
		$dados = json_decode( (string) $json, true );

		$saida = array(
			'access'  => '',
			'refresh' => '',
			'expira'  => 0,
			'erro'    => '',
		);

		if ( ! is_array( $dados ) ) {
			$saida['erro'] = 'Resposta do Google não é JSON válido.';

			return $saida;
		}

		if ( ! empty( $dados['error'] ) ) {
			$saida['erro'] = isset( $dados['error_description'] )
				? (string) $dados['error_description']
				: (string) $dados['error'];

			return $saida;
		}

		$saida['access']  = isset( $dados['access_token'] ) ? (string) $dados['access_token'] : '';
		$saida['refresh'] = isset( $dados['refresh_token'] ) ? (string) $dados['refresh_token'] : '';
		$saida['expira']  = isset( $dados['expires_in'] ) ? max( 0, (int) $dados['expires_in'] ) : 3600;

		if ( '' === $saida['access'] ) {
			$saida['erro'] = 'O Google não devolveu o token de acesso.';
		}

		return $saida;
	}

	/**
	 * Faz um pedido HTTP e devolve sempre a mesma forma.
	 *
	 * Todos os pedidos do módulo passam por aqui: assim o teste troca um
	 * único ponto e o resto do código não sabe de rede.
	 *
	 * @param string $url    Endereço.
	 * @param array  $args   Argumentos do wp_remote_request.
	 * @return array {ok, code, body, erro}
	 */
	public static function pedido( $url, $args = array() ) {
		$padrao = array(
			'timeout' => 20,
			'headers' => array( 'Accept' => 'application/json' ),
		);

		$args = array_merge( $padrao, $args );

		if ( ! function_exists( 'wp_remote_request' ) ) {
			return array(
				'ok'   => false,
				'code' => 0,
				'body' => '',
				'erro' => 'A função de HTTP do WordPress não está disponível.',
			);
		}

		$resposta = wp_remote_request( $url, $args );

		if ( is_wp_error( $resposta ) ) {
			return array(
				'ok'   => false,
				'code' => 0,
				'body' => '',
				'erro' => method_exists( $resposta, 'get_error_message' )
					? (string) $resposta->get_error_message()
					: 'Falha de rede.',
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $resposta );
		$body = (string) wp_remote_retrieve_body( $resposta );

		return array(
			'ok'   => $code >= 200 && $code < 300,
			'code' => $code,
			'body' => $body,
			'erro' => $code >= 200 && $code < 300 ? '' : self::mensagem_http( $code, $body ),
		);
	}

	/**
	 * Traduz um erro HTTP do Google para uma frase útil.
	 *
	 * @param int    $code Código HTTP.
	 * @param string $body Corpo da resposta.
	 * @return string
	 */
	public static function mensagem_http( $code, $body ) {
		$dados = json_decode( (string) $body, true );
		$api   = '';
		$motivo = '';

		if ( is_array( $dados ) && isset( $dados['error'] ) ) {
			if ( is_array( $dados['error'] ) ) {
				$api = isset( $dados['error']['message'] ) ? (string) $dados['error']['message'] : '';
			} else {
				// O endpoint de token responde {"error":"invalid_grant","error_description":"..."}
				$api    = (string) $dados['error'];
				$motivo = isset( $dados['error_description'] ) ? (string) $dados['error_description'] : '';
			}
		}

		// invalid_grant no token quer dizer uma coisa só: a autorização morreu.
		// Antes isso caía na frase genérica de "propriedade em formato diferente",
		// que mandava procurar o problema no lugar errado.
		if ( 'invalid_grant' === $api || false !== stripos( $motivo, 'expired or revoked' ) ) {
			return 'A autorização do Search Console expirou ou foi revogada. Clique em Conectar de novo e refaça o acesso à conta do Google.';
		}

		if ( 400 === $code ) {
			$base = 'O Google recusou o pedido (400). Se for na consulta de dados, confira a propriedade escolhida.';
		} elseif ( 401 === $code ) {
			$base = 'A autorização expirou ou foi revogada (401). Clique em Conectar de novo.';
		} elseif ( 403 === $code ) {
			$base = 'A conta autorizada não tem acesso a esta propriedade do Search Console (403).';
		} elseif ( 429 === $code ) {
			$base = 'Cota da API esgotada (429). Tente mais tarde.';
		} elseif ( 500 === $code || 503 === $code ) {
			$base = 'O Google está indisponível agora (' . $code . ').';
		} else {
			$base = 'O Google respondeu ' . $code . '.';
		}

		return '' !== $api ? $base . ' Detalhe: ' . $api : $base;
	}

	/**
	 * Token de acesso válido, renovando se preciso.
	 *
	 * @param array|null $cfg Configuração.
	 * @return array {token, erro}
	 */
	public static function access_token( $cfg = null ) {
		$cfg = null === $cfg ? self::get() : $cfg;

		if ( ! self::conectado( $cfg ) ) {
			return array( 'token' => '', 'erro' => 'A conta do Search Console ainda não está conectada.' );
		}

		$cache = get_transient( self::TRANSIENT_TOKEN );

		if ( is_string( $cache ) && '' !== $cache ) {
			return array( 'token' => $cache, 'erro' => '' );
		}

		$r = self::pedido(
			self::TOKEN_URI,
			array(
				'method' => 'POST',
				'body'   => array(
					'client_id'     => (string) $cfg['client_id'],
					'client_secret' => (string) $cfg['client_secret'],
					'refresh_token' => (string) $cfg['refresh_token'],
					'grant_type'    => 'refresh_token',
				),
			)
		);

		if ( ! $r['ok'] ) {
			return array( 'token' => '', 'erro' => $r['erro'] );
		}

		$lido = self::ler_token( $r['body'] );

		if ( '' !== $lido['erro'] ) {
			return array( 'token' => '', 'erro' => $lido['erro'] );
		}

		// Guarda 60 s a menos que o informado, para não usar um token no limite.
		set_transient( self::TRANSIENT_TOKEN, $lido['access'], max( 60, $lido['expira'] - 60 ) );

		return array( 'token' => $lido['access'], 'erro' => '' );
	}

	/**
	 * Troca o código de autorização pelos tokens e grava o refresh_token.
	 *
	 * @param string $codigo Código recebido no retorno.
	 * @return bool
	 */
	public static function trocar_codigo( $codigo ) {
		$cfg = self::get();

		$r = self::pedido(
			self::TOKEN_URI,
			array(
				'method' => 'POST',
				'body'   => array(
					'code'          => (string) $codigo,
					'client_id'     => (string) $cfg['client_id'],
					'client_secret' => (string) $cfg['client_secret'],
					'redirect_uri'  => self::url_retorno(),
					'grant_type'    => 'authorization_code',
				),
			)
		);

		if ( ! $r['ok'] ) {
			return false;
		}

		$lido = self::ler_token( $r['body'] );

		if ( '' !== $lido['erro'] || '' === $lido['refresh'] ) {
			// Sem refresh_token não há como renovar depois: não adianta
			// guardar meia autorização e fingir que está conectado.
			return false;
		}

		$cfg['refresh_token'] = $lido['refresh'];

		update_option( self::OPTION, $cfg );

		set_transient( self::TRANSIENT_TOKEN, $lido['access'], max( 60, $lido['expira'] - 60 ) );
		delete_transient( self::TRANSIENT_DADOS );

		return true;
	}

	/**
	 * Trata o retorno do Google em `/?svseo_oauth=callback`.
	 *
	 * @return void
	 */
	public static function talvez_callback() {
		if ( ! isset( $_GET[ self::ROTA ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		if ( ! is_user_logged_in() || ! current_user_can( self::CAP ) ) {
			// Sem mensagem clara o WordPress devolve uma tela genérica de
			// "erro crítico" (HTTP 500), que parece defeito do site e não é.
			wp_die(
				esc_html__( 'Entre no painel do WordPress com a sua conta de administrador e clique em Conectar de novo. A conexão com o Google precisa terminar no mesmo navegador onde ela começou.', 'savitri-seo' ),
				esc_html__( 'Conexão com o Search Console', 'savitri-seo' ),
				array( 'response' => 403, 'back_link' => true )
			);
		}

		$estado = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! self::estado_valido( $estado ) ) {
			self::voltar( 'estado' );
		}

		if ( isset( $_GET['error'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			self::voltar( 'negado' );
		}

		$codigo = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( '' === $codigo ) {
			self::voltar( 'sem_codigo' );
		}

		self::voltar( self::trocar_codigo( $codigo ) ? 'conectado' : 'falhou' );
	}

	/**
	 * Volta para a aba do Search Console com o resultado.
	 *
	 * @param string $msg Chave da mensagem.
	 * @return void
	 */
	public static function voltar( $msg ) {
		wp_safe_redirect( self::url( array( 'sv_msg' => $msg ) ) );
		exit;
	}

	// ------------------------------------------------------------- API: dados

	/**
	 * Endereço da tela, dentro da aba do Search Console.
	 *
	 * @param array $args Argumentos extras.
	 * @return string
	 */
	public static function url( $args = array() ) {
		return add_query_arg(
			array_merge(
				array(
					'page' => SV_Seo_Menu::SLUG,
					'aba'  => 'search',
				),
				$args
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Período padrão da consulta.
	 *
	 * O Google fecha os dados com 2 a 3 dias de atraso; terminar ontem evita
	 * uma janela de zeros no fim da série.
	 *
	 * @param int $dias Quantos dias olhar.
	 * @return array {inicio, fim} no formato AAAA-MM-DD.
	 */
	public static function periodo( $dias = self::DIAS ) {
		$dias = max( 1, (int) $dias );
		$fim  = strtotime( '-1 day', self::agora() );

		return array(
			'inicio' => gmdate( 'Y-m-d', strtotime( '-' . $dias . ' days', $fim ) ),
			'fim'    => gmdate( 'Y-m-d', $fim ),
		);
	}

	/**
	 * "Agora", isolado para o teste poder fixar a data.
	 *
	 * @return int
	 */
	public static function agora() {
		return time();
	}

	/**
	 * Corpo da consulta ao Search Analytics.
	 *
	 * Campos documentados: `startDate`, `endDate` (obrigatórios),
	 * `dimensions` (country, device, page, query, date…), `rowLimit` (1-25000),
	 * `startRow`, `type` (web, image, video, news, discover).
	 *
	 * @param string $inicio Data inicial AAAA-MM-DD.
	 * @param string $fim    Data final AAAA-MM-DD.
	 * @param array  $dims   Dimensões.
	 * @param int    $linhas Quantas linhas.
	 * @return array
	 */
	public static function corpo_consulta( $inicio, $fim, $dims = array( 'query' ), $linhas = self::LINHAS ) {
		$validas = array( 'country', 'device', 'page', 'query', 'date', 'searchAppearance' );

		$dims = array_values( array_intersect( (array) $dims, $validas ) );

		if ( empty( $dims ) ) {
			$dims = array( 'query' );
		}

		return array(
			'startDate'  => (string) $inicio,
			'endDate'    => (string) $fim,
			'dimensions' => $dims,
			'rowLimit'   => max( 1, min( 25000, (int) $linhas ) ),
			'type'       => 'web',
		);
	}

	/**
	 * Consulta o Search Analytics.
	 *
	 * @param array  $dims   Dimensões.
	 * @param string $inicio Data inicial (vazio usa o período padrão).
	 * @param string $fim    Data final.
	 * @return array {ok, linhas, erro}
	 */
	public static function consultar( $dims = array( 'query' ), $inicio = '', $fim = '' ) {
		$cfg = self::get();

		if ( '' === (string) $cfg['property'] ) {
			return array( 'ok' => false, 'linhas' => array(), 'erro' => 'Nenhuma propriedade do Search Console foi escolhida.' );
		}

		$token = self::access_token( $cfg );

		if ( '' !== $token['erro'] ) {
			return array( 'ok' => false, 'linhas' => array(), 'erro' => $token['erro'] );
		}

		if ( '' === $inicio || '' === $fim ) {
			$p      = self::periodo();
			$inicio = $p['inicio'];
			$fim    = $p['fim'];
		}

		$r = self::pedido(
			self::API . '/sites/' . rawurlencode( (string) $cfg['property'] ) . '/searchAnalytics/query',
			array(
				'method'  => 'POST',
				'headers' => array(
					'Authorization' => 'Bearer ' . $token['token'],
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( self::corpo_consulta( $inicio, $fim, $dims ) ),
			)
		);

		if ( ! $r['ok'] ) {
			return array( 'ok' => false, 'linhas' => array(), 'erro' => $r['erro'] );
		}

		return array(
			'ok'     => true,
			'linhas' => self::ler_consulta( $r['body'] ),
			'erro'   => '',
		);
	}

	/**
	 * Lê a resposta do Search Analytics.
	 *
	 * Formato documentado: `{"rows":[{"keys":["..."],"clicks":n,
	 * "impressions":n,"ctr":0.0,"position":0.0}]}`. Sem dados, `rows` vem
	 * ausente — e isso não é erro.
	 *
	 * @param string $json Corpo da resposta.
	 * @return array Lista de linhas com chaves nomeadas.
	 */
	public static function ler_consulta( $json ) {
		$dados = json_decode( (string) $json, true );

		if ( ! is_array( $dados ) || empty( $dados['rows'] ) || ! is_array( $dados['rows'] ) ) {
			return array();
		}

		$saida = array();

		foreach ( $dados['rows'] as $linha ) {
			if ( ! is_array( $linha ) ) {
				continue;
			}

			$chaves = isset( $linha['keys'] ) && is_array( $linha['keys'] ) ? $linha['keys'] : array();

			$saida[] = array(
				'chave'      => isset( $chaves[0] ) ? (string) $chaves[0] : '',
				'chaves'     => array_map( 'strval', $chaves ),
				'cliques'    => isset( $linha['clicks'] ) ? (int) $linha['clicks'] : 0,
				'impressoes' => isset( $linha['impressions'] ) ? (int) $linha['impressions'] : 0,
				'ctr'        => isset( $linha['ctr'] ) ? (float) $linha['ctr'] : 0.0,
				'posicao'    => isset( $linha['position'] ) ? round( (float) $linha['position'], 1 ) : 0.0,
			);
		}

		return $saida;
	}

	/**
	 * Soma os totais de um conjunto de linhas.
	 *
	 * @param array $linhas Linhas lidas.
	 * @return array {cliques, impressoes, ctr, posicao}
	 */
	public static function totais( $linhas ) {
		$cliques    = 0;
		$impressoes = 0;
		$soma_pos   = 0.0;
		$com_pos    = 0;

		foreach ( (array) $linhas as $linha ) {
			$cliques    += isset( $linha['cliques'] ) ? (int) $linha['cliques'] : 0;
			$impressoes += isset( $linha['impressoes'] ) ? (int) $linha['impressoes'] : 0;

			if ( isset( $linha['posicao'] ) && (float) $linha['posicao'] > 0 ) {
				$soma_pos += (float) $linha['posicao'];
				$com_pos++;
			}
		}

		return array(
			'cliques'    => $cliques,
			'impressoes' => $impressoes,
			'ctr'        => $impressoes > 0 ? ( $cliques / $impressoes ) : 0.0,
			'posicao'    => $com_pos > 0 ? round( $soma_pos / $com_pos, 1 ) : 0.0,
		);
	}

	/**
	 * Lista as propriedades que a conta autorizada enxerga.
	 *
	 * @return array {ok, sites, erro}
	 */
	public static function listar_propriedades() {
		$token = self::access_token();

		if ( '' !== $token['erro'] ) {
			return array( 'ok' => false, 'sites' => array(), 'erro' => $token['erro'] );
		}

		$r = self::pedido(
			self::API . '/sites',
			array(
				'method'  => 'GET',
				'headers' => array( 'Authorization' => 'Bearer ' . $token['token'] ),
			)
		);

		if ( ! $r['ok'] ) {
			return array( 'ok' => false, 'sites' => array(), 'erro' => $r['erro'] );
		}

		return array( 'ok' => true, 'sites' => self::ler_sites( $r['body'] ), 'erro' => '' );
	}

	/**
	 * Lê a lista de propriedades.
	 *
	 * Formato documentado: `{"siteEntry":[{"siteUrl":"...",
	 * "permissionLevel":"siteOwner"}]}`.
	 *
	 * @param string $json Corpo.
	 * @return array Lista de {url, nivel}.
	 */
	public static function ler_sites( $json ) {
		$dados = json_decode( (string) $json, true );

		if ( ! is_array( $dados ) || empty( $dados['siteEntry'] ) || ! is_array( $dados['siteEntry'] ) ) {
			return array();
		}

		$saida = array();

		foreach ( $dados['siteEntry'] as $site ) {
			if ( ! is_array( $site ) || empty( $site['siteUrl'] ) ) {
				continue;
			}

			$saida[] = array(
				'url'   => (string) $site['siteUrl'],
				'nivel' => isset( $site['permissionLevel'] ) ? (string) $site['permissionLevel'] : '',
			);
		}

		return $saida;
	}

	// -------------------------------------------------- API: inspeção de URL

	/**
	 * Inspeciona uma URL no índice do Google.
	 *
	 * A API aceita só a página de propriedade do Search Console: a URL
	 * precisa estar sob a propriedade escolhida, senão responde 400.
	 *
	 * @param string $url Endereço completo.
	 * @return array {ok, dados, erro}
	 */
	public static function inspecionar( $url ) {
		$cfg = self::get();

		if ( '' === (string) $cfg['property'] ) {
			return array( 'ok' => false, 'dados' => array(), 'erro' => 'Escolha a propriedade do Search Console antes de inspecionar.' );
		}

		$token = self::access_token( $cfg );

		if ( '' !== $token['erro'] ) {
			return array( 'ok' => false, 'dados' => array(), 'erro' => $token['erro'] );
		}

		$r = self::pedido(
			self::INSPECT_URI,
			array(
				'method'  => 'POST',
				'headers' => array(
					'Authorization' => 'Bearer ' . $token['token'],
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'inspectionUrl' => (string) $url,
						'siteUrl'       => (string) $cfg['property'],
						'languageCode'  => 'pt-BR',
					)
				),
			)
		);

		if ( ! $r['ok'] ) {
			return array( 'ok' => false, 'dados' => array(), 'erro' => $r['erro'] );
		}

		return array( 'ok' => true, 'dados' => self::ler_inspecao( $r['body'] ), 'erro' => '' );
	}

	/**
	 * Lê o resultado da inspeção.
	 *
	 * `inspectionResult.indexStatusResult` traz `verdict`, `coverageState`,
	 * `robotsTxtState`, `indexingState`, `lastCrawlTime`, `pageFetchState`,
	 * `googleCanonical`, `userCanonical`, `sitemap[]` e `referringUrls[]`.
	 *
	 * @param string $json Corpo.
	 * @return array
	 */
	public static function ler_inspecao( $json ) {
		$dados = json_decode( (string) $json, true );

		if ( ! is_array( $dados ) || empty( $dados['inspectionResult']['indexStatusResult'] ) ) {
			return array( 'vazio' => true );
		}

		$r = $dados['inspectionResult']['indexStatusResult'];

		return array(
			'vazio'           => false,
			'veredito'        => isset( $r['verdict'] ) ? (string) $r['verdict'] : '',
			'cobertura'       => isset( $r['coverageState'] ) ? (string) $r['coverageState'] : '',
			'robots'          => isset( $r['robotsTxtState'] ) ? (string) $r['robotsTxtState'] : '',
			'indexacao'       => isset( $r['indexingState'] ) ? (string) $r['indexingState'] : '',
			'ultimo_rastreio' => isset( $r['lastCrawlTime'] ) ? (string) $r['lastCrawlTime'] : '',
			'busca'           => isset( $r['pageFetchState'] ) ? (string) $r['pageFetchState'] : '',
			'canonico_google' => isset( $r['googleCanonical'] ) ? (string) $r['googleCanonical'] : '',
			'canonico_site'   => isset( $r['userCanonical'] ) ? (string) $r['userCanonical'] : '',
			'sitemaps'        => isset( $r['sitemap'] ) && is_array( $r['sitemap'] ) ? $r['sitemap'] : array(),
			'referencias'     => isset( $r['referringUrls'] ) && is_array( $r['referringUrls'] ) ? $r['referringUrls'] : array(),
			'link'            => isset( $dados['inspectionResult']['inspectionResultLink'] )
				? (string) $dados['inspectionResult']['inspectionResultLink']
				: '',
		);
	}

	/**
	 * Traduz os códigos da inspeção para português.
	 *
	 * Os valores são os enums documentados pela API; o que não estiver aqui
	 * cai no valor cru, para nunca esconder informação.
	 *
	 * @param string $campo Campo (veredito, indexacao, robots, busca).
	 * @param string $valor Código.
	 * @return string
	 */
	public static function rotulo( $campo, $valor ) {
		$m = array(
			'veredito'  => array(
				'PASS'    => 'No índice do Google',
				'PARTIAL' => 'Parcialmente indexada',
				'FAIL'    => 'Com erro',
				'NEUTRAL' => 'Excluída do índice',
			),
			'indexacao' => array(
				'INDEXING_ALLOWED'       => 'Indexação permitida',
				'BLOCKED_BY_META_TAG'    => 'Bloqueada por noindex no HTML',
				'BLOCKED_BY_HTTP_HEADER' => 'Bloqueada por noindex no cabeçalho',
				'BLOCKED_BY_ROBOTS_TXT'  => 'Bloqueada pelo robots.txt',
			),
			'robots'    => array(
				'ALLOWED'    => 'Robots permite',
				'DISALLOWED' => 'Robots bloqueia',
			),
			'busca'     => array(
				'SUCCESSFUL'         => 'Buscada com sucesso',
				'SOFT_404'           => 'Conteúdo tratado como 404',
				'NOT_FOUND'          => 'Não encontrada (404)',
				'ACCESS_DENIED'      => 'Acesso negado',
				'ACCESS_FORBIDDEN'   => 'Acesso proibido (403)',
				'SERVER_ERROR'       => 'Erro do servidor (5xx)',
				'REDIRECT_ERROR'     => 'Erro de redirecionamento',
				'BLOCKED_ROBOTS_TXT' => 'Bloqueada pelo robots.txt',
			),
		);

		$valor = (string) $valor;

		if ( isset( $m[ $campo ][ $valor ] ) ) {
			return $m[ $campo ][ $valor ];
		}

		return '' === $valor ? '—' : $valor;
	}

	/**
	 * Tom do veredito (para a pastilha na tela).
	 *
	 * @param string $veredito Código.
	 * @return string ok|pendente|erro
	 */
	public static function tom( $veredito ) {
		if ( 'PASS' === $veredito ) {
			return 'ok';
		}

		if ( 'FAIL' === $veredito ) {
			return 'erro';
		}

		return 'pendente';
	}

	// -------------------------------------------------------------- ações POST

	/**
	 * Grava as credenciais.
	 *
	 * @return void
	 */
	public static function tratar_salvar() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( 'Sem permissão.' );
		}

		check_admin_referer( 'sv_seo_gsc_salvar' );

		$atual = self::get();
		$novo  = self::sanitize( wp_unslash( $_POST ), $atual );

		update_option( self::OPTION, $novo );

		delete_transient( self::TRANSIENT_TOKEN );
		delete_transient( self::TRANSIENT_DADOS );

		$msg = ( $novo['client_id'] !== $atual['client_id'] || $novo['client_secret'] !== $atual['client_secret'] )
			? 'salvo_trocou'
			: 'salvo';

		wp_safe_redirect( self::url( array( 'sv_msg' => $msg ) ) );
		exit;
	}

	/**
	 * Desconecta (mantém ID e segredo, apaga o token).
	 *
	 * @return void
	 */
	public static function tratar_desconectar() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( 'Sem permissão.' );
		}

		check_admin_referer( 'sv_seo_gsc_desconectar' );

		$cfg                  = self::get();
		$cfg['refresh_token'] = '';

		update_option( self::OPTION, $cfg );

		delete_transient( self::TRANSIENT_TOKEN );
		delete_transient( self::TRANSIENT_DADOS );

		wp_safe_redirect( self::url( array( 'sv_msg' => 'desconectado' ) ) );
		exit;
	}

	/**
	 * Limpa o cache da consulta (o próximo carregamento busca de novo).
	 *
	 * @return void
	 */
	public static function tratar_limpar_cache() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( 'Sem permissão.' );
		}

		check_admin_referer( 'sv_seo_gsc_limpar' );

		delete_transient( self::TRANSIENT_DADOS );
		delete_transient( self::TRANSIENT_TOKEN );

		wp_safe_redirect( self::url( array( 'sv_msg' => 'atualizado' ) ) );
		exit;
	}

	/**
	 * Inspeciona uma URL e devolve o resultado na mesma tela.
	 *
	 * O resultado vai por transient porque é grande demais para a URL.
	 *
	 * @return void
	 */
	public static function tratar_inspecionar() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( 'Sem permissão.' );
		}

		check_admin_referer( 'sv_seo_gsc_inspecionar' );

		$url = isset( $_POST['sv_url'] ) ? esc_url_raw( wp_unslash( $_POST['sv_url'] ) ) : '';

		if ( '' === $url ) {
			wp_safe_redirect( self::url( array( 'sv_msg' => 'url_vazia' ) ) );
			exit;
		}

		$r = self::inspecionar( $url );

		set_transient(
			'sv_seo_gsc_inspecao',
			array(
				'ok'    => $r['ok'],
				'erro'  => $r['erro'],
				'url'   => $url,
				'dados' => $r['dados'],
			),
			HOUR_IN_SECONDS
		);

		wp_safe_redirect( self::url( array( 'sv_msg' => $r['ok'] ? 'inspecionado' : 'inspecao_falhou' ) ) );
		exit;
	}
}
