<?php

namespace Tests\Feature;

use App\Models\CoSoSan;
use App\Models\San;
use App\Models\VaiTro;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * Procedure sp_tinh_gia_chi_tiet_dat_san sau khi sửa: ngày lễ tra theo cơ sở của sân.
 * Dòng RIÊNG của cơ sở được ưu tiên hơn dòng CHUNG (ma_co_so NULL).
 * sp_tinh_gia không tự mở transaction nên DatabaseTransactions rollback được.
 */
class GiaNgayLeTheoCoSoTest extends TestCase
{
    use DatabaseTransactions;
    use TaoDuLieuTest;

    private const GIA_THUONG = 60000;

    // Quy tắc mới: ngày lễ tự động tăng +20% trên đơn giá ngày thường (60.000 × 1.20 = 72.000)
    private const GIA_LE = 72000;

    private CoSoSan $coSoA;

    private CoSoSan $coSoB;

    private San $sanA;

    private San $sanB;

    private string $ngay;

    protected function setUp(): void
    {
        parent::setUp();

        $chu = $this->taoNguoiDung(VaiTro::OWNER);
        $this->coSoA = $this->taoCoSo($chu);
        $this->coSoB = $this->taoCoSo($chu);
        $this->sanA = $this->taoSan($this->coSoA);
        $this->sanB = $this->taoSan($this->coSoB);

        // Một ngày thứ Tư trong tương lai xa (tránh ngày lễ có sẵn và cuối tuần)
        $d = Carbon::parse('2031-05-14');
        while (! $d->isWednesday()) {
            $d->addDay();
        }
        $this->ngay = $d->toDateString();

        foreach ([$this->sanA, $this->sanB] as $san) {
            foreach (['NGAY_THUONG' => self::GIA_THUONG, 'NGAY_LE' => self::GIA_LE] as $loai => $gia) {
                DB::table('bang_gia_san')->insert([
                    'ma_san' => $san->ma_san,
                    'loai_ngay' => $loai,
                    'loai_khach' => 'VANG_LAI',
                    'gio_bat_dau' => '05:00:00',
                    'gio_ket_thuc' => '22:00:00',
                    'gia_moi_gio' => $gia,
                    'dang_hoat_dong' => 1,
                ]);
            }
        }
    }

    /** Giá 1 giờ (18:00-19:00) của sân vào ngày test, do chính stored procedure tính. */
    private function gia(San $san): int
    {
        $maChiTiet = $this->taoLuotDat($san, $this->ngay, 'GIU_CHO');
        DB::statement('CALL sp_tinh_gia_chi_tiet_dat_san(?)', [$maChiTiet]);

        return (int) DB::table('chi_tiet_dat_san')->where('ma_chi_tiet', $maChiTiet)->value('tien_san');
    }

    public function test_khong_co_ngay_dac_biet_thi_tinh_gia_ngay_thuong(): void
    {
        $this->assertSame(self::GIA_THUONG, $this->gia($this->sanA));
        $this->assertSame(self::GIA_THUONG, $this->gia($this->sanB));
    }

    public function test_ngay_chung_ap_dung_cho_moi_co_so(): void
    {
        $this->taoNgayDacBiet(null, $this->ngay);

        $this->assertSame(self::GIA_LE, $this->gia($this->sanA));
        $this->assertSame(self::GIA_LE, $this->gia($this->sanB));
    }

    public function test_ngay_rieng_cua_co_so_a_khong_anh_huong_co_so_b(): void
    {
        $this->taoNgayDacBiet($this->coSoA, $this->ngay);

        $this->assertSame(self::GIA_LE, $this->gia($this->sanA));
        $this->assertSame(self::GIA_THUONG, $this->gia($this->sanB));
    }

    public function test_co_so_ghi_de_ngay_chung_bang_dong_rieng_khong_ap_gia_le(): void
    {
        $this->taoNgayDacBiet(null, $this->ngay, ['ap_dung_gia_ngay_le' => true]);
        $this->taoNgayDacBiet($this->coSoA, $this->ngay, ['ap_dung_gia_ngay_le' => false]);

        $this->assertSame(self::GIA_THUONG, $this->gia($this->sanA)); // A ghi đè: không áp giá lễ
        $this->assertSame(self::GIA_LE, $this->gia($this->sanB));     // B vẫn theo ngày chung
    }

    public function test_ngay_chung_dang_tat_thi_khong_ap_gia_le(): void
    {
        $this->taoNgayDacBiet(null, $this->ngay, ['dang_hoat_dong' => false]);

        $this->assertSame(self::GIA_THUONG, $this->gia($this->sanA));
    }

    public function test_dong_rieng_dang_tat_thi_roi_ve_ngay_chung(): void
    {
        $this->taoNgayDacBiet(null, $this->ngay, ['ap_dung_gia_ngay_le' => true]);
        $this->taoNgayDacBiet($this->coSoA, $this->ngay, ['ap_dung_gia_ngay_le' => false, 'dang_hoat_dong' => false]);

        $this->assertSame(self::GIA_LE, $this->gia($this->sanA));
    }

    public function test_ngay_chung_khong_ap_gia_le_thi_gia_thuong(): void
    {
        $this->taoNgayDacBiet(null, $this->ngay, ['ap_dung_gia_ngay_le' => false]);

        $this->assertSame(self::GIA_THUONG, $this->gia($this->sanA));
    }
}
