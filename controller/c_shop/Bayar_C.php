
<?php
class Bayar_C extends Controller
{
    // Menampilkan riwayat penyewaan
    public function daftarPembayaran()
    {
        $email = $this->session->userdata('EmailPlg');

        if (!$email) {
            redirect('Login_C/penyewa');
            exit;
        }

        $bayar = $this->load->model('m_shop/Bayar_M');

        $dt['dtsewa'] = $bayar->daftarPembayaran($email);

        $dt['EmPlg'] = $email;
        $dt['NmPlg'] = $this->session->userdata('NmPlg');

        // Untuk kebutuhan tampilan menu
        $dt['dtkeranjang'] = 0;

        $this->load->view('layoutshop/headershop', $dt);
        $this->load->view('layoutshop/menushop', $dt);
        $this->load->view('v_master_shop/daftarbayar_view', $dt);
        $this->load->view('layoutshop/footershop');
    }

    // Menampilkan halaman pembayaran
    public function pembayaran($kode_sewa)
    {
        $email = $this->session->userdata('EmailPlg');

        if (!$email) {
            redirect('Login_C/penyewa');
            exit;
        }

        $bayar = $this->load->model('m_shop/Bayar_M');

        // Mengecek apakah DP sudah dibayar
        if ($bayar->cekPembayaran($kode_sewa)) {
            echo "<script>
                alert('Pembayaran DP sudah pernah dikirim!');
                window.location.href = '" .
                base_url('Bayar_C/daftarPembayaran') . "';
            </script>";
            exit;
        }

        // Mengambil data penyewaan
        $dt['dtbayar'] = $bayar->databayar($email, $kode_sewa);

        if (empty($dt['dtbayar'])) {
            echo "<script>
                alert('Data penyewaan tidak ditemukan!');
                window.history.back();
            </script>";
            exit;
        }

        $dt['dtcheckout'] = $dt['dtbayar'];

        $dt['kdbyr'] = $bayar->buat_kode_bayar();

        $row = $dt['dtbayar'][0];

        $dt['kode_sewa'] = $row['kode_sewa'];
        $dt['tgl_mulai'] = $row['tgl_mulai'];
        $dt['tgl_selesai'] = $row['tgl_selesai'];
        $dt['wkt_ambil'] = $row['wkt_ambil'];

        $dt['NmPlg'] = $row['nama_penyewa'];
        $dt['NoHp'] = $row['nomor_hp'];

        // Menghitung total biaya sewa
        $total = 0;

        foreach ($dt['dtbayar'] as $m) {
            $total += $m['hrg_sewa'] * $m['n_hari'];
        }

        $dt['total_sewa'] = $total;
        $dt['dp'] = $total * 0.30;
        $dt['sisa'] = $total - $dt['dp'];

        $dt['EmPlg'] = $email;
        $dt['dtkeranjang'] = 0;

        // Memanggil tampilan
        $this->load->view('layoutshop/headershop', $dt);
        $this->load->view('layoutshop/menushop', $dt);
        $this->load->view('v_master_shop/bayar_view', $dt);
        $this->load->view('layoutshop/footershop');
    }

    // Menyimpan bukti pembayaran
    public function simpanPembayaran($kode_sewa)
    {
        $email = $this->session->userdata('EmailPlg');

        if (!$email) {
            redirect('Login_C/penyewa');
            exit;
        }

        $bayar = $this->load->model('m_shop/Bayar_M');

        // Memastikan transaksi milik pelanggan
        $dtbayar = $bayar->databayar($email, $kode_sewa);

        if (empty($dtbayar)) {
            echo "<script>
                alert('Transaksi tidak ditemukan!');
                window.history.back();
            </script>";
            exit;
        }

        // Mencegah pembayaran DP ganda
        if ($bayar->cekPembayaran($kode_sewa)) {
            echo "<script>
                alert('Pembayaran DP sudah dikirim!');
                window.location.href = '" .
                base_url('Bayar_C/daftarPembayaran') . "';
            </script>";
            exit;
        }

        // Menghitung nominal DP
        $total = 0;

        foreach ($dtbayar as $m) {
            $total += $m['hrg_sewa'] * $m['n_hari'];
        }

        $nominal = $total * 0.30;

        // Validasi upload
        if (
            !isset($_FILES['bukti_transfer']) ||
            $_FILES['bukti_transfer']['error'] != UPLOAD_ERR_OK
        ) {
            echo "<script>
                alert('Silakan pilih bukti transfer!');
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

        $gambar = getimagesize($file['tmp_name']);

        if (!$gambar) {
            echo "<script>
                alert('File harus berupa gambar!');
                window.history.back();
            </script>";
            exit;
        }

        $ekstensi = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png'
        ];

        if (!isset($ekstensi[$gambar['mime']])) {
            echo "<script>
                alert('Format file harus JPG, JPEG, atau PNG!');
                window.history.back();
            </script>";
            exit;
        }

        // Membuat folder upload
        $folder = dirname(__DIR__, 2) .
                  '/uploads/bukti_pembayaran/';

        if (!is_dir($folder)) {
            mkdir($folder, 0775, true);
        }

        $nama_file = 'bukti_' . $kode_sewa . '_' .
                     time() . '.' . $ekstensi[$gambar['mime']];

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
            'kode_bayar' => $bayar->buat_kode_bayar(),
            'tgl_wkt_byr' => date('Y-m-d H:i:s'),
            'ft_byr' => $nama_file,
            'mtode_byr' => 'Transfer Bank',
            'jns_byr' => 'DP',
            'nominal' => $nominal,
            'stts_byr' => 'Menunggu Verifikasi',
            'kode_sewa' => $kode_sewa
        ];

        $hasil = $bayar->simpanPembayaran($data);

        if ($hasil) {
            echo "<script>
                alert('Bukti pembayaran berhasil dikirim!');
                window.location.href = '" .
                base_url('Bayar_C/daftarPembayaran') . "';
            </script>";
        } else {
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
