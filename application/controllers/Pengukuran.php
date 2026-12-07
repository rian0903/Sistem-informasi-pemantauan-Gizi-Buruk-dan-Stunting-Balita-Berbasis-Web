<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH.'services/GrowthStandardService.php';

class Pengukuran extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_auth();
		$this->load->model(array('pengukuran_model', 'balita_model', 'wilayah_model'));
	}

	public function index()
	{
		$filters = array(
			'tanggal_dari' => trim((string) $this->input->get('tanggal_dari', TRUE)),
			'tanggal_sampai' => trim((string) $this->input->get('tanggal_sampai', TRUE)),
			'posyandu_id' => (int) $this->input->get('posyandu_id'),
			'status_prioritas' => trim((string) $this->input->get('status_prioritas', TRUE)),
			'is_verified' => $this->input->get('is_verified', TRUE),
		);

		$this->render('pengukuran/index', array(
			'page_title' => 'Data Pengukuran Antropometri',
			'active_nav' => 'pengukuran',
			'pengukuran_list' => $this->pengukuran_model->list_recent($filters, $this->assignedPosyanduIds, 150),
			'posyandu_list' => $this->wilayah_model->list_posyandu($this->assignedPosyanduIds, FALSE),
			'filters' => $filters,
		));
	}

	public function create()
	{
		$this->require_write_access();
		$this->require_role(array('admin', 'kader', 'petugas_gizi'));

		$balitaId = (int) $this->input->get('balita_id');
		$selectedBalita = $balitaId > 0 ? $this->balita_model->find_by_id($balitaId) : NULL;
		if ($selectedBalita)
		{
			$this->assert_posyandu_access((int) $selectedBalita['posyandu_id']);
		}

		$this->render('pengukuran/form', array(
			'page_title' => 'Input Pengukuran Balita',
			'active_nav' => 'pengukuran',
			'balita_list' => $this->balita_model->list_balita(array('is_active' => '1'), $this->assignedPosyanduIds),
			'selected_balita_id' => $balitaId,
		));
	}

	public function store()
	{
		$this->require_post();
		$this->require_write_access();
		$this->require_role(array('admin', 'kader', 'petugas_gizi'));

		$this->form_validation->set_rules('balita_id', 'Balita', 'required|integer|greater_than[0]');
		$this->form_validation->set_rules('tanggal_pengukuran', 'Tanggal Pengukuran', 'trim|required');
		$this->form_validation->set_rules('berat_kg', 'Berat Badan (kg)', 'required|numeric|greater_than[0.4]|less_than_equal_to[50]');
		$this->form_validation->set_rules('tinggi_cm', 'Panjang/Tinggi Badan (cm)', 'required|numeric|greater_than_equal_to[30]|less_than_equal_to[150]');
		$this->form_validation->set_rules('posisi_ukur', 'Posisi Pengukuran', 'required|in_list[telentang,berdiri]');

		$balitaId = (int) $this->input->post('balita_id');
		$redirectBack = 'pengukuran/create'.($balitaId > 0 ? '?balita_id='.$balitaId : '');

		if ($this->form_validation->run() === FALSE)
		{
			$this->session->set_flashdata('error', validation_errors(' ', ' '));
			redirect($redirectBack);
			return;
		}

		$balita = $this->balita_model->find_by_id($balitaId);
		if ( ! $balita || ! pg_bool($balita['is_active']))
		{
			$this->session->set_flashdata('error', 'Data balita tidak ditemukan atau tidak aktif.');
			redirect($redirectBack);
			return;
		}
		$this->assert_posyandu_access((int) $balita['posyandu_id']);

		$tanggalUkur = trim((string) $this->input->post('tanggal_pengukuran', TRUE));
		$tglObj = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggalUkur);
		$today = new DateTimeImmutable('today');
		if ($tglObj === FALSE || $tglObj > $today)
		{
			$this->session->set_flashdata('error', 'Tanggal pengukuran tidak valid atau melebihi hari ini.');
			redirect($redirectBack);
			return;
		}

		if ($this->pengukuran_model->exists_for_date($balitaId, $tanggalUkur))
		{
			$this->session->set_flashdata('error', 'Pengukuran untuk balita ini pada tanggal '.$tanggalUkur.' sudah tercatat.');
			redirect($redirectBack);
			return;
		}

		$lilaRaw = trim((string) $this->input->post('lila_cm', TRUE));
		$lilaCm = NULL;
		if ($lilaRaw !== '')
		{
			if ( ! is_numeric($lilaRaw) || (float) $lilaRaw < 5.0 || (float) $lilaRaw > 35.0)
			{
				$this->session->set_flashdata('error', 'Lingkar lengan atas (LILA) harus di antara 5.0 dan 35.0 cm.');
				redirect($redirectBack);
				return;
			}
			$lilaCm = round((float) $lilaRaw, 1);
		}

		$beratKg = round((float) $this->input->post('berat_kg'), 2);
		$tinggiCm = round((float) $this->input->post('tinggi_cm'), 2);
		$posisiUkur = trim((string) $this->input->post('posisi_ukur', TRUE));
		$edema = $this->input->post('edema_bilateral') === '1';
		$catatan = trim((string) $this->input->post('catatan', TRUE));

		try
		{
			$growthService = GrowthStandardService::fromCodeIgniterDb($this->db);
			$calc = $growthService->evaluate(array(
				'jenis_kelamin' => $balita['jenis_kelamin'],
				'tanggal_lahir' => $balita['tanggal_lahir'],
				'tanggal_pengukuran' => $tanggalUkur,
				'berat_kg' => $beratKg,
				'tinggi_cm' => $tinggiCm,
				'posisi_ukur' => $posisiUkur,
				'edema_bilateral' => $edema,
			));
		}
		catch (InvalidArgumentException $e)
		{
			$this->session->set_flashdata('error', $e->getMessage());
			redirect($redirectBack);
			return;
		}
		catch (RuntimeException $e)
		{
			$this->session->set_flashdata('error', 'Gagal menghitung status gizi WHO: '.$e->getMessage());
			redirect($redirectBack);
			return;
		}

		$newId = $this->pengukuran_model->create(array(
			'balita_id' => $balitaId,
			'posyandu_id' => (int) $balita['posyandu_id'],
			'tanggal_pengukuran' => $tanggalUkur,
			'berat_kg' => $beratKg,
			'tinggi_cm' => $tinggiCm,
			'posisi_ukur' => $posisiUkur,
			'tinggi_standar_cm' => $calc['tinggi_standar_cm'],
			'lila_cm' => $lilaCm,
			'edema_bilateral' => $edema,
			'catatan' => $catatan,
			'umur_hari' => $calc['umur_hari'],
			'umur_bulan' => $calc['umur_bulan'],
			'waz' => $calc['waz'],
			'haz' => $calc['haz'],
			'whz' => $calc['whz'],
			'klasifikasi_bb_u' => $calc['klasifikasi_bb_u'],
			'klasifikasi_tb_u' => $calc['klasifikasi_tb_u'],
			'klasifikasi_bb_tb' => $calc['klasifikasi_bb_tb'],
			'status_prioritas' => $calc['status_prioritas'],
			'versi_standar' => $calc['versi_standar'],
			'petugas_id' => (int) $this->currentUser['id'],
		));

		$this->audit_model->log('PENGUKURAN_CREATE', 'pengukuran', $newId, array(
			'balita_id' => $balitaId,
			'tanggal_pengukuran' => $tanggalUkur,
			'waz' => $calc['waz'],
			'haz' => $calc['haz'],
			'whz' => $calc['whz'],
			'status_prioritas' => $calc['status_prioritas'],
		));

		$msg = 'Pengukuran tersimpan. Status prioritas: '.$calc['status_prioritas'].'.';
		if ( ! empty($calc['peringatan']))
		{
			$msg .= ' Catatan WHO: '.implode(' ', $calc['peringatan']);
		}
		$this->session->set_flashdata('success', $msg);
		redirect('balita/show/'.$balitaId);
	}

	public function verify($id)
	{
		$this->require_post();
		$this->require_write_access();
		$this->require_role(array('admin', 'petugas_gizi'));

		$pg = $this->pengukuran_model->find_by_id((int) $id);
		if ( ! $pg)
		{
			show_404();
		}

		$this->pengukuran_model->verify((int) $id, (int) $this->currentUser['id']);
		$this->audit_model->log('PENGUKURAN_VERIFY', 'pengukuran', (int) $id, array('balita_id' => (int) $pg['balita_id']));
		$this->session->set_flashdata('success', 'Hasil pengukuran berhasil diverifikasi.');

		$returnTo = trim((string) $this->input->post('return_to', TRUE));
		if ($returnTo === 'balita')
		{
			redirect('balita/show/'.(int) $pg['balita_id']);
			return;
		}
		redirect('pengukuran');
	}
}
