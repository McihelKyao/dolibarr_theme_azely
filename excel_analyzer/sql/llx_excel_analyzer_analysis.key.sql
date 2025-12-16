-- Foreign keys pour la table llx_excel_analyzer_analysis
-- Excel Analyzer Module

ALTER TABLE llx_excel_analyzer_analysis ADD CONSTRAINT fk_excel_analyzer_fk_user FOREIGN KEY (fk_user) REFERENCES llx_user(rowid);
