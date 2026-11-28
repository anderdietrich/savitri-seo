<?php
/**
 * Análise de conteúdo: nota de 0 a 100 e o que fazer para subir.
 *
 * A nota é a soma dos pesos das checagens que passaram. Cada falha vira uma
 * frase em português dizendo o que fazer — número sozinho não ensina nada.
 *
 * A legibilidade usa a fórmula de Flesch adaptada ao português por Martins
 * et al. (1996, USP São Carlos): 248,835 − 1,015×ASL − 84,6×ASW, em que ASL
 * é a média de palavras por frase e ASW a média de sílabas por palavra. A
 * fórmula inglesa (206,835) não serve: palavra em português tem mais sílaba.
 *
 * A contagem de sílabas é estimada por regra, como em qualquer ferramenta de
 * legibilidade: ditongo conta uma vez, hiato duas, o "u" de "que"/"gui" não
 * conta. "ia" e "ua" ficam de fora da lista de ditongos de propósito — erram
 * numa palavra ("á-gua") e acertam em muitas ("vi-a", "su-ar").
 *
 * @package Savitri_Seo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Nota on-page de um conteúdo, com a explicação em texto.
 */
class SV_Seo_Analysis {

	/** Limite de caracteres do título no Google. */
	const TITULO_MAX = 60;

	/** Limite de caracteres da descrição no Google. */
	const DESC_MAX = 160;

	/** Abaixo disto a descrição deixa espaço na SERP. Aviso, não falha. */
	const DESC_MIN = 50;

	/** Abaixo disto o texto raramente responde bem a uma busca. */
	const PALAVRAS_MIN = 150;

	/** Abaixo disto a legibilidade é ruído estatístico: não conta. */
	const PALAVRAS_LEGIBILIDADE = 60;

	/**
	 * Checagens, com rótulo e peso.
	 *
	 * Peso 1 vale 10 pontos de nota. Somados dão 10 → nota de 0 a 100.
	 */
	const CHECAGENS = array(
		'titulo'       => array( 'Título para o Google', 3 ),
		'descricao'    => array( 'Descrição', 3 ),
		'conteudo'     => array( 'Tamanho do texto', 1 ),
		'legibilidade' => array( 'Facilidade de leitura', 2 ),
		'residuo'      => array( 'Título sem resíduo de cópia', 1 ),
	);

	/**
	 * Registra os hooks.
	 *
	 * Não há hook: a análise é chamada pelo painel e pelo metabox na hora de
	 * desenhar a tela. Fica o método para manter o mesmo desenho dos outros
	 * módulos, e para o dia em que houver algo a agendar.
	 *
	 * @return void
	 */
	public static function init() {}

	// ------------------------------------------------------------- legibilidade

	/**
	 * Palavras do texto.
	 *
	 * Aceita letra acentuada e apóstrofo dentro da palavra ("d'água").
	 *
	 * @param string $texto Texto limpo.
	 * @return array
	 */
	public static function palavras( $texto ) {
		preg_match_all( "/[\\p{L}\\p{N}][\\p{L}\\p{N}'’-]*/u", (string) $texto, $m );

		return isset( $m[0] ) ? $m[0] : array();
	}

	/**
	 * Quantidade de frases.
	 *
	 * Fim de frase é ponto, exclamação, interrogação ou reticências. Trecho
	 * sem nenhuma letra nem número não conta, para não somar espaço vazio.
	 *
	 * @param string $texto Texto limpo.
	 * @return int
	 */
	public static function frases( $texto ) {
		$partes = preg_split( '/[.!?…]+/u', (string) $texto );

		$n = 0;

		foreach ( (array) $partes as $parte ) {
			if ( preg_match( '/[\p{L}\p{N}]/u', (string) $parte ) ) {
				$n++;
			}
		}

		return max( 1, $n );
	}

	/**
	 * Total de sílabas do texto.
	 *
	 * @param string $texto Texto limpo.
	 * @return int
	 */
	public static function silabas( $texto ) {
		$total = 0;

		foreach ( self::palavras( $texto ) as $palavra ) {
			$total += self::silabas_palavra( $palavra );
		}

		return $total;
	}

	/**
	 * Sílabas de uma palavra, por regra.
	 *
	 * O que a regra considera:
	 * - vogal acentuada nunca se junta à anterior: pa-ís, sa-ú-de, sa-í-da;
	 * - ditongo nasal ão/ãe/õe conta um (co-ra-ção, mãe, põe);
	 * - ditongo decrescente ai/ei/oi/ui/au/eu/iu/ou conta um (pei-xe, pou-cos);
	 * - o "u" de "que/qui/gue/gui" não é vogal (par-que, guer-ra) e o de
	 *   "gua/guo" é semivogal (lin-gua-gem, á-gua);
	 * - par crescente ia/ie/io/iu/ua/ue/uo é hiato (di-a, vi-a-gem, su-ar),
	 *   como na ferramenta de referência. Custa uma sílaba em palavras como
	 *   "his-tó-ria" e "fa-mí-lia"; num texto de 200 palavras isso mexe menos
	 *   de 2 pontos no índice, dentro da tolerância de ±5.
	 *
	 * @param string $palavra Palavra.
	 * @return int
	 */
	public static function silabas_palavra( $palavra ) {
		$original = mb_strtolower( (string) $palavra );
		$limpa    = preg_replace( '/[^a-záàâãéêíóôõúüçñ]/u', '', $original );

		if ( '' === $limpa ) {
			return 0;
		}

		// Com acento, a vogal é núcleo próprio: "país" tem duas sílabas, não
		// uma. Acentuada dentro de ditongo (herói, mãe) segue a regra do par.
		$frase = strtr(
			$limpa,
			array(
				'á' => 'a',
				'à' => 'a',
				'â' => 'a',
				'ã' => 'a',
				'é' => 'e',
				'ê' => 'e',
				'í' => 'i',
				'ó' => 'o',
				'ô' => 'o',
				'õ' => 'o',
				'ú' => 'u',
				'ü' => 'u',
			)
		);

		$letras = mb_str_split( $frase );
		$tam    = count( $letras );

		$acentos = array( 'á', 'à', 'â', 'ã', 'é', 'ê', 'í', 'ó', 'ô', 'õ', 'ú', 'ü' );

		$nucleos = 0;
		$i       = 0;

		while ( $i < $tam ) {
			$letra = mb_substr( $limpa, $i, 1 );
			$base  = $letras[ $i ];

			if ( ! in_array( $base, array( 'a', 'e', 'i', 'o', 'u' ), true ) ) {
				$i++;
				continue;
			}

			// "qu" e "gue/gui": o "u" não conta. Em "gua/guo" ele é
			// semivogal e forma sílaba com a vogal seguinte (lin-gua-gem,
			// á-gua), então as duas letras viram um núcleo só.
			if ( 'u' === $base && $i > 0 && in_array( $letras[ $i - 1 ], array( 'q', 'g' ), true ) ) {
				$proxima = ( $i + 1 < $tam ) ? $letras[ $i + 1 ] : '';

				if ( 'q' === $letras[ $i - 1 ] || in_array( $proxima, array( 'e', 'i' ), true ) ) {
					$i++;
					continue;
				}

				if ( 'g' === $letras[ $i - 1 ] && in_array( $proxima, array( 'a', 'o' ), true ) ) {
					$nucleos++;
					$i += 2;
					continue;
				}
			}

			$nucleos++;

			// Ditongo: a próxima vogal se junta a esta.
			if ( $i + 1 < $tam && ! in_array( mb_substr( $limpa, $i + 1, 1 ), $acentos, true ) ) {
				$proxima = $letras[ $i + 1 ];

				if ( in_array( $proxima, array( 'a', 'e', 'i', 'o', 'u' ), true ) ) {
					$par = $base . $proxima;

					// Nasal: ão, ãe, õe.
					$nasal = in_array( $letra, array( 'ã', 'õ' ), true ) && in_array( $proxima, array( 'o', 'e' ), true );

					// Decrescente: a segunda é semivogal (pei-xe, pou-co).
					$decrescente = in_array( $par, array( 'ai', 'ei', 'oi', 'ui', 'au', 'eu', 'iu', 'ou' ), true );

					if ( $nasal || $decrescente ) {
						$i += 2;
						continue;
					}
				}
			}

			$i++;
		}

		return max( 1, $nucleos );
	}

	/**
	 * Diz se o par de vogais é ditongo (uma sílaba).
	 *
	 * @param string $par Duas vogais seguidas, sem acento.
	 * @return bool
	 */
	public static function e_ditongo( $par ) {
		return in_array( (string) $par, array( 'ai', 'ei', 'oi', 'au', 'eu', 'iu', 'ou', 'ui' ), true );
	}

	/**
	 * Índice de facilidade de leitura (Martins et al. 1996).
	 *
	 * Devolve o índice e os números que o formaram, para o painel poder
	 * mostrar a conta em vez de só o resultado.
	 *
	 * @param string $texto Texto limpo.
	 * @return array
	 */
	public static function legibilidade( $texto ) {
		$texto    = (string) $texto;
		$palavras = count( self::palavras( $texto ) );

		$saida = array(
			'indice'   => 0.0,
			'faixa'    => '',
			'palavras' => $palavras,
			'frases'   => 0,
			'silabas'  => 0,
			'asl'      => 0.0,
			'asw'      => 0.0,
		);

		if ( $palavras < 1 ) {
			return $saida;
		}

		$frases = self::frases( $texto );
		$silabas = self::silabas( $texto );

		$asl = $palavras / $frases;
		$asw = $silabas / $palavras;

		$indice = 248.835 - ( 1.015 * $asl ) - ( 84.6 * $asw );

		$saida['indice']  = round( $indice, 1 );
		$saida['frases']  = $frases;
		$saida['silabas'] = $silabas;
		$saida['asl']     = round( $asl, 1 );
		$saida['asw']     = round( $asw, 2 );
		$saida['faixa']   = self::faixa_leitura( $indice );

		return $saida;
	}

	/**
	 * Faixa da tabela de Martins et al. (1996).
	 *
	 * @param float $indice Índice calculado.
	 * @return string muito_facil|facil|dificil|muito_dificil
	 */
	public static function faixa_leitura( $indice ) {
		$indice = (float) $indice;

		if ( $indice >= 75 ) {
			return 'muito_facil';
		}

		if ( $indice >= 50 ) {
			return 'facil';
		}

		if ( $indice >= 25 ) {
			return 'dificil';
		}

		return 'muito_dificil';
	}

	/**
	 * Rótulo da faixa, para mostrar na tela.
	 *
	 * @param string $faixa Chave da faixa.
	 * @return string
	 */
	public static function rotulo_leitura( $faixa ) {
		$rotulos = array(
			'muito_facil'   => 'muito fácil',
			'facil'         => 'fácil',
			'dificil'       => 'difícil',
			'muito_dificil' => 'muito difícil',
		);

		return isset( $rotulos[ $faixa ] ) ? $rotulos[ $faixa ] : '';
	}

	// ------------------------------------------------------------------ texto

	/**
	 * Título que o Anderson escreve: o do campo SEO ou o título do conteúdo.
	 *
	 * Mesma regra de SV_Seo_Admin::titulo_base(): o sufixo "| Savitri" é
	 * escolha única do site e não pode marcar tudo como "título longo".
	 *
	 * @param WP_Post $post Conteúdo.
	 * @return string
	 */
	public static function titulo( $post ) {
		if ( ! is_object( $post ) || ! isset( $post->ID ) ) {
			return '';
		}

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
	public static function descricao( $post ) {
		if ( ! is_object( $post ) || ! isset( $post->ID ) ) {
			return '';
		}

		return trim( (string) SV_Seo_Head::montar_descricao( $post, '%resumo%' ) );
	}

	/**
	 * Corpo do texto, sem HTML e sem shortcode.
	 *
	 * @param WP_Post $post Conteúdo.
	 * @return string
	 */
	public static function corpo( $post ) {
		if ( ! is_object( $post ) ) {
			return '';
		}

		$conteudo = isset( $post->post_content ) ? (string) $post->post_content : '';

		return SV_Seo_Head::limpar_texto( strip_shortcodes( $conteudo ) );
	}

	// ------------------------------------------------------------------- nota

	/**
	 * Analisa um conteúdo.
	 *
	 * Devolve a nota, as checagens uma a uma, as frases do que falta e os
	 * números da legibilidade. Conteúdo que não é objeto devolve nota 100 e
	 * lista vazia: nada a apontar, nunca um erro fatal na tela.
	 *
	 * @param WP_Post $post Conteúdo.
	 * @return array
	 */
	public static function analisar( $post ) {
		$saida = array(
			'nota'         => 100,
			'checagens'    => array(),
			'faltas'       => array(),
			'avisos'       => array(),
			'legibilidade' => self::legibilidade( '' ),
			'noindex'      => false,
			'palavras'     => 0,
		);

		if ( ! is_object( $post ) || ! isset( $post->ID ) ) {
			return $saida;
		}

		$titulo = self::titulo( $post );
		$desc   = self::descricao( $post );
		$corpo  = self::corpo( $post );

		$palavras = count( self::palavras( $corpo ) );

		$leitura     = self::legibilidade( $corpo );
		$minimo      = (int) SV_Seo_Settings::get()['readability_min'];
		$tem_leitura = $palavras >= self::PALAVRAS_LEGIBILIDADE;

		$saida['legibilidade'] = $leitura;
		$saida['palavras']     = $palavras;
		$saida['noindex']      = SV_Seo_Meta::is_noindex( $post->ID );

		// ------------------------------------------------------- título
		$ok_titulo = '' !== $titulo && mb_strlen( $titulo ) <= self::TITULO_MAX;
		$saida['checagens']['titulo'] = $ok_titulo;

		if ( '' === $titulo ) {
			$saida['faltas'][] = 'Sem título para o Google: escreva um de até ' . self::TITULO_MAX . ' caracteres.';
		} elseif ( ! $ok_titulo ) {
			$saida['faltas'][] = sprintf(
				'O título tem %d caracteres e o Google corta por volta de %d. Encurte.',
				mb_strlen( $titulo ),
				self::TITULO_MAX
			);
		}

		// ---------------------------------------------------- descrição
		$tam_desc  = mb_strlen( $desc );
		$ok_desc   = '' !== $desc && $tam_desc <= self::DESC_MAX;
		$saida['checagens']['descricao'] = $ok_desc;

		if ( '' === $desc ) {
			$saida['faltas'][] = 'Sem descrição: o Google vai recortar um trecho do texto, e pode recortar o trecho errado.';
		} elseif ( ! $ok_desc ) {
			$saida['faltas'][] = sprintf(
				'A descrição tem %d caracteres; acima de %d o Google corta no meio da frase.',
				$tam_desc,
				self::DESC_MAX
			);
		} elseif ( $tam_desc < self::DESC_MIN ) {
			$saida['avisos'][] = sprintf(
				'A descrição tem só %d caracteres. Até %d cabem mais argumentos.',
				$tam_desc,
				self::DESC_MAX
			);
		}

		// ------------------------------------------------------- tamanho
		$ok_conteudo = $palavras >= self::PALAVRAS_MIN;
		$saida['checagens']['conteudo'] = $ok_conteudo;

		if ( ! $ok_conteudo ) {
			$saida['faltas'][] = sprintf(
				'O texto tem %d palavras. Abaixo de %d a página raramente responde bem a uma busca.',
				$palavras,
				self::PALAVRAS_MIN
			);
		}

		// -------------------------------------------------- legibilidade
		if ( $tem_leitura ) {
			$ok_leitura = $leitura['indice'] >= $minimo;
			$saida['checagens']['legibilidade'] = $ok_leitura;

			if ( ! $ok_leitura ) {
				$saida['faltas'][] = sprintf(
					'Leitura %s: índice %s, e o mínimo aqui é %d. São %s palavras por frase em média; divida as longas.',
					self::rotulo_leitura( $leitura['faixa'] ),
					self::numero( $leitura['indice'] ),
					$minimo,
					self::numero( $leitura['asl'] )
				);
			}
		} else {
			// Texto curto: medir seria ruído. A checagem sai da conta em vez
			// de reprovar uma página por ser curta.
			$saida['checagens']['legibilidade'] = null;
			$saida['avisos'][] = 'Texto curto demais para medir a leitura com segurança.';
		}

		// ------------------------------------------------------- resíduo
		$ok_residuo = ! self::tem_residuo( $titulo );
		$saida['checagens']['residuo'] = $ok_residuo;

		if ( ! $ok_residuo ) {
			$saida['faltas'][] = 'O título tem resíduo de cópia ("Copy"). Troque pelo nome definitivo.';
		}

		$saida['nota'] = self::nota_das_checagens( $saida['checagens'] );

		return $saida;
	}

	/**
	 * Nota a partir das checagens já feitas.
	 *
	 * Checagem nula (null) não entra nem no numerador nem no denominador:
	 * não se pune o que não deu para medir.
	 *
	 * @param array $checagens chave => bool|null.
	 * @return int
	 */
	public static function nota_das_checagens( array $checagens ) {
		$ganho = 0;
		$total = 0;

		foreach ( self::CHECAGENS as $chave => $info ) {
			if ( ! array_key_exists( $chave, $checagens ) || null === $checagens[ $chave ] ) {
				continue;
			}

			$peso   = (int) $info[1];
			$total += $peso;

			if ( $checagens[ $chave ] ) {
				$ganho += $peso;
			}
		}

		if ( $total <= 0 ) {
			return 100;
		}

		return (int) round( 100 * $ganho / $total );
	}

	/**
	 * Nota de um conteúdo, sem o resto da análise.
	 *
	 * @param WP_Post $post Conteúdo.
	 * @return int
	 */
	public static function nota( $post ) {
		$analise = self::analisar( $post );

		return (int) $analise['nota'];
	}

	/**
	 * Resíduo de cópia no título.
	 *
	 * "Copyright" e "copywriting" são palavras, não resíduo: o padrão exige a
	 * palavra isolada ou o hífen antes dela.
	 *
	 * @param string $titulo Título.
	 * @return bool
	 */
	public static function tem_residuo( $titulo ) {
		return 1 === preg_match( '/(^|\s|[-–—:|])copy(\s|$)|c[óo]pia/iu', (string) $titulo );
	}

	/**
	 * Faixa da nota: verde, âmbar ou vermelho.
	 *
	 * O corte é o mesmo da visão geral (SV_Seo_Admin::faixa), repetido aqui
	 * para o metabox não depender da tela.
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

	/**
	 * Frase que resume a nota.
	 *
	 * @param int $nota Nota de 0 a 100.
	 * @return string
	 */
	public static function titulo_nota( $nota ) {
		if ( $nota >= 80 ) {
			return 'Pronto para o Google';
		}

		if ( $nota >= 50 ) {
			return 'Falta pouco';
		}

		return 'Precisa de ajuste';
	}

	/**
	 * Número no formato brasileiro.
	 *
	 * @param float $valor Valor.
	 * @param int   $casas Casas decimais.
	 * @return string
	 */
	public static function numero( $valor, $casas = 1 ) {
		return number_format_i18n( (float) $valor, (int) $casas );
	}
}
