'use strict';

const API_URL = 'api/buku.php';
const BATAS_STOK_MENIPIS = 2;

const $ = (id) => document.getElementById(id);

const el = {
    ringkasan:      $('ringkasan'),
    tombolTambah:   $('tombolTambah'),
    cari:           $('cari'),
    filterKategori: $('filterKategori'),
    urutan:         $('urutan'),
    tabel:          $('tabelBuku'),
    daftar:         $('daftarBuku'),
    keadaan:        $('keadaan'),

    dialogTambah:   $('dialogTambah'),
    formTambah:     $('formTambah'),

    dialogUbah:     $('dialogUbah'),
    formUbah:       $('formUbah'),
    ubahInfoBuku:   $('ubahInfoBuku'),
    uStok:          $('uStok'),
    uStokLama:      $('uStokLama'),
    uEdisi:         $('uEdisi'),

    dialogHapus:    $('dialogHapus'),
    hapusJudul:     $('hapusJudul'),
    konfirmasiHapus:$('tombolKonfirmasiHapus'),

    toast:          $('toast'),
};

let daftarBuku = [];       
let bukuTerpilih = null;   
let nomorPermintaan = 0;   
let sudahDimuat = false;

async function panggilApi(url, opsi = {}) {
    let respons;
    try {
        respons = await fetch(url, {
            ...opsi,
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        });
    } catch (e) {
        throw new Error('Server tidak bisa dihubungi. Pastikan Apache di XAMPP sudah berjalan.');
    }

    let hasil;
    try {
        hasil = await respons.json();
    } catch (e) {
        throw new Error('Server tidak menjalankan PHP. Buka halaman ini lewat http://localhost/…, bukan dengan klik dua kali file index.html.');
    }

    if (!respons.ok || hasil.sukses === false) {
        const galat = new Error(hasil.pesan || 'Terjadi kesalahan.');
        galat.galat = hasil.galat || null;
        galat.detail = hasil.detail || null;
        throw galat;
    }
    return hasil;
}

async function muatBuku() {
    const nomor = ++nomorPermintaan;
    const param = new URLSearchParams();
    const kataKunci = el.cari.value.trim();
    if (kataKunci) param.set('cari', kataKunci);
    if (el.filterKategori.value) param.set('kategori', el.filterKategori.value);
    param.set('urut', el.urutan.value);

    if (!sudahDimuat) tampilkanMemuat();

    try {
        const hasil = await panggilApi(`${API_URL}?${param}`);
        if (nomor !== nomorPermintaan) return;     
        sudahDimuat = true;
        daftarBuku = hasil.data;
        tampilkanRingkasan(hasil.ringkasan);
        tampilkanDaftar();
    } catch (err) {
        if (nomor !== nomorPermintaan) return;
        tampilkanGalatMuat(err);
    }
}

function tampilkanMemuat() {
    el.keadaan.hidden = true;
    el.tabel.hidden = false;
    el.daftar.replaceChildren(
        buat('tr', { class: 'baris-memuat' }, buat('td', { colspan: '6' }, 'Memuat katalog…'))
    );
}

function tampilkanRingkasan(r) {
    if (!r) return;
    const bagian = [
        buat('strong', {}, angka(r.judul)), ' judul, ',
        buat('strong', {}, angka(r.eksemplar)), ' eksemplar tersedia',
    ];
    if (r.habis > 0) {
        bagian.push('. ', buat('span', { class: 'ada-habis' }, `${r.habis} judul stok habis`));
    }
    el.ringkasan.replaceChildren(...bagian, '.');
}

function tampilkanDaftar() {
    if (daftarBuku.length === 0) {
        el.daftar.replaceChildren();
        el.tabel.hidden = true;
        tampilkanKosong();
        return;
    }
    el.keadaan.hidden = true;
    el.tabel.hidden = false;
    el.daftar.replaceChildren(...daftarBuku.map(buatBaris));
}

function buatBaris(buku) {
    const infoPenulis = [buku.penulis, buku.penerbit].filter(Boolean).join(', ');

    const selBuku = buat('td', { class: 'sel-buku-td' },
        buat('div', { class: 'sel-buku' },
            buat('span', { class: 'punggung', 'aria-hidden': 'true' }),
            buat('div', {},
                buat('span', { class: 'judul-buku' }, buku.judul),
                buat('span', { class: 'info-buku' }, infoPenulis),
                buku.isbn ? buat('span', { class: 'isbn-buku' }, `ISBN ${buku.isbn}`) : null,
            ),
        ),
    );

    const status = buku.stok === 0
        ? buat('span', { class: 'status-stok habis' }, 'Habis')
        : buku.stok <= BATAS_STOK_MENIPIS
            ? buat('span', { class: 'status-stok menipis' }, 'Menipis')
            : null;

    const selStok = buat('td', { class: 'sel-stok', 'data-label': 'Stok' },
        buat('div', { class: 'pengatur', role: 'group', 'aria-label': `Stok ${buku.judul}` },
            buat('button', {
                type: 'button', 'data-aksi': 'kurang',
                'aria-label': `Kurangi stok ${buku.judul}`, title: 'Kurangi 1',
                disabled: buku.stok === 0,
            }, '−'),
            buat('span', { class: 'nilai', 'aria-live': 'polite' }, String(buku.stok)),
            buat('button', {
                type: 'button', 'data-aksi': 'tambah',
                'aria-label': `Tambah stok ${buku.judul}`, title: 'Tambah 1',
            }, '+'),
        ),
        status,
    );

    const selAksi = buat('td', { class: 'sel-aksi' },
        buat('button', { type: 'button', class: 'tombol-teks', 'data-aksi': 'ubah' }, 'Ubah'),
        buat('button', { type: 'button', class: 'tombol-teks bahaya', 'data-aksi': 'hapus' }, 'Hapus'),
    );

    const tr = buat('tr', { class: 'baris-buku', 'data-id': String(buku.id), 'data-kategori': buku.kategori },
        selBuku,
        buat('td', { class: 'sel-kat', 'data-label': 'Kategori' },
            buat('span', { class: 'label-kategori' }, buku.kategori)),
        buat('td', { class: 'sel-edisi', 'data-label': 'Edisi' },
            buku.edisi ? buku.edisi : buat('span', { class: 'redup' }, '—')),
        buat('td', { class: 'sel-tahun angka', 'data-label': 'Tahun' },
            buku.tahun_terbit ? String(buku.tahun_terbit) : buat('span', { class: 'redup' }, '—')),
        selStok,
        selAksi,
    );
    return tr;
}

function tampilkanKosong() {
    const adaFilter = el.cari.value.trim() !== '' || el.filterKategori.value !== '';
    el.keadaan.className = 'keadaan';

    if (adaFilter) {
        const tombol = buat('button', { type: 'button', class: 'tombol tombol-garis' }, 'Tampilkan semua buku');
        tombol.addEventListener('click', () => {
            el.cari.value = '';
            el.filterKategori.value = '';
            muatBuku();
        });
        const kata = el.cari.value.trim();
        el.keadaan.replaceChildren(
            buat('h3', {}, 'Tidak ada buku yang cocok'),
            buat('p', {}, kata
                ? `Tidak ditemukan buku dengan kata “${kata}”${el.filterKategori.value ? ` di kategori ${el.filterKategori.value}` : ''}. Coba kata lain atau hapus filter.`
                : `Belum ada buku di kategori ${el.filterKategori.value}.`),
            tombol,
        );
    } else {
        const tombol = buat('button', { type: 'button', class: 'tombol tombol-hijau' }, 'Tambah buku pertama');
        tombol.addEventListener('click', bukaDialogTambah);
        el.keadaan.replaceChildren(
            buat('h3', {}, 'Katalog masih kosong'),
            buat('p', {}, 'Tambahkan buku pertama untuk mulai mencatat judul, edisi, dan jumlah stoknya.'),
            tombol,
        );
    }
    el.keadaan.hidden = false;
}

function tampilkanGalatMuat(err) {
    el.daftar.replaceChildren();
    el.tabel.hidden = true;
    el.keadaan.className = 'keadaan galat-muat';

    const tombol = buat('button', { type: 'button', class: 'tombol tombol-garis' }, 'Coba lagi');
    tombol.addEventListener('click', () => { sudahDimuat = false; muatBuku(); });

    const isi = [buat('h3', {}, 'Katalog tidak bisa dimuat'), buat('p', {}, err.message)];
    if (err.detail) isi.push(buat('p', {}, buat('code', {}, err.detail)));
    isi.push(tombol);

    el.keadaan.replaceChildren(...isi);
    el.keadaan.hidden = false;
    el.ringkasan.textContent = 'Katalog belum terhubung ke database.';
}

function bukaDialogTambah() {
    el.formTambah.reset();
    bersihkanGalat(el.formTambah);
    el.dialogTambah.showModal();
    el.formTambah.elements.judul.focus();
}

async function tambahBuku(event) {
    event.preventDefault();
    bersihkanGalat(el.formTambah);

    const data = Object.fromEntries(new FormData(el.formTambah));
    const tombol = el.formTambah.querySelector('[type="submit"]');
    setMemuat(tombol, true, 'Menyimpan…');

    try {
        const hasil = await panggilApi(API_URL, { method: 'POST', body: JSON.stringify(data) });
        el.dialogTambah.close();
        tampilkanToast(hasil.pesan);
        await muatBuku();
        sorotBaris(hasil.data.id);
    } catch (err) {
        if (err.galat) tampilkanGalatForm(el.formTambah, err.galat);
        else tampilkanToast(err.message, true);
    } finally {
        setMemuat(tombol, false);
    }
}

function bukaDialogUbah(buku) {
    bukuTerpilih = buku;
    bersihkanGalat(el.formUbah);
    el.ubahInfoBuku.replaceChildren(
        buat('strong', {}, buku.judul),
        ` — ${buku.penulis}`,
    );
    el.uStok.value = buku.stok;
    el.uStokLama.textContent = `Stok saat ini: ${buku.stok}`;
    el.uEdisi.value = buku.edisi || '';
    el.dialogUbah.showModal();
    el.uStok.focus();
    el.uStok.select();
}

async function simpanPerubahan(event) {
    event.preventDefault();
    if (!bukuTerpilih) return;
    bersihkanGalat(el.formUbah);

    const data = { stok: el.uStok.value, edisi: el.uEdisi.value };
    const tombol = el.formUbah.querySelector('[type="submit"]');
    setMemuat(tombol, true, 'Menyimpan…');

    try {
        const hasil = await panggilApi(`${API_URL}?id=${bukuTerpilih.id}`, {
            method: 'PUT',
            body: JSON.stringify(data),
        });
        el.dialogUbah.close();
        tampilkanToast(hasil.pesan);
        await muatBuku();
        sorotBaris(hasil.data.id);
    } catch (err) {
        if (err.galat) tampilkanGalatForm(el.formUbah, err.galat);
        else tampilkanToast(err.message, true);
    } finally {
        setMemuat(tombol, false);
    }
}

async function ubahStokCepat(tr, selisih) {
    const id = Number(tr.dataset.id);
    const aksi = selisih > 0 ? 'tambah' : 'kurang';
    tr.querySelectorAll('.pengatur button').forEach((b) => { b.disabled = true; });

    try {
        const hasil = await panggilApi(`${API_URL}?id=${id}`, {
            method: 'PUT',
            body: JSON.stringify({ ubah_stok: selisih }),
        });
        const indeks = daftarBuku.findIndex((b) => b.id === id);
        if (indeks !== -1) daftarBuku[indeks] = hasil.data;

        const barisBaru = buatBaris(hasil.data);
        tr.replaceWith(barisBaru);
        tampilkanRingkasan(hasil.ringkasan);


        const tombol = barisBaru.querySelector(`[data-aksi="${aksi}"]`);
        if (tombol && !tombol.disabled) tombol.focus();
        else barisBaru.querySelector('[data-aksi="tambah"]').focus();
    } catch (err) {
        tampilkanToast(err.message, true);
        muatBuku();
    }
}

function bukaDialogHapus(buku) {
    bukuTerpilih = buku;
    el.hapusJudul.textContent = `“${buku.judul}”`;
    el.dialogHapus.showModal();
    el.dialogHapus.querySelector('[data-tutup]').focus(); 
}

async function hapusBuku() {
    if (!bukuTerpilih) return;
    setMemuat(el.konfirmasiHapus, true, 'Menghapus…');

    try {
        const hasil = await panggilApi(`${API_URL}?id=${bukuTerpilih.id}`, { method: 'DELETE' });
        el.dialogHapus.close();
        tampilkanToast(hasil.pesan);
        await muatBuku();
    } catch (err) {
        tampilkanToast(err.message, true);
    } finally {
        setMemuat(el.konfirmasiHapus, false);
    }
}

function buat(tag, atribut = {}, ...anak) {
    const elemen = document.createElement(tag);
    for (const [nama, nilai] of Object.entries(atribut)) {
        if (nilai === false || nilai === null || nilai === undefined) continue;
        if (nilai === true) elemen.setAttribute(nama, '');
        else elemen.setAttribute(nama, nilai);
    }
    for (const a of anak) {
        if (a === null || a === undefined || a === false) continue;
        elemen.append(a instanceof Node ? a : document.createTextNode(String(a)));
    }
    return elemen;
}

function angka(n) {
    return new Intl.NumberFormat('id-ID').format(n);
}

function setMemuat(tombol, memuat, teks) {
    if (memuat) {
        tombol.dataset.teksAsli = tombol.textContent;
        tombol.textContent = teks;
        tombol.disabled = true;
    } else if (tombol.dataset.teksAsli) {
        tombol.textContent = tombol.dataset.teksAsli;
        tombol.disabled = false;
    }
}

function bersihkanGalat(form) {
    form.querySelectorAll('[data-galat]').forEach((g) => { g.textContent = ''; });
    form.querySelectorAll('[aria-invalid]').forEach((i) => i.removeAttribute('aria-invalid'));
}

function tampilkanGalatForm(form, galat) {
    let fokusPertama = null;
    for (const [nama, pesan] of Object.entries(galat)) {
        const tempat = form.querySelector(`[data-galat="${nama}"]`);
        const input = form.elements[nama];
        if (tempat) tempat.textContent = pesan;
        if (input) {
            input.setAttribute('aria-invalid', 'true');
            if (tempat) {
                tempat.id = tempat.id || `galat-${form.id}-${nama}`;
                input.setAttribute('aria-describedby', tempat.id);
            }
            if (!fokusPertama) fokusPertama = input;
        }
    }
    if (fokusPertama) fokusPertama.focus();
}

let waktuToast;
function tampilkanToast(pesan, galat = false) {
    el.toast.textContent = pesan;
    el.toast.classList.toggle('galat-toast', galat);
    el.toast.classList.add('tampil');
    clearTimeout(waktuToast);
    waktuToast = setTimeout(() => el.toast.classList.remove('tampil'), galat ? 5000 : 3200);
}

function sorotBaris(id) {
    const tr = el.daftar.querySelector(`tr[data-id="${id}"]`);
    if (!tr) return;
    tr.classList.remove('disorot');
    void tr.offsetWidth;                // mulai ulang animasi
    tr.classList.add('disorot');
    tr.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
}

function tunda(fungsi, jeda) {
    let t;
    return (...args) => { clearTimeout(t); t = setTimeout(() => fungsi(...args), jeda); };
}

el.tombolTambah.addEventListener('click', bukaDialogTambah);
el.formTambah.addEventListener('submit', tambahBuku);
el.formUbah.addEventListener('submit', simpanPerubahan);
el.konfirmasiHapus.addEventListener('click', hapusBuku);

el.cari.addEventListener('input', tunda(muatBuku, 250));
el.filterKategori.addEventListener('change', muatBuku);
el.urutan.addEventListener('change', muatBuku);

el.daftar.addEventListener('click', (e) => {
    const tombol = e.target.closest('[data-aksi]');
    if (!tombol || tombol.disabled) return;
    const tr = tombol.closest('tr');
    const buku = daftarBuku.find((b) => b.id === Number(tr.dataset.id));
    if (!buku) return;

    switch (tombol.dataset.aksi) {
        case 'tambah': ubahStokCepat(tr, +1); break;
        case 'kurang': ubahStokCepat(tr, -1); break;
        case 'ubah':   bukaDialogUbah(buku); break;
        case 'hapus':  bukaDialogHapus(buku); break;
    }
});

document.querySelectorAll('[data-pengatur]').forEach((pengatur) => {
    const input = pengatur.querySelector('input');
    pengatur.addEventListener('click', (e) => {
        const tombol = e.target.closest('[data-langkah]');
        if (!tombol) return;
        const sekarang = parseInt(input.value, 10) || 0;
        input.value = Math.max(0, sekarang + Number(tombol.dataset.langkah));
        input.dispatchEvent(new Event('input'));
    });
});

el.uStok.addEventListener('input', () => {
    if (!bukuTerpilih) return;
    const baru = parseInt(el.uStok.value, 10);
    const lama = bukuTerpilih.stok;
    if (Number.isNaN(baru) || baru === lama) {
        el.uStokLama.textContent = `Stok saat ini: ${lama}`;
    } else {
        const selisih = baru - lama;
        el.uStokLama.textContent = `Stok saat ini: ${lama} → ${baru} (${selisih > 0 ? '+' : ''}${selisih})`;
    }
});

// Tutup dialog: tombol Batal / ×, atau klik area gelap di luar dialog
document.querySelectorAll('dialog').forEach((dialog) => {
    let tekanDiLuar = false;   // agar menyeret teks dari input ke luar tidak menutup dialog
    dialog.addEventListener('pointerdown', (e) => { tekanDiLuar = e.target === dialog; });
    dialog.addEventListener('click', (e) => {
        if (e.target.closest('[data-tutup]')) dialog.close();
        else if (e.target === dialog && tekanDiLuar) dialog.close();
    });
});

if (location.protocol === 'file:') {
    tampilkanGalatMuat(new Error(
        'Halaman ini dibuka langsung dari folder, jadi PHP tidak berjalan. ' +
        'Salin folder ke C:\\xampp\\htdocs\\perpustakaan, nyalakan Apache & MySQL di XAMPP, ' +
        'lalu buka http://localhost/perpustakaan'
    ));
} else {
    muatBuku();
}
