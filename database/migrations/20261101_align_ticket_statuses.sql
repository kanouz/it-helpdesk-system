ALTER TABLE tickets
    MODIFY COLUMN status ENUM(
        'open',
        'pending',
        'in_progress',
        'awaiting_feedback',
        'resolved',
        'closed'
    ) NOT NULL DEFAULT 'open';

UPDATE tickets
SET status = CASE
    WHEN assigned_to IS NULL THEN 'open'
    ELSE 'pending'
END
WHERE status = '';