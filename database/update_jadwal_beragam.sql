-- Beri tiap konselor jadwal yang berbeda-beda (hari Senin-Jumat, jam 08.00-15.00).
-- Dibagikan berurutan menurut id; jika konselor lebih dari 8, pola diulang. Menimpa jadwal lama.
SET @i := -1;
UPDATE counselors SET schedule = ELT(((@i := @i + 1) % 8) + 1,
  'Senin - Rabu, 08.00 - 12.00',
  'Selasa - Kamis, 10.00 - 15.00',
  'Senin - Jumat, 08.00 - 11.00',
  'Rabu - Jumat, 09.00 - 14.00',
  'Senin, Rabu, Jumat, 08.00 - 15.00',
  'Selasa, Kamis, 08.00 - 13.00',
  'Senin - Kamis, 12.00 - 15.00',
  'Selasa - Jumat, 08.00 - 12.00'
) ORDER BY id;
