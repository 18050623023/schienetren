---
trigger: always_on
---

# 🚀 QUICK START — Dari Gambar Referensi ke Full-Stack App

Bundle ini isinya **3 prompt** yang dipakai berurutan:

| # | File | Fungsi |
|---|------|--------|
| 1 | `STITCH_PROMPT_GENERATOR.md` | Analisa gambar UI → hasilkan prompt Stitch + `DESIGN.md` |
| 2 | `UIUX_TECHNICAL_DICTIONARY.md` | Kamus istilah — pendamping prompt #1 biar analisa akurat |
| 3 | `SUPABASE_BUILDER.md` | Naikin desain jadi full-stack app (Supabase + multi-page) |

> Pakai LLM apa saja yang bisa baca gambar (Gemini, Claude, ChatGPT). Preview pakai **Gemini Canvas**.

---

## 🟣 LANGKAH 1 — Bikin Desain (prompt #1 + #2)

1. Buka chat LLM baru.
2. **Paste `STITCH_PROMPT_GENERATOR.md` + `UIUX_TECHNICAL_DICTIONARY.md`** sekaligus di pesan pertama.
3. **Upload 1–3 gambar** referensi UI (screenshot/mockup).
4. AI keluarkan **design audit** + tanya 2–3 hal → jawab singkat.
5. AI hasilkan **Stitch prompt + `DESIGN.md`**. ➜ **Simpan `DESIGN.md`**, ini dipakai terus.

---

## 🎨 LANGKAH 2 — Preview UI

- **Opsi A (cepat):** minta AI generate `index.html` dari `DESIGN.md`, lalu **preview di Gemini Canvas**.
- **Opsi B:** paste Stitch prompt ke [stitch.withgoogle.com](https://stitch.withgoogle.com) untuk hasil visual.

Cek tampilan sudah sesuai desain. Kalau oke, lanjut.

---

## 🟢 LANGKAH 3 — Jadikan Full-Stack (prompt #3)

1. Di chat yang sama (yang sudah ada `DESIGN.md`), **paste `SUPABASE_BUILDER.md`**.
2. AI tanya **"mau bikin project apa?"** → jelaskan app-nya + sebut fitur yang butuh login.
3. AI rancang **halaman + tabel** → konfirmasi.
4. Siapkan **Supabase**: buat project di [app.supabase.com](https://app.supabase.com), ambil **Project URL + anon key** (Settings → API) → kasih ke AI.
   > Jangan kasih `service_role` key. Cukup anon/public key.
5. AI kasih **SQL migration** → copas ke **Supabase → SQL Editor → Run**.
6. AI kasih **`index.html` + `script.js`** → preview di Canvas. Selesai. 🎉

---

## ⚡ Catatan Penting

- **Auth bikin error `Email not confirmed`?** Matikan: Supabase → **Authentication → Providers → Email → matikan "Confirm email" → Save**. (Default sudah dipandu di prompt #3.)
- **Tampilan tiba-tiba putih/berantakan?** Itu bug Tailwind v4 di Canvas — prompt #3 sudah otomatis pakai Tailwind v3 stable.
- **Tiap revisi**, AI selalu kasih **kode FULL** (bukan potongan). Revisi database → ada langkah step-by-step.
- **Warna/font berubah sendiri?** `DESIGN.md` adalah hukum — kalau AI nyimpang, ingatkan: *"ikuti DESIGN.md verbatim."*

---

## 🗺️ Ringkas Flow

```
Gambar referensi
   ↓  [Prompt #1 + #2]
Stitch prompt + DESIGN.md
   ↓  preview (Gemini Canvas / Stitch)
UI jadi
   ↓  [Prompt #3 + DESIGN.md + creds Supabase]
SQL migration + index.html + script.js
   ↓
Full-stack app jalan ✅
```
