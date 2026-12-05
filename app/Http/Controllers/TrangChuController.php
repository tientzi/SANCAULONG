<?php

namespace App\Http\Controllers;

use App\Models\CoSoSan;
use App\Models\DanhGia;
use App\Models\DichVu;
use App\Models\San;
use App\Services\DongGiaCoSoService;
use Illuminate\View\View;

class TrangChuController extends Controller
{
    public function index(DongGiaCoSoService $dongGiaService): View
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
        foreach ($danhSachCoSo as $cs) {
            $bangDongGia[$cs->ma_co_so] = $dongGiaService->layDongGiaHienTai($cs);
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
        if ($coSoChinh) {
            $thongKeDg = DanhGia::query()
                ->where('ma_co_so', $coSoChinh->ma_co_so)
                ->where('bi_an', false)
                ->selectRaw('COUNT(*) as tong, COALESCE(AVG(so_sao), 0) as diem_tb')
                ->first();
            $tongDanhGia = (int) ($thongKeDg?->tong ?? 0);
            $diemTrungBinh = round((float) ($thongKeDg?->diem_tb ?? 0), 1);
        }

        return view('trang-chu', compact(
            'danhSachCoSo',
            'coSoChinh',
            'bangDongGia',
            'dongGiaChinh',
            'dichVus',
            'tongSanHoatDong',
            'tongDanhGia',
            'diemTrungBinh',
        ));
    }
}
