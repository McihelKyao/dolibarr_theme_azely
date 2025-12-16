<?php
/**
 * Page d'upload et d'analyse de fichiers Excel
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
require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
dol_include_once('/excel_analyzer/class/ExcelAnalyzer.class.php');

// Load translations
$langs->loadLangs(array("excel_analyzer@excel_analyzer"));

// Security check
if (!$user->rights->excel_analyzer->write) {
    accessforbidden();
}

$action = GETPOST('action', 'alpha');
$error = 0;
$message = '';
$analysisResults = null;

// Process upload and analysis
if ($action == 'upload' && !empty($_FILES['excelfile']['name'])) {
    $uploadDir = $conf->excel_analyzer->dir_output.'/temp/';

    if (!is_dir($uploadDir)) {
        dol_mkdir($uploadDir);
    }

    $filename = dol_sanitizeFileName($_FILES['excelfile']['name']);
    $filepath = $uploadDir.$filename;

    // Check extension
    $allowedExtensions = array('xlsx', 'xls', 'csv');
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

    if (!in_array($extension, $allowedExtensions)) {
        $error++;
        $message = $langs->trans('InvalidFileFormat');
    }

    // Upload file
    if (!$error) {
        $result = dol_move_uploaded_file($_FILES['excelfile']['tmp_name'], $filepath, 1, 0, $_FILES['excelfile']['error']);

        if ($result > 0) {
            // Get mapping from form
            $mapping = array(
                'date' => GETPOST('col_date', 'int'),
                'description' => GETPOST('col_description', 'int'),
                'debit' => GETPOST('col_debit', 'int'),
                'credit' => GETPOST('col_credit', 'int'),
                'balance' => GETPOST('col_balance', 'int'),
                'category' => GETPOST('col_category', 'int')
            );

            // Analyze file
            $analyzer = new ExcelAnalyzer($db);
            $analysisResults = $analyzer->analyzeFile($filepath, $mapping);

            if ($analysisResults['success']) {
                // Store in session for saving later
                $_SESSION['excel_analyzer_results'] = $analysisResults;
                $_SESSION['excel_analyzer_filepath'] = $filepath;
                $_SESSION['excel_analyzer_filename'] = $filename;
                $message = $langs->trans('FileUploaded');
            } else {
                $error++;
                $message = $analysisResults['message'];
            }
        } else {
            $error++;
            $message = 'Erreur lors de l\'upload du fichier';
        }
    }
}

// Save analysis
if ($action == 'save' && !empty($_SESSION['excel_analyzer_results'])) {
    $analyzer = new ExcelAnalyzer($db);
    $analyzer->label = GETPOST('label', 'alpha');
    $analyzer->filename = $_SESSION['excel_analyzer_filename'];
    $analyzer->filepath = $_SESSION['excel_analyzer_filepath'];

    $results = $_SESSION['excel_analyzer_results'];
    $analyzer->total_transactions = $results['data']['summary']['total_transactions'];
    $analyzer->total_credits = $results['data']['summary']['total_credit'];
    $analyzer->total_debits = $results['data']['summary']['total_debit'];
    $analyzer->balance = $results['data']['summary']['balance'];
    $analyzer->analysis_data = json_encode($results['data']);

    $result = $analyzer->create($user);

    if ($result > 0) {
        unset($_SESSION['excel_analyzer_results']);
        unset($_SESSION['excel_analyzer_filepath']);
        unset($_SESSION['excel_analyzer_filename']);
        header('Location: '.dol_buildpath('/excel_analyzer/card.php', 1).'?id='.$result);
        exit;
    } else {
        $error++;
        $message = $analyzer->error;
    }
}

/*
 * View
 */

$form = new Form($db);

$morejs = array('/excel_analyzer/js/excel_analyzer.js');
$morecss = array('/excel_analyzer/css/excel_analyzer.css');

llxHeader('', $langs->trans('UploadExcelFile'), '', '', 0, 0, $morejs, $morecss);

print load_fiche_titre($langs->trans('UploadExcelFile'), '', 'fa-file-upload');

// Messages
if ($message) {
    if ($error) {
        setEventMessages($message, null, 'errors');
    } else {
        setEventMessages($message, null, 'mesgs');
    }
}

// Upload Form
print '<div class="fichecenter">';

if (empty($analysisResults) && empty($_SESSION['excel_analyzer_results'])) {
    print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'" enctype="multipart/form-data">';
    print '<input type="hidden" name="token" value="'.newToken().'">';
    print '<input type="hidden" name="action" value="upload">';

    print '<div class="div-table-responsive-no-min">';
    print '<table class="noborder centpercent">';

    // File selection
    print '<tr class="liste_titre">';
    print '<th colspan="2"><span class="fas fa-file pictofixedwidth"></span> '.$langs->trans('SelectFile').'</th>';
    print '</tr>';

    print '<tr class="oddeven">';
    print '<td class="fieldrequired" style="width: 25%;">Fichier Excel</td>';
    print '<td>';
    print '<input type="file" name="excelfile" id="excelfile" accept=".xlsx,.xls,.csv" class="flat minwidth300" required>';
    print '<br><small class="opacitymedium">'.$langs->trans('SupportedFormats').'</small>';
    print '</td>';
    print '</tr>';

    // Column mapping
    print '<tr class="liste_titre">';
    print '<th colspan="2"><span class="fas fa-columns pictofixedwidth"></span> '.$langs->trans('ColumnMapping').'</th>';
    print '</tr>';

    print '<tr class="oddeven">';
    print '<td>'.$langs->trans('DateColumn').'</td>';
    print '<td><input type="number" name="col_date" value="0" min="0" class="flat width75"> <small class="opacitymedium">(0 = première colonne)</small></td>';
    print '</tr>';

    print '<tr class="oddeven">';
    print '<td>'.$langs->trans('DescriptionColumn').'</td>';
    print '<td><input type="number" name="col_description" value="1" min="0" class="flat width75"></td>';
    print '</tr>';

    print '<tr class="oddeven">';
    print '<td>'.$langs->trans('DebitColumn').'</td>';
    print '<td><input type="number" name="col_debit" value="2" min="0" class="flat width75"></td>';
    print '</tr>';

    print '<tr class="oddeven">';
    print '<td>'.$langs->trans('CreditColumn').'</td>';
    print '<td><input type="number" name="col_credit" value="3" min="0" class="flat width75"></td>';
    print '</tr>';

    print '<tr class="oddeven">';
    print '<td>'.$langs->trans('BalanceColumn').'</td>';
    print '<td><input type="number" name="col_balance" value="4" min="0" class="flat width75"> <small class="opacitymedium">(optionnel)</small></td>';
    print '</tr>';

    print '<tr class="oddeven">';
    print '<td>'.$langs->trans('CategoryColumn').'</td>';
    print '<td><input type="number" name="col_category" value="5" min="0" class="flat width75"> <small class="opacitymedium">(optionnel)</small></td>';
    print '</tr>';

    print '</table>';
    print '</div>';

    print '<div class="center" style="margin-top: 20px;">';
    print '<input type="submit" class="button button-primary" value="'.$langs->trans('Analyze').'">';
    print '</div>';

    print '</form>';
} else {
    // Display results
    $results = $analysisResults ?: $_SESSION['excel_analyzer_results'];

    if ($results && $results['success']) {
        $data = $results['data'];
        $summary = $data['summary'];

        // Summary Card
        print '<div class="div-table-responsive-no-min">';
        print '<table class="noborder centpercent">';
        print '<tr class="liste_titre">';
        print '<th colspan="4"><span class="fas fa-chart-line pictofixedwidth"></span> '.$langs->trans('Summary').'</th>';
        print '</tr>';

        print '<tr class="oddeven">';
        print '<td>'.$langs->trans('TotalTransactions').'</td>';
        print '<td class="right"><strong>'.$summary['total_transactions'].'</strong></td>';
        print '<td>'.$langs->trans('Period').'</td>';
        print '<td class="right">'.$summary['date_start'].' - '.$summary['date_end'].'</td>';
        print '</tr>';

        print '<tr class="oddeven">';
        print '<td>'.$langs->trans('TotalCredits').'</td>';
        print '<td class="right" style="color: green;"><strong>'.price($summary['total_credit'], 0, '', 1, -1, 2).' €</strong></td>';
        print '<td>'.$langs->trans('TotalDebits').'</td>';
        print '<td class="right" style="color: red;"><strong>'.price($summary['total_debit'], 0, '', 1, -1, 2).' €</strong></td>';
        print '</tr>';

        print '<tr class="oddeven">';
        print '<td>'.$langs->trans('Balance').'</td>';
        $balanceColor = ($summary['balance'] >= 0) ? 'green' : 'red';
        print '<td class="right" style="color: '.$balanceColor.';"><strong>'.price($summary['balance'], 0, '', 1, -1, 2).' €</strong></td>';
        print '<td>'.$langs->trans('AverageTransaction').'</td>';
        print '<td class="right">'.price($summary['avg_transaction'], 0, '', 1, -1, 2).' €</td>';
        print '</tr>';

        print '</table>';
        print '</div>';

        print '<br>';

        // Categories Chart
        if (!empty($data['categories'])) {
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
            print '<br>';
        }

        // Monthly Stats
        if (!empty($data['monthly_stats'])) {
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
            print '<br>';
        }

        // Top Expenses
        if (!empty($data['top_expenses'])) {
            print '<div class="fichehalfleft">';
            print '<div class="div-table-responsive-no-min">';
            print '<table class="noborder centpercent">';
            print '<tr class="liste_titre">';
            print '<th colspan="3"><span class="fas fa-arrow-down pictofixedwidth" style="color: red;"></span> '.$langs->trans('TopExpenses').'</th>';
            print '</tr>';
            print '<tr class="liste_titre">';
            print '<th>'.$langs->trans('Date').'</th>';
            print '<th>'.$langs->trans('Description').'</th>';
            print '<th class="right">'.$langs->trans('Amount').'</th>';
            print '</tr>';

            foreach ($data['top_expenses'] as $expense) {
                print '<tr class="oddeven">';
                print '<td>'.$expense['date'].'</td>';
                print '<td>'.dol_trunc(dol_escape_htmltag($expense['description']), 40).'</td>';
                print '<td class="right" style="color: red;">'.price($expense['debit'], 0, '', 1, -1, 2).' €</td>';
                print '</tr>';
            }
            print '</table>';
            print '</div>';
            print '</div>';
        }

        // Top Incomes
        if (!empty($data['top_incomes'])) {
            print '<div class="fichehalfright">';
            print '<div class="div-table-responsive-no-min">';
            print '<table class="noborder centpercent">';
            print '<tr class="liste_titre">';
            print '<th colspan="3"><span class="fas fa-arrow-up pictofixedwidth" style="color: green;"></span> '.$langs->trans('TopIncomes').'</th>';
            print '</tr>';
            print '<tr class="liste_titre">';
            print '<th>'.$langs->trans('Date').'</th>';
            print '<th>'.$langs->trans('Description').'</th>';
            print '<th class="right">'.$langs->trans('Amount').'</th>';
            print '</tr>';

            foreach ($data['top_incomes'] as $income) {
                print '<tr class="oddeven">';
                print '<td>'.$income['date'].'</td>';
                print '<td>'.dol_trunc(dol_escape_htmltag($income['description']), 40).'</td>';
                print '<td class="right" style="color: green;">'.price($income['credit'], 0, '', 1, -1, 2).' €</td>';
                print '</tr>';
            }
            print '</table>';
            print '</div>';
            print '</div>';
        }

        print '<div class="clearboth"></div>';
        print '<br>';

        // Transactions list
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
        foreach ($data['transactions'] as $transaction) {
            if ($count >= 50) {
                print '<tr class="oddeven"><td colspan="6" class="center opacitymedium">... et '.( count($data['transactions']) - 50).' autres transactions</td></tr>';
                break;
            }
            print '<tr class="oddeven">';
            print '<td>'.$transaction['date'].'</td>';
            print '<td>'.dol_trunc(dol_escape_htmltag($transaction['description']), 50).'</td>';
            print '<td class="right">'.($transaction['debit'] > 0 ? '<span style="color: red;">'.price($transaction['debit'], 0, '', 1, -1, 2).' €</span>' : '-').'</td>';
            print '<td class="right">'.($transaction['credit'] > 0 ? '<span style="color: green;">'.price($transaction['credit'], 0, '', 1, -1, 2).' €</span>' : '-').'</td>';
            print '<td class="right">'.price($transaction['balance'], 0, '', 1, -1, 2).' €</td>';
            print '<td>'.dol_escape_htmltag($transaction['category']).'</td>';
            print '</tr>';
            $count++;
        }

        print '</table>';
        print '</div>';

        // Save form
        print '<br>';
        print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'">';
        print '<input type="hidden" name="token" value="'.newToken().'">';
        print '<input type="hidden" name="action" value="save">';

        print '<div class="div-table-responsive-no-min">';
        print '<table class="noborder centpercent">';
        print '<tr class="liste_titre">';
        print '<th colspan="2"><span class="fas fa-save pictofixedwidth"></span> '.$langs->trans('SaveAnalysis').'</th>';
        print '</tr>';
        print '<tr class="oddeven">';
        print '<td class="fieldrequired" style="width: 25%;">Libellé</td>';
        print '<td><input type="text" name="label" class="flat minwidth300" value="Analyse du '.dol_print_date(dol_now(), 'day').'" required></td>';
        print '</tr>';
        print '</table>';
        print '</div>';

        print '<div class="center" style="margin-top: 20px;">';
        print '<input type="submit" class="button button-primary" value="'.$langs->trans('Save').'">';
        print ' <a class="button" href="'.$_SERVER['PHP_SELF'].'">'.$langs->trans('Cancel').'</a>';
        print '</div>';

        print '</form>';
    }
}

print '</div>'; // fichecenter

// End of page
llxFooter();
$db->close();
