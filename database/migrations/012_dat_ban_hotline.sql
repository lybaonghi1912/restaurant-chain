-- Support reservations entered by branch staff on behalf of callers.
ALTER TABLE DatBan
 DROP CHECK ck_datban_3,
 MODIFY COLUMN nguon ENUM('WEB','TAI_QUAY','HOTLINE') NOT NULL DEFAULT 'WEB',
 ADD CONSTRAINT ck_datban_3 CHECK (nguon='TAI_QUAY' OR (tenKhach IS NOT NULL AND CHAR_LENGTH(TRIM(tenKhach))>0 AND soDienThoai IS NOT NULL AND soDienThoai REGEXP '^0[0-9]{9}$'));
