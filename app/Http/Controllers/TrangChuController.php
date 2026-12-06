<?php

namespace App\Http\Controllers;

use App\Models\BangGiaSan;
use App\Models\CoSoSan;
use App\Models\DichVu;
use App\Models\San;
use App\Services\DatSan\LuoiGioService;
use Illuminate\View\View;

/**
 * Controller hiển thị trang chủ công khai với danh sách cơ sở, giá sân, số khung trống và dịch vụ.
 */
class TrangChuController extends Controller
{
    /**
     * Tổng hợp danh sách cơ sở hoạt động, số khung giờ trống hôm nay, khoảng giá và dịch vụ cho trang chủ.
     */
    public function index(LuoiGioService $luoiGioService): View
    {
        // Lấy danh sách cơ sở đang hoạt động kèm các sân trực thuộc
        $danhSachCoSo = CoSoSan::query()
            ->where('dang_hoat_dong', true)
            ->with([
                'sans' => fn ($q) => $q->orderBy('so_san'),
            ])
            ->orderBy('ma_co_so')
            ->get();

        $coSoChinh = $danhSachCoSo->first();

        // Tính số khung giờ còn trống trong ngày hôm nay cho từng sân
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

        // Lấy mức giá giờ thường và giờ cao điểm niêm yết của từng sân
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

        // Lấy danh sách dịch vụ của cơ sở chính và tổng số sân đang hoạt động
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

        return view('trang-chu', compact(
            'danhSachCoSo',
            'coSoChinh',
            'giaTheoSan',
            'soKhungTrongHomNay',
            'dichVus',
            'tongSanHoatDong',
        ));
    }
}
