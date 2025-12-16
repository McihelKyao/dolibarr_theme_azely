<?php
/**
 * Page de configuration du module Excel Analyzer
 *
 * @package     ExcelAnalyzer
 * @author      Claude AI
 * @license     GPLv3
 */

// Load Dolibarr environment
$res = 0;
if (!$res && file_exists("../main.inc.php")) $res = @include "../main.inc.php";
if (!$res && file_exists("../../main.inc.php")) $res = @include "../../main.inc.php";
if (!$res && file_exists("../../../main.inc.php")) $res = @include "../../../main.inc.php";
if (!$res) die("Include of main fails");

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';

// Load translations
$langs->loadLangs(array("admin", "excel_analyzer@excel_analyzer"));

// Security check
if (!$user->admin) {
    accessforbidden();
}

$action = GETPOST('action', 'alpha');

/*
 * Actions
 */

if ($action == 'update') {
    $error = 0;

    // Default mapping
    $defaultDateCol = GETPOST('EXCEL_ANALYZER_DEFAULT_DATE_COL', 'int');
    $defaultDescCol = GETPOST('EXCEL_ANALYZER_DEFAULT_DESC_COL', 'int');
    $defaultDebitCol = GETPOST('EXCEL_ANALYZER_DEFAULT_DEBIT_COL', 'int');
    $defaultCreditCol = GETPOST('EXCEL_ANALYZER_DEFAULT_CREDIT_COL', 'int');
    $defaultBalanceCol = GETPOST('EXCEL_ANALYZER_DEFAULT_BALANCE_COL', 'int');
    $defaultCategoryCol = GETPOST('EXCEL_ANALYZER_DEFAULT_CATEGORY_COL', 'int');

    dolibarr_set_const($db, 'EXCEL_ANALYZER_DEFAULT_DATE_COL', $defaultDateCol, 'chaine', 0, '', $conf->entity);
    dolibarr_set_const($db, 'EXCEL_ANALYZER_DEFAULT_DESC_COL', $defaultDescCol, 'chaine', 0, '', $conf->entity);
    dolibarr_set_const($db, 'EXCEL_ANALYZER_DEFAULT_DEBIT_COL', $defaultDebitCol, 'chaine', 0, '', $conf->entity);
    dolibarr_set_const($db, 'EXCEL_ANALYZER_DEFAULT_CREDIT_COL', $defaultCreditCol, 'chaine', 0, '', $conf->entity);
    dolibarr_set_const($db, 'EXCEL_ANALYZER_DEFAULT_BALANCE_COL', $defaultBalanceCol, 'chaine', 0, '', $conf->entity);
    dolibarr_set_const($db, 'EXCEL_ANALYZER_DEFAULT_CATEGORY_COL', $defaultCategoryCol, 'chaine', 0, '', $conf->entity);

    // Max transactions display
    $maxTransactions = GETPOST('EXCEL_ANALYZER_MAX_DISPLAY', 'int');
    dolibarr_set_const($db, 'EXCEL_ANALYZER_MAX_DISPLAY', $maxTransactions, 'chaine', 0, '', $conf->entity);

    // Date format
    $dateFormat = GETPOST('EXCEL_ANALYZER_DATE_FORMAT', 'alpha');
    dolibarr_set_const($db, 'EXCEL_ANALYZER_DATE_FORMAT', $dateFormat, 'chaine', 0, '', $conf->entity);

    if (!$error) {
        setEventMessages('Configuration sauvegardée', null, 'mesgs');
    } else {
        setEventMessages('Erreur lors de la sauvegarde', null, 'errors');
    }
}

/*
 * View
 */

$form = new Form($db);

llxHeader('', 'Configuration Excel Analyzer');

$linkback = '<a href="'.DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1">'.$langs->trans("BackToModuleList").'</a>';
print load_fiche_titre('Configuration du module Excel Analyzer', $linkback, 'fa-cog');

print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="update">';

print '<div class="div-table-responsive-no-min">';
print '<table class="noborder centpercent">';

// Default column mapping
print '<tr class="liste_titre">';
print '<th colspan="2">Mapping des colonnes par défaut</th>';
print '</tr>';

print '<tr class="oddeven">';
print '<td>Colonne Date (0 = première colonne)</td>';
print '<td><input type="number" name="EXCEL_ANALYZER_DEFAULT_DATE_COL" value="'.($conf->global->EXCEL_ANALYZER_DEFAULT_DATE_COL ?? 0).'" min="0" class="flat width75"></td>';
print '</tr>';

print '<tr class="oddeven">';
print '<td>Colonne Description</td>';
print '<td><input type="number" name="EXCEL_ANALYZER_DEFAULT_DESC_COL" value="'.($conf->global->EXCEL_ANALYZER_DEFAULT_DESC_COL ?? 1).'" min="0" class="flat width75"></td>';
print '</tr>';

print '<tr class="oddeven">';
print '<td>Colonne Débit</td>';
print '<td><input type="number" name="EXCEL_ANALYZER_DEFAULT_DEBIT_COL" value="'.($conf->global->EXCEL_ANALYZER_DEFAULT_DEBIT_COL ?? 2).'" min="0" class="flat width75"></td>';
print '</tr>';

print '<tr class="oddeven">';
print '<td>Colonne Crédit</td>';
print '<td><input type="number" name="EXCEL_ANALYZER_DEFAULT_CREDIT_COL" value="'.($conf->global->EXCEL_ANALYZER_DEFAULT_CREDIT_COL ?? 3).'" min="0" class="flat width75"></td>';
print '</tr>';

print '<tr class="oddeven">';
print '<td>Colonne Solde</td>';
print '<td><input type="number" name="EXCEL_ANALYZER_DEFAULT_BALANCE_COL" value="'.($conf->global->EXCEL_ANALYZER_DEFAULT_BALANCE_COL ?? 4).'" min="0" class="flat width75"></td>';
print '</tr>';

print '<tr class="oddeven">';
print '<td>Colonne Catégorie</td>';
print '<td><input type="number" name="EXCEL_ANALYZER_DEFAULT_CATEGORY_COL" value="'.($conf->global->EXCEL_ANALYZER_DEFAULT_CATEGORY_COL ?? 5).'" min="0" class="flat width75"></td>';
print '</tr>';

// Display settings
print '<tr class="liste_titre">';
print '<th colspan="2">Paramètres d\'affichage</th>';
print '</tr>';

print '<tr class="oddeven">';
print '<td>Nombre max de transactions affichées</td>';
print '<td><input type="number" name="EXCEL_ANALYZER_MAX_DISPLAY" value="'.($conf->global->EXCEL_ANALYZER_MAX_DISPLAY ?? 100).'" min="10" max="1000" class="flat width75"></td>';
print '</tr>';

print '<tr class="oddeven">';
print '<td>Format de date par défaut</td>';
print '<td>';
print '<select name="EXCEL_ANALYZER_DATE_FORMAT" class="flat">';
$dateFormats = array(
    'd/m/Y' => 'JJ/MM/AAAA (31/12/2024)',
    'Y-m-d' => 'AAAA-MM-JJ (2024-12-31)',
    'm/d/Y' => 'MM/JJ/AAAA (12/31/2024)',
    'd-m-Y' => 'JJ-MM-AAAA (31-12-2024)'
);
$currentFormat = $conf->global->EXCEL_ANALYZER_DATE_FORMAT ?? 'd/m/Y';
foreach ($dateFormats as $format => $label) {
    print '<option value="'.$format.'"'.($currentFormat == $format ? ' selected' : '').'>'.$label.'</option>';
}
print '</select>';
print '</td>';
print '</tr>';

print '</table>';
print '</div>';

print '<div class="center" style="margin-top: 20px;">';
print '<input type="submit" class="button button-primary" value="Sauvegarder">';
print '</div>';

print '</form>';

// About section
print '<br><br>';
print '<div class="div-table-responsive-no-min">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<th colspan="2">À propos</th>';
print '</tr>';
print '<tr class="oddeven">';
print '<td>Version du module</td>';
print '<td>1.0.0</td>';
print '</tr>';
print '<tr class="oddeven">';
print '<td>Auteur</td>';
print '<td>Claude AI</td>';
print '</tr>';
print '<tr class="oddeven">';
print '<td>Licence</td>';
print '<td>GPLv3</td>';
print '</tr>';
print '<tr class="oddeven">';
print '<td>Formats supportés</td>';
print '<td>Excel (.xlsx, .xls) et CSV (.csv)</td>';
print '</tr>';
print '</table>';
print '</div>';

// End of page
llxFooter();
$db->close();
