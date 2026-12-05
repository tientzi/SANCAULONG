-- Patch 2026-12-06: Gỡ bảng danh_sach_cho (Waitlist) đã bỏ nghiệp vụ từ commit 31b2ac7.
-- Idempotent: chạy lại nhiều lần không lỗi.

DROP TABLE IF EXISTS danh_sach_cho;
