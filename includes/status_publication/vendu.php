<?php
if ( ! function_exists('ng1_immo_status') ) {

// Register Custom Status
function ng1_immo_status() {

	$args = array(
		'label'                     => _x( 'vendu', 'Status General Name', 'ng1' ),
		'label_count'               => _n_noop( 'vendu (%s)',  'vendus (%s)', 'ng1' ), 
		'public'                    => true,
		'show_in_admin_all_list'    => true,
		'show_in_admin_status_list' => true,
		'exclude_from_search'       => false,
	);
	register_post_status( 'Vendu', $args );

}
add_action( 'init', 'ng1_immo_status', 0 );

}