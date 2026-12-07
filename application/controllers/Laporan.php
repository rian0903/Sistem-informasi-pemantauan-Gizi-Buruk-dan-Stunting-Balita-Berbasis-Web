<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Laporan extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_auth();
		$this->load->model(array('pengukuran_model', 'wilayah_model'));
	}

	public function index()
	{
		$filters = $this->read_filters();
		$dashboard = $this->pengukuran_model->get_dashboard_data($filters, $this->assignedPosyanduIds);
		$measurements = $this->pengukuran_model->list_recent($filters, $this->assignedPosyanduIds, 500);

		$this->render('laporan/index', array(
			'page_title' => 'Laporan Status Gizi & Prioritas Penanganan',
			'active_nav' => 'laporan',
			'filters' => $filters,
			'summary' => $dashboard['summary'],
			'prioritas_list' => $dashboard['prioritas'],
			'per_posyandu' => $dashboard['per_posyandu'],
			'per_wilayah' => $dashboard['per_wilayah'],
			'measurements' => $measurements,
			'kecamatan_list' => $this->wilayah_model->list_kecamatan(),
			'kelurahan_list' => $this->wilayah_model->list_kelurahan(),
			'posyandu_list' => $this->wilayah_model->list_posyandu($this->assignedPosyanduIds, FALSE),
		));
	}

	public function cetak()
	{
		$filters = $this->read_filters();
		$dashboard = $this->pengukuran_model->get_dashboard_data($filters, $this->assignedPosyanduIds);
		$this->audit_model->log('LAPORAN_PRINT', 'laporan', NULL, $filters);

		$this->load->view('laporan/cetak', array(
			'filters' => $filters,
			'summary' => $dashboard['summary'],
			'prioritas_list' => $dashboard['prioritas'],
			'per_posyandu' => $dashboard['per_posyandu'],
			'per_wilayah' => $dashboard['per_wilayah'],
			'current_user' => $this->currentUser,
		));
	}

	public function export_csv()
	{
		$filters = $this->read_filters();
		$dashboard = $this->pengukuran_model->get_dashboard_data($filters, $this->assignedPosyanduIds);
		$this->audit_model->log('LAPORAN_EXPORT_CSV', 'laporan', NULL, $filters);

		$filename = 'laporan-gizi-stunting-'.date('Ymd-His').'.csv';
		header('Content-Type: text/csv; charset=UTF-8');
		header('Content-Disposition: attachment; filename="'.$filename.'"');
		header('Pragma: no-cache');
		header('Expires: 0');

		$out = fopen('php://output', 'w');
		// UTF-8 BOM agar Excel membuka karakter Indonesia dengan benar
		fwrite($out, "\xEF\xBB\xBF");

		fputcsv($out, array('LAPORAN PEMANTAUAN GIZI BURUK DAN STUNTING BALITA (WHO-CGS-2006)'));
		fputcsv($out, array('Tanggal Ekspor', date('Y-m-d H:i:s'), 'Diekspor Oleh', $this->currentUser['nama_lengkap']));
		fputcsv($out, array('Catatan', 'Data sensitif pribadi (NIK lengkap, nomor kontak, alamat rumah) disembunyikan pada laporan ini.'));
		fputcsv($out, array());

		fputcsv($out, array('REKAPITULASI STATUS GIZI'));
		fputcsv($out, array('Balita Aktif', 'Pengukuran Bulan Ini', 'Normal', 'Stunting', 'Stunting Berat', 'Wasting', 'Gizi Buruk', 'Berat Badan Kurang'));
		$s = $dashboard['summary'];
		fputcsv($out, array(
			$s['total_balita'], $s['pengukuran_bulan_ini'], $s['normal'],
			$s['stunting'], $s['stunting_berat'], $s['wasting'], $s['gizi_buruk'], $s['berat_kurang'],
		));
		fputcsv($out, array());

		fputcsv($out, array('DAFTAR BALITA PRIORITAS / BERISIKO'));
		fputcsv($out, array(
			'Kode Balita', 'Nama Balita', 'JK', 'Posyandu', 'Kelurahan/Desa', 'Kecamatan',
			'Tanggal Ukur Terakhir', 'Umur (Bulan)', 'WAZ', 'HAZ', 'WHZ',
			'Status BB/U', 'Status TB/U', 'Status BB/TB', 'Status Prioritas', 'Tindak Lanjut Selesai', 'Hari Tidak Timbang',
		));

		foreach ($dashboard['prioritas'] as $row)
		{
			fputcsv($out, array(
				'BLT-'.$row['balita_id'],
				$row['balita_nama'],
				$row['jenis_kelamin'],
				$row['posyandu_nama'],
				$row['kelurahan_nama'],
				$row['kecamatan_nama'],
				$row['tanggal_pengukuran'] ?? 'Belum pernah',
				$row['umur_bulan'] ?? '-',
				$row['waz'] ?? '-',
				$row['haz'] ?? '-',
				$row['whz'] ?? '-',
				$row['klasifikasi_bb_u'] ?? '-',
				$row['klasifikasi_tb_u'] ?? '-',
				$row['klasifikasi_bb_tb'] ?? '-',
				$row['status_prioritas'] ?? 'Belum Ditimbang',
				(int) ($row['jumlah_tl_selesai'] ?? 0) > 0 ? 'Ya' : 'Belum',
				$row['hari_tidak_timbang'] ?? '-',
			));
		}

		fclose($out);
	}

	private function read_filters(): array
	{
		return array(
			'tanggal_dari' => trim((string) $this->input->get('tanggal_dari', TRUE)),
			'tanggal_sampai' => trim((string) $this->input->get('tanggal_sampai', TRUE)),
			'kecamatan_id' => (int) $this->input->get('kecamatan_id'),
			'kelurahan_id' => (int) $this->input->get('kelurahan_id'),
			'posyandu_id' => (int) $this->input->get('posyandu_id'),
			'jenis_kelamin' => trim((string) $this->input->get('jenis_kelamin', TRUE)),
		);
	}
}
