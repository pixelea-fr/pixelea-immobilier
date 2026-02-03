<?php 

class ng1BienImmobilierImportSequencielPage {
    // Constructeur de la classe
    public function __construct() {
        // Ajoutez les actions et les filtres nécessaires spécifiques à votre plugin
        add_action('admin_menu', array($this, 'admin_page'));
        add_action('admin_init', array($this, 'settings'));
        add_action('wp_ajax_import_sequencial_action', array($this,'import_sequencial'));
        add_action('wp_ajax_nopriv_import_sequencial_action', array($this,'import_sequencial'));
        
        add_action('admin_enqueue_scripts', array($this, 'load_styles'), 103);
        
    }

    public function load_styles() {
        $plugin_url = plugins_url('', __FILE__);
        wp_enqueue_style('ng1-bien-immobilier-import',$plugin_url . '/style.css', array(), null, 'all');

    }    
    // Foncction pour ajouter la page d'administration spécifique à votre plugin
    public function admin_page() {
        add_submenu_page(
            'ng1-immobilier-settings',                  // Slug de la page parente
            'Import Sequenciel',                        // Titre de l'onglet
            'Import Sequenciel',                        // Texte du menu
            'manage_options',                           // Capacité requise pour voir la page
            'ng1-import-sequenciel-general-settings',   // Slug de la sous-page
            array($this,'render_setting_page')          // Fonction de rendu de la sous-page
        );
    }

    // Fonction pour afficher la page de configuration spécifique à votre plugin
    public function render_setting_page() {
        ?>
        <div class="wrap">
            <h2>Import sequenciel des biens</h2>
            <?php $path =get_option('ng1_immobilier_import_file_path'); ?>
            <?php if($path): ?>
                <div>Chemin du fichier à importer : <?php echo $path; ?></div>
            <?php endif; ?>
            <div>
                <div class="ng1-import-progress"></div>
                1ère ligne a importer <input class="firstRowJs" type="number" name="first_row" value="1"> Dernière<input class="lastRowJs" type="number" name="last_row" value ="1">
            <button type="button" class="importSequencielJs button button-primary" id="#ng1ImportBienSequenciel">Importer les biens</button>
            </div>
        </div>
    
        <!-- Script AJAX pour lancer l'import -->
        <script>
            (function($){
                $(document).ready(function($) {
                    // Fonction pour gérer le clic sur un bouton
                    $('.importSequencielJs').on('click', function() {
                        // Données à envoyer via POST
                        var postData = {
                            action: "import_sequencial_action", // Action AJAX à traiter dans vos fonctions PHP on enleve le wp_ajax_
                            data: "Hello, world!", // Exemple de données à envoyer
                            security: "<?php echo wp_create_nonce("import_sequenciel_nonce"); ?>" // Sécurité contre les attaques CSRF
                        };

                        // Appel AJAX pour exécuter la fonction côté serveur
                        $.ajax({
                            type: 'POST',
                            url: ajaxurl, // L'URL AJAX de WordPress
                            data: postData,
                            
                            success: function(response) {
                                // Gestion de la réponse JSON renvoyée par la fonction
                                if (response.status === 'success') {
                                    // Succès : afficher le message reçu
                                    alert(response.message);
                                } else {
                                    // Erreur : afficher le message d'erreur
                                    alert(response.message);
                                }
                            },
                            error: function(error) {
                                // Gestion de l'erreur AJAX
                                console.error('Erreur AJAX :', error);
                            }
                        });
                    });
                });
            })(jQuery);
        </script>
        <?php
    }

    // Fonction pour enregistrer les paramètres spécifiques à votre plugin
    public function settings() {
        add_settings_section('ng1_import_section', 'Paramètres ng1 Import', null, 'ng1-import-settings');
    }


    public function import_sequencial() {
        // Vérifiez le jeton de sécurité AJAX
        check_ajax_referer('import_sequencial_nonce');
    
        // Vérifiez si des données ont été envoyées via POST
        if (isset($_POST['data'])) {
            // Récupérez les données envoyées via POST
            $data = $_POST['data'];
    
            // Faites quelque chose avec les données (dans cet exemple, renvoyez-les dans la réponse JSON)
            $response = array(
                'status' => 'success',
                'message' => 'Données reçues avec succès',
                'data' => $data,
            );
        } else {
            // Aucune donnée n'a été envoyée
            $response = array(
                'status' => 'error',
                'message' => 'Aucune donnée envoyée',
            );
        }
    
        // Envoyez la réponse au format JSON
        wp_send_json($response);
    }
    
}