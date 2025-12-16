<?php
/**
 * Liste des analyses Excel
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

require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/date.lib.php';
dol_include_once('/excel_analyzer/class/ExcelAnalyzer.class.php');

// Load translations
$langs->loadLangs(array("excel_analyzer@excel_analyzer"));

// Security check
if (!$user->rights->excel_analyzer->read) {
    accessforbidden();
}

$action = GETPOST('action', 'alpha');
$massaction = GETPOST('massaction', 'alpha');
$confirm = GETPOST('confirm', 'alpha');
$toselect = GETPOST('toselect', 'array');
$contextpage = GETPOST('contextpage', 'aZ') ? GETPOST('contextpage', 'aZ') : 'excelanalyzerlist';

// Sort & pagination
$sortfield = GETPOST('sortfield', 'alpha');
$sortorder = GETPOST('sortorder', 'alpha');
$page = GETPOSTISSET('pageplusone') ? (GETPOST('pageplusone') - 1) : GETPOST("page", 'int');
$limit = GETPOST('limit', 'int') ? GETPOST('limit', 'int') : $conf->liste_limit;

if (empty($page) || $page < 0) $page = 0;
if (!$sortfield) $sortfield = 'date_creation';
if (!$sortorder) $sortorder = 'DESC';
$offset = $limit * $page;

// Search filters
$search_ref = GETPOST('search_ref', 'alpha');
$search_label = GETPOST('search_label', 'alpha');
$search_status = GETPOST('search_status', 'int');

// Delete action
if ($action == 'confirm_delete' && $confirm == 'yes' && $user->rights->excel_analyzer->delete) {
    $id = GETPOST('id', 'int');
    $analyzer = new ExcelAnalyzer($db);
    if ($analyzer->fetch($id) > 0) {
        $result = $analyzer->delete($user);
        if ($result > 0) {
            setEventMessages($langs->trans('AnalysisDeleted'), null, 'mesgs');
        } else {
            setEventMessages($analyzer->error, null, 'errors');
        }
    }
}

/*
 * View
 */

$form = new Form($db);

$morejs = array('/excel_analyzer/js/excel_analyzer.js');
$morecss = array('/excel_analyzer/css/excel_analyzer.css');

llxHeader('', $langs->trans('MyAnalyses'), '', '', 0, 0, $morejs, $morecss);

$sql = "SELECT a.rowid, a.ref, a.label, a.filename, a.date_creation, a.status,";
$sql .= " a.total_transactions, a.total_credits, a.total_debits, a.balance";
$sql .= " FROM ".MAIN_DB_PREFIX."excel_analyzer_analysis as a";
$sql .= " WHERE a.fk_user = ".$user->id;

// Filters
if ($search_ref) {
    $sql .= natural_search('a.ref', $search_ref);
}
if ($search_label) {
    $sql .= natural_search('a.label', $search_label);
}
if ($search_status !== '' && $search_status >= 0) {
    $sql .= " AND a.status = ".intval($search_status);
}

// Count total
$sqlcount = preg_replace('/^SELECT[^F]+FROM/', 'SELECT COUNT(*) as total FROM', $sql);
$resqlcount = $db->query($sqlcount);
$totalofrecords = 0;
if ($resqlcount) {
    $objcount = $db->fetch_object($resqlcount);
    $totalofrecords = $objcount->total;
}

$sql .= $db->order($sortfield, $sortorder);
$sql .= $db->plimit($limit + 1, $offset);

$resql = $db->query($sql);
if (!$resql) {
    dol_print_error($db);
    exit;
}

$num = $db->num_rows($resql);

// Title
$title = $langs->trans('MyAnalyses');
print load_fiche_titre($title, '', 'fa-chart-bar');

// Search form
print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'" name="search_form">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="sortfield" value="'.$sortfield.'">';
print '<input type="hidden" name="sortorder" value="'.$sortorder.'">';

print '<div class="div-table-responsive">';
print '<table class="tagtable nobottomiftotal liste'.($totalofrecords ? ' listwithfilterbefore' : '').'">';

// Header line
print '<tr class="liste_titre_filter">';
print '<td class="liste_titre"><input type="text" class="flat maxwidth100" name="search_ref" value="'.dol_escape_htmltag($search_ref).'"></td>';
print '<td class="liste_titre"><input type="text" class="flat maxwidth200" name="search_label" value="'.dol_escape_htmltag($search_label).'"></td>';
print '<td class="liste_titre"></td>';
print '<td class="liste_titre"></td>';
print '<td class="liste_titre"></td>';
print '<td class="liste_titre"></td>';
print '<td class="liste_titre"></td>';
print '<td class="liste_titre center">';
print '<select class="flat" name="search_status">';
print '<option value="-1">&nbsp;</option>';
print '<option value="0"'.($search_status === '0' ? ' selected' : '').'>Brouillon</option>';
print '<option value="1"'.($search_status === '1' ? ' selected' : '').'>Validé</option>';
print '</select>';
print '</td>';
print '<td class="liste_titre center">';
print '<input type="image" class="liste_titre" name="button_search" src="'.img_picto($langs->trans("Search"), 'search.png', '', '', 1).'" value="'.dol_escape_htmltag($langs->trans("Search")).'" title="'.dol_escape_htmltag($langs->trans("Search")).'">';
print '<input type="image" class="liste_titre" name="button_removefilter" src="'.img_picto($langs->trans("RemoveFilter"), 'searchclear.png', '', '', 1).'" value="'.dol_escape_htmltag($langs->trans("RemoveFilter")).'" title="'.dol_escape_htmltag($langs->trans("RemoveFilter")).'">';
print '</td>';
print '</tr>';

// Header columns
print '<tr class="liste_titre">';
print_liste_field_titre('Ref', $_SERVER['PHP_SELF'], 'a.ref', '', '', '', $sortfield, $sortorder);
print_liste_field_titre('Label', $_SERVER['PHP_SELF'], 'a.label', '', '', '', $sortfield, $sortorder);
print_liste_field_titre('Filename', $_SERVER['PHP_SELF'], 'a.filename', '', '', '', $sortfield, $sortorder);
print_liste_field_titre('Transactions', $_SERVER['PHP_SELF'], 'a.total_transactions', '', '', 'class="right"', $sortfield, $sortorder);
print_liste_field_titre('Credits', $_SERVER['PHP_SELF'], 'a.total_credits', '', '', 'class="right"', $sortfield, $sortorder);
print_liste_field_titre('Debits', $_SERVER['PHP_SELF'], 'a.total_debits', '', '', 'class="right"', $sortfield, $sortorder);
print_liste_field_titre('Balance', $_SERVER['PHP_SELF'], 'a.balance', '', '', 'class="right"', $sortfield, $sortorder);
print_liste_field_titre('Status', $_SERVER['PHP_SELF'], 'a.status', '', '', 'class="center"', $sortfield, $sortorder);
print_liste_field_titre('DateCreation', $_SERVER['PHP_SELF'], 'a.date_creation', '', '', 'class="center"', $sortfield, $sortorder);
print '</tr>';

// Data rows
if ($num > 0) {
    $i = 0;
    while ($i < min($num, $limit)) {
        $obj = $db->fetch_object($resql);

        print '<tr class="oddeven">';

        // Ref
        print '<td class="nowraponall">';
        print '<a href="'.dol_buildpath('/excel_analyzer/card.php', 1).'?id='.$obj->rowid.'">'.$obj->ref.'</a>';
        print '</td>';

        // Label
        print '<td>'.dol_escape_htmltag($obj->label).'</td>';

        // Filename
        print '<td>'.dol_escape_htmltag($obj->filename).'</td>';

        // Transactions
        print '<td class="right">'.$obj->total_transactions.'</td>';

        // Credits
        print '<td class="right" style="color: green;">'.price($obj->total_credits, 0, '', 1, -1, 2).' €</td>';

        // Debits
        print '<td class="right" style="color: red;">'.price($obj->total_debits, 0, '', 1, -1, 2).' €</td>';

        // Balance
        $balanceColor = ($obj->balance >= 0) ? 'green' : 'red';
        print '<td class="right" style="color: '.$balanceColor.';">'.price($obj->balance, 0, '', 1, -1, 2).' €</td>';

        // Status
        print '<td class="center">';
        $analyzer = new ExcelAnalyzer($db);
        print $analyzer->getLibStatut($obj->status);
        print '</td>';

        // Date
        print '<td class="center">'.dol_print_date($db->jdate($obj->date_creation), 'day').'</td>';

        print '</tr>';
        $i++;
    }
} else {
    print '<tr class="oddeven"><td colspan="9" class="opacitymedium center">Aucune analyse trouvée</td></tr>';
}

print '</table>';
print '</div>';

print '</form>';

// Pagination
print_barre_liste('', $page, $_SERVER["PHP_SELF"], '', $sortfield, $sortorder, '', $num, $totalofrecords, '', 0, '', '', $limit);

// Buttons
print '<div class="tabsAction">';
print '<a class="butAction" href="'.dol_buildpath('/excel_analyzer/upload.php', 1).'">'.$langs->trans('ImportFile').'</a>';
print '</div>';

// End of page
llxFooter();
$db->close();
