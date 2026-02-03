<?php 
class CSVImport implements ImportStrategy {
    public function obtenir_biens_a_modifier_data($file="default") {
        $donnees_import = array();
         global $wpdb;
         if($file=="default") $file = get_option('ng1_immobilier_import_file_path');
     
         if($file != ''){
             $tempDir=ng1UnzipFile(  WP_CONTENT_DIR.$file);
             $fichierAnnonces = $tempDir . '/Annonces.csv';
             if (file_exists($fichierAnnonces)) {
                 $donnees_import = csv_string_to_array(file_get_contents($fichierAnnonces), $delimiter ='!#');
             }      
         }
        $jsonMapping = json_decode(file_get_contents(__DIR__ . '/csvDataColumns.json'), true);
 
         // Définir le nom de la table contenant les métadonnées des biens
         $table_meta = $wpdb->prefix . 'postmeta';
     
         // Initialiser un tableau pour stocker les IDs des biens à modifier
         $ids_biens = array();
 
         $dataFromImport = array_map(function($row) use ($jsonMapping) {
             return replaceKeysByJsonData($row, $jsonMapping);
         }, $donnees_import);
         //var_dump($dataFromImport);
         $args = array(
             'post_type' => 'bien',
             'posts_per_page' => -1,
         );
         
         // 2. On exécute la WP Query
         $query = new WP_Query( $args );
         
         // 3. On lance la boucle !
         if( $query->have_posts() ) : while( $query->have_posts() ) : $query->the_post();
           $ref_current = get_post_meta(get_the_ID(), '002_ref', true);
           $modif_current = get_post_meta(get_the_ID(), '139_date_modification', true);
         foreach ($dataFromImport as $data) {
        
             if( isset($data['002_ref']) &&  $data['002_ref'] === $ref_current ) {
                 if( isset($data['139_date_modification']) && !empty($modif_current) && $data['139_date_modification'] != $modif_current ){
                    echo $data['002_ref'].'('. get_the_ID().' - '.$ref_current.' '.$data['002_ref'].') : '.$modif_current.'=> '.$data['139_date_modification'].'       ';
                    $ids_biens[ get_the_ID()] = $data;
                 }
          
             }
         }
 
         endwhile;
         endif;
         
         // 4. On réinitialise à la requête principale (important)
         wp_reset_postdata();
   
         return $ids_biens;
     }
    public function obtenir_biens_a_modifier($file="default") {
       $donnees_import = array();
        global $wpdb;
        if($file=="default") $file = get_option('ng1_immobilier_import_file_path');
    
        if($file != ''){
            $tempDir=ng1UnzipFile(  WP_CONTENT_DIR.$file);
            $fichierAnnonces = $tempDir . '/Annonces.csv';
            if (file_exists($fichierAnnonces)) {
                $donnees_import = csv_string_to_array(file_get_contents($fichierAnnonces), $delimiter ='!#');
            }      
        }
       $jsonMapping = json_decode(file_get_contents(__DIR__ . '/csvDataColumns.json'), true);

        // Définir le nom de la table contenant les métadonnées des biens
        $table_meta = $wpdb->prefix . 'postmeta';
    
        // Initialiser un tableau pour stocker les IDs des biens à modifier
        $ids_biens = array();

        $dataFromImport = array_map(function($row) use ($jsonMapping) {
            return replaceKeysByJsonData($row, $jsonMapping);
        }, $donnees_import);
        //var_dump($dataFromImport);
        $args = array(
            'post_type'      => 'bien',
            'posts_per_page' => -1,
            'fields'         => 'ids' // Récupérer uniquement les IDs des posts pour réduire la charge
        );
        
        // Exécuter la WP Query
        $query = new WP_Query($args);
        
        // Vérifier si des posts sont trouvés
        if($query->have_posts()) {
            // Parcourir les posts
            foreach($query->posts as $post_id) {
                $ref_current = get_post_meta($post_id, '002_ref', true);
                $modif_current = get_post_meta($post_id, '139_date_modification', true);
    
                // Parcourir les données importées
                foreach ($dataFromImport as $data) {
                    if(isset($data['002_ref']) && $data['002_ref'] == $ref_current) {
                        if(isset($data['139_date_modification']) && $data['139_date_modification'] != $modif_current) {
                            $ids_biens[] = $post_id;
                            break; // Sortir de la boucle interne si la modification est détectée
                        }
                    }
                }
            }
        }
        
        // Réinitialiser la requête principale
        wp_reset_postdata();
        return $ids_biens;
    }

    public function get_bien_id_by_ref($ref) {
        // Construire les arguments de la requête pour trouver les posts avec la méthode meta '002_ref'
        $query_args = array(
            'post_type'      => 'bien',
            'meta_key'       => '002_ref',
            'meta_value'     => $ref,
            'posts_per_page' => 1, // Limiter à un seul post pour optimiser les performances
            'fields'         => 'ids', // Seulement récupérer les IDs des posts pour réduire la charge
            'post_status'    => ['any',"trash",'archive']
        );
    
        // Exécuter la requête
        $query = new WP_Query($query_args);
    
        // Vérifier si des posts sont trouvés
        if ($query->found_posts > 0) {
            // Retourner l'ID du premier post avec la méthode meta '002_ref'
            return $query->posts[0];
        } else {
            // Retourner faux si aucun post avec la méthode meta '002_ref' n'est trouvé
            return false;
        }
    }
    public function bien_existe_deja($ref) {
        // Construire les arguments de la requête pour trouver les posts avec la même meta '002_ref'
        $query_args = array(
            'post_type'      => 'bien',
            'meta_key'       => '002_ref',
            'meta_value'     => $ref,
            'posts_per_page' => 1, // Limiter à un seul post pour optimiser les performances
            'fields'         => 'ids', // Seulement récupérer les IDs des posts pour réduire la charge
            'post_status'    =>  ['any',"trash",'archive','pending']
        );
    
        // Exécuter la requête
        $query = new WP_Query($query_args);
    
        // Vérifier si des posts sont trouvés
        if ($query->found_posts > 0) {
            // Retourner vrai si un post avec la même meta '002_ref' est trouvé
            return true;
        } else {
            // Retourner faux si aucun post avec la même meta '002_ref' n'est trouvé
            return false;
        }
    }
    
    public function list_all_ref_in_db() {
        $args = array(
            'post_type'      => 'bien',
            'posts_per_page' => -1, // Affiche tous les biens, pas besoin de limiter
            'fields'         => 'ids', // On récupère juste les ID des posts pour plus de performance
            'meta_key'       => '002_ref', // On spécifie la clé meta à récupérer
            'post_status'    => ['any',"trash",'archive','pending']
        );
    
        // On exécute la WP Query
        $query = new WP_Query( $args );
    
        // On récupère les références
        $list_ref = array_map( function( $post_id ) {
            return get_post_meta( $post_id, '002_ref', true );
        }, $query->posts );
    
        // On réinitialise les données du post
        wp_reset_postdata();
    
        return $list_ref;
    }
    public function list_all_ref_in_file($file="default") {
      
            $donnees_import = array();
            global $wpdb;
            if($file=="default") $file = get_option('ng1_immobilier_import_file_path');
        
            if($file != ''){
                $tempDir=ng1UnzipFile(  WP_CONTENT_DIR.$file);
                $fichierAnnonces = $tempDir . '/Annonces.csv';
                if (file_exists($fichierAnnonces)) {
                    $donnees_import = csv_string_to_array(file_get_contents($fichierAnnonces), $delimiter ='!#');
                }      
            }
           $jsonMapping = json_decode(file_get_contents(__DIR__ . '/csvDataColumns.json'), true);
    
            // Initialiser un tableau pour stocker les IDs des biens à modifier
            $all_ref = array();
    
            $dataFromImport = array_map(function($row) use ($jsonMapping) {
                return replaceKeysByJsonData($row, $jsonMapping);
            }, $donnees_import);
    
              foreach ($dataFromImport as $data) {
        
                  if(isset($data['002_ref'])) { // $bien_existe_deja
                    $all_ref[]= $data['002_ref'];

                  }
            
              }

            return $all_ref;
    }
    public function list_biens_not_in_file($file="default") {
        $ref_db=$this->list_all_ref_in_db();
        $ref_file=$this->list_all_ref_in_file($file);
        return array_diff($ref_db,$ref_file);
    }
    public function list_biens_in_db_and_in_file($file="default") {
        $ref_db=$this->list_all_ref_in_db();
        $ref_file=$this->list_all_ref_in_file($file);
        return array_intersect($ref_db,$ref_file);
    }
    public function list_ids_biens_not_in_file($file="default") {
        $ref_not_in_file=$this->list_biens_not_in_file($file);
        $ref_db=array();
       foreach($ref_not_in_file as $ref) {
           $ref_db[]= $this->get_bien_id_by_ref($ref);
       }
        return $ref_db;
    }
    public function list_ids_biens_in_db_and_in_file($file="default") {
        $ref_not_in_file=$this->list_biens_in_db_and_in_file($file);
        $ref_db=array();
       foreach($ref_not_in_file as $ref) {
           $ref_db[]= $this->get_bien_id_by_ref($ref);
       }
        return $ref_db;
    }
    public function obtenir_nouveau_biens($file="default") {
        $donnees_import = array();    
        if($file == "default") {
            $file = get_option('ng1_immobilier_import_file_path');
        }
    
        if($file != '') {
            $tempDir = ng1UnzipFile(WP_CONTENT_DIR . $file);
            $fichierAnnonces = $tempDir . '/Annonces.csv';
            if (file_exists($fichierAnnonces)) {
                $donnees_import = csv_string_to_array(file_get_contents($fichierAnnonces), $delimiter ='!#');
            }      
        }
    
        $jsonMapping = json_decode(file_get_contents(__DIR__ . '/csvDataColumns.json'), true);
    
        // Initialiser un tableau pour stocker les données des nouveaux biens
        $new_posts_data = array();
    
        // Transformer les données importées en utilisant le mapping JSON
        $dataFromImport = array_map(function($row) use ($jsonMapping) {
            return replaceKeysByJsonData($row, $jsonMapping);
        }, $donnees_import);
    
        foreach ($dataFromImport as $data) {
            // Vérifier si le bien existe déjà
            if(isset($data['002_ref']) && !$this->bien_existe_deja($data['002_ref'])) {
                $new_posts_data[] = $data;
            }
        }
    
        return $new_posts_data;
    }
    
     public function importSingle($data){
        $post_title = str_replace('"', '', $data['002_ref']);

                $post_args = [
                    'post_title'   => $post_title,
                    //'post_content' => json_encode($data),
                    'post_content' => '',
                    'post_status'  => 'publish',
                    'post_type'    => 'bien',
                ];

                $existing_post = ng1_get_post_by_title($post_title,"bien");
                //$existing_post = $this->get_bien_id_by_ref($ref);
                if ($existing_post) {

                    $post_id = $existing_post->ID;
                    foreach ($data as $meta_key => $meta_value) {
                        update_post_meta($post_id, $meta_key, str_replace('"', '', $meta_value));
                    }

                    $this->processTerms($post_id, $data);

                } else {
                    $post_id = wp_insert_post($post_args);

                    if (!is_wp_error($post_id)) {
                        foreach ($data as $meta_key => $meta_value) {
                            add_post_meta($post_id, $meta_key, str_replace('"', '', $meta_value), true);
                        }
                        $this->processTerms($post_id, $data);
                    }
                }
                foreach ($data as $meta_key => $meta_value) {
                    if (strpos($meta_key, '_photo_') !== false && !empty($meta_value)) {  
                    

                        // Si la clé contient le mot "photo", enregistrer l'image
                        $this->processImage($post_id, $meta_key, str_replace('"', '',$meta_value));
                        
                    } 
                }
   
     }
    private function convertir_date_to_order($date) {
        // Vérifier si la date est au format 'dd/mm/yyyy'
        if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $date)) {
            // Créer un objet DateTime à partir de la date
            $dateObj = DateTime::createFromFormat('d/m/Y', $date);
            // Retourner la date au format 'Y-m-d'
            return $dateObj->format('Ymd');
        } else {
            // Retourner null si la date n'est pas au bon format
            return $date;
        }
    }
     public function importSingleDataOnly($data){
        $post_title = str_replace('"', '', $data['002_ref']);

        $post_args = [
            'post_title'   => $post_title,
            'post_content' => '',
            'post_status'  => 'publish',
            'post_type'    => 'bien',
        ];

        $existing_post = ng1_get_post_by_title($post_title,"bien");

        if ($existing_post) {

            $post_id = $existing_post->ID;
            foreach ($data as $meta_key => $meta_value) {
                if (! strpos($meta_key, '_photo_')){
                    update_post_meta($post_id, $meta_key, str_replace('"', '', $meta_value));
                }
                if (strpos($meta_key, '_date_mandat')){
                    update_post_meta($post_id, "order", $this->convertir_date_to_order(str_replace('"', '', $meta_value)));
                }
               
            }

            $this->processTerms($post_id, $data);

        } 
     }
     public function importSingleImagesOnly($data){
        $post_title = str_replace('"', '', $data['002_ref']);

        $post_args = [
            'post_title'   => $post_title,
            'post_content' => '',
            'post_status'  => 'publish',
            'post_type'    => 'bien',
        ];

        $existing_post = ng1_get_post_by_title($post_title,"bien");

        if ($existing_post) {

            $post_id = $existing_post->ID;
         foreach ($data as $meta_key => $meta_value) {
             if (strpos($meta_key, '_photo_')){
                if(!empty($meta_value)){
                    $post_meta_current =get_post_meta($post_id, str_replace('_photo_', '_photourl_', $meta_key));
                    if(isset($post_meta_current[0]))
                        $post_meta_value = $post_meta_current[0];
                        if($post_meta_value != $meta_value){
                         //  echo $post_id."\n";
                         //  echo  $meta_key."\n";
                         //  echo $post_meta_value ;
                         //  echo "\n";
                         //  echo $meta_value;
                         //  echo "\n";
                   
                                $this->processImage($post_id, $meta_key, str_replace('"', '',$meta_value));
                        
                            //
                            // on doit modifier la meta 
                        }
                    
                    //var_dump($current_value);
                    //
                    //var_dump($meta_value);

                }
              
                 //update_post_meta($post_id, $meta_key, str_replace('"', '', $meta_value));
             }
            
         }

         //$this->processTerms($post_id, $data);

        } 
     }
     public function  force_maj_existing_bien_data($file="default",$ref=false){
        $donnees_import = array();
        global $wpdb;
        if($file=="default") $file = get_option('ng1_immobilier_import_file_path');

        if($file != ''){
            $tempDir=ng1UnzipFile(  WP_CONTENT_DIR.$file);
            $fichierAnnonces = $tempDir . '/Annonces.csv';
            if (file_exists($fichierAnnonces)) {
                $donnees_import = csv_string_to_array(file_get_contents($fichierAnnonces), $delimiter ='!#');
            }      
        }
    
       $jsonMapping = json_decode(file_get_contents(__DIR__ . '/csvDataColumns.json'), true);

        // Définir le nom de la table contenant les métadonnées des biens
        $table_meta = $wpdb->prefix . 'postmeta';
    
        // Initialiser un tableau pour stocker les IDs des biens à modifier
        $new_posts_data = array();

        $dataFromImport = array_map(function($row) use ($jsonMapping) {
            return replaceKeysByJsonData($row, $jsonMapping);
        }, $donnees_import);

        //die(print_r($dataFromImport));
        if(isset($ref) && !empty($ref)){
           foreach ($dataFromImport as $data) {
               if(isset($data['002_ref']) && $this->bien_existe_deja($data['002_ref']) == true) { // $bien_existe_deja
                    if( !empty($data['002_ref']) && $data['002_ref'] === $ref){
                        $this->importSingleDataOnly($data);
                    }
               
               }
           }
        }else{
            foreach ($dataFromImport as $data) {
                if(isset($data['002_ref']) && $this->bien_existe_deja($data['002_ref']) == true) { // $bien_existe_deja
                    $this->importSingleDataOnly($data);
                }
            }
        }

        return $new_posts_data;
     }
     public function  force_maj_existing_bien_images($file="default",$ref=false){
        $donnees_import = array();
        global $wpdb;
        if($file=="default") $file = get_option('ng1_immobilier_import_file_path');

        if($file != ''){
            $tempDir=ng1UnzipFile(  WP_CONTENT_DIR.$file);
            $fichierAnnonces = $tempDir . '/Annonces.csv';
            if (file_exists($fichierAnnonces)) {
                $donnees_import = csv_string_to_array(file_get_contents($fichierAnnonces), $delimiter ='!#');
            }      
        }
    
       $jsonMapping = json_decode(file_get_contents(__DIR__ . '/csvDataColumns.json'), true);

        // Définir le nom de la table contenant les métadonnées des biens
        $table_meta = $wpdb->prefix . 'postmeta';
    
        // Initialiser un tableau pour stocker les IDs des biens à modifier
        $new_posts_data = array();

        $dataFromImport = array_map(function($row) use ($jsonMapping) {
            return replaceKeysByJsonData($row, $jsonMapping);
        }, $donnees_import);

        //die(print_r($dataFromImport));
        if(isset($ref) && !empty($ref)){
           foreach ($dataFromImport as $data) {
               if(isset($data['002_ref']) && $this->bien_existe_deja($data['002_ref']) == true) { // $bien_existe_deja
                    if( !empty($data['002_ref']) && $data['002_ref'] === $ref){
                        $this->importSingleImagesOnly($data);
                    }
               
               }
           }
        }else{
            foreach ($dataFromImport as $data) {
                if(isset($data['002_ref']) && $this->bien_existe_deja($data['002_ref']) == true) { // $bien_existe_deja
                    $this->importSingleImagesOnly($data);
                }
            }
        }

        return $new_posts_data;
     }
    public function import($file) {
        // Chemin du fichier JSON de progression
            $progressFilePath = WP_CONTENT_DIR . '/progress_data.json';
            // Vérifier si le fichier existe
            if (file_exists($progressFilePath)) {
                // Si le fichier existe, lire son contenu
                $existingProgressData = file_get_contents($progressFilePath);
                // Convertir le JSON en tableau PHP
                $progressDataArray = json_decode($existingProgressData, true);
            } else {
                // Si le fichier n'existe pas, initialiser le tableau de progression
                $progressDataArray = array();
            }
            // Récupérer les données du fichier CSV
            $data = parseImportFileCsv($file);

 

            if (isset($data) && !empty($data) && is_array($data)) {
                // Calculer le nombre total de lignes
                $total_rows = count($data);
           
                $limit=50000;
                $start_line = 280;
                $current_row =$start_line;
                $end_line = 300;

                if ($start_line > $total_rows) {
                    // La ligne de début dépasse le nombre total de lignes
                    // Vous pouvez gérer cette situation selon vos besoins
                    echo "La ligne de début dépasse le nombre total de lignes.";
                    // Sortir de la boucle ou faire d'autres actions nécessaires
                } else {
                    $sliced_data = array_slice($data, $start_line - 1, $end_line - $start_line + 1);
                    foreach ($sliced_data  as $item) {
                        $current_row++;
            
                        // Calculer le pourcentage d'avancement
                        $progress_percentage = ($current_row / $total_rows) * 100;
                        $formatted_percentage = number_format($progress_percentage, 0) . '%';
            
                        // Ajouter les données de progression à un tableau
                        $progressData = array(
                            'percentage' => $formatted_percentage,
                            'current_row' => $current_row,
                            'total_rows' => $total_rows
                        );
                        $progressDataArray[] = $progressData;
        

                        // Appeler la fonction d'import pour chaque bien
                        if($current_row <= $limit){
                            $this->importBien($item);
                            WP_Filesystem();
                            global $wp_filesystem;
                            $wp_filesystem->put_contents($progressFilePath, json_encode($progressDataArray));
                        }
                    
                }

                // À la fin, ajouter la réponse finale au tableau
                $responseData = array(
                    'status' => 'success',
                    'message' =>'Import terminé avec succès',
                );
                // Envoyer le tableau final au client
                wp_send_json_success($responseData);
            }
        }
    
        return false;
    }


    public function importSelectedRows($file, $startRow = 1, $endRow = PHP_INT_MAX) {
        // Chemin du fichier JSON de progression
        $progressFilePath = WP_CONTENT_DIR . '/progress_data.json';
        // Vérifier si le fichier existe
        if (file_exists($progressFilePath)) {
            // Si le fichier existe, lire son contenu
            $existingProgressData = file_get_contents($progressFilePath);
            // Convertir le JSON en tableau PHP
            $progressDataArray = json_decode($existingProgressData, true);
        } else {
            // Si le fichier n'existe pas, initialiser le tableau de progression
            $progressDataArray = array();
        }
        // Récupérer les données du fichier CSV
        $data = parseImportFileCsv($file);



        if (isset($data) && !empty($data) && is_array($data)) {
            // Calculer le nombre total de lignes
            $total_rows = count($data);

            $limit=50000;
            $start_line = $startRow;
            $current_row =$start_line;
            $end_line =  $endRow;

            if ($start_line > $total_rows) {
                // La ligne de début dépasse le nombre total de lignes
                // Vous pouvez gérer cette situation selon vos besoins
                echo "La ligne de début dépasse le nombre total de lignes.";
                // Sortir de la boucle ou faire d'autres actions nécessaires
            } else {
                $sliced_data = array_slice($data, $start_line - 1, $end_line - $start_line + 1);
                foreach ($sliced_data  as $item) {
                    $current_row++;
        
                    // Calculer le pourcentage d'avancement
                    $progress_percentage = ($current_row / $total_rows) * 100;
                    $formatted_percentage = number_format($progress_percentage, 0) . '%';
        
                    // Ajouter les données de progression à un tableau
                    $progressData = array(
                        'percentage' => $formatted_percentage,
                        'current_row' => $current_row,
                        'total_rows' => $total_rows
                    );
                    $progressDataArray[] = $progressData;


                    // Appeler la fonction d'import pour chaque bien
                    if($current_row <= $limit){
                        $this->importBien($item);
                        WP_Filesystem();
                        global $wp_filesystem;
                        $wp_filesystem->put_contents($progressFilePath, json_encode($progressDataArray));
                    }
                
            }

            // À la fin, ajouter la réponse finale au tableau
            $responseData = array(
                'status' => 'success',
                'message' =>'Import terminé avec succès',
            );
            // Envoyer le tableau final au client
            wp_send_json_success($responseData);
        }
        }

        return false;
    }

    public function create_or_get_term($term_value, $taxonomy, $description = "") {
        $existing_term = term_exists($term_value, $taxonomy);
    
        if ($existing_term) {
            return $existing_term['term_id'];
        } else {
            
            $new_term = wp_insert_term( str_replace('"', '',$term_value), $taxonomy, array('description' => str_replace(array('"',"'"), array('',''),trim($description))));
    
            if (!is_wp_error($new_term)) {
                return $new_term['term_id'];
            } else {
                error_log('Erreur lors de la création du terme : ' . $new_term->get_error_message());
                return null;
            }
        }
    }
    
    public function add_term_to_post($post_id, $term_id, $taxonomy) {
        if (isset($term_id)) {
            wp_set_post_terms($post_id, $term_id, $taxonomy, true);
        } else {
            error_log('ID du terme non défini.');
        }
    }

    public function importBien($data) {
        $table_header_json = __DIR__ . '/csvDataColumns.json';
        $table_header = file_get_contents($table_header_json);
        $json_array = json_decode($table_header, true);
        $combined_array = [];

        foreach ($json_array as $key => $json_key) {
            $combined_array[$json_key] =mb_convert_encoding($data[$key - 1], 'UTF-8', 'ISO-8859-1');
        }

        $post_title = str_replace('"', '', $combined_array['002_ref']);
        $date_modif = $combined_array['139_date_modification'];
        
        $post_args = [
            'post_title'   => $post_title,
            'post_content' => '',
            'post_status'  => 'publish',
            'post_type'    => 'bien',
        ];

        $existing_post = ng1_get_post_by_title($post_title,"bien");

        if ($existing_post) {

            $post_id = $existing_post->ID;

            //on ne fait des modification uniquement si la date de modification est différente
            if($date_modif != get_post_meta($post_id, '139_date_modification', true)){
    
                foreach ($combined_array as $meta_key => $meta_value) {
                    update_post_meta($post_id, $meta_key, str_replace('"', '', $meta_value));
                }

                $this->processTerms($post_id, $combined_array);

            }
            
        } else {
            $post_id = wp_insert_post($post_args);

            if (!is_wp_error($post_id)) {
                foreach ($combined_array as $meta_key => $meta_value) {
                    add_post_meta($post_id, $meta_key, str_replace('"', '', $meta_value), true);
                }
                $this->processTerms($post_id, $combined_array);
            }
        }
        foreach ($combined_array as $meta_key => $meta_value) {
            if (strpos($meta_key, '_photo_') !== false && !empty($meta_value)) {  

                // Si la clé contient le mot "photo", enregistrer l'image

                $this->processImage($post_id, $meta_key, str_replace('"', '',$meta_value));
                
            } else {
                // Sinon, mettre à jour les métadonnées
            // update_post_meta($post_id, $meta_key, str_replace('"', '', $meta_value));
            }
        }
    }
private function fixEncoding($str) {
    if (preg_match('/Ã©|Ã¨|Ãª|Ã |Ã¢|Ã®|Ã´|Ã»|Ã§/', $str)) { // Détection des caractères mal encodés
        return mb_convert_encoding($str, 'UTF-8', 'Windows-1252');
    }
    return $str;
}
    private function processTerms($post_id, $combined_array) {
        $ville_key_exists = isset($combined_array['006_ville']) && isset($combined_array['005_cp']);
        $type_bien_key_exists = isset($combined_array['004_type_bien']);
        $etat_key_exists = isset($combined_array['136_etat_interieur']);
        $disponibilite_key_exists = isset($combined_array['022_date_disponibilite']);

        if ($ville_key_exists) {
            $ville_value = $this->fixEncoding($combined_array['006_ville']);
            $term_id = $this->create_or_get_term($ville_value, 'ville', $combined_array['005_cp']);
            $this->add_term_to_post($post_id, $term_id, 'ville');
        } else {
            error_log('Les clés \'006_ville\' ou \'005_cp\' sont absentes dans $combined_array.');
        }
        if ($type_bien_key_exists) {
            $type_bien_value = $this->fixEncoding($combined_array['004_type_bien']);
            $term_id = $this->create_or_get_term($type_bien_value, 'type_de_bien');
            $this->add_term_to_post($post_id, $term_id, 'type_de_bien');
        } else {
            error_log('La clé \'004_type_bien\' est absente dans $combined_array.');
        }
        
        if ($etat_key_exists) {
            $etat_value = $this->fixEncoding($combined_array['136_etat_interieur']);
            $term_id = $this->create_or_get_term($etat_value, 'etat');
            $this->add_term_to_post($post_id, $term_id, 'etat');
        } else {
            error_log('La clé \'004_type_bien\' est absente dans $combined_array.');
        }
        if ($disponibilite_key_exists) {
            $date_dispo = $combined_array['022_date_disponibilite']; // au format dd/mm/yyyy
            $date_dispo_obj = DateTime::createFromFormat('d/m/Y', $date_dispo);
            $today = new DateTime();
            $interval = $today->diff($date_dispo_obj);
            $duree_avant_dispo_en_mois = $interval->y * 12 + $interval->m; // Convertit les années en mois
        
            if ($duree_avant_dispo_en_mois > 12) {
                $this->add_term_to_post($post_id, 'dispo-sup-12', 'disponibilite');
            } else {
                $this->add_term_to_post($post_id, 'dispo-12', 'disponibilite');
            }
        }
         else {
            error_log('pas de date dispo');
        }
    }

    /**
     * Traite l'image et effectue les opérations nécessaires.
     *
     * @param int $post_id L'ID du bien.
     * @param string $meta_key La clé méta.
     * @param string $image_url L'URL de l'image.
     * @throws Exception S'il y a une erreur.
     * @return void
     */
    private function processImage($post_id, $meta_key, $image_url) {
        // Chemin absolu vers le répertoire racine de WordPress
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        // Générer le titre et la description de l'image
        $photo_number = substr($meta_key, -1);
        $title = "($post_id) Photo $photo_number";
        $description = str_replace('"', '', $image_url);

        // Créer une pièce jointe dans WordPress
        $attachment_id = ng1AddImgFromUrl($image_url, $post_id, $title, $description);

        // Vérifier si l'ajout de l'image a réussi
        if ($attachment_id && !is_wp_error($attachment_id)) {
            if ($photo_number == "1") {
                set_post_thumbnail($post_id, $attachment_id);
            }
            $newmetakey= str_replace('_photo_', '_photourl_', $meta_key);
            update_post_meta($post_id, $newmetakey, $image_url);
            update_post_meta($post_id, $meta_key, $attachment_id);
            return $attachment_id;
        } else {
            // Si l'ajout d'image a échoué, retourner l'URL de l'image directement
            return $image_url;
        }
    }

        private function estPlusDeDouzeMois($date = "01/01/1979") {
            // Valider le format de la date
            if (!preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $date)) {
                // Si le format n'est pas correct, retournez false ou lancez une exception
                return false; // ou lancez une exception: throw new Exception("Format de date invalide. Veuillez utiliser le format 'd/m/Y'.");
            }
        
            // Convertir la chaîne de date en objet DateTime
            $inputDate = DateTime::createFromFormat('d/m/Y', $date);
        
            // Vérifier si la conversion a réussi
            if (!$inputDate) {
                // Si la conversion échoue, retournez false ou lancez une exception
                return false; // ou lancez une exception: throw new Exception("Date invalide. Veuillez utiliser le format 'd/m/Y'.");
            }
        
            // Obtenir la date actuelle
            $currentDate = new DateTime();
        
            // Ajouter 12 mois à la date actuelle
            $currentDatePlus12Months = (clone $currentDate)->modify('+12 months');
        
            // Comparer les dates
            return $inputDate > $currentDatePlus12Months;
        }
        
    
    // Exemple d'utilisation

    public function maj_disponibilite(){
        $args = array(
            'post_type' => 'bien',
            'posts_per_page' => -1,
        );
        
        // 2. On exécute la WP Query
        $query = new WP_Query( $args );
        
        // 3. On lance la boucle !
        if( $query->have_posts() ) : while( $query->have_posts() ) : $query->the_post();
        $post_id=get_the_ID();
        if(get_the_ID()==$post_id){
   
           $dispo =  get_post_meta(get_the_ID(), '022_date_dispo', true);
           if ($this->estPlusDeDouzeMois($dispo)) {
            $term_slug = "dispo-sup-12";
        } else {
            $term_slug = "dispo-12";
        }
        $term = get_term_by('slug', $term_slug, 'disponibilite');
    // Supprimer tous les termes existants de la taxonomie "disponibilite" pour ce post
         wp_set_post_terms($post_id, array($term->term_id), 'disponibilite');
           
        }
        endwhile;
        endif;
  
        return;
    }
    public function  delete_metadata_by_ref($ref=false,$delete_empty_metada=false){
  
        //die(print_r($dataFromImport));
        if(isset($ref) && !empty($ref) && $ref !== "all"){
       
            $post_id = $this->get_bien_id_by_ref($ref);
            if(!empty($post_id)){
                // Get all metadata keys attached to the post
                $meta_keys = get_post_meta($post_id);

                // Loop through each metadata key and delete its associated metadata
                foreach ($meta_keys as $meta_key => $meta_values) {
                    foreach ($meta_values as $meta_value) {
                        if ( !strpos($meta_key, '_photourl_')  && !strpos($meta_key, '_photo_') && !strpos($meta_key, '_ref') && empty($delete_empty_metada) ) {
                            delete_post_meta($post_id, $meta_key, $meta_value);
                        }
                        if(!empty($delete_empty_metada) & empty($meta_value)){
                            delete_post_meta($post_id, $meta_key, $meta_value);
                        }
                    }
                }   
            }
           
        }else if(isset($ref) && !empty($ref) && $ref === "all"){
            $args = array(
                'post_type' => 'bien',
                'posts_per_page' => -1, // Récupérer tous les biens
            );
            $biens_query = new WP_Query($args);
        
            if ($biens_query->have_posts()) {
                while ($biens_query->have_posts()) {
                    $biens_query->the_post();
                    $post_id = get_the_ID();
        
                    // Supprimez les métadonnées pour chaque bien
                    $meta_keys = get_post_meta($post_id);
                    foreach ($meta_keys as $meta_key => $meta_values) {
                        foreach ($meta_values as $meta_value) {
                           // if (!strpos($meta_key, '_photourl_') && !strpos($meta_key, '_photo_') && !strpos($meta_key, '_ref') && empty($delete_empty_metada)) {
                           //     delete_post_meta($post_id, $meta_key, $meta_value);
                           // }
                            if (!empty($delete_empty_metada) && empty($meta_value)) {
                                delete_post_meta($post_id, $meta_key, $meta_value);
                            }
                        }
                    }
                }
                wp_reset_postdata(); // Réinitialiser les données de la publication
            }
        }

      
     }
     public function get_duplicate_002_ref_meta_values() {
        // Tableau pour stocker les valeurs de métadonnées "002_ref" avec leurs ID correspondants
        $duplicate_values = array();
    
        // Requête pour récupérer tous les biens
        $args = array(
            'post_type'      => 'bien',
            'posts_per_page' => -1,
            'fields'         => 'ids' // Récupérer uniquement les IDs des posts pour réduire la charge
        );
    
        // Requête pour récupérer tous les biens
        $biens_query = new WP_Query($args);
    
        // Vérifier si des biens sont trouvés
        if ($biens_query->have_posts()) {
            // Boucle à travers chaque bien
            foreach ($biens_query->posts as $post_id) {
                // Récupérer la valeur de la métadonnée "002_ref" pour ce bien
                $meta_value = get_post_meta($post_id, '002_ref', true);
    
                // Ajouter l'ID de ce bien au tableau des valeurs de métadonnées
                $duplicate_values[$meta_value][] = $post_id;
            }
            // Réinitialiser les données de la publication
            wp_reset_postdata();
        }
    
        // Filtrer le tableau pour ne retourner que les valeurs avec plus d'un ID de bien
        $duplicate_values_filtered = array_filter($duplicate_values, function ($ids) {
            return count($ids) > 1;
        });
    
        // Retourner le tableau des valeurs de métadonnées "002_ref" avec leurs ID correspondants
        return $duplicate_values_filtered;
    }

        public function delete_duplicate_ref() {
            $duplicates =$this->get_duplicate_002_ref_meta_values();
            foreach($duplicates as $ref => $ids) {
                $i=0;
                foreach($ids as $id) {
                    if($i >= 1){
                        wp_delete_post($id, true);
                    }
                    $i++;
                }
                
            }

        }
        
    
} 


