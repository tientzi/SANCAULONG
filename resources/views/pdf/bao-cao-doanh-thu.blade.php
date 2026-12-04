<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>Báo cáo doanh thu</title>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; color: #1f2937; line-height: 1.4; }
        .header { border-bottom: 2px solid #059669; padding-bottom: 8px; margin-bottom: 14px; }
        .title { font-size: 16px; font-weight: bold; color: #059669; margin: 0; }
        .sub { font-size: 10px; color: #6b7280; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th { background: #f3f4f6; border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; font-size: 10px; }
        td { border: 1px solid #d1d5db; padding: 5px 8px; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .section { font-size: 12px; font-weight: bold; margin: 12px 0 6px; }
    </style>
</head>
<body>
@php
    $tien = fn ($so) => number_format((float) $so, 0, ',', '.').' đ';
@endphp
    <div class="header">
        <p class="title">BÁO CÁO DOANH THU & TỶ LỆ LẤP ĐẦY</p>
        <div class="sub">Phạm vi: {{ $tenPhamVi }} · Kỳ báo cáo: {{ $tu->format('d/m/Y') }} – {{ $den->format('d/m/Y') }} · Xuất lúc {{ now()->format('H:i d/m/Y') }}</div>
    </div>

    <div class="section">1. Tổng hợp chỉ số</div>
    <table>
        <thead>
            <tr>
                <th>Chỉ số</th>
                <th class="right">Giá trị</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>Doanh thu đặt sân (thực nhận)</td><td class="right bold">{{ $tien($baoCao['tongDaThu']) }}</td></tr>
            <tr><td>Doanh thu bán lẻ POS</td><td class="right">{{ $tien($baoCao['doanhThuPos'] ?? 0) }}</td></tr>
            <tr><td>Phí gói thành viên</td><td class="right">{{ $tien($baoCao['phiThanhVien']) }}</td></tr>
            <tr><td>Tổng thực nhận (đặt sân + POS + thành viên)</td><td class="right bold">{{ $tien((float) $baoCao['tongDaThu'] + (float) ($baoCao['doanhThuPos'] ?? 0) + (float) $baoCao['phiThanhVien']) }}</td></tr>
            <tr><td>Thu bằng tiền mặt</td><td class="right">{{ $tien($baoCao['theoPhuongThuc']['TIEN_MAT'] ?? 0) }}</td></tr>
            <tr><td>Thu bằng chuyển khoản</td><td class="right">{{ $tien($baoCao['theoPhuongThuc']['CHUYEN_KHOAN'] ?? 0) }}</td></tr>
            <tr><td>Đã hoàn tiền trong kỳ</td><td class="right">{{ $tien($baoCao['daHoan']) }}</td></tr>
            <tr><td>Còn phải hoàn cho khách</td><td class="right">{{ $tien($baoCao['phaiHoan']) }}</td></tr>
            <tr><td>Tỷ lệ lấp đầy sân</td><td class="right">{{ number_format((float) ($baoCao['lapDay']['tong'] ?? 0), 1, ',', '.') }}%</td></tr>
        </tbody>
    </table>

    <div class="section">2. Doanh thu theo ngày</div>
    <table>
        <thead>
            <tr>
                <th>Ngày</th>
                <th class="right">Doanh thu thực nhận</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($baoCao['theoNgay'] as $ngay => $soTien)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($ngay)->format('d/m/Y') }}</td>
                    <td class="right">{{ $tien($soTien) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
