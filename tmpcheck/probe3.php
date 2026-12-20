<?php
require __DIR__ . '/pt1.php';

$texto = '<p>Em 16 de dezembro de 2026 a jornada de 42 horas semanais entra em vigor no Brasil, com dois dias de repouso remunerado. Quem trabalha 44 horas passa a usar o divisor 210 no salário-hora — e cada hora fica 4,76% mais cara, sem que o salário mensal mude. Este artigo mostra a conta que quase ninguém fez e o que precisa estar resolvido antes da data.</p>';
for ( $i = 1; $i <= 8; $i++ ) {
	$texto .= '<h2>Seção ' . $i . ' sobre a jornada de 42 horas e o custo da folha</h2>';
	$texto .= '<p>' . str_repeat( 'A empresa precisa refazer a conta da folha antes da data para não absorver o custo novo com a estrutura antiga. ', 4 ) . '</p>';
}

$post = post_fake( array(
	'ID' => 376,
	'post_title' => 'Jornada de 42 horas: o que muda no custo da folha',
	'post_name'  => 'jornada-de-42-horas-custo-folha',
	'post_content' => $texto,
) );

$casos = array(
	'A) atual do rascunho' => array(
		'title' => 'Folha mais cara em 16 de dezembro: o que a jornada de 42 horas muda',
		'desc'  => 'A jornada cai para 42 horas em 16/12/2026 e o divisor do salário-hora muda de 220 para 210. Veja a conta e o que fazer antes da data.',
		'focus' => 'jornada 42 horas',
	),
	'B) corrigido' => array(
		'title' => 'Jornada de 42 horas: o que muda no custo da folha em 16/12',
		'desc'  => 'Em 16/12/2026 a jornada cai para 42 horas e o divisor do salário-hora vai de 220 para 210. Veja a conta e o que resolver antes da data.',
		'focus' => 'jornada de 42 horas',
	),
);

foreach ( $casos as $rotulo => $c ) {
	$GLOBALS['__postmeta'] = array( 376 => array(
		'_svseo_title' => $c['title'],
		'_svseo_desc'  => $c['desc'],
		'_svseo_focus' => $c['focus'],
	) );
	$r = SV_Seo_Analysis::analisar( $post );
	echo "== $rotulo\n  título: " . mb_strlen( $c['title'] ) . " chars | desc: " . mb_strlen( $c['desc'] ) . " chars | nota: {$r['nota']}\n";
	foreach ( $r['checagens'] as $k => $v ) { echo "   $k = " . var_export( $v, true ) . "\n"; }
	foreach ( $r['faltas'] as $f ) { echo "   ! $f\n"; }
	echo "   leitura: " . $r['legibilidade']['indice'] . " (" . SV_Seo_Analysis::rotulo_leitura( $r['legibilidade']['faixa'] ) . "), " . $r['legibilidade']['asl'] . " palavras/frase\n";
	echo "\n";
}
