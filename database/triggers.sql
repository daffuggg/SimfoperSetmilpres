-- Triggers for personnel table

DROP TRIGGER IF EXISTS calculate_age_before_insert;

CREATE TRIGGER calculate_age_before_insert 
BEFORE INSERT ON personnel 
FOR EACH ROW 
BEGIN
    IF NEW.tanggal_lahir IS NOT NULL THEN
        SET NEW.umur = TIMESTAMPDIFF(YEAR, NEW.tanggal_lahir, CURDATE());
    END IF;
END;

DROP TRIGGER IF EXISTS calculate_age_before_update;

CREATE TRIGGER calculate_age_before_update 
BEFORE UPDATE ON personnel 
FOR EACH ROW 
BEGIN
    IF NEW.tanggal_lahir IS NOT NULL THEN
        SET NEW.umur = TIMESTAMPDIFF(YEAR, NEW.tanggal_lahir, CURDATE());
    END IF;
END;
