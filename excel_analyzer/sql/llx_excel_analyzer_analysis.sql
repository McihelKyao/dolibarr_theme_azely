-- Table pour stocker les analyses Excel
-- Excel Analyzer Module

CREATE TABLE llx_excel_analyzer_analysis (
    rowid           INTEGER AUTO_INCREMENT PRIMARY KEY,
    ref             VARCHAR(128) NOT NULL,
    label           VARCHAR(255),
    filename        VARCHAR(255),
    filepath        VARCHAR(500),
    fk_user         INTEGER NOT NULL,
    date_creation   DATETIME NOT NULL,
    date_modification DATETIME,
    status          SMALLINT DEFAULT 0,
    total_transactions INTEGER DEFAULT 0,
    total_credits   DOUBLE(24,8) DEFAULT 0,
    total_debits    DOUBLE(24,8) DEFAULT 0,
    balance         DOUBLE(24,8) DEFAULT 0,
    analysis_data   LONGTEXT,
    note_public     TEXT,
    note_private    TEXT
) ENGINE=InnoDB;

-- Index
ALTER TABLE llx_excel_analyzer_analysis ADD INDEX idx_excel_analyzer_ref (ref);
ALTER TABLE llx_excel_analyzer_analysis ADD INDEX idx_excel_analyzer_fk_user (fk_user);
ALTER TABLE llx_excel_analyzer_analysis ADD INDEX idx_excel_analyzer_status (status);
