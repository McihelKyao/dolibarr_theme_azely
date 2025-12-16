# Excel Analyzer - Module Dolibarr

Module d'analyse de fichiers transactionnels Excel pour Dolibarr ERP/CRM.

## Fonctionnalités

- **Import de fichiers** : Support des formats Excel (.xlsx, .xls) et CSV
- **Analyse automatique** : Calcul automatique des totaux, moyennes et statistiques
- **Catégorisation** : Analyse par catégorie de transactions
- **Statistiques mensuelles** : Évolution des crédits/débits par mois
- **Graphiques** : Visualisation avec Chart.js (diagrammes circulaires, barres, lignes)
- **Export** : Export des analyses en CSV et JSON
- **Sauvegarde** : Sauvegarde des analyses en base de données

## Installation

1. Copier le dossier `excel_analyzer` dans le répertoire `htdocs/custom/` de votre installation Dolibarr
2. Activer le module dans Configuration > Modules/Applications
3. Configurer les permissions utilisateurs

## Configuration

Accédez à la page de configuration du module pour définir :
- Le mapping des colonnes par défaut
- Le nombre maximum de transactions affichées
- Le format de date par défaut

## Utilisation

### Import d'un fichier

1. Cliquez sur "Importer un fichier" dans le menu Excel Analyzer
2. Sélectionnez votre fichier Excel ou CSV
3. Configurez le mapping des colonnes si nécessaire
4. Cliquez sur "Analyser"

### Format attendu du fichier

Le fichier doit contenir les colonnes suivantes (configurables) :
- **Date** : Date de la transaction
- **Description** : Libellé de la transaction
- **Débit** : Montant débité
- **Crédit** : Montant crédité
- **Solde** : Solde après transaction (optionnel)
- **Catégorie** : Catégorie de la transaction (optionnel)

### Visualisation des résultats

Après l'analyse, vous verrez :
- Un résumé global (total transactions, crédits, débits, solde)
- La répartition par catégorie
- L'évolution mensuelle
- Les top 10 dépenses et revenus
- La liste détaillée des transactions

## Structure du module

```
excel_analyzer/
├── class/
│   └── ExcelAnalyzer.class.php    # Classe principale
├── core/modules/
│   └── modExcelAnalyzer.class.php # Descripteur de module
├── css/
│   └── excel_analyzer.css         # Styles
├── js/
│   ├── excel_analyzer.js          # JavaScript
│   └── chart.min.js               # Chart.js
├── langs/
│   ├── fr_FR/excel_analyzer.lang  # Traductions FR
│   └── en_US/excel_analyzer.lang  # Traductions EN
├── sql/
│   ├── llx_excel_analyzer_analysis.sql     # Table principale
│   └── llx_excel_analyzer_analysis.key.sql # Clés étrangères
├── index.php      # Dashboard
├── upload.php     # Page d'upload
├── list.php       # Liste des analyses
├── card.php       # Fiche d'une analyse
├── stats.php      # Statistiques globales
├── setup.php      # Configuration
└── README.md      # Documentation
```

## Prérequis

- Dolibarr 14.0 ou supérieur
- PHP 7.4 ou supérieur
- Extension PHP ZipArchive (pour les fichiers .xlsx)

## Licence

GPLv3

## Auteur

Claude AI
