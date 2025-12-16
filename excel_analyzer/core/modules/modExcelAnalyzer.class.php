<?php
/**
 * Module Excel Analyzer pour Dolibarr
 * Analyse de fichiers transactionnels Excel
 *
 * @package     ExcelAnalyzer
 * @author      Claude AI
 * @license     GPLv3
 */

include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

/**
 * Class to describe module Excel Analyzer
 */
class modExcelAnalyzer extends DolibarrModules
{
    /**
     * Constructor
     *
     * @param DoliDB $db Database handler
     */
    public function __construct($db)
    {
        global $langs, $conf;

        $this->db = $db;

        // Module ID
        $this->numero = 500100;

        // Family
        $this->family = "financial";

        // Module position
        $this->module_position = '90';

        // Name
        $this->name = preg_replace('/^mod/i', '', get_class($this));

        // Description
        $this->description = "Module d'analyse de fichiers transactionnels Excel";

        // Editor
        $this->editor_name = 'Claude AI';
        $this->editor_url = '';

        // Version
        $this->version = '1.0.0';

        // Const name
        $this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);

        // Special features
        $this->special = 0;

        // Picto
        $this->picto = 'fa-file-excel';

        // Module parts
        $this->module_parts = array(
            'triggers' => 0,
            'login' => 0,
            'substitutions' => 0,
            'menus' => 1,
            'tpl' => 0,
            'barcode' => 0,
            'models' => 0,
            'css' => array('/excel_analyzer/css/excel_analyzer.css'),
            'js' => array('/excel_analyzer/js/excel_analyzer.js'),
            'hooks' => array(),
            'moduleforexternal' => 0
        );

        // Data directories
        $this->dirs = array('/excel_analyzer/temp');

        // Config page
        $this->config_page_url = array("setup.php@excel_analyzer");

        // Dependencies
        $this->hidden = false;
        $this->depends = array();
        $this->requiredby = array();
        $this->conflictwith = array();
        $this->langfiles = array("excel_analyzer@excel_analyzer");

        // Constants
        $this->const = array();

        // Permissions
        $this->rights = array();
        $this->rights_class = 'excel_analyzer';

        $r = 0;

        $this->rights[$r][0] = $this->numero + $r + 1;
        $this->rights[$r][1] = 'Lire les analyses Excel';
        $this->rights[$r][3] = 0;
        $this->rights[$r][4] = 'read';
        $r++;

        $this->rights[$r][0] = $this->numero + $r + 1;
        $this->rights[$r][1] = 'Créer/Modifier les analyses Excel';
        $this->rights[$r][3] = 0;
        $this->rights[$r][4] = 'write';
        $r++;

        $this->rights[$r][0] = $this->numero + $r + 1;
        $this->rights[$r][1] = 'Supprimer les analyses Excel';
        $this->rights[$r][3] = 0;
        $this->rights[$r][4] = 'delete';

        // Menus
        $this->menu = array();
        $r = 0;

        // Top Menu
        $this->menu[$r++] = array(
            'fk_menu' => 0,
            'type' => 'top',
            'titre' => 'Excel Analyzer',
            'prefix' => '<span class="fas fa-file-excel pictofixedwidth"></span>',
            'mainmenu' => 'excel_analyzer',
            'leftmenu' => '',
            'url' => '/excel_analyzer/index.php',
            'langs' => 'excel_analyzer@excel_analyzer',
            'position' => 1000 + $r,
            'enabled' => '$conf->excel_analyzer->enabled',
            'perms' => '$user->rights->excel_analyzer->read',
            'target' => '',
            'user' => 2
        );

        // Left Menu - Upload
        $this->menu[$r++] = array(
            'fk_menu' => 'fk_mainmenu=excel_analyzer',
            'type' => 'left',
            'titre' => 'Importer un fichier',
            'prefix' => '<span class="fas fa-upload pictofixedwidth"></span>',
            'mainmenu' => 'excel_analyzer',
            'leftmenu' => 'upload',
            'url' => '/excel_analyzer/upload.php',
            'langs' => 'excel_analyzer@excel_analyzer',
            'position' => 1000 + $r,
            'enabled' => '$conf->excel_analyzer->enabled',
            'perms' => '$user->rights->excel_analyzer->write',
            'target' => '',
            'user' => 2
        );

        // Left Menu - Analyses
        $this->menu[$r++] = array(
            'fk_menu' => 'fk_mainmenu=excel_analyzer',
            'type' => 'left',
            'titre' => 'Mes analyses',
            'prefix' => '<span class="fas fa-chart-bar pictofixedwidth"></span>',
            'mainmenu' => 'excel_analyzer',
            'leftmenu' => 'analyses',
            'url' => '/excel_analyzer/list.php',
            'langs' => 'excel_analyzer@excel_analyzer',
            'position' => 1000 + $r,
            'enabled' => '$conf->excel_analyzer->enabled',
            'perms' => '$user->rights->excel_analyzer->read',
            'target' => '',
            'user' => 2
        );

        // Left Menu - Statistiques
        $this->menu[$r++] = array(
            'fk_menu' => 'fk_mainmenu=excel_analyzer',
            'type' => 'left',
            'titre' => 'Statistiques',
            'prefix' => '<span class="fas fa-chart-pie pictofixedwidth"></span>',
            'mainmenu' => 'excel_analyzer',
            'leftmenu' => 'stats',
            'url' => '/excel_analyzer/stats.php',
            'langs' => 'excel_analyzer@excel_analyzer',
            'position' => 1000 + $r,
            'enabled' => '$conf->excel_analyzer->enabled',
            'perms' => '$user->rights->excel_analyzer->read',
            'target' => '',
            'user' => 2
        );
    }

    /**
     * Function called when module is enabled.
     *
     * @param string $options Options when enabling module
     * @return int 1 if OK, 0 if KO
     */
    public function init($options = '')
    {
        global $conf;

        $result = $this->_load_tables('/excel_analyzer/sql/');
        if ($result < 0) return -1;

        $sql = array();

        return $this->_init($sql, $options);
    }

    /**
     * Function called when module is disabled.
     *
     * @param string $options Options when disabling module
     * @return int 1 if OK, 0 if KO
     */
    public function remove($options = '')
    {
        $sql = array();
        return $this->_remove($sql, $options);
    }
}
