<?php
// Hook pour intercepter la suppression d'un post (bien)
add_action('before_delete_post', 'delete_images_on_post_delete');

function delete_images_on_post_delete($post_id) {
    // Vérifiez si le post est de type 'bien' (ajustez le type de post selon vos besoins)
    if (get_post_type($post_id) === 'bien') {
        // Supprimer le dossier d'images personnalisé
        $upload_dir = wp_upload_dir();
        $bien_image_dir = trailingslashit($upload_dir['basedir']) . 'bien/' . $post_id;
        
        if (file_exists($bien_image_dir) && is_dir($bien_image_dir)) {
            // Supprimer récursivement le dossier et son contenu
            function delete_directory($dir) {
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
                    if (!delete_directory($dir . DIRECTORY_SEPARATOR . $item)) {
                        return false;
                    }
                }
                return rmdir($dir);
            }
            
            delete_directory($bien_image_dir);
            error_log("Dossier d'images supprimé : " . $bien_image_dir);
        }
        
        // Obtenez les attachments associés au post
        $attachments = get_posts(array(
            'post_type' => 'attachment',
            'posts_per_page' => -1,
            'post_parent' => $post_id,
            'fields' => 'ids',
        ));

        // Supprimez chaque attachment
        foreach ($attachments as $attachment_id) {
            wp_delete_attachment($attachment_id, true); // true indique de supprimer définitivement le fichier
        }
    }
}