<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Bảng nguoi_dung - quản lý tài khoản đăng nhập, vai trò và phân quyền phạm vi cơ sở.
 */
class NguoiDung extends Authenticatable
{
    use Notifiable;

    protected $table = 'nguoi_dung';

    protected $primaryKey = 'ma_nguoi_dung';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = 'ngay_cap_nhat';

    /**
     * Bảng không có cột remember_token => tắt tính năng "ghi nhớ đăng nhập"
     * để Laravel không cố ghi vào cột không tồn tại.
     */
    protected $rememberTokenName = '';

    protected $fillable = [
        'ma_vai_tro',
        'ho_ten',
        'so_dien_thoai',
        'email',
        'google_uid',
        'mat_khau_hash',
        'anh_dai_dien',
        'trang_thai',
        'lan_dang_nhap_cuoi',
        'ma_nguoi_tao',
        'ma_co_so',
    ];

    /** Không bao giờ trả mật khẩu ra JSON / mảng. */
    protected $hidden = [
        'mat_khau_hash',
    ];

    protected function casts(): array
    {
        return [
            // Gán mật khẩu thường sẽ tự động được băm (bcrypt).
            'mat_khau_hash' => 'hashed',
            'lan_dang_nhap_cuoi' => 'datetime',
            'ngay_tao' => 'datetime',
            'ngay_cap_nhat' => 'datetime',
        ];
    }

    // Xác thực tài khoản

    /** Tên cột mật khẩu dùng cho cơ chế xác thực của Laravel. */
    public function getAuthPasswordName(): string
    {
        return 'mat_khau_hash';
    }

    /** Trả về mật khẩu đã băm để đối chiếu khi đăng nhập. */
    public function getAuthPassword(): ?string
    {
        return $this->mat_khau_hash;
    }

    // Hàm hỗ trợ nghiệp vụ - Phân quyền và phạm vi cơ sở

    /** Kiểm tra người dùng có thuộc một trong các mã vai trò chỉ định hay không. */
    public function hasRole(string ...$codes): bool
    {
        if (! $this->vaiTro) {
            return false;
        }

        return in_array($this->vaiTro->ma_code, $codes, true);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(VaiTro::ADMIN);
    }

    public function isOwner(): bool
    {
        return $this->hasRole(VaiTro::OWNER);
    }

    public function isStaff(): bool
    {
        return $this->hasRole(VaiTro::STAFF);
    }

    public function isCashier(): bool
    {
        return $this->hasRole(VaiTro::CASHIER);
    }

    public function isNhanSuCoSo(): bool
    {
        return $this->hasRole(VaiTro::STAFF, VaiTro::CASHIER);
    }

    public function isCustomer(): bool
    {
        return $this->hasRole(VaiTro::CUSTOMER);
    }

    public function isQuanTri(): bool
    {
        return $this->hasRole(VaiTro::ADMIN, VaiTro::OWNER, VaiTro::STAFF, VaiTro::CASHIER);
    }

    /** Bộ nhớ đệm quyền trong phạm vi 1 request để tránh N+1 khi render sidebar/tab. */
    private ?array $cacheMaQuyens = null;

    /** Bộ nhớ đệm danh sách cơ sở phụ trách trong phạm vi 1 request. */
    private ?array $cacheCoSoDuocGan = null;

    /** Kiểm tra quyền động theo bảng vai_tro_quyen (ADMIN luôn có toàn quyền). */
    public function coQuyen(string ...$maCodes): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if (! $this->vaiTro) {
            return false;
        }

        // Nạp và lưu đệm danh sách quyền của vai trò trong phạm vi request
        if ($this->cacheMaQuyens === null) {
            $codes = $this->vaiTro->quyens()->pluck('quyen.ma_code')->all();
            $this->cacheMaQuyens = array_fill_keys($codes, true);
        }

        foreach ($maCodes as $code) {
            if (isset($this->cacheMaQuyens[$code])) {
                return true;
            }
        }

        return false;
    }

    /** Lấy danh sách mã cơ sở nhân sự phụ trách (gộp bảng nhan_vien_co_so và cột ma_co_so). */
    public function danhSachMaCoSoDuocGan(): array
    {
        if ($this->cacheCoSoDuocGan !== null) {
            return $this->cacheCoSoDuocGan;
        }

        $ids = $this->coSoPhuTrachs()->pluck('co_so_san.ma_co_so')->map(fn ($id) => (int) $id)->all();
        if ($this->ma_co_so !== null) {
            $ids[] = (int) $this->ma_co_so;
        }

        return $this->cacheCoSoDuocGan = array_values(array_unique($ids));
    }

    /** Kiểm tra người dùng có quyền thao tác quản lý trên một cơ sở cụ thể hay không. */
    public function coQuyenTrenCoSo(CoSoSan $coSo): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->isOwner()) {
            return (int) $coSo->ma_chu_san === (int) $this->ma_nguoi_dung;
        }

        if ($this->isNhanSuCoSo()) {
            return in_array((int) $coSo->ma_co_so, $this->danhSachMaCoSoDuocGan(), true);
        }

        return false;
    }

    /** Kiểm tra quyền xem dữ liệu theo phạm vi cơ sở (NULL = dữ liệu toàn hệ thống). */
    public function coQuyenXemTheoPhamVi(?int $maCoSo): bool
    {
        if ($this->isAdmin() || $maCoSo === null) {
            return $this->isQuanTri();
        }

        if ($this->isOwner()) {
            return CoSoSan::where('ma_co_so', $maCoSo)
                ->where('ma_chu_san', $this->ma_nguoi_dung)->exists();
        }

        return $this->isStaff() && (int) $this->ma_co_so === $maCoSo;
    }

    /** Kiểm tra quyền tạo, sửa hoặc tắt dữ liệu theo phạm vi cơ sở. */
    public function coQuyenSuaTheoPhamVi(?int $maCoSo): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->isOwner() && $maCoSo !== null) {
            return CoSoSan::where('ma_co_so', $maCoSo)
                ->where('ma_chu_san', $this->ma_nguoi_dung)->exists();
        }

        return false;
    }

    /** Kiểm tra quyền xem một mã khuyến mãi cụ thể. */
    public function coQuyenXemKhuyenMai(KhuyenMai $khuyenMai): bool
    {
        return $this->coQuyenXemTheoPhamVi($khuyenMai->ma_co_so === null ? null : (int) $khuyenMai->ma_co_so);
    }

    /** Kiểm tra quyền chỉnh sửa một mã khuyến mãi cụ thể. */
    public function coQuyenSuaKhuyenMai(KhuyenMai $khuyenMai): bool
    {
        return $this->coQuyenSuaTheoPhamVi($khuyenMai->ma_co_so === null ? null : (int) $khuyenMai->ma_co_so);
    }

    /** Trả về truy vấn danh sách cơ sở mà người dùng được phép quản lý và vận hành. */
    public function coSoDuocQuanLy()
    {
        $query = CoSoSan::query()->orderBy('ten_co_so');

        if ($this->isAdmin()) {
            return $query;
        }

        if ($this->isOwner()) {
            return $query->where('ma_chu_san', $this->ma_nguoi_dung);
        }

        if ($this->isNhanSuCoSo()) {
            $maCoSos = $this->danhSachMaCoSoDuocGan();

            return $maCoSos !== []
                ? $query->whereIn('ma_co_so', $maCoSos)
                : $query->whereRaw('1 = 0');
        }

        return $query->whereRaw('1 = 0');
    }

    /** Trả về truy vấn danh sách cơ sở mà người dùng được phép tạo khuyến mãi riêng. */
    public function coSoDuocTaoKhuyenMai()
    {
        $query = CoSoSan::query()->orderBy('ten_co_so');

        if ($this->isAdmin()) {
            return $query;
        }

        return $this->isOwner()
            ? $query->where('ma_chu_san', $this->ma_nguoi_dung)
            : $query->whereRaw('1 = 0');
    }

    // Quan hệ bảng

    public function vaiTro(): BelongsTo
    {
        return $this->belongsTo(VaiTro::class, 'ma_vai_tro', 'ma_vai_tro');
    }

    /** Cơ sở chính mà nhân viên làm việc; NULL nếu không gắn cơ sở nào. */
    public function coSo(): BelongsTo
    {
        return $this->belongsTo(CoSoSan::class, 'ma_co_so', 'ma_co_so');
    }

    /** Danh sách nhiều cơ sở nhân sự phụ trách (bảng nhan_vien_co_so). */
    public function coSoPhuTrachs(): BelongsToMany
    {
        return $this->belongsToMany(CoSoSan::class, 'nhan_vien_co_so', 'ma_nguoi_dung', 'ma_co_so');
    }

    public function nguoiTao(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_nguoi_tao', 'ma_nguoi_dung');
    }

    public function nguoiDungDaTao(): HasMany
    {
        return $this->hasMany(NguoiDung::class, 'ma_nguoi_tao', 'ma_nguoi_dung');
    }

    public function hoSoChuSan(): HasOne
    {
        return $this->hasOne(HoSoChuSan::class, 'ma_nguoi_dung', 'ma_nguoi_dung');
    }

    public function hoSoKhachHang(): HasOne
    {
        return $this->hasOne(HoSoKhachHang::class, 'ma_nguoi_dung', 'ma_nguoi_dung');
    }

    public function coSoSans(): HasMany
    {
        return $this->hasMany(CoSoSan::class, 'ma_chu_san', 'ma_nguoi_dung');
    }

    public function lichDatCoDinhs(): HasMany
    {
        return $this->hasMany(LichDatCoDinh::class, 'ma_khach_hang', 'ma_nguoi_dung');
    }

    /** Các đơn mà người này là khách hàng. */
    public function donDatSans(): HasMany
    {
        return $this->hasMany(DonDatSan::class, 'ma_khach_hang', 'ma_nguoi_dung');
    }

    /** Các đơn do người này (nhân viên) tạo tại quầy. */
    public function donDatDaTao(): HasMany
    {
        return $this->hasMany(DonDatSan::class, 'ma_nhan_vien_tao', 'ma_nguoi_dung');
    }

    public function thanhToanDaXacNhan(): HasMany
    {
        return $this->hasMany(ThanhToan::class, 'ma_nguoi_xac_nhan', 'ma_nguoi_dung');
    }
}
