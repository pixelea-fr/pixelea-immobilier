# API — Plugin pixelea-immobilier

Ce document décrit les endpoints exposés par le plugin **pixelea-immobilier** et comment les exécuter via URL.

## Base URLs

## REST API WordPress

- Base REST WordPress: `https://votre-domaine.tld/wp-json`
- Namespace plugin: `pixelea-immobilier`
- Base plugin: `https://votre-domaine.tld/wp-json/pixelea-immobilier`

## AJAX WordPress (admin-ajax)

- URL AJAX: `https://votre-domaine.tld/wp-admin/admin-ajax.php`
- Les endpoints AJAX s’exécutent avec un paramètre `action=...`.

## Sécurité / Authentification (important)

- **REST (import-bien.php)**: toutes les routes d’import ci-dessous sont déclarées avec `permission_callback => __return_true`.
  - Donc **accessibles publiquement** sans authentification.
  - Recommandation: protéger ces routes (capability, application password, nonce, IP allowlist, etc.) si elles sont utilisées en production.

- **AJAX**: les handlers utilisent `check_ajax_referer(..., 'security')`.
  - Il faut donc envoyer un nonce dans `security`.
  - Certaines actions sont déclarées aussi en `nopriv` (donc appelables sans être connecté) mais le nonce reste requis.

## 1) REST API — Import / Maintenance des biens

Fichier source: `app/rest_api/import-bien.php`

Toutes les routes ci-dessous sont:

- **Méthode**: `GET`
- **Permissions**: publiques (`__return_true`)

### 1.1 Import — Biens à modifier

- **Route**: `/wp-json/pixelea-immobilier/import/bien_a_modifier`
- **Handler**: `rest_api_import_bien_a_modifier()` → `CSVImport->obtenir_biens_a_modifier()`
- **Exemple**:

```bash
curl -X GET "https://votre-domaine.tld/wp-json/pixelea-immobilier/import/bien_a_modifier"
```

### 1.2 Import — Nouveaux biens

- **Route**: `/wp-json/pixelea-immobilier/import/nouveau_bien`
- **Handler**: `rest_api_import_nouveau_bien()` → `CSVImport->obtenir_nouveau_biens()` puis `importSingle()`
- **Exemple**:

```bash
curl -X GET "https://votre-domaine.tld/wp-json/pixelea-immobilier/import/nouveau_bien"
```

### 1.3 Import — Mise à jour (MAJ)

- **Route**: `/wp-json/pixelea-immobilier/import/maj`
- **Handler**: `rest_api_maj_nouveau_bien()` → `CSVImport->obtenir_biens_a_modifier_data()` puis `importSingle()`
- **Exemple**:

```bash
curl -X GET "https://votre-domaine.tld/wp-json/pixelea-immobilier/import/maj"
```

### 1.4 Force MAJ des données des biens existants

- **Route**: `/wp-json/pixelea-immobilier/import/force-maj-data`
- **Handler**: `rest_api_force_maj_biens_existants()` → `CSVImport->force_maj_existing_bien_data()`
- **Exemple**:

```bash
curl -X GET "https://votre-domaine.tld/wp-json/pixelea-immobilier/import/force-maj-data"
```

### 1.5 Force MAJ des images des biens existants

- **Route**: `/wp-json/pixelea-immobilier/import/force-maj-images`
- **Handler**: `rest_api_force_maj_images_biens_existants()` → `CSVImport->force_maj_existing_bien_images()`
- **Exemple**:

```bash
curl -X GET "https://votre-domaine.tld/wp-json/pixelea-immobilier/import/force-maj-images"
```

### 1.6 MAJ des données d’un bien par référence

- **Route**: `/wp-json/pixelea-immobilier/import/maj-data-bien/{ref}`
- **Paramètre path**:
  - `ref` (regex: `[a-zA-Z0-9.-]+`)
- **Handler**: `rest_api_force_maj_bien_existant($data)` → `CSVImport->force_maj_existing_bien_data("default", $ref)`
- **Exemple**:

```bash
curl -X GET "https://votre-domaine.tld/wp-json/pixelea-immobilier/import/maj-data-bien/ABC-123"
```

### 1.7 MAJ des disponibilités (tous les biens)

- **Route**: `/wp-json/pixelea-immobilier/import/maj-disponibilite`
- **Handler**: `rest_api_maj_disponibilite()` → `CSVImport->maj_disponibilite()`
- **Exemple**:

```bash
curl -X GET "https://votre-domaine.tld/wp-json/pixelea-immobilier/import/maj-disponibilite"
```

### 1.8 Suppression des métadonnées d’un bien par référence

- **Route**: `/wp-json/pixelea-immobilier/import/delete-metadata/{ref}`
- **Paramètre path**:
  - `ref` (regex: `[a-zA-Z0-9.-]+`)
- **Handler**: `rest_api_delete_metadata_bien_existant($data)` → `CSVImport->delete_metadata_by_ref($ref)`
- **Exemple**:

```bash
curl -X GET "https://votre-domaine.tld/wp-json/pixelea-immobilier/import/delete-metadata/ABC-123"
```

### 1.9 Suppression des métas vides d’un bien par référence

- **Route**: `/wp-json/pixelea-immobilier/import/delete-empty-metadata/{ref}`
- **Paramètre path**:
  - `ref` (regex: `[a-zA-Z0-9.-]+`)
- **Handler**: `rest_api_delete_empty_metadata_bien_existant($data)` → `CSVImport->delete_metadata_by_ref($ref, true)`
- **Exemple**:

```bash
curl -X GET "https://votre-domaine.tld/wp-json/pixelea-immobilier/import/delete-empty-metadata/ABC-123"
```

### 1.10 Suppression d’une meta donnée sur tous les biens (attention)

- **Route**: `/wp-json/pixelea-immobilier/import/delete-metadata/{meta}`
- **Paramètre path**:
  - `meta` (regex: `[a-zA-Z0-9.-_]+`)
- **Handler**: `rest_api_delete_metadata_bien($request)` → `delete_post_meta($post->ID, $meta_name)` sur tous les posts `bien`
- **Exemple**:

```bash
curl -X GET "https://votre-domaine.tld/wp-json/pixelea-immobilier/import/delete-metadata/011_prix"
```

### 1.11 Détection des références dupliquées

- **Route**: `/wp-json/pixelea-immobilier/import/get-duplicate-ref`
- **Handler**: `rest_api_get_duplicate_002_ref_meta_values()` → `CSVImport->get_duplicate_002_ref_meta_values()`
- **Exemple**:

```bash
curl -X GET "https://votre-domaine.tld/wp-json/pixelea-immobilier/import/get-duplicate-ref"
```

### 1.12 Suppression des références dupliquées

- **Route**: `/wp-json/pixelea-immobilier/import/delete-duplicate-ref`
- **Handler**: `rest_api_delete_duplicate_002_ref_meta_values()` → `CSVImport->delete_duplicate_ref()`
- **Exemple**:

```bash
curl -X GET "https://votre-domaine.tld/wp-json/pixelea-immobilier/import/delete-duplicate-ref"
```

### 1.13 Lister les biens non présents dans le fichier

- **Route**: `/wp-json/pixelea-immobilier/import/list-old-ref`
- **Handler**: `rest_api_list_old_ref()` → `CSVImport->list_ids_biens_not_in_file()`
- **Exemple**:

```bash
curl -X GET "https://votre-domaine.tld/wp-json/pixelea-immobilier/import/list-old-ref"
```

### 1.14 Mettre en brouillon les biens non présents dans le fichier

- **Route**: `/wp-json/pixelea-immobilier/import/treat-old-ref`
- **Handler**: `rest_api_treat_old_ref()` → passe tous les IDs retournés par `list_ids_biens_not_in_file()` en `draft`
- **Exemple**:

```bash
curl -X GET "https://votre-domaine.tld/wp-json/pixelea-immobilier/import/treat-old-ref"
```

### 1.15 Publier (ou archiver) les biens présents dans le fichier

- **Route**: `/wp-json/pixelea-immobilier/import/publish-present-in-file`
- **Handler**: `rest_api_publish_present_in_files()` →
  - Récupère `list_ids_biens_in_db_and_in_file()`
  - Si `get_post_meta($id, '136_etat_interieur', true) == 'vendu'` → `archive`
  - Sinon → `publish`
- **Exemple**:

```bash
curl -X GET "https://votre-domaine.tld/wp-json/pixelea-immobilier/import/publish-present-in-file"
```

## 2) REST API — Nettoyage des dossiers d'images orphelins

Fichier source: `app/rest_api/cleanup.php`

### 2.1 Lister les dossiers orphelins (sans supprimer)

- **Route**: `/wp-json/pixelea-immobilier/cleanup/list-orphaned-folders`
- **Méthode**: `GET`
- **Auth**: publique
- **Description**: Liste les dossiers dans `uploads/bien/` qui n'ont plus de bien correspondant
- **Retour**: tableau avec les dossiers orphelins, leur taille et leur chemin
- **Exemple**:

```bash
curl -X GET "https://votre-domaine.tld/wp-json/pixelea-immobilier/cleanup/list-orphaned-folders"
```

### 2.2 Supprimer les dossiers orphelins

- **Route**: `/wp-json/pixelea-immobilier/cleanup/orphaned-image-folders`
- **Méthode**: `GET`
- **Auth**: publique
- **Description**: Supprime définitivement tous les dossiers d'images orphelins
- **Retour**: nombre de dossiers supprimés et liste des erreurs éventuelles
- **Exemple**:

```bash
curl -X GET "https://votre-domaine.tld/wp-json/pixelea-immobilier/cleanup/orphaned-image-folders"
```

> **Note**: Ces routes sont utiles après des suppressions manuelles de biens ou pour nettoyer l'espace disque.

## 3) REST API — Champs REST ajoutés (register_rest_field)

Fichiers sources:

- `app/rest_api/registerMeta.php`
- `app/rest_api/meta-manager.php`

### 3.1 Champ REST `011_prix` sur le CPT `bien`

- **Effet**: ajoute un champ `011_prix` dans les réponses REST des posts de type `bien`.
- **get_callback (registerMeta.php)**: retourne `get_post_meta($object['id'], '011_prix', true)`.

Concrètement, lors d’un GET standard sur un bien via l’API WP, tu peux retrouver ce champ dans la réponse (si la route WP de base est activée pour `bien`).

Exemple (si `bien` est exposé en REST):

```bash
curl -X GET "https://votre-domaine.tld/wp-json/wp/v2/bien/{id}"
```

## 4) AJAX — admin-ajax.php

Fichiers sources:

- `app/admin/page-import/import-page.php`
- `app/admin/page-import/import-sequentiel.php`
- `app/admin/page-import/_import-sequentiel.php`

### Format général d'appel

- URL: `https://votre-domaine.tld/wp-admin/admin-ajax.php`
- Méthode: `POST`
- Body (form-url-encoded):
  - `action=...`
  - `security=...` (nonce)
  - autres paramètres selon endpoint

Exemple générique:

```bash
curl -X POST "https://votre-domaine.tld/wp-admin/admin-ajax.php" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  --data "action=ACTION_ICI&security=NONCE_ICI"
```

### 4.1 Import biens (zip → Annonces.csv)

- **action**: `ng1_import_bien_ajax`
- **Hook**: `wp_ajax_ng1_import_bien_ajax` (utilisateur connecté)
- **Nonce**: `ng1_import_bien_ajax_nonce` envoyé dans `security`
- **Params**:
  - `file_path` (envoyé côté JS, mais en PHP il relit surtout `get_option('ng1_immobilier_import_file_path')`)
- **Réponse**: `wp_send_json($response)`

### 4.2 Supprimer tous les biens

- **action**: `ng1_delete_biens_ajax`
- **Hook**: `wp_ajax_ng1_delete_biens_ajax`
- **Nonce**: `ng1_delete_biens_ajax_nonce`
- **Description**: supprime tous les posts de type `bien` (`wp_delete_post($id, true)`).

### 4.3 Lire la progression (progress_data.json)

- **action**: `ng1_get_progress_data_ajax`
- **Hook**: `wp_ajax_ng1_get_progress_data_ajax`
- **Description**: lit `WP_CONTENT_DIR . '/progress_data.json'` et renvoie `wp_send_json_success(...)`.

### 4.4 Initialiser/Vider la progression

- **action**: `ng1_init_progress_data_ajax`
- **Hook**: `wp_ajax_ng1_init_progress_data_ajax`
- **Description**: vide `WP_CONTENT_DIR . '/progress_data.json'`.

### 4.5 Import séquentiel (version "ng1_import_bien_sequenciel_ajax")

- **action**: `ng1_import_bien_sequenciel_ajax`
- **Hooks**:
  - `wp_ajax_ng1_import_bien_sequenciel_ajax`
  - `wp_ajax_nopriv_ng1_import_bien_sequenciel_ajax`
- **Nonce**: `ng1_import_bien_sequenciel_ajax_nonce`
- **Params**:
  - `file_path`
  - `first_row`
  - `last_row`

### 4.6 Import séquentiel (action "import_sequencial_action")

- **action**: `import_sequencial_action`
- **Hooks**:
  - `wp_ajax_import_sequencial_action`
  - `wp_ajax_nopriv_import_sequencial_action`
- **Nonce**: `import_sequenciel_nonce`
- **Params**:
  - `data` (utilisé dans l'exemple: `"Hello, world!"`)

## 5) URL publiques — règles de réécriture `bien/...`

Fichier source: `includes/rewrite_rules/bien.php`

Le plugin ajoute des règles de réécriture pour le post type `bien` et des query vars.

### 5.1 Formats d’URL acceptés

Ces règles permettent notamment:

- `https://votre-domaine.tld/bien/{type_de_bien}/{ville}/{slug}`
- `https://votre-domaine.tld/bien/{type_de_bien}/{ville}`
- `https://votre-domaine.tld/bien/{type_de_bien_ou_ville_ou_etat}`

### 5.2 Query vars ajoutées

- `type_de_bien`
- `ville`
- `type_de_bien_ou_ville_ou_etat`

### 5.3 Notes

- Le code appelle `flush_rewrite_rules()` sur `init` (et aussi `$wp_rewrite->flush_rules()`), ce qui est coûteux en prod.

