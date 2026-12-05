<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Concerns\KiemTraQuyenCoSo;
use App\Http\Controllers\Controller;
use App\Http\Requests\QuanTri\StoreCoSoSanRequest;
use App\Http\Requests\QuanTri\UpdateCoSoSanRequest;
use App\Models\CoSoSan;
use App\Models\DichVu;
use App\Models\NguoiDung;
use App\Models\NhatKyKiemToan;
use App\Models\VaiTro;
use App\Services\DongGiaCoSoService;
use App\Services\KiemTraDonSapToiService;
use App\Services\NhatKyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CoSoSanController extends Controller
{
    use KiemTraQuyenCoSo;

    /**
     * Danh sách cơ sở sân.
     * ADMIN và STAFF xem được tất cả; OWNER chỉ xem cơ sở của mình.
     */
    public function index(Request $request, DongGiaCoSoService $dongGiaService): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        $query = CoSoSan::query()
            ->with('chuSan')
            ->withCount('sans');

        // Phân quyền dữ liệu theo vai trò
        if ($user->isOwner()) {
            $query->where('ma_chu_san', $user->ma_nguoi_dung);
        }

        // Tìm kiếm theo từ khóa (tên hoặc mã cơ sở)
        if ($request->filled('tu_khoa')) {
            $tuKhoa = trim($request->input('tu_khoa'));
            $query->where(function ($q) use ($tuKhoa) {
                $q->where('ten_co_so', 'like', "%{$tuKhoa}%")
                    ->orWhere('ma_co_so_code', 'like', "%{$tuKhoa}%")
                    ->orWhere('dia_chi', 'like', "%{$tuKhoa}%");
            });
        }

        $danhSachCoSo = $query->orderByDesc('ma_co_so')->paginate(10)->withQueryString();

        $coSoQuanLy = CoSoSan::query()
            ->when($user->isOwner(), fn ($q) => $q->where('ma_chu_san', $user->ma_nguoi_dung))
            ->orderBy('ma_co_so')
            ->get();

        $bangGiaTheoCoSo = [];
        foreach ($coSoQuanLy as $cs) {
            $dg = $dongGiaService->layDongGiaHienTai($cs);
            $bangGiaTheoCoSo[(string) $cs->ma_co_so] = [
                'ten_co_so' => $cs->ten_co_so,
                'gio_mo_cua' => $dg['gio_mo_cua'],
                'gio_dong_cua' => $dg['gio_dong_cua'],
                'gio_bat_dau_cao_diem' => $dg['gio_bat_dau_cao_diem'],
                'gia_gio_thuong' => (int) $dg['gia_gio_thuong'],
                'gia_gio_cao_diem' => (int) $dg['gia_gio_cao_diem'],
                'phan_tram_giam_co_dinh' => $cs->phanTramGiamCoDinh(),
                'nhan_giam_co_dinh' => $cs->nhanPhanTramGiamCoDinh(),
                'moc_hop_le' => $dongGiaService->danhSachMocCaoDiem($cs),
            ];
        }

        // Đảm bảo các cơ sở hiển thị trong bảng danh sách đều có thông tin giá
        foreach ($danhSachCoSo as $cs) {
            $key = (string) $cs->ma_co_so;
            if (! isset($bangGiaTheoCoSo[$key])) {
                $dg = $dongGiaService->layDongGiaHienTai($cs);
                $bangGiaTheoCoSo[$key] = [
                    'ten_co_so' => $cs->ten_co_so,
                    'gio_mo_cua' => $dg['gio_mo_cua'],
                    'gio_dong_cua' => $dg['gio_dong_cua'],
                    'gio_bat_dau_cao_diem' => $dg['gio_bat_dau_cao_diem'],
                    'gia_gio_thuong' => (int) $dg['gia_gio_thuong'],
                    'gia_gio_cao_diem' => (int) $dg['gia_gio_cao_diem'],
                    'phan_tram_giam_co_dinh' => $cs->phanTramGiamCoDinh(),
                    'nhan_giam_co_dinh' => $cs->nhanPhanTramGiamCoDinh(),
                    'moc_hop_le' => $dongGiaService->danhSachMocCaoDiem($cs),
                ];
            }
        }

        $coSoGiaChon = (string) old('ma_co_so', session('dg_ma_co_so', ''));
        if ($coSoGiaChon !== '' && ! isset($bangGiaTheoCoSo[$coSoGiaChon])) {
            $coSoGiaChon = '';
        }

        $coSoDau = $coSoQuanLy->first();
        $dongGiaChung = $coSoGiaChon !== ''
            ? $bangGiaTheoCoSo[$coSoGiaChon]
            : ($coSoDau
                ? $bangGiaTheoCoSo[(string) $coSoDau->ma_co_so]
                : [
                    'gio_mo_cua' => '05:00',
                    'gio_dong_cua' => '22:00',
                    'gio_bat_dau_cao_diem' => DongGiaCoSoService::GIO_CAO_DIEM_MAC_DINH,
                    'gia_gio_thuong' => DongGiaCoSoService::GIA_THUONG_MAC_DINH,
                    'gia_gio_cao_diem' => DongGiaCoSoService::GIA_CAO_DIEM_MAC_DINH,
                    'phan_tram_giam_co_dinh' => 10.0,
                    'nhan_giam_co_dinh' => '10',
                    'moc_hop_le' => [],
                ]);

        $danhSachMocChung = [];
        for ($p = 6 * 60; $p <= 23 * 60; $p += 30) {
            $danhSachMocChung[] = sprintf('%02d:%02d', intdiv($p, 60), $p % 60);
        }

        return view('quan-tri.co-so.index', compact(
            'danhSachCoSo',
            'coSoQuanLy',
            'bangGiaTheoCoSo',
            'coSoGiaChon',
            'dongGiaChung',
            'danhSachMocChung',
        ));
    }

    /**
     * Áp dụng cấu hình 2 mức giá (Giờ thường & Giờ cao điểm) cho toàn bộ cơ sở (hoặc 1 cơ sở được chọn).
     */
    public function capNhatDongGiaChung(Request $request, DongGiaCoSoService $dongGiaService, NhatKyService $nhatKy): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        $duLieu = $request->validate([
            'ma_co_so' => ['nullable', 'integer'],
            'gio_bat_dau_cao_diem' => ['required', 'regex:/^\d{2}:(00|30)$/'],
            'gia_gio_thuong' => ['required', 'numeric', 'min:1000', 'max:10000000'],
            'gia_gio_cao_diem' => ['required', 'numeric', 'min:1000', 'max:10000000'],
            'phan_tram_giam_co_dinh' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [
            'gio_bat_dau_cao_diem.regex' => 'Mốc giờ cao điểm phải theo bước 30 phút (VD: 16:00).',
            'gia_gio_thuong.required' => 'Vui lòng nhập giá giờ thường.',
            'gia_gio_cao_diem.required' => 'Vui lòng nhập giá giờ cao điểm.',
            'phan_tram_giam_co_dinh.min' => 'Phần trăm giảm lịch cố định phải từ 0% đến 100%.',
            'phan_tram_giam_co_dinh.max' => 'Phần trăm giảm lịch cố định phải từ 0% đến 100%.',
        ]);

        $dsMucTieu = CoSoSan::query()
            ->when($user->isOwner(), fn ($q) => $q->where('ma_chu_san', $user->ma_nguoi_dung))
            ->when(! empty($duLieu['ma_co_so']), fn ($q) => $q->where('ma_co_so', (int) $duLieu['ma_co_so']))
            ->get();

        if ($dsMucTieu->isEmpty()) {
            return back()->with('loi', 'Không tìm thấy cơ sở phù hợp để áp dụng bảng giá.');
        }

        $mocCaoDiem = $duLieu['gio_bat_dau_cao_diem'];
        $giaThuong = (int) round((float) $duLieu['gia_gio_thuong']);
        $giaCaoDiem = (int) round((float) $duLieu['gia_gio_cao_diem']);
        $coCapNhatGiam = array_key_exists('phan_tram_giam_co_dinh', $duLieu) && $duLieu['phan_tram_giam_co_dinh'] !== null && $duLieu['phan_tram_giam_co_dinh'] !== '';
        $phanTramGiam = $coCapNhatGiam ? round((float) $duLieu['phan_tram_giam_co_dinh'], 2) : null;

        $tongSan = 0;
        $soCoSo = 0;

        foreach ($dsMucTieu as $cs) {
            $mocHopLe = $dongGiaService->danhSachMocCaoDiem($cs);
            if (! in_array($mocCaoDiem, $mocHopLe, true)) {
                return back()->withInput()->with(
                    'loi',
                    sprintf(
                        'Mốc giờ cao điểm %s không nằm trong giờ hoạt động (%s–%s) của cơ sở %s.',
                        $mocCaoDiem,
                        substr((string) $cs->gio_mo_cua, 0, 5),
                        substr((string) $cs->gio_dong_cua, 0, 5),
                        $cs->ten_co_so
                    )
                );
            }
        }

        foreach ($dsMucTieu as $cs) {
            if ($coCapNhatGiam) {
                $cs->update(['phan_tram_giam_co_dinh' => $phanTramGiam]);
            }

            $daCapNhat = $dongGiaService->apDungDongGia($cs, $mocCaoDiem, $giaThuong, $giaCaoDiem);
            if ($daCapNhat > 0) {
                $tongSan += $daCapNhat;
                $soCoSo++;

                $nhatKy->ghi(
                    hanhDong: NhatKyKiemToan::BANG_GIA_SUA,
                    doiTuongLoai: 'co_so_san',
                    doiTuongId: (int) $cs->ma_co_so,
                    moTa: sprintf(
                        'Áp dụng cấu hình giá chung cho %s (%d sân): Giờ thường %s đ/giờ, Cao điểm từ %s là %s đ/giờ%s.',
                        $cs->ten_co_so,
                        $daCapNhat,
                        number_format($giaThuong, 0, ',', '.'),
                        $mocCaoDiem,
                        number_format($giaCaoDiem, 0, ',', '.'),
                        $coCapNhatGiam ? ', Giảm lịch cố định '.rtrim(rtrim(number_format($phanTramGiam, 2, '.', ''), '0'), '.').'%' : '',
                    ),
                    nguoiThucHien: $user,
                    maCoSo: (int) $cs->ma_co_so,
                    duLieuMoi: array_filter([
                        'gio_bat_dau_cao_diem' => $mocCaoDiem,
                        'gia_gio_thuong' => $giaThuong,
                        'gia_gio_cao_diem' => $giaCaoDiem,
                        'phan_tram_giam_co_dinh' => $phanTramGiam,
                    ], fn ($v) => $v !== null),
                );
            }
        }

        if ($tongSan === 0 && ! $coCapNhatGiam) {
            return back()->with('loi', 'Chưa có sân nào thuộc phạm vi đã chọn để áp dụng giá.');
        }

        $chuoiGiam = $coCapNhatGiam ? ', Giảm lịch cố định '.rtrim(rtrim(number_format($phanTramGiam, 2, '.', ''), '0'), '.').'%' : '';

        return back()
            ->with('dg_ma_co_so', (string) ($duLieu['ma_co_so'] ?? ''))
            ->with(
                'thanh_cong',
                sprintf(
                    'Đã áp dụng giá mới cho %d sân (%d cơ sở): Giờ thường %s đ/giờ, Cao điểm từ %s là %s đ/giờ%s.',
                    $tongSan,
                    $soCoSo,
                    number_format($giaThuong, 0, ',', '.'),
                    $mocCaoDiem,
                    number_format($giaCaoDiem, 0, ',', '.'),
                    $chuoiGiam,
                )
            );
    }

    /**
     * Hiển thị form tạo mới cơ sở sân.
     * Chỉ ADMIN và OWNER được tạo mới; STAFF bị từ chối.
     */
    public function create(): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền thêm mới cơ sở sân.');
        }

        $danhSachChuSan = collect();
        if ($user->isAdmin()) {
            $danhSachChuSan = NguoiDung::where('trang_thai', 'ACTIVE')
                ->whereHas('vaiTro', fn ($q) => $q->where('ma_code', VaiTro::OWNER))
                ->orderBy('ho_ten')
                ->get();
        }

        return view('quan-tri.co-so.create', compact('danhSachChuSan'));
    }

    /**
     * Lưu cơ sở sân mới vào cơ sở dữ liệu.
     */
    public function store(StoreCoSoSanRequest $request): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền thêm mới cơ sở sân.');
        }

        $validated = $request->validated();

        // Với OWNER: luôn bảo đảm ma_chu_san là ID của chính mình
        if ($user->isOwner()) {
            $validated['ma_chu_san'] = $user->ma_nguoi_dung;
        }

        $validated['dang_hoat_dong'] = $request->has('dang_hoat_dong')
            ? $request->boolean('dang_hoat_dong')
            : true;

        CoSoSan::create($validated);

        return redirect()
            ->route('quan-tri.co-so.index')
            ->with('thanh_cong', 'Thêm mới cơ sở sân thành công.');
    }

    /**
     * Xem thông tin chi tiết một cơ sở sân.
     * OWNER chỉ được xem cơ sở của chính mình.
     */
    public function show(CoSoSan $coSo, DongGiaCoSoService $dongGiaService): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        $this->kiemTraQuyenCoSo($user, $coSo);

        $coSo->load([
            'chuSan',
            'sans' => fn ($q) => $q->orderBy('so_san')->withCount([
                'bangGiaSans as so_bang_gia_hieu_luc' => fn ($bq) => $bq->where('dang_hoat_dong', true),
            ]),
        ]);
        $coSo->loadCount('sans');
        $soDichVuHoatDong = DichVu::where('ma_co_so', $coSo->ma_co_so)
            ->where('dang_hoat_dong', true)
            ->count();

        $dongGiaHienTai = $dongGiaService->layDongGiaHienTai($coSo);
        $danhSachMocCaoDiem = $dongGiaService->danhSachMocCaoDiem($coSo);

        return view('quan-tri.co-so.show', compact('coSo', 'soDichVuHoatDong', 'dongGiaHienTai', 'danhSachMocCaoDiem'));
    }

    /**
     * Cập nhật đồng giá 2 khung duy nhất (Giờ thường & Giờ cao điểm) cho toàn bộ sân của cơ sở.
     */
    public function capNhatDongGia(Request $request, CoSoSan $coSo, DongGiaCoSoService $dongGiaService, NhatKyService $nhatKy): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        $this->kiemTraQuyenCoSo($user, $coSo);

        $mocHopLe = $dongGiaService->danhSachMocCaoDiem($coSo);
        if (empty($mocHopLe)) {
            return back()->with('loi', 'Giờ mở cửa và đóng cửa của cơ sở không đủ để tách khung giờ thường & cao điểm.');
        }

        $duLieu = $request->validate([
            'gio_bat_dau_cao_diem' => ['required', 'string', 'in:'.implode(',', $mocHopLe)],
            'gia_gio_thuong' => ['required', 'numeric', 'min:1000', 'max:10000000'],
            'gia_gio_cao_diem' => ['required', 'numeric', 'min:1000', 'max:10000000'],
            'phan_tram_giam_co_dinh' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [
            'gio_bat_dau_cao_diem.in' => 'Mốc bắt đầu giờ cao điểm phải nằm trong thời gian mở cửa của cơ sở (bước 30 phút).',
            'gia_gio_thuong.required' => 'Vui lòng nhập giá giờ thường.',
            'gia_gio_thuong.min' => 'Giá giờ thường tối thiểu 1.000 đ/giờ.',
            'gia_gio_cao_diem.required' => 'Vui lòng nhập giá giờ cao điểm.',
            'gia_gio_cao_diem.min' => 'Giá giờ cao điểm tối thiểu 1.000 đ/giờ.',
            'phan_tram_giam_co_dinh.min' => 'Phần trăm giảm lịch cố định phải từ 0% đến 100%.',
            'phan_tram_giam_co_dinh.max' => 'Phần trăm giảm lịch cố định phải từ 0% đến 100%.',
        ]);

        $giaThuong = (int) round((float) $duLieu['gia_gio_thuong']);
        $giaCaoDiem = (int) round((float) $duLieu['gia_gio_cao_diem']);
        $mocCaoDiem = $duLieu['gio_bat_dau_cao_diem'];
        $coCapNhatGiam = array_key_exists('phan_tram_giam_co_dinh', $duLieu) && $duLieu['phan_tram_giam_co_dinh'] !== null && $duLieu['phan_tram_giam_co_dinh'] !== '';
        $phanTramGiam = $coCapNhatGiam ? round((float) $duLieu['phan_tram_giam_co_dinh'], 2) : null;

        if ($coCapNhatGiam) {
            $coSo->update(['phan_tram_giam_co_dinh' => $phanTramGiam]);
        }

        $soSan = $dongGiaService->apDungDongGia($coSo, $mocCaoDiem, $giaThuong, $giaCaoDiem);
        if ($soSan === 0 && ! $coCapNhatGiam) {
            return back()->with('loi', 'Cơ sở chưa có sân nào để áp dụng bảng giá. Vui lòng thêm sân trước.');
        }

        $nhatKy->ghi(
            hanhDong: NhatKyKiemToan::BANG_GIA_SUA,
            doiTuongLoai: 'co_so_san',
            doiTuongId: (int) $coSo->ma_co_so,
            moTa: sprintf(
                'Cập nhật đồng giá toàn cơ sở %s (%d sân): Giờ thường (%s–%s) = %s đ/giờ, Giờ cao điểm (%s–%s) = %s đ/giờ.',
                $coSo->ten_co_so,
                $soSan,
                substr((string) $coSo->gio_mo_cua, 0, 5),
                $mocCaoDiem,
                number_format($giaThuong, 0, ',', '.'),
                $mocCaoDiem,
                substr((string) $coSo->gio_dong_cua, 0, 5),
                number_format($giaCaoDiem, 0, ',', '.'),
            ),
            nguoiThucHien: $user,
            maCoSo: (int) $coSo->ma_co_so,
            duLieuMoi: [
                'gio_bat_dau_cao_diem' => $mocCaoDiem,
                'gia_gio_thuong' => $giaThuong,
                'gia_gio_cao_diem' => $giaCaoDiem,
            ],
        );

        return back()->with(
            'thanh_cong',
            sprintf(
                'Đã cập nhật đồng giá cho %d sân: Giờ thường %s đ/giờ, Giờ cao điểm từ %s là %s đ/giờ.',
                $soSan,
                number_format($giaThuong, 0, ',', '.'),
                $mocCaoDiem,
                number_format($giaCaoDiem, 0, ',', '.'),
            )
        );
    }

    /**
     * Hiển thị form chỉnh sửa cơ sở sân.
     */
    public function edit(CoSoSan $coSo): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền chỉnh sửa cơ sở sân.');
        }

        $this->kiemTraQuyenCoSo($user, $coSo);

        $danhSachChuSan = collect();
        if ($user->isAdmin()) {
            $danhSachChuSan = NguoiDung::where('trang_thai', 'ACTIVE')
                ->whereHas('vaiTro', fn ($q) => $q->where('ma_code', VaiTro::OWNER))
                ->orderBy('ho_ten')
                ->get();
        }

        return view('quan-tri.co-so.edit', compact('coSo', 'danhSachChuSan'));
    }

    /**
     * Cập nhật thông tin cơ sở sân.
     */
    public function update(UpdateCoSoSanRequest $request, CoSoSan $coSo, KiemTraDonSapToiService $kiemTraDon, DongGiaCoSoService $dongGiaService): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền chỉnh sửa cơ sở sân.');
        }

        $this->kiemTraQuyenCoSo($user, $coSo);

        $validated = $request->validated();

        // Với OWNER: luôn bảo toàn ma_chu_san là chính mình
        if ($user->isOwner()) {
            $validated['ma_chu_san'] = $user->ma_nguoi_dung;
        }

        $validated['dang_hoat_dong'] = $request->boolean('dang_hoat_dong');

        // Tắt cơ sở: phải không còn đơn đặt sắp tới ở bất kỳ sân nào.
        if ($coSo->dang_hoat_dong && ! $validated['dang_hoat_dong']) {
            $thongBao = $kiemTraDon->thongBaoChan($kiemTraDon->layTheoCoSo($coSo), 'ngừng hoạt động cơ sở này');
            if ($thongBao) {
                return back()->withInput()->with('loi', $thongBao);
            }
        }

        $gioMoCu = substr((string) $coSo->gio_mo_cua, 0, 5);
        $gioDongCu = substr((string) $coSo->gio_dong_cua, 0, 5);
        $giaHienTai = $dongGiaService->layDongGiaHienTai($coSo);

        $coSo->update($validated);
        $coSo->refresh();

        $gioMoMoi = substr((string) $coSo->gio_mo_cua, 0, 5);
        $gioDongMoi = substr((string) $coSo->gio_dong_cua, 0, 5);

        // Khi đổi giờ mở/đóng cửa, tự đồng bộ lại khung bảng giá 2 mức để phủ kín giờ mới
        if (($gioMoCu !== $gioMoMoi || $gioDongCu !== $gioDongMoi) && $giaHienTai['da_cau_hinh']) {
            $mocHopLe = $dongGiaService->danhSachMocCaoDiem($coSo);
            if (! empty($mocHopLe)) {
                $mocMoi = in_array($giaHienTai['gio_bat_dau_cao_diem'], $mocHopLe, true)
                    ? $giaHienTai['gio_bat_dau_cao_diem']
                    : $mocHopLe[(int) floor(count($mocHopLe) / 2)];
                $dongGiaService->apDungDongGia(
                    $coSo,
                    $mocMoi,
                    (int) $giaHienTai['gia_gio_thuong'],
                    (int) $giaHienTai['gia_gio_cao_diem'],
                );
            }
        }

        return redirect()
            ->route('quan-tri.co-so.index')
            ->with('thanh_cong', 'Cập nhật cơ sở sân thành công.');
    }

    /**
     * Chuyển đổi trạng thái hoạt động (Ngừng hoạt động / Kích hoạt lại).
     * Tuyệt đối không xóa cứng bản ghi để bảo toàn dữ liệu.
     */
    public function destroy(CoSoSan $coSo, KiemTraDonSapToiService $kiemTraDon): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền thay đổi trạng thái cơ sở sân.');
        }

        $this->kiemTraQuyenCoSo($user, $coSo);

        if ($coSo->dang_hoat_dong) {
            $thongBao = $kiemTraDon->thongBaoChan($kiemTraDon->layTheoCoSo($coSo), 'ngừng hoạt động cơ sở này');
            if ($thongBao) {
                return back()->with('loi', $thongBao);
            }
        }

        $coSo->dang_hoat_dong = ! $coSo->dang_hoat_dong;
        $coSo->save();

        $thongBao = $coSo->dang_hoat_dong
            ? "Đã kích hoạt lại cơ sở '{$coSo->ten_co_so}'."
            : "Đã ngừng hoạt động cơ sở '{$coSo->ten_co_so}'.";

        return redirect()
            ->route('quan-tri.co-so.index')
            ->with('thanh_cong', $thongBao);
    }
}
