ALTER TABLE assets
    MODIFY COLUMN status ENUM(
        'Available',
        'Deployed',
        'In Repair',
        'Broken',
        'active',
        'maintenance'
    ) NOT NULL DEFAULT 'Available';

UPDATE assets
SET status = CASE
    WHEN status = 'active' THEN 'Available'
    WHEN status = 'maintenance' THEN 'In Repair'
    ELSE status
END;
