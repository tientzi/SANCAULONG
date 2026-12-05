<?php

namespace App\Http\Controllers;

use App\Models\CoSoSan;
use App\Models\DanhGia;
use App\Models\DichVu;
use App\Models\San;
use App\Services\DatSan\LuoiGioService;
use App\Services\DongGiaCoSoService;
use Illuminate\View\View;

class TrangChuController extends Controller
{
    public function index(DongGiaCoSoService $dongGiaService, LuoiGioService $luoiGioService): View
    {
        $danhSachCoSo = CoSoSan::query()
            ->where('dang_hoat_dong', true)
            ->with([
                'sans' => fn ($q) => $q->orderBy('so_san'),
            ])
            ->orderBy('ma_co_so')
            ->get();

        $coSoChinh = $danhSachCoSo->first();

        $bangDongGia = [];
        $soKhungTrongHomNay = [];
        $homNay = now()->toDateString();

        foreach ($danhSachCoSo as $cs) {
            $bangDongGia[$cs->ma_co_so] = $dongGiaService->layDongGiaHienTai($cs);

            $luoi = $luoiGioService->dungLuoi($cs, $homNay);
            foreach ($luoi['sans'] as $dongSan) {
                $maSan = $dongSan['san']->ma_san;
                $soKhungTrongHomNay[$maSan] = count(array_filter(
                    $dongSan['trangThai'],
                    fn (string $tt) => $tt === LuoiGioService::TRONG
                ));
            }
        }

        $dongGiaChinh = $coSoChinh
            ? ($bangDongGia[$coSoChinh->ma_co_so] ?? null)
            : null;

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
            'bangDongGia',
            'dongGiaChinh',
            'soKhungTrongHomNay',
            'dichVus',
            'tongSanHoatDong',
            'tongDanhGia',
            'diemTrungBinh',
            'danhGiaMoi',
        ));
    }
}
