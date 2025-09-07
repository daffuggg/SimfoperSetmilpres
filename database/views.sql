-- Views for the system

-- Drop view if exists
DROP VIEW IF EXISTS upcoming_birthdays;

-- Create upcoming_birthdays view
CREATE VIEW upcoming_birthdays AS 
SELECT 
    personnel.id AS id, 
    personnel.nama AS nama, 
    personnel.pangkat AS pangkat, 
    personnel.matra AS matra, 
    personnel.tanggal_lahir AS tanggal_lahir, 
    (TO_DAYS(
        CAST(
            CONCAT(
                YEAR(CURDATE()),
                '-',
                MONTH(personnel.tanggal_lahir),
                '-',
                DAYOFMONTH(personnel.tanggal_lahir)
            ) AS DATE
        )
    ) - TO_DAYS(CURDATE())) AS days_until_birthday 
FROM personnel 
WHERE personnel.status_kepegawaian = 'Aktif' 
    AND personnel.tanggal_lahir IS NOT NULL
    AND (TO_DAYS(
        CAST(
            CONCAT(
                YEAR(CURDATE()),
                '-',
                MONTH(personnel.tanggal_lahir),
                '-',
                DAYOFMONTH(personnel.tanggal_lahir)
            ) AS DATE
        )
    ) - TO_DAYS(CURDATE())) BETWEEN 0 AND 5 
ORDER BY days_until_birthday ASC;
