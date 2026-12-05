<?php

namespace App\Http\Controllers;

use App\Models\BangGiaSan;
use App\Models\CoSoSan;
use App\Models\DanhGia;
use App\Models\DichVu;
use App\Models\San;
use App\Services\DatSan\LuoiGioService;
use Illuminate\View\View;

class TrangChuController extends Controller
{
    public function index(LuoiGioService $luoiGioService): View
    {
        $danhSachCoSo = CoSoSan::query()
            ->where('dang_hoat_dong', true)
            ->with([
                'sans' => fn ($q) => $q->orderBy('so_san'),
            ])
            ->orderBy('ma_co_so')
            ->get();

        $coSoChinh = $danhSachCoSo->first();

        $soKhungTrongHomNay = [];
        $homNay = now()->toDateString();

        foreach ($danhSachCoSo as $cs) {
            $luoi = $luoiGioService->dungLuoi($cs, $homNay);
            foreach ($luoi['sans'] as $dongSan) {
                $maSan = $dongSan['san']->ma_san;
                $soKhungTrongHomNay[$maSan] = count(array_filter(
                    $dongSan['trangThai'],
                    fn (string $tt) => $tt === LuoiGioService::TRONG
                ));
            }
        }

        // Giá niêm yết riêng của từng sân (giờ thường / giờ cao điểm)
        $maSans = $danhSachCoSo->flatMap->sans->pluck('ma_san');
        $giaTheoSan = [];
        if ($maSans->isNotEmpty()) {
            $bangGias = BangGiaSan::query()
                ->whereIn('ma_san', $maSans)
                ->where('loai_ngay', 'NGAY_THUONG')
                ->where('loai_khach', 'VANG_LAI')
                ->where('dang_hoat_dong', true)
                ->orderBy('gio_bat_dau')
                ->get(['ma_san', 'gia_moi_gio'])
                ->groupBy('ma_san');

            foreach ($bangGias as $maSan => $dsGia) {
                $min = (int) round((float) $dsGia->min('gia_moi_gio'));
                $max = (int) round((float) $dsGia->max('gia_moi_gio'));
                $giaTheoSan[$maSan] = [
                    'thuong' => $min,
                    'cao_diem' => $max,
                ];
            }
        }

        $dichVus = $coSoChinh
            ? DichVu::query()
                ->where('ma_co_so', $coSoChinh->ma_co_so)
                ->where('dang_hoat_dong', true)
                ->orderBy('ten_dich_vu')
                ->get()
            : collect();

        $tongSanHoatDong = $danhSachCoSo
            ->flatMap->sans
            ->where('trang_thai', San::TRANG_THAI_HOAT_DONG)
            ->count();

        $tongDanhGia = 0;
        $diemTrungBinh = 0.0;
        $danhGiaMoi = collect();
        if ($coSoChinh) {
            $thongKeDg = DanhGia::query()
                ->where('ma_co_so', $coSoChinh->ma_co_so)
                ->where('bi_an', false)
                ->selectRaw('COUNT(*) as tong, COALESCE(AVG(so_sao), 0) as diem_tb')
                ->first();
            $tongDanhGia = (int) ($thongKeDg?->tong ?? 0);
            $diemTrungBinh = round((float) ($thongKeDg?->diem_tb ?? 0), 1);

            if ($tongDanhGia > 0) {
                $danhGiaMoi = DanhGia::query()
                    ->where('ma_co_so', $coSoChinh->ma_co_so)
                    ->where('bi_an', false)
                    ->with('khachHang')
                    ->latest('ngay_tao')
                    ->limit(3)
                    ->get();
            }
        }

        return view('trang-chu', compact(
            'danhSachCoSo',
            'coSoChinh',
            'giaTheoSan',
            'soKhungTrongHomNay',
            'dichVus',
            'tongSanHoatDong',
            'tongDanhGia',
            'diemTrungBinh',
            'danhGiaMoi',
        ));
    }
}
