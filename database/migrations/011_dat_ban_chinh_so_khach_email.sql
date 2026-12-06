-- Guest amendments and optional email. Keep existing reservations and counters.
ALTER TABLE DatBan
    ADD COLUMN emailThongBao VARCHAR(254) NULL,
    ADD COLUMN soKhachCu SMALLINT UNSIGNED NULL,
    ADD COLUMN guestRevision INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN gioSuaSoKhach DATETIME NULL;
