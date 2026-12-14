# Redesign Figma IRR Implementation Plan

> **For agentic workers:** dikerjakan langsung di sesi ini (native). Langkah memakai checkbox (`- [ ]`).

**Goal:** File Figma berisi fondasi (variabel, gaya teks), komponen, dan desain semua halaman IRR.

**Architecture:** Satu file Figma baru "IRR Redesign" dengan halaman Figma: `Fondasi`, `Komponen`, `Layar`. Layar disusun dari instance komponen dan memakai variabel warna.

**Tech Stack:** Figma (MCP `use_figma`), font Public Sans + IBM Plex Mono, ikon Lucide.

**Spec:** `docs/superpowers/specs/2026-12-14-redesign-figma-design.md`

## Global Constraints

- Merah `#D9232D` / dark `#B51C25` / soft `#FCEBEC`; biru `#2563EB` / soft `#EFF6FF`; ink `#1D2229`; mute `#5F6875`; line `#DCDFE4`; paper `#F3F4F6`.
- Warna status sama dengan `irr-frontend/src/Components/StatusBadge.vue`.
- Frame desktop 1440px, teks Bahasa Indonesia, data contoh realistis (produk CMP/IBC/OPN).
- Sudut kartu 12px, border 1px `line`, tanpa bayangan berat.

## Review Focus

- Nama site/produk yang panjang di tabel: teks terpotong rapi, tidak merusak kolom.
- Semua 8 status muncul di pil status dengan warna yang benar.
- Menu sidebar beda per peran (user biasa vs admin).
- Kontras teks `mute` di atas `paper` tetap terbaca.
- Dokumen tanpa data (tabel kosong) punya tampilan kosong yang jelas.

---

### Task 1: File, fondasi, komponen
- [ ] Buat file Figma baru, halaman `Fondasi`, `Komponen`, `Layar`.
- [ ] Variabel warna (koleksi `IRR`) sesuai Global Constraints + warna status; gaya teks (Judul, Subjudul, Body, Label kapital, Angka mono).
- [ ] Komponen: Sidebar (varian user/admin), TopBar, PageHeader, KpiCard, Button (primary/secondary/ghost), Input, StatusPill (8 varian), Table row/header, Card.
- [ ] Cek: screenshot halaman Komponen, semua varian tampil benar.

### Task 2: Layar inti (ditunjukkan ke user)
- [ ] Login, Dashboard, Dokumen IRR daftar, Detail dokumen.
- [ ] Cek: screenshot tiap layar; minta tanggapan user sebelum lanjut.

### Task 3: Layar sisanya
- [ ] Antrean saya, Form buat dokumen, Laporan Timeline, Admin Resource (Pengguna), Pengaturan alur, Dokumen terhapus.
- [ ] Cek: screenshot tiap layar, konsisten dengan layar inti.
