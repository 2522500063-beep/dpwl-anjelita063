<div class="content-wrapper">

    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0 text-dark">Data Sewa</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="#">Home</a></li>
                        <li class="breadcrumb-item active">Data Sewa</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-12">
                    <div class="card">
                        <div class="card-body">

                            <h5 class="mb-3">Daftar Transaksi Sewa</h5>

                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>No.</th>
                                        <th>Kode Sewa</th>
                                        <th>Tanggal Sewa</th>
                                        <th>Waktu Pengambilan</th>
                                        <th>Data Penyewa</th>
                                        <th>Mobil yang Disewa</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php $no = 1; ?>
                                    <?php foreach ($dtsewa as $s) { ?>
                                        <tr>
                                            <td><?= $no++ ?></td>

                                            <td><?= $s['kode_sewa'] ?></td>

                                            <td>
                                                Mulai:
                                                <?= $s['tgl_mulai'] ?>
                                                <br>
                                                Selesai:
                                                <?= $s['tgl_selesai'] ?>
                                            </td>

                                            <td><?= $s['wkt_ambil'] ?></td>

                                            <td>
                                                <?= $s['nm_lngkp063'] ?>
                                                <br>
                                                <?= $s['no_hp063'] ?>
                                            </td>

                                            <td><?= $s['mobil_disewa'] ?></td>

                                            <td>
                                                <?= $s['status_sewa'] ?>
                                            </td>

                                           
<td>
    <?php if ($s['status_sewa'] == 'diajukan') { ?>
        <a href="<?= base_url('Sewa_C/verifikasi/' . urlencode($s['kode_sewa'])) ?>"
           class="btn btn-success btn-sm"
           onclick="return confirm('Apakah Anda yakin ingin memverifikasi transaksi ini?')">
            <i class="fas fa-check"></i>
            Verifikasi
        </a>
    <?php } else { ?>
        <a href="<?= base_url('Sewa_C/batal_verifikasi/' . urlencode($s['kode_sewa'])) ?>"
           class="btn btn-danger btn-sm"
           onclick="return confirm('Apakah Anda yakin ingin membatalkan verifikasi transaksi ini?')">
            <i class="fas fa-times"></i>
            Batal Verifikasi
        </a>
    <?php } ?>
</td>

                                        </tr>
                                    <?php } ?>

                                    <?php if (empty($dtsewa)) { ?>
                                        <tr>
                                            <td colspan="8" class="text-center">
                                                Belum ada transaksi penyewaan.
                                            </td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<aside class="control-sidebar control-sidebar-dark">
    <div class="p-3">
        <h5>Title</h5>
        <p>Sidebar content</p>
    </div>
</aside>