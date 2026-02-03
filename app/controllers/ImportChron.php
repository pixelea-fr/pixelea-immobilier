<?php

// Définir une fonction pour exécuter la tâche cron
function import_bien_cron() {
    error_log('Tâche cron import_bien_cron exécutée');
    echo "import_bien_cron";
        die('ImportChron.php');
}

// Enregistrer la tâche cron lors de l'activation du plugin ou du thème
function activer_import_bien_cron() {
    if ( ! wp_next_scheduled( 'import_bien_cron' ) ) {
        wp_schedule_event( time(), 'hourly', 'import_bien_cron' );
    }
}
register_activation_hook( __FILE__, 'activer_import_bien_cron' );

// Supprimer la tâche cron lors de la désactivation du plugin ou du thème
function desactiver_import_bien_cron() {
    wp_clear_scheduled_hook( 'import_bien_cron' );
}
register_deactivation_hook( __FILE__, 'desactiver_import_bien_cron' );

// Ajouter l'action à exécuter lors de l'heure programmée
add_action( 'import_bien_cron', 'import_bien_cron' );