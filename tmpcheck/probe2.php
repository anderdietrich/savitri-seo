<?php
require __DIR__ . '/pt1.php';

$post = post_fake( array(
	'ID' => 376,
	'post_title' => '16 de dezembro: o que a jornada de 42 horas muda no custo da sua folha',
	'post_name'  => 'jornada-42-horas-16-de-dezembro-custo-folha',
	'post_content' => '<p>' . str_repeat('palavra ', 200) . '</p><h2>O divisor</h2>',
) );

$casos = array(
	'como está (título 67 + desc 133)' => array(
		'_svseo_title' => 'Folha mais cara em 16 de dezembro: o que a jornada de 42 horas muda',
		'_svseo_desc'  => 'A jornada cai para 42 horas em 16/12/2026 e o divisor do salário-hora muda de 220 para 210. Veja a conta e o que fazer antes da data.',
		'_svseo_focus' => 'jornada 42 horas',
	),
	'título base (post_title) sem _svseo_title' => array( '_svseo_focus' => 'jornada 42 horas' ),
);

foreach ( $casos as $rotulo => $meta ) {
	$GLOBALS['__postmeta'] = array( 376 => $meta );
	$r = SV_Seo_Analysis::analisar( $post );
	echo "== $rotulo\n  nota: {$r['nota']}\n";
	foreach ( $r['checagens'] as $k => $v ) { echo "   $k = " . var_export( $v, true ) . "\n"; }
	foreach ( $r['faltas'] as $f ) { echo "   ! $f\n"; }
	foreach ( $r['avisos'] as $a ) { echo "   ~ $a\n"; }
	echo "\n";
}

echo "== título real no <title>: com _svseo_title vazio entra o sufixo\n";
$GLOBALS['__postmeta'] = array( 376 => array() );
$cfg = SV_Seo_Settings::defaults();
$t_real = SV_Seo_Head::montar_titulo( $post, $cfg['post_title_tpl'] );
echo "   montado: \"$t_real\" (" . mb_strlen( $t_real ) . " chars)\n";
echo "   analysis->titulo(): \"" . SV_Seo_Analysis::titulo( $post ) . "\" (" . mb_strlen( SV_Seo_Analysis::titulo( $post ) ) . " chars)\n";
