<?php
/**
 * Classe principale d'analyse de fichiers Excel transactionnels
 *
 * @package     ExcelAnalyzer
 * @author      Claude AI
 * @license     GPLv3
 */

require_once DOL_DOCUMENT_ROOT.'/core/class/commonobject.class.php';

/**
 * Class ExcelAnalyzer
 */
class ExcelAnalyzer extends CommonObject
{
    public $element = 'excel_analysis';
    public $table_element = 'excel_analyzer_analysis';
    public $picto = 'fa-file-excel';

    public $id;
    public $ref;
    public $label;
    public $filename;
    public $filepath;
    public $fk_user;
    public $date_creation;
    public $date_modification;
    public $status;
    public $total_transactions;
    public $total_credits;
    public $total_debits;
    public $balance;
    public $analysis_data;

    // Données d'analyse
    private $transactions = array();
    private $categories = array();
    private $monthly_stats = array();

    const STATUS_DRAFT = 0;
    const STATUS_VALIDATED = 1;
    const STATUS_CANCELED = 9;

    /**
     * Constructor
     *
     * @param DoliDB $db Database handler
     */
    public function __construct($db)
    {
        $this->db = $db;
    }

    /**
     * Analyse un fichier Excel
     *
     * @param string $filepath Chemin du fichier
     * @param array $mapping Configuration du mapping des colonnes
     * @return array Résultats de l'analyse
     */
    public function analyzeFile($filepath, $mapping = array())
    {
        $results = array(
            'success' => false,
            'message' => '',
            'data' => array()
        );

        if (!file_exists($filepath)) {
            $results['message'] = 'Fichier non trouvé';
            return $results;
        }

        $extension = strtolower(pathinfo($filepath, PATHINFO_EXTENSION));

        try {
            if (in_array($extension, array('xlsx', 'xls'))) {
                $data = $this->parseExcelFile($filepath, $mapping);
            } elseif ($extension == 'csv') {
                $data = $this->parseCsvFile($filepath, $mapping);
            } else {
                $results['message'] = 'Format de fichier non supporté';
                return $results;
            }

            $this->transactions = $data['transactions'];
            $this->analyzeTransactions();

            $results['success'] = true;
            $results['data'] = array(
                'transactions' => $this->transactions,
                'summary' => $this->getSummary(),
                'categories' => $this->categories,
                'monthly_stats' => $this->monthly_stats,
                'top_expenses' => $this->getTopExpenses(10),
                'top_incomes' => $this->getTopIncomes(10)
            );

        } catch (Exception $e) {
            $results['message'] = 'Erreur lors de l\'analyse: ' . $e->getMessage();
        }

        return $results;
    }

    /**
     * Parse un fichier Excel (XLSX/XLS)
     *
     * @param string $filepath Chemin du fichier
     * @param array $mapping Mapping des colonnes
     * @return array Données parsées
     */
    private function parseExcelFile($filepath, $mapping)
    {
        $transactions = array();

        // Mapping par défaut
        $defaultMapping = array(
            'date' => 0,
            'description' => 1,
            'debit' => 2,
            'credit' => 3,
            'balance' => 4,
            'category' => 5
        );

        $mapping = array_merge($defaultMapping, $mapping);

        // Utilisation de PhpSpreadsheet si disponible, sinon lecture simple
        if (class_exists('PhpOffice\PhpSpreadsheet\IOFactory')) {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filepath);
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray();
        } else {
            // Lecture alternative pour XLSX (format ZIP avec XML)
            $rows = $this->readXlsxSimple($filepath);
        }

        // Skip header row
        $header = array_shift($rows);

        foreach ($rows as $row) {
            if (empty($row[$mapping['date']]) && empty($row[$mapping['description']])) {
                continue;
            }

            $transaction = array(
                'date' => $this->parseDate($row[$mapping['date']] ?? ''),
                'description' => trim($row[$mapping['description']] ?? ''),
                'debit' => $this->parseAmount($row[$mapping['debit']] ?? 0),
                'credit' => $this->parseAmount($row[$mapping['credit']] ?? 0),
                'balance' => $this->parseAmount($row[$mapping['balance']] ?? 0),
                'category' => trim($row[$mapping['category']] ?? 'Non catégorisé')
            );

            // Calculer le montant net
            $transaction['amount'] = $transaction['credit'] - $transaction['debit'];
            $transaction['type'] = $transaction['amount'] >= 0 ? 'credit' : 'debit';

            if (!empty($transaction['description'])) {
                $transactions[] = $transaction;
            }
        }

        return array('transactions' => $transactions, 'header' => $header);
    }

    /**
     * Lecture simple d'un fichier XLSX
     *
     * @param string $filepath Chemin du fichier
     * @return array Données
     */
    private function readXlsxSimple($filepath)
    {
        $rows = array();

        $zip = new ZipArchive();
        if ($zip->open($filepath) === true) {
            $xml = $zip->getFromName('xl/sharedStrings.xml');
            $sharedStrings = array();

            if ($xml) {
                $xmlObj = simplexml_load_string($xml);
                foreach ($xmlObj->si as $si) {
                    $sharedStrings[] = (string)$si->t;
                }
            }

            $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
            if ($xml) {
                $xmlObj = simplexml_load_string($xml);
                foreach ($xmlObj->sheetData->row as $row) {
                    $rowData = array();
                    foreach ($row->c as $cell) {
                        $value = (string)$cell->v;
                        if (isset($cell['t']) && (string)$cell['t'] == 's') {
                            $value = $sharedStrings[(int)$value] ?? $value;
                        }
                        $rowData[] = $value;
                    }
                    $rows[] = $rowData;
                }
            }
            $zip->close();
        }

        return $rows;
    }

    /**
     * Parse un fichier CSV
     *
     * @param string $filepath Chemin du fichier
     * @param array $mapping Mapping des colonnes
     * @return array Données parsées
     */
    private function parseCsvFile($filepath, $mapping)
    {
        $transactions = array();

        $defaultMapping = array(
            'date' => 0,
            'description' => 1,
            'debit' => 2,
            'credit' => 3,
            'balance' => 4,
            'category' => 5
        );

        $mapping = array_merge($defaultMapping, $mapping);

        $handle = fopen($filepath, 'r');
        if ($handle === false) {
            throw new Exception('Impossible d\'ouvrir le fichier CSV');
        }

        // Détection du délimiteur
        $firstLine = fgets($handle);
        rewind($handle);

        $delimiter = ',';
        if (substr_count($firstLine, ';') > substr_count($firstLine, ',')) {
            $delimiter = ';';
        } elseif (substr_count($firstLine, "\t") > substr_count($firstLine, ',')) {
            $delimiter = "\t";
        }

        // Skip header
        $header = fgetcsv($handle, 0, $delimiter);

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (empty($row[$mapping['date']]) && empty($row[$mapping['description']])) {
                continue;
            }

            $transaction = array(
                'date' => $this->parseDate($row[$mapping['date']] ?? ''),
                'description' => trim($row[$mapping['description']] ?? ''),
                'debit' => $this->parseAmount($row[$mapping['debit']] ?? 0),
                'credit' => $this->parseAmount($row[$mapping['credit']] ?? 0),
                'balance' => $this->parseAmount($row[$mapping['balance']] ?? 0),
                'category' => trim($row[$mapping['category']] ?? 'Non catégorisé')
            );

            $transaction['amount'] = $transaction['credit'] - $transaction['debit'];
            $transaction['type'] = $transaction['amount'] >= 0 ? 'credit' : 'debit';

            if (!empty($transaction['description'])) {
                $transactions[] = $transaction;
            }
        }

        fclose($handle);

        return array('transactions' => $transactions, 'header' => $header);
    }

    /**
     * Parse une date
     *
     * @param mixed $value Valeur de date
     * @return string Date au format Y-m-d
     */
    private function parseDate($value)
    {
        if (empty($value)) return date('Y-m-d');

        // Si c'est un nombre Excel (jours depuis 1899-12-30)
        if (is_numeric($value) && $value > 25569) {
            $unix = ($value - 25569) * 86400;
            return date('Y-m-d', $unix);
        }

        // Essayer différents formats de date
        $formats = array(
            'd/m/Y', 'Y-m-d', 'm/d/Y', 'd-m-Y',
            'd/m/y', 'Y/m/d', 'm-d-Y', 'd.m.Y'
        );

        foreach ($formats as $format) {
            $date = DateTime::createFromFormat($format, $value);
            if ($date !== false) {
                return $date->format('Y-m-d');
            }
        }

        return date('Y-m-d', strtotime($value));
    }

    /**
     * Parse un montant
     *
     * @param mixed $value Valeur du montant
     * @return float Montant
     */
    private function parseAmount($value)
    {
        if (empty($value)) return 0.0;

        // Nettoyer la valeur
        $value = str_replace(array(' ', '€', '$', '£'), '', $value);
        $value = str_replace(',', '.', $value);
        $value = preg_replace('/[^0-9.\-]/', '', $value);

        return floatval($value);
    }

    /**
     * Analyse les transactions
     */
    private function analyzeTransactions()
    {
        $this->categories = array();
        $this->monthly_stats = array();

        foreach ($this->transactions as $transaction) {
            // Par catégorie
            $cat = $transaction['category'] ?: 'Non catégorisé';
            if (!isset($this->categories[$cat])) {
                $this->categories[$cat] = array(
                    'count' => 0,
                    'total_debit' => 0,
                    'total_credit' => 0,
                    'net' => 0
                );
            }
            $this->categories[$cat]['count']++;
            $this->categories[$cat]['total_debit'] += $transaction['debit'];
            $this->categories[$cat]['total_credit'] += $transaction['credit'];
            $this->categories[$cat]['net'] += $transaction['amount'];

            // Par mois
            $month = substr($transaction['date'], 0, 7);
            if (!isset($this->monthly_stats[$month])) {
                $this->monthly_stats[$month] = array(
                    'count' => 0,
                    'total_debit' => 0,
                    'total_credit' => 0,
                    'net' => 0
                );
            }
            $this->monthly_stats[$month]['count']++;
            $this->monthly_stats[$month]['total_debit'] += $transaction['debit'];
            $this->monthly_stats[$month]['total_credit'] += $transaction['credit'];
            $this->monthly_stats[$month]['net'] += $transaction['amount'];
        }

        // Trier les stats mensuelles par date
        ksort($this->monthly_stats);
    }

    /**
     * Obtenir le résumé
     *
     * @return array Résumé
     */
    public function getSummary()
    {
        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($this->transactions as $t) {
            $totalDebit += $t['debit'];
            $totalCredit += $t['credit'];
        }

        return array(
            'total_transactions' => count($this->transactions),
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'balance' => $totalCredit - $totalDebit,
            'avg_transaction' => count($this->transactions) > 0
                ? ($totalCredit - $totalDebit) / count($this->transactions)
                : 0,
            'date_start' => !empty($this->transactions) ? min(array_column($this->transactions, 'date')) : '',
            'date_end' => !empty($this->transactions) ? max(array_column($this->transactions, 'date')) : ''
        );
    }

    /**
     * Obtenir les plus grosses dépenses
     *
     * @param int $limit Nombre de résultats
     * @return array Top dépenses
     */
    public function getTopExpenses($limit = 10)
    {
        $expenses = array_filter($this->transactions, function($t) {
            return $t['debit'] > 0;
        });

        usort($expenses, function($a, $b) {
            return $b['debit'] - $a['debit'];
        });

        return array_slice($expenses, 0, $limit);
    }

    /**
     * Obtenir les plus gros revenus
     *
     * @param int $limit Nombre de résultats
     * @return array Top revenus
     */
    public function getTopIncomes($limit = 10)
    {
        $incomes = array_filter($this->transactions, function($t) {
            return $t['credit'] > 0;
        });

        usort($incomes, function($a, $b) {
            return $b['credit'] - $a['credit'];
        });

        return array_slice($incomes, 0, $limit);
    }

    /**
     * Exporter en JSON
     *
     * @return string JSON
     */
    public function exportToJson()
    {
        return json_encode(array(
            'summary' => $this->getSummary(),
            'transactions' => $this->transactions,
            'categories' => $this->categories,
            'monthly_stats' => $this->monthly_stats
        ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Exporter en CSV
     *
     * @return string CSV
     */
    public function exportToCsv()
    {
        $output = "Date;Description;Débit;Crédit;Solde;Catégorie;Type\n";

        foreach ($this->transactions as $t) {
            $output .= sprintf(
                "%s;%s;%.2f;%.2f;%.2f;%s;%s\n",
                $t['date'],
                str_replace(';', ',', $t['description']),
                $t['debit'],
                $t['credit'],
                $t['balance'],
                $t['category'],
                $t['type']
            );
        }

        return $output;
    }

    /**
     * Créer un enregistrement
     *
     * @param User $user Utilisateur
     * @return int ID ou -1 si erreur
     */
    public function create($user)
    {
        global $conf;

        $this->ref = $this->getNextNumRef();
        $this->fk_user = $user->id;
        $this->date_creation = dol_now();
        $this->status = self::STATUS_DRAFT;

        $sql = "INSERT INTO ".MAIN_DB_PREFIX.$this->table_element." (";
        $sql .= "ref, label, filename, filepath, fk_user, date_creation, status,";
        $sql .= "total_transactions, total_credits, total_debits, balance, analysis_data";
        $sql .= ") VALUES (";
        $sql .= "'".$this->db->escape($this->ref)."',";
        $sql .= "'".$this->db->escape($this->label)."',";
        $sql .= "'".$this->db->escape($this->filename)."',";
        $sql .= "'".$this->db->escape($this->filepath)."',";
        $sql .= $this->fk_user.",";
        $sql .= "'".$this->db->idate($this->date_creation)."',";
        $sql .= $this->status.",";
        $sql .= intval($this->total_transactions).",";
        $sql .= floatval($this->total_credits).",";
        $sql .= floatval($this->total_debits).",";
        $sql .= floatval($this->balance).",";
        $sql .= "'".$this->db->escape($this->analysis_data)."'";
        $sql .= ")";

        $result = $this->db->query($sql);

        if ($result) {
            $this->id = $this->db->last_insert_id(MAIN_DB_PREFIX.$this->table_element);
            return $this->id;
        } else {
            $this->error = $this->db->lasterror();
            return -1;
        }
    }

    /**
     * Charger un enregistrement
     *
     * @param int $id ID
     * @return int 1 si OK, -1 si erreur
     */
    public function fetch($id)
    {
        $sql = "SELECT * FROM ".MAIN_DB_PREFIX.$this->table_element;
        $sql .= " WHERE rowid = ".intval($id);

        $result = $this->db->query($sql);

        if ($result) {
            $obj = $this->db->fetch_object($result);
            if ($obj) {
                $this->id = $obj->rowid;
                $this->ref = $obj->ref;
                $this->label = $obj->label;
                $this->filename = $obj->filename;
                $this->filepath = $obj->filepath;
                $this->fk_user = $obj->fk_user;
                $this->date_creation = $this->db->jdate($obj->date_creation);
                $this->status = $obj->status;
                $this->total_transactions = $obj->total_transactions;
                $this->total_credits = $obj->total_credits;
                $this->total_debits = $obj->total_debits;
                $this->balance = $obj->balance;
                $this->analysis_data = $obj->analysis_data;
                return 1;
            }
        }
        return -1;
    }

    /**
     * Supprimer un enregistrement
     *
     * @param User $user Utilisateur
     * @return int 1 si OK, -1 si erreur
     */
    public function delete($user)
    {
        $sql = "DELETE FROM ".MAIN_DB_PREFIX.$this->table_element;
        $sql .= " WHERE rowid = ".intval($this->id);

        if ($this->db->query($sql)) {
            return 1;
        }

        $this->error = $this->db->lasterror();
        return -1;
    }

    /**
     * Obtenir la prochaine référence
     *
     * @return string Référence
     */
    private function getNextNumRef()
    {
        $sql = "SELECT MAX(rowid) as maxid FROM ".MAIN_DB_PREFIX.$this->table_element;
        $result = $this->db->query($sql);

        if ($result) {
            $obj = $this->db->fetch_object($result);
            $num = ($obj->maxid ? $obj->maxid + 1 : 1);
            return 'EXA'.str_pad($num, 6, '0', STR_PAD_LEFT);
        }

        return 'EXA000001';
    }

    /**
     * Obtenir le libellé du statut
     *
     * @param int $status Statut
     * @return string Libellé
     */
    public function getLibStatut($status = null)
    {
        if ($status === null) $status = $this->status;

        $statusLabels = array(
            self::STATUS_DRAFT => 'Brouillon',
            self::STATUS_VALIDATED => 'Validé',
            self::STATUS_CANCELED => 'Annulé'
        );

        return $statusLabels[$status] ?? 'Inconnu';
    }
}
