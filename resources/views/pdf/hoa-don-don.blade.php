<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>Hóa đơn {{ $don->ma_don_code }}</title>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; color: #1f2937; line-height: 1.45; }
        .header { border-bottom: 2px solid #059669; padding-bottom: 10px; margin-bottom: 16px; }
        .title { font-size: 18px; font-weight: bold; color: #059669; margin: 0; }
        .sub { color: #6b7280; font-size: 10px; margin-top: 2px; }
        .meta { width: 100%; margin-bottom: 14px; border-collapse: collapse; }
        .meta td { padding: 3px 0; vertical-align: top; }
        table.items { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.items th { background: #f3f4f6; border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; font-size: 10px; }
        table.items td { border: 1px solid #d1d5db; padding: 6px 8px; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .summary { width: 55%; margin-left: auto; border-collapse: collapse; }
        .summary td { padding: 4px 6px; border-bottom: 1px solid #e5e7eb; }
        .summary tr.total td { font-size: 13px; font-weight: bold; border-top: 2px solid #111827; border-bottom: 2px solid #111827; }
        .section { font-weight: bold; font-size: 12px; margin: 14px 0 6px; color: #111827; }
        .footer { margin-top: 24px; text-align: center; font-size: 10px; color: #6b7280; border-top: 1px dashed #d1d5db; padding-top: 8px; }
    </style>
</head>
<body>
@php
    $tien = fn ($so) => number_format((float) $so, 0, ',', '.').' đ';
@endphp
    <div class="header">
        <p class="title">HÓA ĐƠN ĐẶT SÂN CẦU LÔNG</p>
        <div class="sub">
            {{ $coSo?->ten_co_so ?? 'Sân Cầu Lông' }}
            @if ($coSo?->dia_chi) | {{ $coSo->dia_chi }} @endif
            @if ($coSo?->so_dien_thoai) | ĐT: {{ $coSo->so_dien_thoai }} @endif
        </div>
    </div>

    <table class="meta">
        <tr>
            <td style="width: 55%;">
                <div><span class="bold">Mã đơn:</span> {{ $don->ma_don_code }}</div>
                <div><span class="bold">Trạng thái:</span> {{ $don->trang_thai }}</div>
                <div><span class="bold">Ngày tạo:</span> {{ $don->ngay_tao?->format('d/m/Y H:i') }}</div>
            </td>
            <td style="width: 45%;">
                <div><span class="bold">Khách hàng:</span> {{ $don->khachHang?->ho_ten }}</div>
                <div><span class="bold">SĐT:</span> {{ $don->khachHang?->so_dien_thoai }}</div>
                <div><span class="bold">Loại khách:</span> {{ $don->loai_khach_ap_dung }}</div>
            </td>
        </tr>
    </table>

    <div class="section">1. Chi tiết đặt sân</div>
    <table class="items">
        <thead>
            <tr>
                <th>Sân</th>
                <th>Ngày chơi</th>
                <th>Khung giờ</th>
                <th class="right">Tiền sân</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($don->chiTietDatSans->sortBy([['ngay_choi', 'asc'], ['gio_bat_dau', 'asc']]) as $ct)
                <tr>
                    <td>{{ $ct->san->ten_san }}</td>
                    <td>{{ $ct->ngay_choi->format('d/m/Y') }}</td>
                    <td>{{ substr($ct->gio_bat_dau, 0, 5) }} - {{ substr($ct->gio_ket_thuc, 0, 5) }}</td>
                    <td class="right">{{ $tien($ct->tien_san) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($don->donDichVus->isNotEmpty())
        <div class="section">2. Dịch vụ đi kèm</div>
        <table class="items">
            <thead>
                <tr>
                    <th>Dịch vụ</th>
                    <th>Đơn vị</th>
                    <th class="right">Số lượng</th>
                    <th class="right">Đơn giá</th>
                    <th class="right">Thành tiền</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($don->donDichVus as $dv)
                    <tr>
                        <td>{{ $dv->ten_dich_vu }}</td>
                        <td>{{ $dv->don_vi }}</td>
                        <td class="right">{{ rtrim(rtrim(number_format((float) $dv->so_luong, 2, '.', ''), '0'), '.') }}</td>
                        <td class="right">{{ $tien($dv->don_gia) }}</td>
                        <td class="right">{{ $tien($dv->thanh_tien) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table class="summary">
        <tr>
            <td>Tiền sân</td>
            <td class="right">{{ $tien($don->tien_san) }}</td>
        </tr>
        @if ((float) $don->tien_giam > 0)
            <tr>
                <td>Giảm giá {{ $don->khuyenMai ? '('.$don->khuyenMai->ma_code.')' : '' }}</td>
                <td class="right">-{{ $tien($don->tien_giam) }}</td>
            </tr>
        @endif
        @if ((float) $don->tien_dich_vu > 0)
            <tr>
                <td>Tiền dịch vụ</td>
                <td class="right">{{ $tien($don->tien_dich_vu) }}</td>
            </tr>
        @endif
        @if ((float) $don->tien_hang > 0)
            <tr>
                <td>Tiền hàng POS</td>
                <td class="right">{{ $tien($don->tien_hang) }}</td>
            </tr>
        @endif
        <tr class="total">
            <td>Tổng thanh toán</td>
            <td class="right">{{ $tien($don->tong_thanh_toan) }}</td>
        </tr>
        <tr>
            <td>Đã thanh toán</td>
            <td class="right">{{ $tien($daTra) }}</td>
        </tr>
        @if ($daHoan > 0)
            <tr>
                <td>Đã hoàn lại</td>
                <td class="right">-{{ $tien($daHoan) }}</td>
            </tr>
        @endif
        @if ($phaiHoan > 0)
            <tr>
                <td class="bold">Còn phải hoàn khách</td>
                <td class="right bold">{{ $tien($phaiHoan) }}</td>
            </tr>
        @else
            <tr>
                <td class="bold">Còn phải thu</td>
                <td class="right bold">{{ $tien($conLai) }}</td>
            </tr>
        @endif
    </table>

    @if ($don->thanhToans->isNotEmpty())
        <div class="section">Lịch sử thanh toán</div>
        <table class="items">
            <thead>
                <tr>
                    <th>Thời gian</th>
                    <th>Phương thức</th>
                    <th>Mã giao dịch</th>
                    <th class="right">Số tiền</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($don->thanhToans as $tt)
                    <tr>
                        <td>{{ $tt->thoi_gian_thanh_toan?->format('d/m/Y H:i') }}</td>
                        <td>{{ $tt->phuong_thuc === 'TIEN_MAT' ? 'Tiền mặt' : 'Chuyển khoản' }}</td>
                        <td>{{ $tt->ma_giao_dich ?? '-' }}</td>
                        <td class="right">{{ $tien($tt->so_tien) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        Xuất lúc {{ now()->format('d/m/Y H:i') }} - Cảm ơn quý khách đã sử dụng dịch vụ!
    </div>
</body>
</html>
