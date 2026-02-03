<?php

add_action('rest_api_init', function() {
    register_rest_route('pixelea-immobilier', '/import/bien_a_modifier', array(
        'methods' => 'GET',
        'callback' => 'rest_api_import_bien_a_modifier',
        'permission_callback' => '__return_true', 
    ));
});

function rest_api_import_bien_a_modifier(){
    $import = new CSVImport();
    $import->obtenir_biens_a_modifier();
    return true;
}



add_action('rest_api_init', function() {
    register_rest_route('pixelea-immobilier', '/import/nouveau_bien', array(
        'methods' => 'GET',
        'callback' => 'rest_api_import_nouveau_bien',
        'permission_callback' => '__return_true', 
    ));
});


function rest_api_import_nouveau_bien(){

    $wp_root_path = ABSPATH;
    $wp_load_path = $wp_root_path . 'wp-load.php';
    if (file_exists($wp_load_path)) {
        require_once($wp_load_path);

        $import = new CSVImport();
        $new_bien_data_unique=  array_unique($import->obtenir_nouveau_biens(), SORT_REGULAR);
        $new_bien_data= array_values($new_bien_data_unique);

        foreach($new_bien_data as $data){
            $import->importSingle($data);
        }
        return rest_ensure_response("Import termine.");
    } else {
        // Retourner une erreur si le fichier wp-load.php n'existe pas
        return new WP_Error('wp_load_error', 'Le fichier wp-load.php n\'a pas été trouvé.', array('status' => 500));
    }
}

add_action('rest_api_init', function() {
    register_rest_route('pixelea-immobilier', '/import/maj', array(
        'methods' => 'GET',
        'callback' => 'rest_api_maj_nouveau_bien',
        'permission_callback' => '__return_true', 
    ));
});


function rest_api_maj_nouveau_bien(){

    $wp_root_path = ABSPATH;

    // Chemin absolu vers le fichier wp-load.php
    $wp_load_path = $wp_root_path . 'wp-load.php';

    // Vérifier si le fichier wp-load.php existe
    if (file_exists($wp_load_path)) {
        // Inclure le fichier wp-load.php
        require_once($wp_load_path);

// Votre code ici, y compris l'appel à la fonction ng1AddImgFromUrl

        $import = new CSVImport();
        $new_bien_data=  $import->obtenir_biens_a_modifier_data();
        /*
        ?>
        <pre><?php var_dump($new_bien_data); ?></pre>
        <?php
        */
        foreach($new_bien_data as $data){
            $import->importSingle($data);
        }
        return rest_ensure_response("Bien a modifier.");
    } else {
        // Retourner une erreur si le fichier wp-load.php n'existe pas
        return new WP_Error('wp_load_error', 'Le fichier wp-load.php n\'a pas été trouvé.', array('status' => 500));
    }
}

// MAJ DES DONNÉES DES BIENS EXISTANTES
//-------------------------------------------------------------------------
add_action('rest_api_init', function() {
    register_rest_route('pixelea-immobilier', '/import/force-maj-data', array(
        'methods' => 'GET',
        'callback' => 'rest_api_force_maj_biens_existants',
        'permission_callback' => '__return_true', 
    ));
});

function rest_api_force_maj_biens_existants(){

        $import = new CSVImport();
        $new_bien_data=  $import->force_maj_existing_bien_data();

        return rest_ensure_response("Maj des images terminee.");
   
}

// MAJ DES IMAGES DES BIENS EXISTANTES
//-------------------------------------------------------------------------
add_action('rest_api_init', function() {
    register_rest_route('pixelea-immobilier', '/import/force-maj-images', array(
        'methods' => 'GET',

        'callback' => 'rest_api_force_maj_images_biens_existants',
        'permission_callback' => '__return_true', 
    ));
});

function rest_api_force_maj_images_biens_existants(){

        $import = new CSVImport();
        $new_bien_images=  $import->force_maj_existing_bien_images();

        return rest_ensure_response("Maj des biens existants terminee.");
   
}
// MAJ DES DONNÉES D'UN BIEN A PARTIR DE SA REF
//-------------------------------------------------------------------------
add_action('rest_api_init', function() {
    register_rest_route('pixelea-immobilier', '/import/maj-data-bien/(?P<ref>[a-zA-Z0-9.-]+)', array(
        'methods' => 'GET',
        'callback' => 'rest_api_force_maj_bien_existant',
        'permission_callback' => '__return_true', 
    ));
});

function rest_api_force_maj_bien_existant($data) {
    // Récupérer le paramètre supplémentaire
    $import = new CSVImport();
    $ref= $data['ref'];
    $new_bien_data=  $import->force_maj_existing_bien_data("default", $ref);

    return rest_ensure_response(" :) Maj des donnees du bien $ref realise.");
}

// MAJ DES DISPONIBILITES DE TOUS LES BIENS
//-------------------------------------------------------------------------

add_action('rest_api_init', function() {
    register_rest_route('pixelea-immobilier', '/import/maj-disponibilite', array(
        'methods' => 'GET',
        'callback' => 'rest_api_maj_disponibilite',
        'permission_callback' => '__return_true', 
    ));
});

function rest_api_maj_disponibilite(){
        $import = new CSVImport();
        $new_bien_data=  $import->maj_disponibilite();
        return rest_ensure_response("Import exécuté avec succès.");
   
}

// DELETE METAS  D'UN BIEN A PARTIR DE SA REF
//-------------------------------------------------------------------------
add_action('rest_api_init', function() {
    register_rest_route('pixelea-immobilier', '/import/delete-metadata/(?P<ref>[a-zA-Z0-9.-]+)', array(
        'methods' => 'GET',
        'callback' => 'rest_api_delete_metadata_bien_existant',
        'permission_callback' => '__return_true', 
    ));
});

function rest_api_delete_metadata_bien_existant($data) {
    // Récupérer le paramètre supplémentaire
    $import = new CSVImport();
    $ref= $data['ref'];
    $new_bien_data=  $import->delete_metadata_by_ref($ref);

    return rest_ensure_response(" :) Suppression des metas du bien $ref realisee.");
}
// DELETE EMPTY META
//-------------------------------------------------------------------------
add_action('rest_api_init', function() {
    register_rest_route('pixelea-immobilier', '/import/delete-empty-metadata/(?P<ref>[a-zA-Z0-9.-]+)', array(
        'methods' => 'GET',
        'callback' => 'rest_api_delete_empty_metadata_bien_existant',
        'permission_callback' => '__return_true', 
    ));
});

function rest_api_delete_empty_metadata_bien_existant($data) {
    // Récupérer le paramètre supplémentaire
    $import = new CSVImport();
    $ref= $data['ref'];
    $new_bien_data=  $import->delete_metadata_by_ref($ref, true);

    return rest_ensure_response(" :) Suppression des metas vides du bien $ref realisee.");
}
// DELETE EMPTY META
//-------------------------------------------------------------------------
add_action('rest_api_init', function() {
    register_rest_route('pixelea-immobilier', '/import/delete-metadata/(?P<meta>[a-zA-Z0-9.-_]+)', array(
        'methods' => 'GET',
        'callback' => 'rest_api_delete_metadata_bien',
        'permission_callback' => '__return_true', 
    ));
});

function rest_api_delete_metadata_bien($request) {
    // Récupérer le paramètre 'meta' depuis la requête
    $meta_name = $request->get_param('meta');

    // Vérifier que le paramètre n'est pas nul ou vide
    if (!empty($meta_name)) {
        // Récupérer tous les posts de type "bien"
        $args = array(
            'post_type' => 'bien',
            'post_status' => 'any', // Récupérer tous les statuts de posts
            'numberposts' => -1 // Pas de limite au nombre de posts
        );
        $posts = get_posts($args);
        
        // Supprimer la métadonnée pour chaque post
        foreach ($posts as $post) {
            delete_post_meta($post->ID, $meta_name);
        }

        // Réponse de confirmation
        return rest_ensure_response(" :) TOutes les méta $meta_name on été supprimer dans tous les biens");
    } else {
        // Réponse en cas de paramètre meta nul
        return new WP_Error('rest_invalid_param', 'Le paramètre meta est nul ou vide.', array('status' => 400));
    }
}

// GET DUPLICATE REF
//-------------------------------------------------------------------------
add_action('rest_api_init', function() {
    register_rest_route('pixelea-immobilier', '/import/get-duplicate-ref', array(
        'methods' => 'GET',
        'callback' => 'rest_api_get_duplicate_002_ref_meta_values',
        'permission_callback' => '__return_true', 
    ));
});

function rest_api_get_duplicate_002_ref_meta_values() {
    // Récupérer le paramètre supplémentaire
    $import = new CSVImport();
    $duplicates=  $import->get_duplicate_002_ref_meta_values();
    if(!empty($duplicates)){
       return print_r($duplicates);
    }else{
        return rest_ensure_response("Aucune reference dupliquee");
    }
    
}
// DELETE DUPLICATE REF
//-------------------------------------------------------------------------
add_action('rest_api_init', function() {
    register_rest_route('pixelea-immobilier', '/import/delete-duplicate-ref', array(
        'methods' => 'GET',
        'callback' => 'rest_api_delete_duplicate_002_ref_meta_values',
        'permission_callback' => '__return_true', 
    ));
});

function rest_api_delete_duplicate_002_ref_meta_values() {
    // Récupérer le paramètre supplémentaire
    $import = new CSVImport();
    $duplicates=  $import->delete_duplicate_ref();
    return rest_ensure_response("Doublons supprimees");
}
// LIST OLD REF
//-------------------------------------------------------------------------
add_action('rest_api_init', function() {
    register_rest_route('pixelea-immobilier', '/import/list-old-ref', array(
        'methods' => 'GET',
        'callback' => 'rest_api_list_old_ref',
        'permission_callback' => '__return_true', 
    ));
});

function rest_api_list_old_ref() {
    // Récupérer le paramètre supplémentaire
    $import = new CSVImport();
    $old_ref=  $import->list_ids_biens_not_in_file();
    ob_start();

    echo "nombre de ref : ".count($old_ref) . " => "; 
    foreach($old_ref as $ref){
        echo $ref ." | ";
    }
   $out = ob_get_clean();
    return rest_ensure_response("Liste des biens non presents dans le fichier : ".$out);
}

// `TRAITEMENT SUR LES BIENS QUI NE SONT PAS PRESENTS DANS LE FICHIER
//-------------------------------------------------------------------------
add_action('rest_api_init', function() {
    register_rest_route('pixelea-immobilier', '/import/treat-old-ref', array(
        'methods' => 'GET',
        'callback' => 'rest_api_treat_old_ref',
        'permission_callback' => '__return_true', 
    ));
});

function rest_api_treat_old_ref() {
    // Récupérer le paramètre supplémentaire
    $import = new CSVImport();
    $old_ref=  $import->list_ids_biens_not_in_file();


    foreach($old_ref as $post_id){
        $post_data = array(
            'ID' => $post_id,
            'post_status' => 'draft', // Définir le statut sur Brouillon
        );
        
        // Mettre à jour le post
        wp_update_post($post_data);
    
    }

    return rest_ensure_response("Les biens non presents dans le fichier ont ete mis en Brouillon.");
}


// Publish ref Present in files
//-------------------------------------------------------------------------
add_action('rest_api_init', function() {
    register_rest_route('pixelea-immobilier', '/import/publish-present-in-file', array(
        'methods' => 'GET',
        'callback' => 'rest_api_publish_present_in_files',
        'permission_callback' => '__return_true', 
    ));
});

function rest_api_list_publish_present_in_files() {
    // Récupérer le paramètre supplémentaire
    $import = new CSVImport();
    $all_ref=  $import->list_ids_biens_in_db_and_in_file();
    ob_start();

    echo "nombre de ref : ".count($all_ref) . " => "; 
    foreach($all_ref as $ref){
        echo $ref ." | ";
    }
   $out = ob_get_clean();
    return rest_ensure_response("Liste des biens non presents dans le fichier : ".$out);
}
function rest_api_publish_present_in_files() {
    // Récupérer le paramètre supplémentaire
    $import = new CSVImport();
    $all_ref=  $import->list_ids_biens_in_db_and_in_file();

    foreach($all_ref as $id){
        // Vérifier si la post meta 'status' est définie sur 'vendu'
        $status = get_post_meta($id, '136_etat_interieur', true);
        if( strtolower($status) == 'vendu') {

            // Si le statut est 'vendu', définir le statut du post sur 'archive'
            $post_status = 'archive';
        } else {
            // Sinon, définir le statut du post sur 'publish'
            $post_status = 'publish';
        }
    
        $post_data = array(
            'ID'          => $id,
            'post_status' => $post_status
        );
        wp_update_post($post_data);
    }
   
    return rest_ensure_response("Les biens present dans le fichier ont ete mis en publier ");
}
/*
/wp-json/pixelea-immobilier/import/bien_a_modifier

/wp-json/pixelea-immobilier/import/maj
/wp-json/pixelea-immobilier/import/force-maj-data
/wp-json/pixelea-immobilier/import/maj-data-bien/{ref}
/wp-json/pixelea-immobilier/import/delete-metadata/{ref}
/wp-json/pixelea-immobilier/import/delete-empty-metadata/{ref}
*/


