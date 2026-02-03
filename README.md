# Pixelea Immobilier

**Version:** 1.0.1  
**Auteur:** Nicolas GEHIN  
**Description:** Plugin de gestion immobilière pour WordPress

---

## 🏠 Description

Plugin complet de gestion immobilière permettant :
- Import de biens immobiliers via CSV (ZIP)
- Gestion des photos et médias
- Custom Post Type `bien` avec taxonomies
- API REST pour l'automatisation
- Rewrite rules personnalisées pour les URLs SEO

---

## 📁 Structure

```
pixelea-immobilier/
├── app/
│   ├── admin/          # Pages d'administration
│   ├── controllers/    # Contrôleurs
│   ├── filters/        # Filtres WordPress
│   ├── helpers/        # Fonctions utilitaires
│   ├── import/         # Logique d'import (CSV)
│   ├── models/         # Modèles de données
│   ├── rest_api/       # Endpoints REST API
│   └── shortcodes/     # Shortcodes
├── includes/
│   ├── cpt/            # Custom Post Types
│   ├── cpt_add_data/   # Données additionnelles CPT
│   ├── rewrite_rules/  # Règles de réécriture
│   ├── status_publication/  # Statuts personnalisés
│   └── taxonomies/     # Taxonomies (ville, type_de_bien, etc.)
├── API.md              # Documentation API complète
├── index.php           # Fichier principal
└── README.md           # Ce fichier
```

---

## 🚀 Installation

1. Copier le dossier `pixelea-immobilier` dans `/wp-content/plugins/`
2. Activer le plugin via le menu Extensions de WordPress
3. Configurer le chemin d'import dans **Immobilier > Import**

---

## ⚙️ Configuration requise

### Extensions PHP
- **GD** ou **Imagick** (génération de miniatures)
- **ZIP** (décompression des fichiers d'import)
- **cURL** (téléchargement des images)
- **fileinfo** (détection MIME)

---

## 🔌 API REST

Namespace: `pixelea-immobilier`

### Endpoints disponibles

| Endpoint | Méthode | Description |
|----------|---------|-------------|
| `/import/bien_a_modifier` | GET | Liste les biens à modifier |
| `/import/nouveau_bien` | GET | Importe les nouveaux biens |
| `/import/maj` | GET | Met à jour les biens existants |
| `/import/force-maj-data` | GET | Force MAJ des données |
| `/import/force-maj-images` | GET | Force MAJ des images |
| `/import/maj-data-bien/{ref}` | GET | MAJ d'un bien par référence |
| `/import/maj-disponibilite` | GET | MAJ des disponibilités |
| `/import/delete-metadata/{ref}` | GET | Supprime les métas d'un bien |
| `/import/delete-empty-metadata/{ref}` | GET | Supprime les métas vides |
| `/import/get-duplicate-ref` | GET | Détecte les doublons |
| `/import/delete-duplicate-ref` | GET | Supprime les doublons |
| `/import/list-old-ref` | GET | Liste les biens non dans le fichier |
| `/import/treat-old-ref` | GET | Met en brouillon les vieux biens |
| `/import/publish-present-in-file` | GET | Publie les biens du fichier |

📖 Voir [API.md](./API.md) pour la documentation complète.

---

## 🔄 Import CSV

### Format attendu
- Fichier ZIP contenant `Annonces.csv`
- Séparateur: `!#`
- Mapping des colonnes dans `app/import/csvDataColumns.json`

### Champs photos
Les champs commençant par `_photo_` sont automatiquement traités comme des images.

---

## 🐛 Changelog

### 1.0.2
- **New:** Suppression automatique du dossier `uploads/bien/{ID}/` lors de la suppression d'un bien
- **New:** Routes REST pour nettoyer les dossiers d'images orphelins :
  - `/wp-json/pixelea-immobilier/cleanup/list-orphaned-folders` (lister)
  - `/wp-json/pixelea-immobilier/cleanup/orphaned-image-folders` (supprimer)
- **Updated:** Documentation API.md et IMPORT.md avec les nouvelles routes

### 1.0.1
- **Fix:** Correction de la copie des images vers `uploads/bien/{ID}/`
  - Conversion URL → chemin local pour compatibilité serveur
  - Ajout de logs d'erreur pour le debug

### 1.0.0
- Version initiale
- Import CSV de biens immobiliers
- Gestion des photos
- API REST complète
- Rewrite rules SEO

---

## 👤 Auteur

**Nicolas GEHIN** - [pixelea.fr](https://pixelea.fr)

---

## 📄 License

Propriétaire - Tous droits réservés
