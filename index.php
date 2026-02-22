<?php
$host='localhost';$user='root';$password='';$dbname='db_statistik';
$conn=mysqli_connect($host,$user,$password);
if(!$conn)die("Koneksi gagal");
mysqli_query($conn,"CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
mysqli_select_db($conn,$dbname);
mysqli_query($conn,"CREATE TABLE IF NOT EXISTS `data_jarak`(`id` INT AUTO_INCREMENT PRIMARY KEY,`nama` VARCHAR(100) NOT NULL,`jarak` FLOAT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$msg='';$msgType='';
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['action'])){
    if($_POST['action']==='tambah'){
        $nama=trim(mysqli_real_escape_string($conn,$_POST['nama']));
        $jarak=floatval($_POST['jarak']);
        if($nama===''){$msg='Nama tidak boleh kosong!';$msgType='error';}
        elseif($jarak<0||$jarak>29){$msg='Jarak harus 0–29 km!';$msgType='error';}
        else{
            if(mysqli_query($conn,"INSERT INTO `data_jarak`(`nama`,`jarak`) VALUES ('$nama',$jarak)")){$msg='Data berhasil ditambahkan!';$msgType='success';}
            else{$msg='Gagal: '.mysqli_error($conn);$msgType='error';}
        }
    }
    if($_POST['action']==='hapus'&&isset($_POST['id'])){
        mysqli_query($conn,"DELETE FROM `data_jarak` WHERE `id`=".intval($_POST['id']));
        $msg='Data berhasil dihapus!';$msgType='success';
    }
}
// Pencarian
$search = isset($_GET['search']) ? trim(mysqli_real_escape_string($conn, $_GET['search'])) : '';
$whereClause = $search !== '' ? "WHERE `nama` LIKE '%$search%' OR `jarak` LIKE '%$search%'" : '';
$resData=mysqli_query($conn,"SELECT * FROM `data_jarak` $whereClause ORDER BY `id` ASC");
$allData=[];
while($row=mysqli_fetch_assoc($resData))$allData[]=$row;
$resStat=mysqli_query($conn,"SELECT COUNT(*) AS total,SUM(jarak) AS sum_jarak,AVG(jarak) AS mean,MIN(jarak) AS min_jarak,MAX(jarak) AS max_jarak FROM `data_jarak`");
$stat=mysqli_fetch_assoc($resStat);
$total=(int)($stat['total']??0);$sumJarak=(float)($stat['sum_jarak']??0);
$mean=(float)($stat['mean']??0);$minJarak=(float)($stat['min_jarak']??0);$maxJarak=(float)($stat['max_jarak']??0);
$i_panjang=5;
$kelasInterval=[
    ['label'=>'0 – 4',  'bawah'=>0, 'atas'=>4, 'tengah'=>2.0, 'f'=>0,'fkum'=>0,'fx'=>0.0],
    ['label'=>'5 – 9',  'bawah'=>5, 'atas'=>9, 'tengah'=>7.0, 'f'=>0,'fkum'=>0,'fx'=>0.0],
    ['label'=>'10 – 14','bawah'=>10,'atas'=>14,'tengah'=>12.0,'f'=>0,'fkum'=>0,'fx'=>0.0],
    ['label'=>'15 – 19','bawah'=>15,'atas'=>19,'tengah'=>17.0,'f'=>0,'fkum'=>0,'fx'=>0.0],
    ['label'=>'20 – 24','bawah'=>20,'atas'=>24,'tengah'=>22.0,'f'=>0,'fkum'=>0,'fx'=>0.0],
    ['label'=>'25 – 29','bawah'=>25,'atas'=>29,'tengah'=>27.0,'f'=>0,'fkum'=>0,'fx'=>0.0],
];
foreach($allData as $row){
    $j=(float)$row['jarak'];
    foreach($kelasInterval as &$k){if($j>=$k['bawah']&&$j<=$k['atas']){$k['f']++;break;}}unset($k);
}
$fkumRun=0;
foreach($kelasInterval as &$k){$fkumRun+=$k['f'];$k['fkum']=$fkumRun;$k['fx']=round($k['f']*$k['tengah'],4);}unset($k);
$sumF=$total;$sumFx=array_sum(array_column($kelasInterval,'fx'));
$meanBK=$sumF>0?$sumFx/$sumF:0;
$halfN=$sumF/2;$medianBK=0;$medKelas=null;$fkumSblmMed=0;
foreach($kelasInterval as $idx=>$k){if($k['fkum']>=$halfN){$medKelas=$k;$fkumSblmMed=$idx>0?$kelasInterval[$idx-1]['fkum']:0;break;}}
if($medKelas&&$medKelas['f']>0){$L_median=$medKelas['bawah']-0.5;$medianBK=$L_median+(($halfN-$fkumSblmMed)/$medKelas['f'])*$i_panjang;}
$modusBK=0;$modKelas=null;$modIdx=0;$maxF=0;
foreach($kelasInterval as $idx=>$k){if($k['f']>$maxF){$maxF=$k['f'];$modKelas=$k;$modIdx=$idx;}}
$d1=0;$d2=0;
if($modKelas&&$modKelas['f']>0){
    $d1=$modKelas['f']-($modIdx>0?$kelasInterval[$modIdx-1]['f']:0);
    $d2=$modKelas['f']-(isset($kelasInterval[$modIdx+1])?$kelasInterval[$modIdx+1]['f']:0);
    $L_modus=$modKelas['bawah']-0.5;
    $modusBK=($d1+$d2)>0?$L_modus+($d1/($d1+$d2))*$i_panjang:$modKelas['tengah'];
}
$labelNama=[];$dataJarakArr=[];
foreach($allData as $row){$labelNama[]=$row['nama'];$dataJarakArr[]=(float)$row['jarak'];}
$chartLabelInterval=json_encode(array_column($kelasInterval,'label'));
$chartDataFrekuensi=json_encode(array_column($kelasInterval,'f'));
$chartLabelNama=json_encode($labelNama);
$chartDataJarak=json_encode($dataJarakArr);
function getKelas($j,$kelas){foreach($kelas as $k){if($j>=$k['bawah']&&$j<=$k['atas'])return $k['label'];}return '—';}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Statistik Jarak Siswa</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;background:#f0f4f8;color:#333}
header{background:linear-gradient(135deg,#1e3a5f,#2e86de);color:#fff;padding:22px 32px;text-align:center;box-shadow:0 4px 14px rgba(0,0,0,.25)}
header h1{font-size:1.8rem;letter-spacing:1px}
header p{font-size:.87rem;opacity:.85;margin-top:6px}
.container{max-width:1150px;margin:28px auto;padding:0 20px 60px}
.card{background:#fff;border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,.08);padding:24px 28px;margin-bottom:24px}
.card h2{font-size:1.08rem;color:#1e3a5f;margin-bottom:16px;padding-bottom:10px;border-bottom:2px solid #e8ecf0}
.alert{padding:11px 16px;border-radius:8px;margin-bottom:14px;font-size:.91rem}
.alert-success{background:#d4edda;color:#155724;border:1px solid #c3e6cb}
.alert-error{background:#f8d7da;color:#721c24;border:1px solid #f5c6cb}
.info-box{background:#fff8e1;border:1.5px solid #ffe082;border-radius:8px;padding:9px 14px;font-size:.84rem;color:#795548;margin-bottom:14px}
.info-box strong{color:#e65100}
.form-row{display:flex;gap:12px;flex-wrap:wrap}
.form-group{display:flex;flex-direction:column;flex:1;min-width:170px}
.form-group label{font-size:.83rem;font-weight:600;color:#555;margin-bottom:5px}
.form-group input{padding:9px 12px;border:1.5px solid #d0d7de;border-radius:8px;font-size:.93rem;outline:none;transition:border-color .2s}
.form-group input:focus{border-color:#2e86de}
.btn{padding:10px 24px;border:none;border-radius:8px;font-size:.93rem;font-weight:600;cursor:pointer;align-self:flex-end}
.btn-primary{background:#2e86de;color:#fff}.btn-primary:hover{background:#1a6ab7}
.btn-danger{background:#e74c3c;color:#fff;padding:5px 12px;font-size:.8rem;border-radius:6px}
.btn-danger:hover{background:#c0392b}
.table-wrap{overflow-x:auto;margin-bottom:16px}
table{width:100%;border-collapse:collapse;font-size:.88rem}
thead tr{background:#1e3a5f;color:#fff}
thead th{padding:10px 13px;text-align:left;white-space:nowrap}
tbody tr:nth-child(even){background:#f7f9fb}
tbody tr:hover{background:#e9f2fb}
tbody td{padding:9px 13px;border-bottom:1px solid #e8ecf0}
tfoot tr{background:#eef2ff;font-weight:700}
tfoot td{padding:9px 13px;border-top:2px solid #c5d4f5}
.center{text-align:center}.hl{font-weight:600;color:#1e3a5f}
.kelas-badge{background:#e3f2fd;color:#1565c0;padding:2px 10px;border-radius:20px;font-size:.8rem;font-weight:600}
.kelas-modus{background:#fff9c4!important}
.empty-row td{text-align:center;color:#aaa;font-style:italic;padding:22px}
.stat-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:13px}
.stat-box{border-radius:10px;overflow:hidden;border:1.5px solid #c5d4f5;background:linear-gradient(135deg,#f0f4ff,#e8f0fe);text-align:center}
.stat-box-top{padding:15px 12px 9px}
.stat-label{font-size:.71rem;color:#666;font-weight:700;text-transform:uppercase;letter-spacing:.5px}
.stat-val{font-size:1.5rem;font-weight:800;color:#1e3a5f;margin:5px 0 2px}
.stat-unit{font-size:.71rem;color:#888}
.bk-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:13px;margin-top:18px}
.bk-box{border-radius:10px;overflow:hidden;border:1.5px solid #a5d6a7;background:linear-gradient(135deg,#f1fff5,#e3f9ea);text-align:center}
.bk-box-top{padding:15px 12px 9px}
.bk-label{font-size:.71rem;color:#2d6a4f;font-weight:700;text-transform:uppercase;letter-spacing:.5px}
.bk-val{font-size:1.5rem;font-weight:800;color:#1b4332;margin:5px 0 2px}
.bk-unit{font-size:.71rem;color:#888}
.stat-rumus,.bk-rumus{background:#fffbea;border-top:1.5px dashed #f0c040;padding:9px 12px;font-size:.77rem;color:#555;text-align:left;line-height:1.85}
.rumus-title{display:block;font-weight:700;color:#1e3a5f;font-size:.79rem;margin-bottom:2px}
.rumus-formula{font-family:'Courier New',monospace;font-size:.77rem;color:#7d5a00}
.rumus-result{color:#1565c0;font-weight:700;font-size:.84rem}
.section-title{font-size:.9rem;font-weight:700;color:#1e3a5f;margin:18px 0 12px;padding:7px 14px;background:#eef2ff;border-left:4px solid #2e86de;border-radius:0 6px 6px 0}
.chart-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px}
@media(max-width:680px){.chart-grid{grid-template-columns:1fr}}
.chart-box{background:#fff;border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,.08);padding:18px}
.chart-box h3{font-size:.93rem;color:#1e3a5f;margin-bottom:12px;text-align:center}
canvas{max-height:290px}
/* Search */
.search-row{display:flex;gap:10px;margin-bottom:14px;flex-wrap:wrap;align-items:center}
.search-row input{flex:1;min-width:200px;padding:9px 14px;border:1.5px solid #d0d7de;border-radius:8px;font-size:.93rem;outline:none;transition:border-color .2s}
.search-row input:focus{border-color:#2e86de}
.btn-search{background:#2e86de;color:#fff;padding:9px 20px;border:none;border-radius:8px;font-size:.9rem;font-weight:600;cursor:pointer}
.btn-search:hover{background:#1a6ab7}
.btn-reset{background:#95a5a6;color:#fff;padding:9px 16px;border:none;border-radius:8px;font-size:.9rem;font-weight:600;cursor:pointer;text-decoration:none;display:inline-block;line-height:1.4}
.btn-reset:hover{background:#7f8c8d}
.search-info{font-size:.84rem;color:#1565c0;background:#e3f2fd;padding:6px 12px;border-radius:6px;border:1px solid #90caf9}
footer{text-align:center;color:#bbb;font-size:.81rem;margin-top:10px}
</style>
</head>
<body>
<header>
  <h1>📊 Statistik Jarak Siswa - Sekolah</h1>
  <p>Database: <strong>db_statistik</strong> | Tabel: <strong>data_jarak</strong> | Kelas: <strong>0–4 | 5–9 | 10–14 | 15–19 | 20–24 | 25–29 km</strong></p>
</header>
<div class="container">

  <div class="card">
    <h2>➕ Input Data Jarak</h2>
    <?php if($msg): ?>
      <div class="alert alert-<?= $msgType==='success'?'success':'error' ?>"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>
    <div class="info-box">
      ℹ️ Rentang jarak: <strong>0 – 29 km</strong>. Contoh: jarak <strong>3 km → kelas 0–4</strong> | <strong>7 km → kelas 5–9</strong> | <strong>27 km → kelas 25–29</strong>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="tambah">
      <div class="form-row">
        <div class="form-group">
          <label>Nama Siswa</label>
          <input type="text" name="nama" placeholder="Contoh: Budi" required>
        </div>
        <div class="form-group">
          <label>Jarak (km) <small style="color:#aaa">0–29 km</small></label>
          <input type="number" name="jarak" placeholder="Contoh: 3" step="0.01" min="0" max="29" required>
        </div>
        <button type="submit" class="btn btn-primary">Simpan Data</button>
      </div>
    </form>
  </div>

  <div class="card">
    <h2>📋 Data Jarak Siswa</h2>

    <!-- FORM PENCARIAN -->
    <form method="GET" action="">
      <div class="search-row">
        <input type="text" name="search" placeholder="🔍 Cari nama siswa atau jarak..." value="<?= htmlspecialchars($search) ?>">
        <button type="submit" class="btn-search">Cari</button>
        <?php if($search !== ''): ?>
          <a href="?" class="btn-reset">✕ Reset</a>
        <?php endif; ?>
      </div>
    </form>
    <?php if($search !== ''): ?>
      <div class="search-info">
        🔍 Hasil pencarian untuk: <strong>"<?= htmlspecialchars($search) ?>"</strong> &nbsp;—&nbsp;
        Ditemukan <strong><?= count($allData) ?></strong> data
      </div><br>
    <?php endif; ?>

    <div class="table-wrap">
      <table>
        <thead><tr><th width="40">No</th><th>Nama Siswa</th><th>Jarak (km)</th><th>Kelas Interval</th><th width="75">Aksi</th></tr></thead>
        <tbody>
          <?php if(empty($allData)): ?>
            <tr class="empty-row"><td colspan="5"><?= $search ? 'Data tidak ditemukan untuk pencarian "'.htmlspecialchars($search).'".' : 'Belum ada data.' ?></td></tr>
          <?php else: foreach($allData as $i=>$row): ?>
            <tr>
              <td><?= $i+1 ?></td>
              <td><?= htmlspecialchars($row['nama']) ?></td>
              <td><?= number_format($row['jarak'],2) ?> km</td>
              <td><span class="kelas-badge"><?= getKelas((float)$row['jarak'],$kelasInterval) ?></span></td>
              <td>
                <form method="POST" onsubmit="return confirm('Hapus?')">
                  <input type="hidden" name="action" value="hapus">
                  <input type="hidden" name="id" value="<?= $row['id'] ?>">
                  <button type="submit" class="btn btn-danger">Hapus</button>
                </form>
              </td>
            </tr>
          <?php endforeach;endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <h2>📐 Statistik Data Tunggal</h2>
    <div class="stat-grid">
      <div class="stat-box">
        <div class="stat-box-top"><div class="stat-label">Total Data (N)</div><div class="stat-val"><?= $total ?></div><div class="stat-unit">siswa</div></div>
        <div class="stat-rumus"><span class="rumus-title">📌 Rumus COUNT</span><span class="rumus-formula">N = Σ(seluruh baris)<br>N = <span class="rumus-result"><?= $total ?> siswa</span></span></div>
      </div>
      <div class="stat-box">
        <div class="stat-box-top"><div class="stat-label">Jumlah Jarak (ΣX)</div><div class="stat-val"><?= number_format($sumJarak,2) ?></div><div class="stat-unit">km</div></div>
        <div class="stat-rumus"><span class="rumus-title">📌 Rumus SUM</span><span class="rumus-formula">ΣX = X₁+X₂+…+Xₙ<br>ΣX = <span class="rumus-result"><?= number_format($sumJarak,2) ?> km</span></span></div>
      </div>
      <div class="stat-box">
        <div class="stat-box-top"><div class="stat-label">Mean Tunggal (X̄)</div><div class="stat-val"><?= number_format($mean,2) ?></div><div class="stat-unit">km</div></div>
        <div class="stat-rumus"><span class="rumus-title">📌 Rumus MEAN</span><span class="rumus-formula">X̄ = ΣX / N<br>= <?= number_format($sumJarak,2) ?> / <?= $total ?><br>= <span class="rumus-result"><?= $total>0?number_format($mean,2):'0' ?> km</span></span></div>
      </div>
      <div class="stat-box">
        <div class="stat-box-top"><div class="stat-label">Minimum (MIN)</div><div class="stat-val"><?= number_format($minJarak,2) ?></div><div class="stat-unit">km</div></div>
        <div class="stat-rumus"><span class="rumus-title">📌 Rumus MIN</span><span class="rumus-formula">MIN = nilai terkecil(X)<br>MIN = <span class="rumus-result"><?= number_format($minJarak,2) ?> km</span></span></div>
      </div>
      <div class="stat-box">
        <div class="stat-box-top"><div class="stat-label">Maksimum (MAX)</div><div class="stat-val"><?= number_format($maxJarak,2) ?></div><div class="stat-unit">km</div></div>
        <div class="stat-rumus"><span class="rumus-title">📌 Rumus MAX</span><span class="rumus-formula">MAX = nilai terbesar(X)<br>MAX = <span class="rumus-result"><?= number_format($maxJarak,2) ?> km</span></span></div>
      </div>
    </div>
  </div>

  <div class="card">
    <h2>📊 Statistik Data Berkelompok</h2>
    <div class="section-title">
      📋 Tabel Distribusi Frekuensi | K = 5 kelas | i = 5 | Tepi bawah (L) = nilai bawah − 0.5 | Titik tengah (x) = (bawah + atas) / 2
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Kelas Interval</th>
            <th class="center">Tepi Bawah (L)</th>
            <th class="center">Tepi Atas</th>
            <th class="center">Titik Tengah (x)</th>
            <th class="center">Frekuensi (f)</th>
            <th class="center">f · x</th>
            <th class="center">F. Kumulatif (F)</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($kelasInterval as $k): ?>
          <tr class="<?= ($modKelas&&$k['label']===$modKelas['label'])?'kelas-modus':'' ?>">
            <td class="hl"><?= $k['label'] ?></td>
            <td class="center"><?= number_format($k['bawah']-0.5,1) ?></td>
            <td class="center"><?= number_format($k['atas']+0.5,1) ?></td>
            <td class="center"><?= number_format($k['tengah'],1) ?></td>
            <td class="center hl"><?= $k['f'] ?></td>
            <td class="center"><?= number_format($k['fx'],2) ?></td>
            <td class="center"><?= $k['fkum'] ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <td colspan="4" class="center">TOTAL (Σ)</td>
            <td class="center"><?= $sumF ?></td>
            <td class="center"><?= number_format($sumFx,2) ?></td>
            <td class="center">—</td>
          </tr>
        </tfoot>
      </table>
    </div>
    <?php if($modKelas&&$sumF>0): ?>
    <p style="font-size:.79rem;color:#888;margin-bottom:4px;">🟡 Baris disorot = kelas modus: <strong><?= $modKelas['label'] ?></strong> (f = <?= $modKelas['f'] ?>)</p>
    <?php endif; ?>

    <div class="section-title">🧮 Hasil Perhitungan Data Berkelompok</div>
    <div class="bk-grid">
      <div class="bk-box">
        <div class="bk-box-top"><div class="bk-label">Mean Berkelompok (X̄)</div><div class="bk-val"><?= $sumF>0?number_format($meanBK,2):'—' ?></div><div class="bk-unit">km</div></div>
        <div class="bk-rumus">
          <span class="rumus-title">📌 Rumus Mean Berkelompok</span>
          <span class="rumus-formula">X̄ = Σ(f · x) / Σf<br>= <?= number_format($sumFx,2) ?> / <?= $sumF ?><br>= <span class="rumus-result"><?= $sumF>0?number_format($meanBK,2):'0' ?> km</span></span>
        </div>
      </div>
      <div class="bk-box">
        <div class="bk-box-top"><div class="bk-label">Median Berkelompok (Me)</div><div class="bk-val"><?= $sumF>0?number_format($medianBK,2):'—' ?></div><div class="bk-unit">km</div></div>
        <div class="bk-rumus">
          <span class="rumus-title">📌 Rumus Median Berkelompok</span>
          <span class="rumus-formula">Me = L + ((½N − F) / f) × i<br>
          <?php if($medKelas&&$sumF>0):$Lm=$medKelas['bawah']-0.5;?>
          L=<?= number_format($Lm,1) ?>, ½N=<?= number_format($halfN,1) ?>, F=<?= $fkumSblmMed ?><br>
          f=<?= $medKelas['f'] ?>, i=<?= $i_panjang ?> → kelas <?= $medKelas['label'] ?><br>
          <?php endif;?>
          = <span class="rumus-result"><?= $sumF>0?number_format($medianBK,2):'0' ?> km</span></span>
        </div>
      </div>
      <div class="bk-box">
        <div class="bk-box-top"><div class="bk-label">Modus Berkelompok (Mo)</div><div class="bk-val"><?= $sumF>0?number_format($modusBK,2):'—' ?></div><div class="bk-unit">km</div></div>
        <div class="bk-rumus">
          <span class="rumus-title">📌 Rumus Modus Berkelompok</span>
          <span class="rumus-formula">Mo = L + (d₁/(d₁+d₂)) × i<br>
          <?php if($modKelas&&$sumF>0):$Lmo=$modKelas['bawah']-0.5;?>
          L=<?= number_format($Lmo,1) ?>, d₁=<?= $d1 ?>, d₂=<?= $d2 ?>, i=<?= $i_panjang ?><br>
          Kelas modus: <?= $modKelas['label'] ?><br>
          <?php endif;?>
          = <span class="rumus-result"><?= $sumF>0?number_format($modusBK,2):'0' ?> km</span></span>
        </div>
      </div>
    </div>
  </div>

  <div class="chart-grid">
    <div class="chart-box"><h3>📊 Diagram Jarak Per Siswa</h3><canvas id="chartNama"></canvas></div>
    <div class="chart-box"><h3>📊 Distribusi Frekuensi Per Kelas Interval</h3><canvas id="chartInterval"></canvas></div>
  </div>

</div>
<footer>&copy; <?= date('Y') ?> Statistik Jarak Siswa | PHP + MySQL + Chart.js</footer>
<script>
const CN=['rgba(46,134,222,.78)','rgba(231,76,60,.78)','rgba(39,174,96,.78)','rgba(241,196,15,.78)','rgba(142,68,173,.78)','rgba(230,126,34,.78)','rgba(26,188,156,.78)','rgba(52,73,94,.78)','rgba(255,99,132,.78)','rgba(54,162,235,.78)'];
const CI=['rgba(46,134,222,.82)','rgba(39,174,96,.82)','rgba(241,196,15,.82)','rgba(230,126,34,.82)','rgba(231,76,60,.82)','rgba(142,68,173,.82)'];
const lNama=<?= $chartLabelNama ?>,dJarak=<?= $chartDataJarak ?>;
new Chart(document.getElementById('chartNama'),{type:'bar',data:{labels:lNama.length?lNama:['(kosong)'],datasets:[{label:'Jarak (km)',data:dJarak.length?dJarak:[0],backgroundColor:lNama.map((_,i)=>CN[i%CN.length]),borderColor:lNama.map((_,i)=>CN[i%CN.length].replace('.78','1')),borderWidth:1.5,borderRadius:5}]},options:{responsive:true,plugins:{legend:{display:false},tooltip:{callbacks:{label:c=>c.parsed.y+' km'}}},scales:{y:{beginAtZero:true,title:{display:true,text:'Jarak (km)'}},x:{title:{display:true,text:'Nama Siswa'}}}}});
const lInt=<?= $chartLabelInterval ?>,dFrek=<?= $chartDataFrekuensi ?>;
new Chart(document.getElementById('chartInterval'),{type:'bar',data:{labels:lInt,datasets:[{label:'Frekuensi (f)',data:dFrek,backgroundColor:CI,borderColor:CI.map(c=>c.replace('.82','1')),borderWidth:1.5,borderRadius:5}]},options:{responsive:true,plugins:{legend:{display:false},tooltip:{callbacks:{label:c=>c.parsed.y+' siswa'}}},scales:{y:{beginAtZero:true,title:{display:true,text:'Frekuensi (f)'},ticks:{stepSize:1,precision:0}},x:{title:{display:true,text:'Kelas Interval'}}}}});
</script>
</body>
</html>
<?php mysqli_close($conn); ?>
