<?php

namespace App\Services;

use App\Models\DonDatSan;
use Carbon\CarbonInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Xuất hóa đơn PDF cho đơn đặt sân và xuất báo cáo doanh thu ra PDF / XLSX / CSV.
 * PDF dùng font DejaVu Sans (có sẵn trong Dompdf) để hiển thị đầy đủ tiếng Việt.
 */
class XuatFileService
{
    /** Xuất hóa đơn PDF cho một đơn đặt sân. */
    public function xuatHoaDonPdf(DonDatSan $don): Response
    {
        $don->loadMissing([
            'khachHang',
            'nhanVienTao',
            'khuyenMai',
            'chiTietDatSans.san.coSo',
            'donDichVus',
            'thanhToans.nguoiXacNhan',
            'hoanTiens',
        ]);

        $coSo = $don->coSo();
        $html = view('pdf.hoa-don-don', [
            'don' => $don,
            'coSo' => $coSo,
            'daTra' => $don->soTienDaTra(),
            'conLai' => $don->soTienConLai(),
            'daHoan' => $don->soTienDaHoan(),
            'phaiHoan' => $don->soTienPhaiHoan(),
        ])->render();

        $tenFile = 'hoa-don-'.$don->ma_don_code.'.pdf';

        return $this->renderPdf($html, $tenFile);
    }

    /**
     * Xuất báo cáo doanh thu ra PDF.
     *
     * @param  array<string, mixed>  $baoCao
     */
    public function xuatBaoCaoPdf(array $baoCao, CarbonInterface $tu, CarbonInterface $den, string $tenPhamVi): Response
    {
        $html = view('pdf.bao-cao-doanh-thu', [
            'baoCao' => $baoCao,
            'tu' => $tu,
            'den' => $den,
            'tenPhamVi' => $tenPhamVi,
        ])->render();

        $tenFile = sprintf('bao-cao-doanh-thu-%s-den-%s.pdf', $tu->format('Ymd'), $den->format('Ymd'));

        return $this->renderPdf($html, $tenFile);
    }

    /**
     * Xuất báo cáo doanh thu ra Excel (.xlsx) gồm 3 sheet: Tổng quan, Theo ngày, Lấp đầy theo giờ.
     *
     * @param  array<string, mixed>  $baoCao
     */
    public function xuatBaoCaoXlsx(array $baoCao, CarbonInterface $tu, CarbonInterface $den, string $tenPhamVi): Response
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);

        // ---- Sheet 1: Tổng quan ----
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Tổng quan');
        $sheet1->setCellValue('A1', 'BÁO CÁO DOANH THU SÂN CẦU LÔNG');
        $sheet1->mergeCells('A1:B1');
        $sheet1->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $sheet1->setCellValue('A2', 'Phạm vi');
        $sheet1->setCellValue('B2', $tenPhamVi);
        $sheet1->setCellValue('A3', 'Kỳ báo cáo');
        $sheet1->setCellValue('B3', $tu->format('d/m/Y').' - '.$den->format('d/m/Y'));

        $doanhThuPos = (float) ($baoCao['doanhThuPos'] ?? 0);
        $chiSos = [
            ['Chỉ số', 'Giá trị'],
            ['Doanh thu đặt sân (thực nhận)', (float) $baoCao['tongDaThu']],
            ['Doanh thu bán lẻ POS', $doanhThuPos],
            ['Phí gói thành viên', (float) $baoCao['phiThanhVien']],
            ['Tổng thực nhận (sân + POS + thành viên)', (float) $baoCao['tongDaThu'] + $doanhThuPos + (float) $baoCao['phiThanhVien']],
            ['Thu bằng tiền mặt (đặt sân)', (float) ($baoCao['theoPhuongThuc']['TIEN_MAT'] ?? 0)],
            ['Thu bằng chuyển khoản (đặt sân)', (float) ($baoCao['theoPhuongThuc']['CHUYEN_KHOAN'] ?? 0)],
            ['Đã hoàn tiền trong kỳ', (float) $baoCao['daHoan']],
            ['Còn phải hoàn cho khách', (float) $baoCao['phaiHoan']],
            ['Tỷ lệ lấp đầy (%)', round((float) ($baoCao['lapDay']['tong'] ?? 0), 2)],
        ];

        $dong = 5;
        foreach ($chiSos as $i => $row) {
            $sheet1->setCellValue("A{$dong}", $row[0]);
            $sheet1->setCellValue("B{$dong}", $row[1]);
            if ($i === 0) {
                $this->toMauHeader($sheet1, "A{$dong}:B{$dong}");
            } else {
                $sheet1->getStyle("B{$dong}")->getNumberFormat()->setFormatCode($i === count($chiSos) - 1 ? '0.00' : '#,##0');
            }
            $dong++;
        }

        $dong += 1;
        $sheet1->setCellValue("A{$dong}", 'Trạng thái đơn');
        $sheet1->setCellValue("B{$dong}", 'Số lượng');
        $this->toMauHeader($sheet1, "A{$dong}:B{$dong}");
        $dong++;

        $tenTrangThai = [
            'GIU_CHO' => 'Đang giữ chỗ',
            'DA_XAC_NHAN' => 'Đã xác nhận',
            'DA_NHAN_SAN' => 'Đã nhận sân',
            'HOAN_THANH' => 'Hoàn thành',
            'DA_HUY' => 'Đã hủy',
            'HET_HAN' => 'Hết hạn',
        ];
        foreach ($baoCao['soDon'] ?? [] as $maTt => $soLuong) {
            $sheet1->setCellValue("A{$dong}", $tenTrangThai[$maTt] ?? $maTt);
            $sheet1->setCellValue("B{$dong}", (int) $soLuong);
            $dong++;
        }
        $sheet1->getColumnDimension('A')->setWidth(36);
        $sheet1->getColumnDimension('B')->setWidth(24);

        // ---- Sheet 2: Theo ngày ----
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Doanh thu theo ngày');
        $sheet2->setCellValue('A1', 'Ngày');
        $sheet2->setCellValue('B1', 'Doanh thu thực nhận (đ)');
        $this->toMauHeader($sheet2, 'A1:B1');
        $r = 2;
        foreach ($baoCao['theoNgay'] ?? [] as $ngay => $soTien) {
            $sheet2->setCellValue("A{$r}", $ngay);
            $sheet2->setCellValue("B{$r}", (float) $soTien);
            $sheet2->getStyle("B{$r}")->getNumberFormat()->setFormatCode('#,##0');
            $r++;
        }
        $sheet2->getColumnDimension('A')->setWidth(18);
        $sheet2->getColumnDimension('B')->setWidth(26);

        // ---- Sheet 3: Lấp đầy theo giờ ----
        $sheet3 = $spreadsheet->createSheet();
        $sheet3->setTitle('Lấp đầy theo giờ');
        $sheet3->setCellValue('A1', 'Khung giờ');
        $sheet3->setCellValue('B1', 'Tỷ lệ lấp đầy (%)');
        $this->toMauHeader($sheet3, 'A1:B1');
        $r = 2;
        foreach ($baoCao['lapDay']['theoGio'] ?? [] as $gio => $tyLe) {
            $sheet3->setCellValue("A{$r}", sprintf('%02d:00 - %02d:00', (int) $gio, (int) $gio + 1));
            $sheet3->setCellValue("B{$r}", round((float) $tyLe, 2));
            $sheet3->getStyle("B{$r}")->getNumberFormat()->setFormatCode('0.00');
            $r++;
        }
        $sheet3->getColumnDimension('A')->setWidth(20);
        $sheet3->getColumnDimension('B')->setWidth(20);

        $spreadsheet->setActiveSheetIndex(0);

        $writer = new Xlsx($spreadsheet);
        $stream = fopen('php://temp', 'r+');
        $writer->save($stream);
        rewind($stream);
        $noiDung = stream_get_contents($stream);
        fclose($stream);

        $tenFile = sprintf('bao-cao-doanh-thu-%s-den-%s.xlsx', $tu->format('Ymd'), $den->format('Ymd'));

        return response($noiDung, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$tenFile.'"',
        ]);
    }

    /**
     * Xuất báo cáo doanh thu ra CSV (UTF-8 kèm BOM để Excel hiển thị đúng tiếng Việt).
     *
     * @param  array<string, mixed>  $baoCao
     */
    public function xuatBaoCaoCsv(array $baoCao, CarbonInterface $tu, CarbonInterface $den, string $tenPhamVi): Response
    {
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\xEF\xBB\xBF");

        fputcsv($stream, ['BÁO CÁO DOANH THU SÂN CẦU LÔNG']);
        fputcsv($stream, ['Phạm vi', $tenPhamVi]);
        fputcsv($stream, ['Kỳ báo cáo', $tu->format('d/m/Y').' - '.$den->format('d/m/Y')]);
        fputcsv($stream, []);

        fputcsv($stream, ['Chỉ số tổng hợp', 'Giá trị']);
        fputcsv($stream, ['Doanh thu đặt sân (thực nhận)', $baoCao['tongDaThu']]);
        fputcsv($stream, ['Doanh thu bán lẻ POS', $baoCao['doanhThuPos'] ?? 0]);
        fputcsv($stream, ['Phí gói thành viên', $baoCao['phiThanhVien']]);
        fputcsv($stream, ['Tiền mặt', $baoCao['theoPhuongThuc']['TIEN_MAT'] ?? 0]);
        fputcsv($stream, ['Chuyển khoản', $baoCao['theoPhuongThuc']['CHUYEN_KHOAN'] ?? 0]);
        fputcsv($stream, ['Đã hoàn tiền trong kỳ', $baoCao['daHoan']]);
        fputcsv($stream, ['Còn phải hoàn', $baoCao['phaiHoan']]);
        fputcsv($stream, ['Tỷ lệ lấp đầy (%)', round((float) ($baoCao['lapDay']['tong'] ?? 0), 2)]);
        fputcsv($stream, []);

        fputcsv($stream, ['Ngày', 'Doanh thu thực nhận (đ)']);
        foreach ($baoCao['theoNgay'] ?? [] as $ngay => $soTien) {
            fputcsv($stream, [$ngay, $soTien]);
        }

        rewind($stream);
        $noiDung = stream_get_contents($stream);
        fclose($stream);

        $tenFile = sprintf('bao-cao-doanh-thu-%s-den-%s.csv', $tu->format('Ymd'), $den->format('Ymd'));

        return response($noiDung, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$tenFile.'"',
        ]);
    }

    private function renderPdf(string $html, string $tenFile): Response
    {
        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$tenFile.'"',
        ]);
    }

    private function toMauHeader($sheet, string $range): void
    {
        $sheet->getStyle($range)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('059669');
        $sheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
    }
}
