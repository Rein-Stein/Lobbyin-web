<?php
// Dipakai oleh ruangan_tambah.php & ruangan_edit.php
// Butuh: $data, $gedungList, $errors, $modeEdit
?>
<form method="post" enctype="multipart/form-data" class="form card">
    <?= csrf_field() ?>
    <div class="form-grup">
        <label for="gedung_id">Gedung</label>
        <select id="gedung_id" name="gedung_id" required>
            <option value="">-- Pilih gedung --</option>
            <?php foreach ($gedungList as $g): ?>
                <option value="<?= (int) $g['id'] ?>" <?= (int) $data['gedung_id'] === (int) $g['id'] ? 'selected' : '' ?>>
                    <?= e($g['nama_gedung']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-grup">
        <label for="nama_ruangan">Nama / Kode Ruangan</label>
        <input type="text" id="nama_ruangan" name="nama_ruangan" maxlength="50" required
               value="<?= e($data['nama_ruangan']) ?>" placeholder="contoh: GF-1.01">
    </div>
    <div class="form-baris">
        <div class="form-grup">
            <label for="lantai">Lantai</label>
            <input type="number" id="lantai" name="lantai" min="1" max="20" required value="<?= e($data['lantai']) ?>">
        </div>
        <div class="form-grup">
            <label for="kapasitas">Kapasitas (orang)</label>
            <input type="number" id="kapasitas" name="kapasitas" min="1" max="1000" required value="<?= e($data['kapasitas']) ?>">
        </div>
    </div>
    <div class="form-grup">
        <label for="fasilitas">Fasilitas</label>
        <input type="text" id="fasilitas" name="fasilitas" maxlength="150"
               value="<?= e($data['fasilitas']) ?>" placeholder="AC, LCD Proyektor, Whiteboard">
    </div>
    <div class="form-grup">
        <label for="catatan_penggunaan">Catatan penggunaan untuk peminjam</label>
        <textarea id="catatan_penggunaan" name="catatan_penggunaan" rows="3" maxlength="255" placeholder="Contoh: Rapikan kursi dan matikan proyektor setelah digunakan."><?= e($data['catatan_penggunaan'] ?? '') ?></textarea>
        <small>Catatan ini akan ditampilkan kepada mahasiswa sebelum booking.</small>
    </div>
    <div class="form-grup">
        <label for="foto">Foto Ruangan <small>(JPG/PNG/WEBP, maks 2 MB)</small></label>
        <?php if ($modeEdit && $data['foto']): ?>
            <div class="foto-preview"><?= foto_html($data['foto'], $data['nama_ruangan']) ?></div>
            <small>Pilih file baru hanya jika ingin mengganti foto.</small>
        <?php endif; ?>
        <input type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png,.webp,image/*">
    </div>
    <div class="form-aksi">
        <button type="submit" class="btn btn-primary"><?= $modeEdit ? 'Simpan Perubahan' : 'Tambah Ruangan' ?></button>
        <a href="<?= e(url('pages/ruangan.php')) ?>" class="btn btn-ghost">Batal</a>
    </div>
</form>
