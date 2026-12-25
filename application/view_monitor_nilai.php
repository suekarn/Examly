<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Live Score Ujian</title>
<!-- LETAKKAN DI: C:\xampp\htdocs\view_monitor_nilai.php (sejajar dengan ambil_skor.php) -->
<!-- Tanpa CDN, tanpa jQuery: tetap jalan walau internet mati -->
<style>
  body { font-family: Arial, sans-serif; background: #f2f4f7; margin: 0; padding: 20px; }
  .kartu { max-width: 900px; margin: 0 auto; background: #fff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.12); overflow: hidden; }
  .kepala { background: #212529; color: #fff; padding: 14px 18px; display: flex; justify-content: space-between; align-items: center; }
  .kepala h1 { font-size: 18px; margin: 0; }
  #status { font-size: 12px; padding: 4px 10px; border-radius: 12px; background: #28a745; }
  #status.mati { background: #dc3545; }
  table { width: 100%; border-collapse: collapse; }
  th, td { padding: 10px 12px; border-bottom: 1px solid #e5e7eb; text-align: left; font-size: 14px; }
  th { background: #343a40; color: #fff; }
  tr:nth-child(even) td { background: #f8f9fa; }
  .benar { color: #fff; background: #28a745; padding: 3px 10px; border-radius: 10px; }
  .salah { color: #fff; background: #dc3545; padding: 3px 10px; border-radius: 10px; }
  .tengah { text-align: center; color: #6c757d; }
  .catatan { padding: 10px 18px; font-size: 12px; color: #6c757d; }
</style>
</head>
<body>
<div class="kartu">
  <div class="kepala">
    <h1>Monitoring Live Score Ujian</h1>
    <span id="status">Menyambung...</span>
  </div>
  <table>
    <thead>
      <tr>
        <th style="width:5%">No</th>
        <th>Nama Siswa</th>
        <th>Waktu Mulai</th>
        <th>Benar</th>
        <th>Salah</th>
        <th>Nilai (dari yang dijawab)</th>
      </tr>
    </thead>
    <tbody id="isi">
      <tr><td colspan="6" class="tengah">Memuat data nilai...</td></tr>
    </tbody>
  </table>
  <div class="catatan" id="catatan"></div>
</div>

<script>
// Jeda antar pembaruan (milidetik). 10000 = 10 detik. Naikkan jika server terasa berat.
var JEDA = 10000;
var JEDA_TAB_TERSEMBUNYI = 30000; // saat tab tidak sedang dilihat, perbarui lebih jarang
var URL_DATA = 'ambil_skor.php';

function sel(teks, kelas) {
  var td = document.createElement('td');
  if (kelas) {
    var span = document.createElement('span');
    span.className = kelas;
    span.textContent = teks;
    td.appendChild(span);
  } else {
    td.textContent = teks;
  }
  return td;
}

function tampilkan(data) {
  var isi = document.getElementById('isi');
  isi.innerHTML = '';
  if (!Array.isArray(data) || data.length === 0) {
    var tr = document.createElement('tr');
    var td = document.createElement('td');
    td.colSpan = 6;
    td.className = 'tengah';
    td.textContent = 'Belum ada siswa yang mengerjakan.';
    tr.appendChild(td);
    isi.appendChild(tr);
    return;
  }
  data.forEach(function (s, i) {
    var tr = document.createElement('tr');
    tr.appendChild(sel(String(i + 1)));
    tr.appendChild(sel(String(s.nama_siswa || '').toUpperCase()));
    tr.appendChild(sel(s.mulai || '--:--'));
    tr.appendChild(sel(String(s.jml_benar || 0), 'benar'));
    tr.appendChild(sel(String(s.jml_salah || 0), 'salah'));
    var tdn = document.createElement('td');
    var b = document.createElement('strong');
    b.textContent = s.nilai || 0;
    tdn.appendChild(b);
    tr.appendChild(tdn);
    isi.appendChild(tr);
  });
}

function setStatus(ok, teks) {
  var el = document.getElementById('status');
  el.textContent = teks;
  el.className = ok ? '' : 'mati';
}

function ambilData() {
  var xhr = new XMLHttpRequest();
  xhr.open('GET', URL_DATA + '?t=' + Date.now(), true);
  xhr.timeout = 8000;
  xhr.onload = function () {
    try {
      var data = JSON.parse(xhr.responseText);
      if (data && data.error) {
        setStatus(false, 'Error server');
        document.getElementById('catatan').textContent = data.error;
      } else {
        tampilkan(data);
        setStatus(true, 'Terhubung');
        document.getElementById('catatan').textContent =
          'Diperbarui ' + new Date().toLocaleTimeString('id-ID') + ' (otomatis tiap ' + (JEDA / 1000) + ' detik)';
      }
    } catch (e) {
      setStatus(false, 'Data tidak valid');
    }
    jadwalkan();
  };
  xhr.onerror = xhr.ontimeout = function () {
    setStatus(false, 'Terputus');
    jadwalkan();
  };
  xhr.send();
}

// Request berikutnya baru dijadwalkan SETELAH yang sebelumnya selesai,
// sehingga request tidak menumpuk saat server lambat.
function jadwalkan() {
  setTimeout(ambilData, document.hidden ? JEDA_TAB_TERSEMBUNYI : JEDA);
}

ambilData();
</script>
</body>
</html>