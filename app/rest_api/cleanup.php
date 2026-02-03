<?php

// Nettoyer les dossiers d'images orphelins
add_action('rest_api_init', function() {
    register_rest_route('pixelea-immobilier', '/cleanup/orphaned-image-folders', array(
        'methods' => 'GET',
        'callback' => 'rest_api_cleanup_orphaned_image_folders',
        'permission_callback' => '__return_true', 
    ));
});

function rest_api_cleanup_orphaned_image_folders() {
    $upload_dir = wp_upload_dir();
    $bien_images_base_dir = trailingslashit($upload_dir['basedir']) . 'bien';
    
    // Vérifier si le dossier de base existe
    if (!file_exists($bien_images_base_dir) || !is_dir($bien_images_base_dir)) {
        return rest_ensure_response("Le dossier de base des images de biens n'existe pas.");
    }
    
    // Récupérer tous les dossiers dans uploads/bien/
    $folders = glob($bien_images_base_dir . '/*', GLOB_ONLYDIR);
    
    if (empty($folders)) {
        return rest_ensure_response("Aucun dossier d'images trouvé.");
    }
    
    // Récupérer tous les IDs des biens existants
    $existing_bien_ids = get_posts(array(
        'post_type' => 'bien',
        'post_status' => 'any',
        'posts_per_page' => -1,
        'fields' => 'ids'
    ));
    
    $deleted_folders = array();
    $errors = array();
    
    foreach ($folders as $folder) {
        $folder_name = basename($folder);
        
        // Vérifier si c'est bien un ID numérique
        if (!is_numeric($folder_name)) {
            continue; // Ignorer les dossiers qui ne sont pas des IDs
        }
        
        // Vérifier si le bien existe toujours
        if (!in_array((int)$folder_name, $existing_bien_ids)) {
            // Le bien n'existe plus, supprimer le dossier
            function delete_directory_recursive($dir) {
                if (!file_exists($dir)) {
                    return true;
                }
                if (!is_dir($dir)) {
                    return unlink($dir);
                }
                foreach (scandir($dir) as $item) {
                    if ($item == '.' || $item == '..') {
                        continue;
                    }
                    if (!delete_directory_recursive($dir . DIRECTORY_SEPARATOR . $item)) {
                        return false;
                    }
                }
                return rmdir($dir);
            }
            
            if (delete_directory_recursive($folder)) {
                $deleted_folders[] = $folder_name;
                error_log("Dossier orphelin supprimé : " . $folder);
            } else {
                $errors[] = "Erreur lors de la suppression du dossier : " . $folder_name;
            }
        }
    }
    
    $response = array(
        'deleted_folders' => $deleted_folders,
        'deleted_count' => count($deleted_folders),
        'errors' => $errors
    );
    
    if (empty($deleted_folders)) {
        $response['message'] = "Aucun dossier orphelin à supprimer.";
    } else {
        $response['message'] = count($deleted_folders) . " dossier(s) orphelin(s) supprimé(s).";
    }
    
    return rest_ensure_response($response);
}

// Lister les dossiers orphelins sans les supprimer (pour vérification)
add_action('rest_api_init', function() {
    register_rest_route('pixelea-immobilier', '/cleanup/list-orphaned-folders', array(
        'methods' => 'GET',
        'callback' => 'rest_api_list_orphaned_folders',
        'permission_callback' => '__return_true', 
    ));
});

function rest_api_list_orphaned_folders() {
    $upload_dir = wp_upload_dir();
    $bien_images_base_dir = trailingslashit($upload_dir['basedir']) . 'bien';
    
    if (!file_exists($bien_images_base_dir) || !is_dir($bien_images_base_dir)) {
        return rest_ensure_response("Le dossier de base des images de biens n'existe pas.");
    }
    
    $folders = glob($bien_images_base_dir . '/*', GLOB_ONLYDIR);
    
    if (empty($folders)) {
        return rest_ensure_response(array('orphaned_folders' => array(), 'count' => 0));
    }
    
    $existing_bien_ids = get_posts(array(
        'post_type' => 'bien',
        'post_status' => 'any',
        'posts_per_page' => -1,
        'fields' => 'ids'
    ));
    
    $orphaned_folders = array();
    
    foreach ($folders as $folder) {
        $folder_name = basename($folder);
        
        if (!is_numeric($folder_name)) {
            continue;
        }
        
        if (!in_array((int)$folder_name, $existing_bien_ids)) {
            $orphaned_folders[] = array(
                'folder_id' => $folder_name,
                'folder_path' => $folder,
                'size_mb' => round(folder_size($folder) / (1024 * 1024), 2)
            );
        }
    }
    
    return rest_ensure_response(array(
        'orphaned_folders' => $orphaned_folders,
        'count' => count($orphaned_folders)
    ));
}

// Fonction utilitaire pour calculer la taille d'un dossier
function folder_size($dir) {
    $size = 0;
    foreach (glob(rtrim($dir, '/') . '/*', GLOB_NOSORT) as $each) {
        $size += is_file($each) ? filesize($each) : folder_size($each);
    }
    return $size;
}
