<?php
/**
 * Page d'accueil du module Excel Analyzer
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

require_once DOL_DOCUMENT_ROOT.'/core/class/html.formfile.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
dol_include_once('/excel_analyzer/class/ExcelAnalyzer.class.php');

// Load translations
$langs->loadLangs(array("excel_analyzer@excel_analyzer"));

// Security check
if (!$user->rights->excel_analyzer->read) {
    accessforbidden();
}

$action = GETPOST('action', 'alpha');

/*
 * View
 */

llxHeader('', $langs->trans('ExcelAnalyzer'), '');

print load_fiche_titre($langs->trans('ExcelAnalyzer'), '', 'fa-file-excel');

// Dashboard cards
print '<div class="fichecenter">';
print '<div class="fichethirdleft">';

// Card: Upload
print '<div class="div-table-responsive-no-min">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<th colspan="2"><span class="fas fa-upload pictofixedwidth"></span> '.$langs->trans('ImportFile').'</th>';
print '</tr>';
print '<tr class="oddeven">';
print '<td colspan="2" class="center">';
print '<br>';
print '<a class="butAction" href="'.dol_buildpath('/excel_analyzer/upload.php', 1).'">';
print '<span class="fas fa-file-upload fa-2x"></span><br><br>';
print $langs->trans('UploadExcelFile');
print '</a>';
print '<br><br>';
print '<small>'.$langs->trans('SupportedFormats').'</small>';
print '</td>';
print '</tr>';
print '</table>';
print '</div>';

print '<br>';

// Card: Dernières analyses
$analyzer = new ExcelAnalyzer($db);
$sql = "SELECT rowid, ref, label, filename, date_creation, total_transactions, balance, status";
$sql .= " FROM ".MAIN_DB_PREFIX."excel_analyzer_analysis";
$sql .= " WHERE fk_user = ".$user->id;
$sql .= " ORDER BY date_creation DESC";
$sql .= " LIMIT 5";

$result = $db->query($sql);

print '<div class="div-table-responsive-no-min">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<th colspan="4"><span class="fas fa-history pictofixedwidth"></span> Dernières analyses</th>';
print '</tr>';

if ($result) {
    $num = $db->num_rows($result);
    if ($num > 0) {
        while ($obj = $db->fetch_object($result)) {
            print '<tr class="oddeven">';
            print '<td><a href="'.dol_buildpath('/excel_analyzer/card.php', 1).'?id='.$obj->rowid.'">'.$obj->ref.'</a></td>';
            print '<td>'.dol_escape_htmltag($obj->label ?: $obj->filename).'</td>';
            print '<td class="right">'.$obj->total_transactions.' transactions</td>';
            print '<td class="right nowraponall">'.price($obj->balance, 0, '', 1, -1, 2).' €</td>';
            print '</tr>';
        }
    } else {
        print '<tr class="oddeven"><td colspan="4" class="opacitymedium center">Aucune analyse</td></tr>';
    }
}
print '</table>';
print '</div>';

print '</div>'; // fichethirdleft

print '<div class="fichetwothirdright">';

// Statistics overview
print '<div class="div-table-responsive-no-min">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<th colspan="2"><span class="fas fa-chart-pie pictofixedwidth"></span> '.$langs->trans('Statistics').'</th>';
print '</tr>';

// Get overall stats
$sql = "SELECT COUNT(rowid) as total_analyses,";
$sql .= " SUM(total_transactions) as sum_transactions,";
$sql .= " SUM(total_credits) as sum_credits,";
$sql .= " SUM(total_debits) as sum_debits,";
$sql .= " SUM(balance) as sum_balance";
$sql .= " FROM ".MAIN_DB_PREFIX."excel_analyzer_analysis";
$sql .= " WHERE fk_user = ".$user->id;

$resql = $db->query($sql);
if ($resql) {
    $stats = $db->fetch_object($resql);

    print '<tr class="oddeven">';
    print '<td>Nombre d\'analyses</td>';
    print '<td class="right"><strong>'.($stats->total_analyses ?: 0).'</strong></td>';
    print '</tr>';

    print '<tr class="oddeven">';
    print '<td>Total transactions analysées</td>';
    print '<td class="right"><strong>'.($stats->sum_transactions ?: 0).'</strong></td>';
    print '</tr>';

    print '<tr class="oddeven">';
    print '<td>Total crédits</td>';
    print '<td class="right" style="color: green;"><strong>'.price($stats->sum_credits ?: 0, 0, '', 1, -1, 2).' €</strong></td>';
    print '</tr>';

    print '<tr class="oddeven">';
    print '<td>Total débits</td>';
    print '<td class="right" style="color: red;"><strong>'.price($stats->sum_debits ?: 0, 0, '', 1, -1, 2).' €</strong></td>';
    print '</tr>';

    print '<tr class="oddeven">';
    print '<td>Solde global</td>';
    $balanceColor = ($stats->sum_balance >= 0) ? 'green' : 'red';
    print '<td class="right" style="color: '.$balanceColor.';"><strong>'.price($stats->sum_balance ?: 0, 0, '', 1, -1, 2).' €</strong></td>';
    print '</tr>';
}

print '</table>';
print '</div>';

print '<br>';

// Quick actions
print '<div class="div-table-responsive-no-min">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<th><span class="fas fa-bolt pictofixedwidth"></span> Actions rapides</th>';
print '</tr>';
print '<tr class="oddeven">';
print '<td>';
print '<a class="button" href="'.dol_buildpath('/excel_analyzer/upload.php', 1).'"><span class="fas fa-upload"></span> Importer un fichier</a> ';
print '<a class="button" href="'.dol_buildpath('/excel_analyzer/list.php', 1).'"><span class="fas fa-list"></span> Voir toutes les analyses</a> ';
print '<a class="button" href="'.dol_buildpath('/excel_analyzer/stats.php', 1).'"><span class="fas fa-chart-bar"></span> Statistiques détaillées</a>';
print '</td>';
print '</tr>';
print '</table>';
print '</div>';

print '</div>'; // fichetwothirdright

print '</div>'; // fichecenter

// End of page
llxFooter();
$db->close();
