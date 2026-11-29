ALTER TABLE tickets
    MODIFY COLUMN category ENUM(
        'hardware',
        'software',
        'network',
        'access',
        'other',
        'Access Request',
        'Data Correction'
    ) NULL DEFAULT 'other';

UPDATE tickets
SET category = 'other'
WHERE category = '';