<?php
/**
 * Fiche d'une analyse Excel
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
dol_include_once('/excel_analyzer/class/ExcelAnalyzer.class.php');

// Load translations
$langs->loadLangs(array("excel_analyzer@excel_analyzer"));

// Get parameters
$id = GETPOST('id', 'int');
$action = GETPOST('action', 'alpha');
$confirm = GETPOST('confirm', 'alpha');

// Security check
if (!$user->rights->excel_analyzer->read) {
    accessforbidden();
}

$object = new ExcelAnalyzer($db);
if ($id > 0) {
    $result = $object->fetch($id);
    if ($result < 0) {
        setEventMessages($object->error, null, 'errors');
    }
}

// Actions
if ($action == 'confirm_delete' && $confirm == 'yes' && $user->rights->excel_analyzer->delete) {
    $result = $object->delete($user);
    if ($result > 0) {
        header('Location: '.dol_buildpath('/excel_analyzer/list.php', 1));
        exit;
    } else {
        setEventMessages($object->error, null, 'errors');
    }
}

if ($action == 'export_csv') {
    $data = json_decode($object->analysis_data, true);
    if ($data && !empty($data['transactions'])) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="'.$object->ref.'_export.csv"');

        $output = fopen('php://output', 'w');
        fputcsv($output, array('Date', 'Description', 'Débit', 'Crédit', 'Solde', 'Catégorie'), ';');

        foreach ($data['transactions'] as $t) {
            fputcsv($output, array(
                $t['date'],
                $t['description'],
                $t['debit'],
                $t['credit'],
                $t['balance'],
                $t['category']
            ), ';');
        }
        fclose($output);
        exit;
    }
}

if ($action == 'export_json') {
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="'.$object->ref.'_export.json"');
    print $object->analysis_data;
    exit;
}

/*
 * View
 */

$form = new Form($db);

$morejs = array(
    '/excel_analyzer/js/excel_analyzer.js',
    '/excel_analyzer/js/chart.min.js'
);
$morecss = array('/excel_analyzer/css/excel_analyzer.css');

llxHeader('', $object->ref, '', '', 0, 0, $morejs, $morecss);

// Confirmation dialog
if ($action == 'delete') {
    print $form->formconfirm(
        $_SERVER['PHP_SELF'].'?id='.$object->id,
        $langs->trans('Delete'),
        $langs->trans('ConfirmDelete'),
        'confirm_delete',
        '',
        0,
        1
    );
}

// Header
$head = array();
$head[0][0] = dol_buildpath('/excel_analyzer/card.php', 1).'?id='.$object->id;
$head[0][1] = $langs->trans('Card');
$head[0][2] = 'card';

print dol_get_fiche_head($head, 'card', $langs->trans('ExcelAnalyzer'), -1, 'fa-file-excel');

// Object info
print '<div class="fichecenter">';
print '<div class="fichehalfleft">';
print '<div class="underbanner clearboth"></div>';
print '<table class="border centpercent tableforfield">';

print '<tr><td class="titlefield">'.$langs->trans('Ref').'</td><td>'.$object->ref.'</td></tr>';
print '<tr><td>'.$langs->trans('Label').'</td><td>'.dol_escape_htmltag($object->label).'</td></tr>';
print '<tr><td>'.$langs->trans('Filename').'</td><td>'.dol_escape_htmltag($object->filename).'</td></tr>';
print '<tr><td>'.$langs->trans('DateCreation').'</td><td>'.dol_print_date($object->date_creation, 'dayhour').'</td></tr>';
print '<tr><td>'.$langs->trans('Status').'</td><td>'.$object->getLibStatut().'</td></tr>';

print '</table>';
print '</div>';

print '<div class="fichehalfright">';
print '<div class="underbanner clearboth"></div>';
print '<table class="border centpercent tableforfield">';

print '<tr><td class="titlefield">'.$langs->trans('TotalTransactions').'</td><td class="right"><strong>'.$object->total_transactions.'</strong></td></tr>';
print '<tr><td>'.$langs->trans('TotalCredits').'</td><td class="right" style="color: green;"><strong>'.price($object->total_credits, 0, '', 1, -1, 2).' €</strong></td></tr>';
print '<tr><td>'.$langs->trans('TotalDebits').'</td><td class="right" style="color: red;"><strong>'.price($object->total_debits, 0, '', 1, -1, 2).' €</strong></td></tr>';
$balanceColor = ($object->balance >= 0) ? 'green' : 'red';
print '<tr><td>'.$langs->trans('Balance').'</td><td class="right" style="color: '.$balanceColor.';"><strong>'.price($object->balance, 0, '', 1, -1, 2).' €</strong></td></tr>';

print '</table>';
print '</div>';
print '</div>';

print '<div class="clearboth"></div>';

print dol_get_fiche_end();

// Action buttons
print '<div class="tabsAction">';
print '<a class="butAction" href="'.$_SERVER['PHP_SELF'].'?id='.$object->id.'&action=export_csv">'.$langs->trans('ExportCSV').'</a>';
print '<a class="butAction" href="'.$_SERVER['PHP_SELF'].'?id='.$object->id.'&action=export_json">'.$langs->trans('ExportJSON').'</a>';
if ($user->rights->excel_analyzer->delete) {
    print '<a class="butActionDelete" href="'.$_SERVER['PHP_SELF'].'?id='.$object->id.'&action=delete&token='.newToken().'">'.$langs->trans('Delete').'</a>';
}
print '</div>';

// Display analysis data
$data = json_decode($object->analysis_data, true);

if ($data) {
    print '<br>';

    // Charts section
    print '<div class="div-table-responsive-no-min">';
    print '<table class="noborder centpercent">';
    print '<tr class="liste_titre">';
    print '<th><span class="fas fa-chart-pie pictofixedwidth"></span> '.$langs->trans('Charts').'</th>';
    print '</tr>';
    print '<tr class="oddeven">';
    print '<td>';
    print '<div style="display: flex; flex-wrap: wrap; gap: 20px;">';
    print '<div style="flex: 1; min-width: 400px; max-width: 500px;"><canvas id="categoryChart"></canvas></div>';
    print '<div style="flex: 1; min-width: 400px; max-width: 600px;"><canvas id="monthlyChart"></canvas></div>';
    print '</div>';
    print '</td>';
    print '</tr>';
    print '</table>';
    print '</div>';

    // Categories
    if (!empty($data['categories'])) {
        print '<br>';
        print '<div class="div-table-responsive-no-min">';
        print '<table class="noborder centpercent">';
        print '<tr class="liste_titre">';
        print '<th>'.$langs->trans('CategoryName').'</th>';
        print '<th class="right">'.$langs->trans('TransactionCount').'</th>';
        print '<th class="right">'.$langs->trans('TotalDebits').'</th>';
        print '<th class="right">'.$langs->trans('TotalCredits').'</th>';
        print '<th class="right">'.$langs->trans('NetAmount').'</th>';
        print '</tr>';

        foreach ($data['categories'] as $cat => $catData) {
            print '<tr class="oddeven">';
            print '<td>'.dol_escape_htmltag($cat).'</td>';
            print '<td class="right">'.$catData['count'].'</td>';
            print '<td class="right" style="color: red;">'.price($catData['total_debit'], 0, '', 1, -1, 2).' €</td>';
            print '<td class="right" style="color: green;">'.price($catData['total_credit'], 0, '', 1, -1, 2).' €</td>';
            $netColor = ($catData['net'] >= 0) ? 'green' : 'red';
            print '<td class="right" style="color: '.$netColor.';">'.price($catData['net'], 0, '', 1, -1, 2).' €</td>';
            print '</tr>';
        }
        print '</table>';
        print '</div>';
    }

    // Monthly stats
    if (!empty($data['monthly_stats'])) {
        print '<br>';
        print '<div class="div-table-responsive-no-min">';
        print '<table class="noborder centpercent">';
        print '<tr class="liste_titre">';
        print '<th>'.$langs->trans('Month').'</th>';
        print '<th class="right">'.$langs->trans('TransactionCount').'</th>';
        print '<th class="right">'.$langs->trans('MonthlyDebits').'</th>';
        print '<th class="right">'.$langs->trans('MonthlyCredits').'</th>';
        print '<th class="right">'.$langs->trans('MonthlyBalance').'</th>';
        print '</tr>';

        foreach ($data['monthly_stats'] as $month => $monthData) {
            print '<tr class="oddeven">';
            print '<td>'.$month.'</td>';
            print '<td class="right">'.$monthData['count'].'</td>';
            print '<td class="right" style="color: red;">'.price($monthData['total_debit'], 0, '', 1, -1, 2).' €</td>';
            print '<td class="right" style="color: green;">'.price($monthData['total_credit'], 0, '', 1, -1, 2).' €</td>';
            $netColor = ($monthData['net'] >= 0) ? 'green' : 'red';
            print '<td class="right" style="color: '.$netColor.';">'.price($monthData['net'], 0, '', 1, -1, 2).' €</td>';
            print '</tr>';
        }
        print '</table>';
        print '</div>';
    }

    // Transactions
    if (!empty($data['transactions'])) {
        print '<br>';
        print '<div class="div-table-responsive">';
        print '<table class="noborder centpercent">';
        print '<tr class="liste_titre">';
        print '<th colspan="6"><span class="fas fa-list pictofixedwidth"></span> Transactions ('.count($data['transactions']).')</th>';
        print '</tr>';
        print '<tr class="liste_titre">';
        print '<th>'.$langs->trans('Date').'</th>';
        print '<th>'.$langs->trans('Description').'</th>';
        print '<th class="right">'.$langs->trans('DebitColumn').'</th>';
        print '<th class="right">'.$langs->trans('CreditColumn').'</th>';
        print '<th class="right">'.$langs->trans('Balance').'</th>';
        print '<th>'.$langs->trans('CategoryColumn').'</th>';
        print '</tr>';

        $count = 0;
        foreach ($data['transactions'] as $t) {
            if ($count >= 100) {
                print '<tr class="oddeven"><td colspan="6" class="center opacitymedium">... et '.(count($data['transactions']) - 100).' autres transactions. Exportez pour voir tout.</td></tr>';
                break;
            }
            print '<tr class="oddeven">';
            print '<td>'.$t['date'].'</td>';
            print '<td>'.dol_trunc(dol_escape_htmltag($t['description']), 60).'</td>';
            print '<td class="right">'.($t['debit'] > 0 ? '<span style="color: red;">'.price($t['debit'], 0, '', 1, -1, 2).' €</span>' : '-').'</td>';
            print '<td class="right">'.($t['credit'] > 0 ? '<span style="color: green;">'.price($t['credit'], 0, '', 1, -1, 2).' €</span>' : '-').'</td>';
            print '<td class="right">'.price($t['balance'], 0, '', 1, -1, 2).' €</td>';
            print '<td>'.dol_escape_htmltag($t['category']).'</td>';
            print '</tr>';
            $count++;
        }
        print '</table>';
        print '</div>';
    }

    // JavaScript for charts
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Category chart
        <?php if (!empty($data['categories'])): ?>
        var categoryLabels = <?php echo json_encode(array_keys($data['categories'])); ?>;
        var categoryDebits = <?php echo json_encode(array_map(function($c) { return abs($c['total_debit']); }, $data['categories'])); ?>;
        var categoryCredits = <?php echo json_encode(array_map(function($c) { return abs($c['total_credit']); }, $data['categories'])); ?>;

        if (typeof Chart !== 'undefined' && document.getElementById('categoryChart')) {
            new Chart(document.getElementById('categoryChart'), {
                type: 'doughnut',
                data: {
                    labels: categoryLabels,
                    datasets: [{
                        label: 'Débits',
                        data: categoryDebits,
                        backgroundColor: [
                            '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF',
                            '#FF9F40', '#FF6384', '#C9CBCF', '#7BC225', '#E8575A'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        title: {
                            display: true,
                            text: 'Répartition des dépenses par catégorie'
                        }
                    }
                }
            });
        }
        <?php endif; ?>

        // Monthly chart
        <?php if (!empty($data['monthly_stats'])): ?>
        var monthLabels = <?php echo json_encode(array_keys($data['monthly_stats'])); ?>;
        var monthDebits = <?php echo json_encode(array_map(function($m) { return abs($m['total_debit']); }, $data['monthly_stats'])); ?>;
        var monthCredits = <?php echo json_encode(array_map(function($m) { return $m['total_credit']; }, $data['monthly_stats'])); ?>;

        if (typeof Chart !== 'undefined' && document.getElementById('monthlyChart')) {
            new Chart(document.getElementById('monthlyChart'), {
                type: 'bar',
                data: {
                    labels: monthLabels,
                    datasets: [{
                        label: 'Crédits',
                        data: monthCredits,
                        backgroundColor: 'rgba(75, 192, 92, 0.7)',
                        borderColor: 'rgba(75, 192, 92, 1)',
                        borderWidth: 1
                    }, {
                        label: 'Débits',
                        data: monthDebits,
                        backgroundColor: 'rgba(255, 99, 132, 0.7)',
                        borderColor: 'rgba(255, 99, 132, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        title: {
                            display: true,
                            text: 'Évolution mensuelle'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }
        <?php endif; ?>
    });
    </script>
    <?php
}

// End of page
llxFooter();
$db->close();
