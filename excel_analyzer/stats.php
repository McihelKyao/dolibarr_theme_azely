<?php
/**
 * Page de statistiques globales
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

// Security check
if (!$user->rights->excel_analyzer->read) {
    accessforbidden();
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

llxHeader('', $langs->trans('Statistics'), '', '', 0, 0, $morejs, $morecss);

print load_fiche_titre($langs->trans('Statistics'), '', 'fa-chart-pie');

// Get all analyses for this user
$sql = "SELECT rowid, ref, label, analysis_data, date_creation, total_transactions, total_credits, total_debits, balance";
$sql .= " FROM ".MAIN_DB_PREFIX."excel_analyzer_analysis";
$sql .= " WHERE fk_user = ".$user->id;
$sql .= " ORDER BY date_creation DESC";

$resql = $db->query($sql);

$globalCategories = array();
$globalMonthlyStats = array();
$totalAnalyses = 0;
$totalTransactions = 0;
$totalCredits = 0;
$totalDebits = 0;

if ($resql) {
    while ($obj = $db->fetch_object($resql)) {
        $totalAnalyses++;
        $totalTransactions += $obj->total_transactions;
        $totalCredits += $obj->total_credits;
        $totalDebits += $obj->total_debits;

        $data = json_decode($obj->analysis_data, true);
        if ($data) {
            // Aggregate categories
            if (!empty($data['categories'])) {
                foreach ($data['categories'] as $cat => $catData) {
                    if (!isset($globalCategories[$cat])) {
                        $globalCategories[$cat] = array('count' => 0, 'total_debit' => 0, 'total_credit' => 0, 'net' => 0);
                    }
                    $globalCategories[$cat]['count'] += $catData['count'];
                    $globalCategories[$cat]['total_debit'] += $catData['total_debit'];
                    $globalCategories[$cat]['total_credit'] += $catData['total_credit'];
                    $globalCategories[$cat]['net'] += $catData['net'];
                }
            }

            // Aggregate monthly stats
            if (!empty($data['monthly_stats'])) {
                foreach ($data['monthly_stats'] as $month => $monthData) {
                    if (!isset($globalMonthlyStats[$month])) {
                        $globalMonthlyStats[$month] = array('count' => 0, 'total_debit' => 0, 'total_credit' => 0, 'net' => 0);
                    }
                    $globalMonthlyStats[$month]['count'] += $monthData['count'];
                    $globalMonthlyStats[$month]['total_debit'] += $monthData['total_debit'];
                    $globalMonthlyStats[$month]['total_credit'] += $monthData['total_credit'];
                    $globalMonthlyStats[$month]['net'] += $monthData['net'];
                }
            }
        }
    }
}

ksort($globalMonthlyStats);

// Sort categories by total debit (descending)
uasort($globalCategories, function($a, $b) {
    return $b['total_debit'] - $a['total_debit'];
});

print '<div class="fichecenter">';

// Global summary
print '<div class="div-table-responsive-no-min">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<th colspan="4"><span class="fas fa-chart-line pictofixedwidth"></span> Résumé global</th>';
print '</tr>';

print '<tr class="oddeven">';
print '<td>Nombre d\'analyses</td>';
print '<td class="right"><strong>'.$totalAnalyses.'</strong></td>';
print '<td>Total transactions</td>';
print '<td class="right"><strong>'.$totalTransactions.'</strong></td>';
print '</tr>';

print '<tr class="oddeven">';
print '<td>Total crédits</td>';
print '<td class="right" style="color: green;"><strong>'.price($totalCredits, 0, '', 1, -1, 2).' €</strong></td>';
print '<td>Total débits</td>';
print '<td class="right" style="color: red;"><strong>'.price($totalDebits, 0, '', 1, -1, 2).' €</strong></td>';
print '</tr>';

print '<tr class="oddeven">';
print '<td>Solde global</td>';
$balance = $totalCredits - $totalDebits;
$balanceColor = ($balance >= 0) ? 'green' : 'red';
print '<td class="right" style="color: '.$balanceColor.';"><strong>'.price($balance, 0, '', 1, -1, 2).' €</strong></td>';
print '<td>Transaction moyenne</td>';
print '<td class="right">'.($totalTransactions > 0 ? price($balance / $totalTransactions, 0, '', 1, -1, 2).' €' : '-').'</td>';
print '</tr>';

print '</table>';
print '</div>';

print '<br>';

// Charts
print '<div class="div-table-responsive-no-min">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<th><span class="fas fa-chart-bar pictofixedwidth"></span> Graphiques</th>';
print '</tr>';
print '<tr class="oddeven">';
print '<td>';
print '<div style="display: flex; flex-wrap: wrap; gap: 20px;">';
print '<div style="flex: 1; min-width: 400px; max-width: 500px;"><canvas id="globalCategoryChart"></canvas></div>';
print '<div style="flex: 1; min-width: 400px; max-width: 700px;"><canvas id="globalMonthlyChart"></canvas></div>';
print '</div>';
print '</td>';
print '</tr>';
print '</table>';
print '</div>';

print '<br>';

// Categories table
if (!empty($globalCategories)) {
    print '<div class="div-table-responsive-no-min">';
    print '<table class="noborder centpercent">';
    print '<tr class="liste_titre">';
    print '<th><span class="fas fa-tags pictofixedwidth"></span> '.$langs->trans('ByCategory').'</th>';
    print '<th class="right">'.$langs->trans('TransactionCount').'</th>';
    print '<th class="right">'.$langs->trans('TotalDebits').'</th>';
    print '<th class="right">'.$langs->trans('TotalCredits').'</th>';
    print '<th class="right">'.$langs->trans('NetAmount').'</th>';
    print '<th class="right">%</th>';
    print '</tr>';

    $totalAllDebits = array_sum(array_column($globalCategories, 'total_debit'));

    foreach ($globalCategories as $cat => $catData) {
        $percent = $totalAllDebits > 0 ? ($catData['total_debit'] / $totalAllDebits * 100) : 0;
        print '<tr class="oddeven">';
        print '<td>'.dol_escape_htmltag($cat).'</td>';
        print '<td class="right">'.$catData['count'].'</td>';
        print '<td class="right" style="color: red;">'.price($catData['total_debit'], 0, '', 1, -1, 2).' €</td>';
        print '<td class="right" style="color: green;">'.price($catData['total_credit'], 0, '', 1, -1, 2).' €</td>';
        $netColor = ($catData['net'] >= 0) ? 'green' : 'red';
        print '<td class="right" style="color: '.$netColor.';">'.price($catData['net'], 0, '', 1, -1, 2).' €</td>';
        print '<td class="right">'.number_format($percent, 1).'%</td>';
        print '</tr>';
    }
    print '</table>';
    print '</div>';

    print '<br>';
}

// Monthly table
if (!empty($globalMonthlyStats)) {
    print '<div class="div-table-responsive-no-min">';
    print '<table class="noborder centpercent">';
    print '<tr class="liste_titre">';
    print '<th><span class="fas fa-calendar pictofixedwidth"></span> '.$langs->trans('MonthlyStatistics').'</th>';
    print '<th class="right">'.$langs->trans('TransactionCount').'</th>';
    print '<th class="right">'.$langs->trans('MonthlyDebits').'</th>';
    print '<th class="right">'.$langs->trans('MonthlyCredits').'</th>';
    print '<th class="right">'.$langs->trans('MonthlyBalance').'</th>';
    print '</tr>';

    foreach ($globalMonthlyStats as $month => $monthData) {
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

print '</div>'; // fichecenter

// JavaScript for charts
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    <?php if (!empty($globalCategories)): ?>
    var categoryLabels = <?php echo json_encode(array_keys($globalCategories)); ?>;
    var categoryDebits = <?php echo json_encode(array_map(function($c) { return abs($c['total_debit']); }, $globalCategories)); ?>;

    if (typeof Chart !== 'undefined' && document.getElementById('globalCategoryChart')) {
        new Chart(document.getElementById('globalCategoryChart'), {
            type: 'pie',
            data: {
                labels: categoryLabels,
                datasets: [{
                    data: categoryDebits,
                    backgroundColor: [
                        '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF',
                        '#FF9F40', '#FF6384', '#C9CBCF', '#7BC225', '#E8575A',
                        '#5591A4', '#F7DC6F', '#82E0AA', '#F1948A', '#BB8FCE'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    title: {
                        display: true,
                        text: 'Répartition globale des dépenses'
                    },
                    legend: {
                        position: 'right'
                    }
                }
            }
        });
    }
    <?php endif; ?>

    <?php if (!empty($globalMonthlyStats)): ?>
    var monthLabels = <?php echo json_encode(array_keys($globalMonthlyStats)); ?>;
    var monthDebits = <?php echo json_encode(array_map(function($m) { return abs($m['total_debit']); }, $globalMonthlyStats)); ?>;
    var monthCredits = <?php echo json_encode(array_map(function($m) { return $m['total_credit']; }, $globalMonthlyStats)); ?>;
    var monthNet = <?php echo json_encode(array_map(function($m) { return $m['net']; }, $globalMonthlyStats)); ?>;

    if (typeof Chart !== 'undefined' && document.getElementById('globalMonthlyChart')) {
        new Chart(document.getElementById('globalMonthlyChart'), {
            type: 'line',
            data: {
                labels: monthLabels,
                datasets: [{
                    label: 'Crédits',
                    data: monthCredits,
                    borderColor: 'rgba(75, 192, 92, 1)',
                    backgroundColor: 'rgba(75, 192, 92, 0.1)',
                    fill: true,
                    tension: 0.3
                }, {
                    label: 'Débits',
                    data: monthDebits,
                    borderColor: 'rgba(255, 99, 132, 1)',
                    backgroundColor: 'rgba(255, 99, 132, 0.1)',
                    fill: true,
                    tension: 0.3
                }, {
                    label: 'Solde',
                    data: monthNet,
                    borderColor: 'rgba(54, 162, 235, 1)',
                    backgroundColor: 'rgba(54, 162, 235, 0.1)',
                    fill: false,
                    tension: 0.3,
                    borderDash: [5, 5]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    title: {
                        display: true,
                        text: 'Évolution mensuelle globale'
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

// End of page
llxFooter();
$db->close();
