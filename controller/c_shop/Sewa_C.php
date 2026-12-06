<?php
class Sewa_C extends Controller
{
    public function index()
{
    $email = $this->session->userdata('EmailPlg');

    if (!$email) {
        echo "<script>
            alert('Silakan login terlebih dahulu!');
            window.location.href = '" . base_url('Login_C/penyewa') . "';
        </script>";
        exit;
    }

    $sewa = $this->load->model('m_shop/Sewa_M');

    $dt['datakeranjang'] = $sewa->DetailKeranjang($email);

    $dt['EmPlg'] = $this->session->userdata('EmailPlg');
    $dt['NmPlg'] = $this->session->userdata('NmPlg');
    $dt['dtkeranjang'] = $sewa->DataKeranjang($email);
    $data['pesan'] =$this->session->set_flashdata('pesan');
    $this->load->view('layoutshop/headershop', $dt);
    $this->load->view('layoutshop/menushop', $dt);
    $this->load->view('v_master_shop/keranjang_view', $dt);
    $this->load->view('layoutshop/footershop');
}

    public function simpan($no_plat)
    {
        // Ambil email pelanggan dari session
        $email = $this->session->userdata('EmailPlg');
        if (!$email) {
            echo "<script>
                alert('Silakan login terlebih dahulu!');
                window.history.back();
            </script>";
            exit;
        }

        $sewa = $this->load->model('m_shop/Sewa_M');

        $kode = $sewa->CekTransaksi($email);
        if (!$kode) {
            $kode = $sewa->buat_kode_sewa();
            // HEADER: Tabel sewa
            $data_sewa = [
                'kode_sewa'   => $kode,
                'tgl_mulai'   => date('Y-m-d'),
                'tgl_selesai' => date('Y-m-d'),
                'status_sewa' => 'Keranjang',
                'user_plg'    => $email
            ];
            $hasil = $sewa->simpan($data_sewa);
        }

        //cek keberadaan data mobil
        $cekdata = $sewa->cekdataPilih($kode, $no_plat);
        if (!$cekdata) {    
            //Data detail
            $hrgmobil = $this->load->model('m_master/Mobil_M');
            $ambilhrg = $hrgmobil->detailmobil($no_plat);
            $data_pilih = [
                'kode_sewa' => $kode,
                'no_plat' => $no_plat,
                'hrg_sewa' => $ambilhrg['hrg_hari'],
                'n_hari' => 0
            ];
            $hasil = $sewa->simpandetail($data_pilih);
        } else {
            echo "<script>
                alert('Mobil Sudah dipilih...!');
                window.location.href = '" . base_url('shopping') . "';
                </script>";
            exit;
        }

        if ($hasil !== false) {
            echo "<script>
        alert('Mobil berhasil dimasukkan ke keranjang!');
        window.location.href = '" . base_url('shopping') . "';
    </script>";
            exit;
        } else {
            echo "<script>
        alert('Gagal menyimpan data penyewaan!');
        window.history.back();
    </script>";
            exit;
        }
    }

    public function hapus($parameter)
{
    $data = explode('|', $parameter);
    $no_plat = $data[0];
    $kode_sewa = $data[1];
    $sewa = $this->load->model('m_shop/Sewa_M');
    $hapus = $sewa->HapusDtlKeranjang($no_plat, $kode_sewa);

    if ($hapus) {
        echo "<script>alert('Data mobil dikeranjang berhasil dihapus!')
        window.location.href = '" . base_url('Sewa_C/index') . "';
        </script>";
    } else {
        echo "<script>alert('Data mobil dikeranjang gagal dihapus!');window.history.back();</script>";
    }
}

public function updatekeranjang()
{
    $kode_sewa = $_POST['kode_sewa'] ?? '';
    $tgl_mulai = $_POST['tgl_mulai'] ?? '';
    $tgl_selesai = $_POST['tgl_selesai'] ?? '';
    $wkt_ambil = $_POST['wkt_ambil'] ?? '';

    // Validasi format tanggal
    $mulai = DateTime::createFromFormat('Y-m-d', $tgl_mulai);
    $selesai = DateTime::createFromFormat('Y-m-d', $tgl_selesai);

    // Hitung lama sewa berdasarkan selisih tanggal
    $n_hari = $mulai->diff($selesai)->days;

    // Jika tanggal sama, dianggap menyewa minimal 1 hari
    if ($n_hari < 1) {
        $n_hari = 1;
    }

    // Ubah format datetime-local menjadi format MySQL
    $wkt_ambil = str_replace('T', ' ', $wkt_ambil);

    $model = $this->load->model('m_shop/Sewa_M');

    $data = [
        'kode_sewa' => $kode_sewa,
        'tgl_mulai' => $tgl_mulai,
        'tgl_selesai' => $tgl_selesai,
        'wkt_ambil' => $wkt_ambil,
        'n_hari' => $n_hari
    ];

    $hasil = $model->updatekeranjang($data);

    if ($hasil) {
        $this->session->set_flashdata('pesan', 'Keranjang berhasil diperbarui...');
    } else {
        $this->session->set_flashdata('pesan', 'Keranjang gagal diperbarui...');
    }

    redirect('Sewa_C/index');
}

public function checkout($kode_sewa)
{
    $model = $this->load->model('m_shop/Sewa_M');
    $dt['dtcheckout'] = $model->datacheckout($kode_sewa);

    $sewa = $dt['dtcheckout'][0];
    $dt['kode_sewa'] = $sewa['kode_sewa'];
    $dt['tgl_mulai'] = $sewa['tgl_mulai'];
    $dt['tgl_selesai'] = $sewa['tgl_selesai'];
    $dt['wkt_ambil'] = $sewa['wkt_ambil'];

    $total_sewa = 0;
    foreach ($dt['dtcheckout'] as $m) {
        $subtotal = $m['hrg_sewa'] * $m['n_hari'];
        $total_sewa += $subtotal;
    }

    $cekdata = $this->load->model('m_shop/Sewa_M');
    $dt['total_sewa'] = $total_sewa;
    $dt['dp'] = $total_sewa * 0.30;
    $dt['sisa'] = $total_sewa - $dt['dp'];
    $dt['dtkeranjang'] = $cekdata->DataKeranjang($this->session->userdata('EmailPlg'));

    $this->load->view('layoutshop/headershop', $dt);
    $this->load->view('layoutshop/menushop');
    $this->load->view('v_master_shop/checkout_view', $dt);
    $this->load->view('layoutshop/footershop');
}

public function ajukantransaksi($kode_sewa)
{
    $model = $this->load->model('m_shop/Sewa_M');
    $hasil = $model->ajukantransaksi($kode_sewa);

    if ($hasil) {
        echo "<script>
                alert('Transaksi berhasil diajukan. Silakan lanjutkan pembayaran DP 30% dari total pembayaran...');
                window.location.href = '" . base_url('Shopping') . "';
              </script>";
    } else {
        echo "<script>
                alert('Pengajuan transaksi gagal.');
                window.location.href = '" . base_url('Sewa_C/index') . "';
              </script>";
    }
}

public function data_sewa()
{
    $sewa = $this->load->model('m_shop/Sewa_M');
    $dt['dtsewa'] = $sewa->DataSewa();

    $this->load->view('layout/header');
    $this->load->view('layout/sidebar');
    $this->load->view('v_master/datasewaview', $dt);
    $this->load->view('layout/footer');
}

public function verifikasi($kode_sewa)
{
    $sewa = $this->load->model('m_shop/Sewa_M');
    $hasil = $sewa->VerifikasiSewa($kode_sewa);

    if ($hasil) {
        echo "<script>
            alert('Transaksi berhasil diverifikasi!');
            window.location.href = '" .
            base_url('Sewa_C/data_sewa') . "';
        </script>";
    } else {
        echo "<script>
            alert('Transaksi gagal diverifikasi!');
            window.location.href = '" .
            base_url('Sewa_C/data_sewa') . "';
        </script>";
    }
}


public function batal_verifikasi($kode_sewa)
{
    $sewa = $this->load->model('m_shop/Sewa_M');
    $hasil = $sewa->BatalVerifikasiSewa($kode_sewa);

    if ($hasil) {
        echo "<script>
            alert('Verifikasi transaksi berhasil dibatalkan!');
            window.location.href = '" .
            base_url('Sewa_C/data_sewa') . "';
        </script>";
    } else {
        echo "<script>
            alert('Gagal membatalkan verifikasi transaksi!');
            window.location.href = '" .
            base_url('Sewa_C/data_sewa') . "';
        </script>";
    }
}


public function bayar($kode_sewa)
{
    $email = $this->session->userdata('EmailPlg');

    if (!$email) {
        redirect('Login_C/penyewa');
        exit;
    }

    $model = $this->load->model('m_shop/Sewa_M');

    // Memastikan transaksi milik penyewa
    if (!$model->CekPemilikSewa($kode_sewa, $email)) {
        echo "<script>
            alert('Data transaksi tidak ditemukan!');
            window.location.href = '" . base_url('Shopping') . "';
        </script>";
        exit;
    }

    // Mencegah pembayaran DP berulang
    if ($model->CekPembayaranDP($kode_sewa)) {
        echo "<script>
            alert('Pembayaran DP sudah pernah dikirim!');
            window.location.href = '" . base_url('Shopping') . "';
        </script>";
        exit;
    }

    $dt['dtcheckout'] = $model->datacheckout($kode_sewa);

    if (empty($dt['dtcheckout'])) {
        echo "<script>
            alert('Data penyewaan tidak ditemukan!');
            window.history.back();
        </script>";
        exit;
    }

    $dt['kode_sewa'] = $kode_sewa;

    $sewa = $dt['dtcheckout'][0];

    $dt['tgl_mulai'] = $sewa['tgl_mulai'];
    $dt['tgl_selesai'] = $sewa['tgl_selesai'];
    $dt['wkt_ambil'] = $sewa['wkt_ambil'];

    // Data penyewa
    $dtpenyewa = $model->DataPenyewa($email);

    $dt['NmPlg'] = $dtpenyewa['nm_lngkp063'] ?? '-';
    $dt['NoHp'] = $dtpenyewa['no_hp063'] ?? '-';

    // Menghitung total biaya
    $total = 0;

    foreach ($dt['dtcheckout'] as $m) {
        $total += $m['hrg_sewa'] * $m['n_hari'];
    }

    $dt['total_sewa'] = $total;
    $dt['dp'] = $total * 0.30;
    $dt['sisa'] = $total - $dt['dp'];

    $dt['dtkeranjang'] = $model->DataKeranjang($email);

    $this->load->view('layoutshop/headershop', $dt);
    $this->load->view('layoutshop/menushop', $dt);
    $this->load->view('v_master_shop/bayar_view', $dt);
    $this->load->view('layoutshop/footershop');
}


public function simpanpembayaran($kode_sewa)
{
    $email = $this->session->userdata('EmailPlg');

    if (!$email) {
        redirect('Login_C/penyewa');
        exit;
    }

    $model = $this->load->model('m_shop/Sewa_M');

    // Cek pemilik transaksi
    if (!$model->CekPemilikSewa($kode_sewa, $email)) {
        echo "<script>
            alert('Transaksi tidak ditemukan!');
            window.history.back();
        </script>";
        exit;
    }

    // Cek apakah DP sudah dibayar
    if ($model->CekPembayaranDP($kode_sewa)) {
        echo "<script>
            alert('Pembayaran DP sudah dikirim sebelumnya!');
            window.location.href = '" . base_url('Shopping') . "';
        </script>";
        exit;
    }

    // Ambil data transaksi
    $dtcheckout = $model->datacheckout($kode_sewa);

    if (empty($dtcheckout)) {
        echo "<script>
            alert('Data transaksi tidak ditemukan!');
            window.history.back();
        </script>";
        exit;
    }

    // Hitung DP 30%
    $total = 0;

    foreach ($dtcheckout as $m) {
        $total += $m['hrg_sewa'] * $m['n_hari'];
    }

    $nominal = $total * 0.30;

    // Validasi file
    if (
        !isset($_FILES['bukti_transfer']) ||
        $_FILES['bukti_transfer']['error'] !== UPLOAD_ERR_OK
    ) {
        echo "<script>
            alert('Silakan pilih bukti transfer terlebih dahulu!');
            window.history.back();
        </script>";
        exit;
    }

    $file = $_FILES['bukti_transfer'];

    if ($file['size'] > 2 * 1024 * 1024) {
        echo "<script>
            alert('Ukuran file maksimal 2 MB!');
            window.history.back();
        </script>";
        exit;
    }

    // Validasi gambar
    $gambar = getimagesize($file['tmp_name']);

    if (!$gambar) {
        echo "<script>
            alert('File harus berupa gambar JPG, JPEG, atau PNG!');
            window.history.back();
        </script>";
        exit;
    }

    $mime = $gambar['mime'];

    $ekstensi = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png'
    ];

    if (!isset($ekstensi[$mime])) {
        echo "<script>
            alert('Format gambar tidak didukung!');
            window.history.back();
        </script>";
        exit;
    }

    // Folder penyimpanan bukti transfer
    $folder = getcwd() . '/uploads/bukti_pembayaran/';

    if (!is_dir($folder)) {
        mkdir($folder, 0775, true);
    }

    $nama_file = 'bukti_' . $kode_sewa . '_' .
                 time() . '.' . $ekstensi[$mime];

    $tujuan = $folder . $nama_file;

    if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
        echo "<script>
            alert('Gagal mengupload bukti transfer!');
            window.history.back();
        </script>";
        exit;
    }

    // Data pembayaran
    $data = [
        'kode_bayar' => $model->buat_kode_bayar(),
        'tgl_wkt_byr' => date('Y-m-d H:i:s'),
        'ft_byr' => $nama_file,
        'mtode_byr' => 'Transfer Bank',
        'jns_byr' => 'DP',
        'nominal' => $nominal,
        'stts_byr' => 'Menunggu Verifikasi',
        'kode_sewa' => $kode_sewa
    ];

    // Simpan ke database
    $hasil = $model->SimpanPembayaran($data);

    if ($hasil) {
        echo "<script>
            alert('Bukti pembayaran berhasil dikirim! Menunggu verifikasi admin.');
            window.location.href = '" . base_url('Shopping') . "';
        </script>";
    } else {
        // Hapus file jika penyimpanan database gagal
        if (file_exists($tujuan)) {
            unlink($tujuan);
        }

        echo "<script>
            alert('Gagal menyimpan pembayaran!');
            window.history.back();
        </script>";
    }
}



}