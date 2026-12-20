<?php
require __DIR__ . '/pt1.php';

$post = post_fake( array(
	'ID' => 376,
	'post_title' => '16 de dezembro: o que a jornada de 42 horas muda no custo da sua folha',
	'post_name'  => 'jornada-42-horas-16-de-dezembro-custo-folha',
	'post_content' => '<p>Em 16 de dezembro de 2026, a jornada máxima de trabalho no Brasil cai de 44 para 42 horas semanais, com dois dias de repouso remunerado.</p><h2>O que muda de fato em 16 de dezembro</h2><h2>O divisor: a conta que quase ninguém fez</h2><h2>Onde o custo aparece de verdade</h2><h2>O que fazer antes de 16 de dezembro</h2>',
	'post_excerpt' => '',
) );
$GLOBALS['__postmeta'] = array();

// Simula os campos do metabox: title/desc/focus
function set_meta_probe( $id, $campo, $valor ) {
	$GLOBALS['__postmeta'][$id][ SV_SEO_META_PREFIX . $campo ] = $valor;
}

foreach ( array(
	'titulo 67 (o da Kelly)'   => '16 de dezembro: o que a jornada de 42 horas muda no custo da sua folha',
	'titulo 67 (o _svseo do rascunho)' => 'Folha mais cara em 16 de dezembro: o que a jornada de 42 horas muda',
) as $rotulo => $t ) {
	set_meta_probe(376,'title',$t); set_meta_probe(376,'desc',str_repeat('a',133)); set_meta_probe(376,'focus','jornada 42 horas');
	$r = SV_Seo_Analysis::analisar( $post );
	echo "== $rotulo\n";
	echo "  titulo len: " . mb_strlen( $t ) . "\n";
	echo "  nota: " . $r['nota'] . "\n";
	foreach ( $r['checagens'] as $k => $v ) { echo "   - $k: " . var_export( $v, true ) . "\n"; }
	foreach ( $r['faltas'] as $f ) { echo "   ! $f\n"; }
	foreach ( $r['avisos'] as $a ) { echo "   ~ $a\n"; }
	echo "\n";
}

echo "== lugares da chave 'jornada 42 horas'\n";
var_export( SV_Seo_Analysis::lugares_chave( $post, 'jornada 42 horas' ) );
echo "\n\n== lugares da chave 'jornada de 42 horas'\n";
var_export( SV_Seo_Analysis::lugares_chave( $post, 'jornada de 42 horas' ) );
echo "\n\n== lugares da chave 'jornada 42 horas semanais'\n";
var_export( SV_Seo_Analysis::lugares_chave( $post, 'jornada 42 horas semanais' ) );
echo "\n";
