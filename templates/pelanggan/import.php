<?php
declare(strict_types=1);
?>
<section class="page-header">
    <div>
        <p class="eyebrow">Impor massal</p>
        <h1>Impor Pelanggan</h1>
        <p class="muted">CSV dikemas per instansi. Pastikan kolom ID Pel dan Nama Pelanggan terisi agar proses aman.</p>
    </div>
</section>
<section class="section-block">
    <form method="post" action="/pelanggan/import" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="file">File CSV</label>
            <input class="form-control" type="file" id="file" name="file" accept=".csv,.txt" required>
            <span class="field-help">Maksimal 20 MB. Mendukung delimiter ; , tab, atau |.</span>
        </div>
        <div class="form-group">
            <label for="mode">Mode</label>
            <select class="form-control" id="mode" name="mode">
                <option value="upsert">Upsert — tambah baru, update bila ID sudah ada</option>
                <option value="insert">Insert saja — lewati baris yang ID-nya sudah ada</option>
            </select>
        </div>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Mulai impor</button>
            <a class="btn btn-secondary" href="/pelanggan">Batal</a>
        </div>
    </form>
</section>
<section class="section-block">
    <h2>Format yang diakui</h2>
    <p class="muted small">Header dapat berupa nama Indonesia (ID Pel, Nama Pelanggan, Alamat, Tarif, Daya, Nomor Meter, Merk Meter, Tipe Meter, Nomor Modem, Merk Modem, Tipe Modem, Provider GSM, Nomor GSM, Berkas, Nomor Box, Nomor Urut, Kode Box, Nomor Map) atau nama kolom database (id_pelanggan, nama, alamat, tarif_daya, ...).</p>
    <p class="muted small">Baris yang ID Pel dan Nomor Meter-nya keduanya kosong dilewati. Nilai literal “null” dikonversi ke kosong.</p>
</section>
