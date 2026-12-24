-- MariaDB: pilih database aplikasi di HeidiSQL sebelum menjalankan skrip ini.
-- Durasi harian dalam HH:MM. 00:00 berarti libur, NULL berarti belum diatur.
ALTER TABLE mechanic
    ADD COLUMN IF NOT EXISTS weekday_target VARCHAR(5) NULL,
    ADD COLUMN IF NOT EXISTS saturday_target VARCHAR(5) NULL;

-- Isi target awal sekali saja. Pertahankan target yang sudah diatur per karyawan.
UPDATE mechanic
SET weekday_target = '08:00', saturday_target = '06:00'
WHERE deleted_at IS NULL
  AND weekday_target IS NULL AND saturday_target IS NULL
  AND LOWER(position) REGEXP '[[:<:]]teknisi[[:>:]]';

UPDATE mechanic
SET weekday_target = '09:00', saturday_target = '07:00'
WHERE deleted_at IS NULL
  AND weekday_target IS NULL AND saturday_target IS NULL
  AND LOWER(position) REGEXP '[[:<:]]admin[[:>:]]';

SELECT position, weekday_target, saturday_target, COUNT(*) AS employees
FROM mechanic
WHERE deleted_at IS NULL AND status = 1
GROUP BY position, weekday_target, saturday_target
ORDER BY position;
