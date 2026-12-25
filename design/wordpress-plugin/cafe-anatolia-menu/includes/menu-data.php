<?php
/**
 * The menu, copied from the café's two priced menu posters (28 Nov 2026).
 * This file is the source: names, notes and prices can be changed by staff in wp-admin → Ementa
 * (stored as changes on top of this file); adding or removing a dish is done here.
 *
 * Prices are in cents. Categories with 'columns' show one price per column (Regular | Menu or
 * Prato | Menu); categories without columns show a single price ('single'), and an item there with
 * two prices shows them inline with their labels.
 */

defined( 'ABSPATH' ) || exit;

$item = static function ( string $id, string $pt, string $en, array $prices, ?array $note = null, bool $per_unit = false ): array {
	return array(
		'id'       => $id,
		'name'     => array( 'pt' => $pt, 'en' => $en ),
		'note'     => $note,
		'prices'   => $prices,
		'per_unit' => $per_unit,
	);
};
$rm = static fn( int $regular, int $menu ): array => array( 'regular' => $regular, 'menu' => $menu );
$pm = static fn( int $prato, int $menu ): array => array( 'prato' => $prato, 'menu' => $menu );
$s  = static fn( int $single ): array => array( 'single' => $single );

return array(
	'menus' => array(
		array(
			'id'         => 'menu-turco',
			'name'       => array( 'pt' => 'Menu turco', 'en' => 'Turkish menu' ),
			'poster'     => 154,
			'categories' => array(
				array(
					'id'      => 'para-partilhar',
					'name'    => array( 'pt' => 'Para partilhar', 'en' => 'To share' ),
					'columns' => array(),
					'col'     => 1,
					'items'   => array(
						$item( 'palitos-de-mozzarella', 'Palitos de mozzarella', 'Mozzarella sticks', $s( 450 ) ),
						$item( 'aros-de-cebola', 'Aros de cebola', 'Onion rings', $s( 400 ) ),
						$item( 'asas-de-frango-piri-picante', 'Asas de frango piri-picante', 'Piri-piri chicken wings', $s( 450 ) ),
						$item( 'nacho-cheese-bites', 'Nacho cheese bites', 'Nacho cheese bites', $s( 450 ) ),
						$item( 'chamuca-de-frango', 'Chamuça de frango', 'Chicken samosa', $s( 150 ), null, true ),
						$item( 'pastel-de-bacalhau', 'Pastel de bacalhau', 'Salt cod fritter', $s( 150 ), null, true ),
						$item( 'nuggets-de-frango', 'Nuggets de frango', 'Chicken nuggets', $rm( 400, 600 ) ),
						$item( 'batata-frita', 'Batata frita', 'Fries', $s( 250 ) ),
						$item( 'arroz-branco', 'Arroz branco', 'White rice', $s( 250 ) ),
						$item( 'arroz-frito', 'Arroz frito', 'Fried rice', $s( 450 ) ),
						$item( 'pao-de-alho', 'Pão de alho', 'Garlic bread', $s( 450 ) ),
					),
				),
				array(
					'id'      => 'kebabs',
					'name'    => array( 'pt' => 'Kebabs e hambúrgueres', 'en' => 'Kebabs and burgers' ),
					'columns' => array( 'regular', 'menu' ),
					'col'     => 2,
					'items'   => array(
						$item( 'iskender', 'İskender', 'İskender', $rm( 750, 900 ) ),
						$item( 'doner-kebab', 'Döner kebab', 'Döner kebab', $rm( 550, 800 ) ),
						$item( 'kebab-prato', 'Kebab prato', 'Kebab plate', $rm( 700, 850 ) ),
						$item( 'doner-box', 'Döner box', 'Döner box', $rm( 550, 700 ) ),
						$item( 'durum', 'Dürüm', 'Dürüm', $rm( 600, 850 ) ),
						$item( 'hamburguer', 'Hambúrguer', 'Burger', $rm( 550, 800 ), array( 'pt' => 'Vaca · Frango · Vegetariano', 'en' => 'Beef · Chicken · Vegetarian' ) ),
						$item( 'falafel-prato', 'Falafel prato', 'Falafel plate', $rm( 700, 850 ) ),
						$item( 'falafel-durum', 'Falafel dürüm', 'Falafel dürüm', $rm( 600, 850 ) ),
					),
				),
				array(
					'id'      => 'arroz-e-caril',
					'name'    => array( 'pt' => 'Arroz e caril', 'en' => 'Rice and curry' ),
					'columns' => array( 'prato', 'menu' ),
					'col'     => 2,
					'items'   => array(
						$item( 'caril-de-frango', 'Caril de frango', 'Chicken curry', $pm( 900, 1050 ) ),
						$item( 'biryani-de-borrego', 'Biryani de borrego', 'Lamb biryani', $pm( 1050, 1200 ) ),
						$item( 'biryani-vegetariano', 'Biryani vegetariano', 'Vegetable biryani', $pm( 900, 1050 ) ),
						$item( 'biryani-com-camarao', 'Biryani com camarão', 'Prawn biryani', $pm( 1100, 1250 ) ),
						$item( 'biryani-de-frango', 'Biryani de frango', 'Chicken biryani', $pm( 950, 1100 ) ),
					),
				),
			),
		),
		array(
			'id'         => 'menu-portugues',
			'name'       => array( 'pt' => 'Menu português', 'en' => 'Portuguese menu' ),
			'poster'     => 155,
			'categories' => array(
				array(
					'id'      => 'da-grelha',
					'name'    => array( 'pt' => 'Da grelha', 'en' => 'From the grill' ),
					'columns' => array( 'prato', 'menu' ),
					'col'     => 1,
					'items'   => array(
						$item( 'hamburguer-no-prato', 'Hambúrguer no prato', 'Burger plate', $pm( 700, 850 ) ),
						$item( 'bitoque-de-vaca', 'Bitoque de vaca', 'Beef bitoque', $pm( 950, 1100 ) ),
						$item( 'bitoque-de-peru', 'Bitoque de peru', 'Turkey bitoque', $pm( 950, 1100 ) ),
						$item( 'espetada-de-peru', 'Espetada de peru', 'Turkey skewer', $pm( 950, 1100 ) ),
						$item( 'bifinhos-de-frango', 'Bifinhos de frango', 'Chicken steaks', $pm( 950, 1100 ) ),
						$item( 'perna-de-frango', 'Perna de frango', 'Chicken leg', $pm( 900, 1050 ) ),
					),
				),
				array(
					'id'      => 'peixe',
					'name'    => array( 'pt' => 'Peixe e mar', 'en' => 'Fish and seafood' ),
					'columns' => array( 'prato', 'menu' ),
					'col'     => 1,
					'items'   => array(
						$item( 'salmao-grelhado', 'Salmão grelhado', 'Grilled salmon', $pm( 1200, 1350 ) ),
						$item( 'dourada-grelhada', 'Dourada grelhada', 'Grilled sea bream', $pm( 1100, 1250 ) ),
						$item( 'robalo-grelhado', 'Robalo grelhado', 'Grilled sea bass', $pm( 1100, 1250 ) ),
						$item( 'polvo-a-lagareiro', 'Polvo à lagareiro', 'Polvo à lagareiro (octopus)', $pm( 1100, 1250 ) ),
					),
				),
				array(
					'id'      => 'massas',
					'name'    => array( 'pt' => 'Massas', 'en' => 'Pasta' ),
					'columns' => array( 'prato', 'menu' ),
					'col'     => 2,
					'items'   => array(
						$item( 'esparguete-com-frango', 'Esparguete com frango', 'Chicken spaghetti', $pm( 800, 950 ) ),
						$item( 'esparguete-com-camarao', 'Esparguete com camarão', 'Prawn spaghetti', $pm( 900, 1050 ) ),
						$item( 'macarrao-chines', 'Macarrão chinês', 'Chinese noodles', $pm( 850, 1000 ) ),
					),
				),
				array(
					'id'      => 'saladas',
					'name'    => array( 'pt' => 'Saladas e omeletes', 'en' => 'Salads and omelettes' ),
					'columns' => array( 'prato', 'menu' ),
					'col'     => 2,
					'items'   => array(
						$item( 'salada-de-frango', 'Salada de frango', 'Chicken salad', $pm( 850, 1000 ) ),
						$item( 'salada-de-atum', 'Salada de atum', 'Tuna salad', $pm( 850, 1000 ) ),
						$item( 'salada-mista', 'Salada mista', 'Mixed salad', $pm( 800, 950 ) ),
						$item( 'omelete-mista', 'Omelete mista', 'Mixed omelette', $pm( 750, 900 ) ),
					),
				),
			),
		),
	),
);
