# Import des biens immobiliers

Ce document explique les différentes méthodes pour lancer les imports dans le plugin **pixelea-immobilier**.

---

## 📋 Prérequis

1. **Configurer le chemin du fichier ZIP** dans WordPress  
   → Menu `Immobilier` → `Import` → définir le chemin du ZIP (ex: `/uploads/import.zip`)

2. **Le ZIP doit contenir** :
   - `Annonces.csv` (séparateur `!#`)
   - Dossiers d'images (si présentes)

---

## 1️⃣ Via l'interface Admin WordPress (recommandé)

### Import complet
1. Aller dans `Immobilier` → `Import`
2. Cliquer sur **"Importer les biens"**
3. La progression s'affiche en temps réel

### Import séquentiel (par lignes)
1. Aller dans `Immobilier` → `Import Séquentiel`
2. Définir la première et dernière ligne à importer
3. Cliquer sur **"Importer les biens"**

---

## 2️⃣ Via AJAX (`admin-ajax.php`)

### Import complet
```bash
curl -X POST "https://votre-domaine.tld/wp-admin/admin-ajax.php" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "action=ng1_import_bien_ajax&security=VOTRE_NONCE"
```

### Import séquentiel
```bash
curl -X POST "https://votre-domaine.tld/wp-admin/admin-ajax.php" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "action=ng1_import_bien_sequenciel_ajax&security=VOTRE_NONCE&first_row=1&last_row=100"
```

### Supprimer tous les biens
```bash
curl -X POST "https://votre-domaine.tld/wp-admin/admin-ajax.php" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "action=ng1_delete_biens_ajax&security=VOTRE_NONCE"
```

> **Note** : Remplacez `VOTRE_NONCE` par un nonce valide (généré depuis WordPress)

---

## 3️⃣ Via l'API REST

### Import des nouveaux biens
```bash
curl -X GET "https://votre-domaine.tld/wp-json/pixelea-immobilier/import/nouveau_bien"
```

### Mise à jour des biens existants
```bash
curl -X GET "https://votre-domaine.tld/wp-json/pixelea-immobilier/import/maj"
```

### Forcer la MAJ des données
```bash
curl -X GET "https://votre-domaine.tld/wp-json/pixelea-immobilier/import/force-maj-data"
```

### Forcer la MAJ des images
```bash
curl -X GET "https://votre-domaine.tld/wp-json/pixelea-immobilier/import/force-maj-images"
```

### Mettre à jour un bien spécifique (par référence)
```bash
curl -X GET "https://votre-domaine.tld/wp-json/pixelea-immobilier/import/maj-data-bien/ABC-123"
```

### Autres endpoints utiles
- `/wp-json/pixelea-immobilier/import/bien_a_modifier` → Liste les biens à modifier
- `/wp-json/pixelea-immobilier/import/maj-disponibilite` → MAJ des disponibilités
- `/wp-json/pixelea-immobilier/import/treat-old-ref` → Met en brouillon les biens non dans le fichier
- `/wp-json/pixelea-immobilier/import/publish-present-in-file` → Publie les biens du fichier

> ⚠️ **Attention** : Les endpoints REST sont publics (pas d'authentification)

---

## 4️⃣ Via PHP (directement dans un script)

```php
<?php
// Inclure WordPress
require_once('wp-load.php');

// Import via ImportContext
$importContext = new ImportContext();
$importContext->setImportStrategy(new CSVImport());

// Import complet
$file = WP_CONTENT_DIR . '/votre-fichier.zip';
$importContext->importFile($file);

// Import séquentiel (lignes 10 à 50)
$importContext->importFileSelectedRows($file, 10, 50);
```

---

## 5️⃣ Via Cron WordPress (automatisation)

Le plugin inclut un hook cron (`import_bien_cron`) qui s'exécute **toutes les heures**.

Pour personnaliser :

```php
// Dans functions.php ou un plugin
add_action('import_bien_cron', 'mon_import_personnalise');

function mon_import_personnalise() {
    $importContext = new ImportContext();
    $importContext->setImportStrategy(new CSVImport());
    $file = get_option('ng1_immobilier_import_file_path');
    $importContext->importFile(WP_CONTENT_DIR . $file);
}
```

---

## 📊 Suivi de progression

### Via AJAX (pendant l'import)
```bash
curl -X POST "https://votre-domaine.tld/wp-admin/admin-ajax.php" \
  -d "action=ng1_get_progress_data_ajax&security=VOTRE_NONCE"
```

### Réinitialiser la progression
```bash
curl -X POST "https://votre-domaine.tld/wp-admin/admin-ajax.php" \
  -d "action=ng1_init_progress_data_ajax&security=VOTRE_NONCE"
```

---

## 🔧 Dépannage

### Erreurs courantes
- **Permission denied** : Vérifier les permissions du dossier `uploads/`
- **Fichier introuvable** : Vérifier le chemin du ZIP dans les options
- **Images non copiées** : Vérifier les extensions PHP (GD/Imagick, Zip)

### Logs d'erreurs
Les erreurs sont loggées dans `error_log` du serveur. Pour voir les erreurs de copie d'images :

```bash
tail -f /var/log/apache2/error.log | grep "Erreur lors de la copie"
```

---

## 📝 Résumé rapide

| Méthode | Usage | Authentification | Idéal pour |
|---------|-------|------------------|------------|
| **Admin UI** | Manuel | Session WordPress | Utilisateurs finaux |
| **AJAX** | Script/automatisation | Nonce requis | Déclenchements externes |
| **REST** | API publique | Aucune | Intégrations externes |
| **PHP direct** | Scripts internes | N/A | Traitements personnalisés |
| **Cron** | Automatisation | N/A | Imports réguliers |

---

## 📖 Voir aussi

- [API.md](./API.md) → Documentation complète de l'API REST
- [README.md](./README.md) → Installation et configuration
