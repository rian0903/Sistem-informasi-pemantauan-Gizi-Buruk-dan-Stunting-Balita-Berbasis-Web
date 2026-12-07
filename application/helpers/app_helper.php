<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if ( ! function_exists('e'))
{
	function e($value): string
	{
		return html_escape((string) ($value ?? ''));
	}
}

if ( ! function_exists('format_tanggal_id'))
{
	function format_tanggal_id(?string $dateStr): string
	{
		if ($dateStr === NULL || trim($dateStr) === '')
		{
			return '-';
		}
		$dt = DateTimeImmutable::createFromFormat('!Y-m-d', substr(trim($dateStr), 0, 10));
		if ($dt === FALSE)
		{
			return e($dateStr);
		}
		$bulan = array(
			1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
			5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
			9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
		);
		$m = (int) $dt->format('n');
		return $dt->format('d').' '.($bulan[$m] ?? $dt->format('m')).' '.$dt->format('Y');
	}
}

if ( ! function_exists('mask_nik'))
{
	function mask_nik(?string $nik): string
	{
		$nik = trim((string) ($nik ?? ''));
		if ($nik === '')
		{
			return '-';
		}
		$len = strlen($nik);
		if ($len <= 6)
		{
			return str_repeat('*', $len);
		}
		return substr($nik, 0, 4).str_repeat('*', $len - 8).substr($nik, -4);
	}
}

if ( ! function_exists('prioritas_badge_class'))
{
	function prioritas_badge_class(?string $status): string
	{
		switch ($status)
		{
			case 'Kritis':
				return 'badge badge-kritis';
			case 'Perlu tindak lanjut':
				return 'badge badge-waspada';
			default:
				return 'badge badge-normal';
		}
	}
}

if ( ! function_exists('pg_bool'))
{
	function pg_bool($val): bool
	{
		if (is_bool($val))
		{
			return $val;
		}
		return in_array(strtolower(trim((string) $val)), array('t', 'true', '1', 'yes', 'y'), TRUE);
	}
}
