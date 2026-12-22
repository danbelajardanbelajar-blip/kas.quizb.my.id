'use strict';
const rupiah = n => 'Rp' + n.toLocaleString('id-ID');

document.querySelectorAll('[data-catat]').forEach(form => {
  const bilah = form.querySelector('[data-bilah]');
  const hitung = () => {
    const pilih = [...form.querySelectorAll('[name="pilih[]"]:checked')];
    bilah.hidden = !pilih.length;
    bilah.querySelector('[data-total]').textContent = rupiah(pilih.reduce((t, x) => t + Number(x.dataset.nominal), 0));
    bilah.querySelector('[data-jumlah]').textContent = pilih.length + ' bulan iuran';
  };
  form.addEventListener('change', hitung);
  form.querySelector('[data-semua]')?.addEventListener('click', () => {
    form.querySelectorAll('[data-tunggak]').forEach(x => { x.checked = true; });
    hitung();
  });
  // Cegah tercatat dua kali karena tombol ditekan berulang.
  form.addEventListener('submit', () => setTimeout(() => { bilah.querySelector('button').disabled = true; }));
  window.addEventListener('pageshow', () => { bilah.querySelector('button').disabled = false; hitung(); });
});

document.querySelectorAll('[data-rupiah]').forEach(x => x.addEventListener('input', () => {
  const angka = x.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
  x.value = angka.replace(/\B(?=(\d{3})+$)/g, '.');
}));

document.querySelectorAll('[data-cari]').forEach(x => {
  x.addEventListener('input', () => {
    const kata = x.value.toLowerCase().trim();
    document.querySelectorAll(x.dataset.cari + ' tbody tr').forEach(b => { b.hidden = !b.textContent.toLowerCase().includes(kata); });
  });
  x.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
});

document.querySelectorAll('[data-otomatis]').forEach(f => f.addEventListener('change', e => { if (e.target.matches('select')) f.submit(); }));

document.querySelectorAll('dialog.modal').forEach(d => {
  const kembali = d.dataset.kembali;
  if (kembali) {
    d.showModal();
    d.addEventListener('close', () => location.assign(kembali));
  }
});
document.addEventListener('click', e => {
  const buka = e.target.closest('[data-modal]');
  if (buka) document.getElementById(buka.dataset.modal).showModal();
  e.target.closest('[data-tutup]')?.closest('dialog').close();
});

// Pengganti confirm(): kalimat pertama menjadi judul, sisanya penjelasan.
function yakin(tanya, tombol) {
  return new Promise(selesai => {
    const [, judul, isi] = tanya.match(/^(.*?\?)\s*(.*)$/s) ?? [, tanya, ''];
    const d = document.createElement('dialog');
    d.className = 'modal konfirmasi';
    d.innerHTML = '<form method="dialog"><h2></h2><p class="redup"></p><div class="aksi"><button value="">Batal</button><button class="bahaya penuh" value="ya"></button></div></form>';
    d.querySelector('h2').textContent = judul;
    d.querySelector('p').textContent = isi;
    d.querySelector('.penuh').textContent = tombol;
    d.addEventListener('close', () => { selesai(d.returnValue === 'ya'); d.remove(); });
    document.body.append(d);
    d.showModal();
  });
}
document.addEventListener('click', async e => {
  const t = e.target.closest('[data-yakin],[data-salin],[data-cetak],[data-terkirim]');
  if (!t) return;
  if (t.dataset.yakin && !t.disetujui) {
    e.preventDefault();
    if (await yakin(t.dataset.yakin, t.textContent.trim())) {
      t.disetujui = true;
      t.click();
      t.disetujui = false;
    }
    return;
  }
  if ('cetak' in t.dataset) print();
  if ('terkirim' in t.dataset) t.classList.add('dikirim');
  if ('salin' in t.dataset) {
    const isi = t.parentElement.querySelector('input');
    try { await navigator.clipboard.writeText(isi.value); } catch { isi.select(); document.execCommand('copy'); }
    t.textContent = 'Tersalin';
    setTimeout(() => { t.textContent = 'Salin'; }, 2000);
  }
});

// Menu akun menutup saat mengetuk di luar atau menekan Escape.
const akun = document.querySelector('details.akun');
if (akun) {
  document.addEventListener('click', e => { if (!akun.contains(e.target)) akun.open = false; });
  akun.addEventListener('keydown', e => { if (e.key === 'Escape') { akun.open = false; akun.querySelector('summary').focus(); } });
}
const menu = document.querySelector('.menu');
const kini = menu?.querySelector('[aria-current]');
if (kini) menu.scrollLeft = kini.offsetLeft - (menu.clientWidth - kini.offsetWidth) / 2;

// Di layar sempit, langsung tampilkan bulan berjalan.
document.querySelectorAll('.gulir .kini').forEach(k => {
  const g = k.closest('.gulir');
  g.scrollLeft = k.offsetLeft + k.offsetWidth - g.clientWidth;
});
