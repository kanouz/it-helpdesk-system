ALTER TABLE tickets
    ADD COLUMN resolution_notes TEXT NULL,
    ADD COLUMN resolved_by INT NULL,
    ADD COLUMN resolved_at DATETIME NULL;