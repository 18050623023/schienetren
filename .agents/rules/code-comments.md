---
trigger: always_on
description: Pertahankan komentar deskripsi kode dan tambahkan komentar penjelas pada perubahan besar.
---

# Aturan Komentar Kode

1. **Jangan hapus komentar yang bersifat deskripsi kode / penjelasan aturan bisnis** yang sudah ada saat mengedit file. Jika logika di bawahnya berubah, perbarui komentarnya agar tetap akurat—jangan dihapus begitu saja.
2. **Komentar kode mati / debug** (seperti `// dd(...)` atau potongan kode lama yang sudah tidak dipakai) boleh dibersihkan hanya jika memang berada pada blok yang sedang direfactor, bukan komentar deskriptif.
3. **Tambahkan komentar penjelas singkat** (menjelaskan *kenapa* / aturan bisnisnya) pada setiap perubahan besar atau blok logika multi-baris yang tidak langsung jelas hanya dari membaca kodenya.
