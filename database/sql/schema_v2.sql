-- =====================================================
-- SƠ ĐỒ CƠ SỞ DỮ LIỆU (ERD) - WEBSITE THI TRẮC NGHIỆM (PHIÊN BẢN 2)
-- Bổ sung: xử lý rớt mạng, tự động chấm điểm, tự động nộp bài khi hết giờ
-- Chạy trong MySQL Workbench (MySQL 8.0.19 trở lên)
-- Bản import an toàn cho database mới; không xóa database cũ.
-- KHÔNG chạy nếu 9 bảng đã tồn tại. Sau import: php artisan migrate.
-- =====================================================

CREATE DATABASE IF NOT EXISTS thi_trac_nghiem
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE thi_trac_nghiem;

-- =====================================================
-- PHẦN 1: CÁC BẢNG
-- =====================================================

-- 1. NGUOI_DUNG
CREATE TABLE nguoi_dung (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  ho_ten     VARCHAR(100) NOT NULL,
  email      VARCHAR(100) NOT NULL UNIQUE,
  mat_khau   VARCHAR(255) NOT NULL COMMENT 'Lưu mật khẩu đã băm (hash), không lưu mật khẩu thô',
  vai_tro    ENUM('admin','giao_vien','sinh_vien') NOT NULL DEFAULT 'sinh_vien',
  trang_thai ENUM('hoat_dong','khoa') NOT NULL DEFAULT 'hoat_dong'
) ENGINE=InnoDB;

-- 2. MON_HOC
CREATE TABLE mon_hoc (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  ten_mon VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 3. CHU_DE (1 môn học - N chủ đề)
CREATE TABLE chu_de (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  mon_hoc_id INT NOT NULL,
  ten_chu_de VARCHAR(150) NOT NULL,
  CONSTRAINT fk_chu_de_mon_hoc FOREIGN KEY (mon_hoc_id)
    REFERENCES mon_hoc(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 4. DE_THI (1 chủ đề - N đề thi)
CREATE TABLE de_thi (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  chu_de_id      INT NOT NULL,
  tieu_de        VARCHAR(200) NOT NULL,
  thoi_gian_phut INT NOT NULL DEFAULT 45,
  trang_thai     ENUM('nhap','cong_khai','dong') NOT NULL DEFAULT 'nhap',
  CONSTRAINT fk_de_thi_chu_de FOREIGN KEY (chu_de_id)
    REFERENCES chu_de(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 5. CAU_HOI (1 chủ đề - N câu hỏi)
CREATE TABLE cau_hoi (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  chu_de_id INT NOT NULL,
  noi_dung  TEXT NOT NULL,
  muc_do    ENUM('de','trung_binh','kho') NOT NULL DEFAULT 'trung_binh',
  CONSTRAINT fk_cau_hoi_chu_de FOREIGN KEY (chu_de_id)
    REFERENCES chu_de(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 6. DAP_AN (1 câu hỏi - N đáp án)
CREATE TABLE dap_an (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  cau_hoi_id     INT NOT NULL,
  noi_dung       TEXT NOT NULL,
  la_dap_an_dung TINYINT(1) NOT NULL DEFAULT 0,
  CONSTRAINT fk_dap_an_cau_hoi FOREIGN KEY (cau_hoi_id)
    REFERENCES cau_hoi(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 7. DE_THI_CAU_HOI (bảng trung gian N-N giữa de_thi và cau_hoi)
CREATE TABLE de_thi_cau_hoi (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  de_thi_id  INT NOT NULL,
  cau_hoi_id INT NOT NULL,
  diem       DECIMAL(5,2) NOT NULL DEFAULT 1.00,
  thu_tu     INT NOT NULL DEFAULT 1,
  UNIQUE KEY uq_de_thi_cau_hoi (de_thi_id, cau_hoi_id),
  CONSTRAINT fk_dtch_de_thi FOREIGN KEY (de_thi_id)
    REFERENCES de_thi(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_dtch_cau_hoi FOREIGN KEY (cau_hoi_id)
    REFERENCES cau_hoi(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 8. LUOT_THI (có thêm các cột xử lý rớt mạng)
CREATE TABLE luot_thi (
  id                  INT AUTO_INCREMENT PRIMARY KEY,
  nguoi_dung_id       INT NOT NULL,
  de_thi_id           INT NOT NULL,
  bat_dau_luc         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  nop_bai_luc         DATETIME NULL,
  tong_diem           DECIMAL(5,2) NULL,
  trang_thai          ENUM('dang_lam','da_nop','het_gio') NOT NULL DEFAULT 'dang_lam',
  -- Các cột mới:
  han_nop_luc         DATETIME NULL COMMENT 'Hạn nộp = bắt đầu + thời gian làm bài (trigger tự tính)',
  hoat_dong_cuoi_luc  DATETIME NULL COMMENT 'Lần cuối server nhận tín hiệu từ thí sinh (heartbeat)',
  gia_han_phut        INT NOT NULL DEFAULT 0 COMMENT 'Số phút giáo viên cộng thêm khi có sự cố',
  so_lan_mat_ket_noi  INT NOT NULL DEFAULT 0 COMMENT 'Đếm số lần thí sinh vào lại bài',
  CONSTRAINT fk_luot_thi_nguoi_dung FOREIGN KEY (nguoi_dung_id)
    REFERENCES nguoi_dung(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_luot_thi_de_thi FOREIGN KEY (de_thi_id)
    REFERENCES de_thi(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 9. CHI_TIET_BAI_LAM (có thêm cột cap_nhat_luc)
CREATE TABLE chi_tiet_bai_lam (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  luot_thi_id   INT NOT NULL,
  cau_hoi_id    INT NOT NULL,
  dap_an_id     INT NULL,
  diem_dat_duoc DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  cap_nhat_luc  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP COMMENT 'Lần lưu đáp án gần nhất (cột mới)',
  UNIQUE KEY uq_luot_thi_cau_hoi (luot_thi_id, cau_hoi_id),
  CONSTRAINT fk_ctbl_luot_thi FOREIGN KEY (luot_thi_id)
    REFERENCES luot_thi(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_ctbl_cau_hoi FOREIGN KEY (cau_hoi_id)
    REFERENCES cau_hoi(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_ctbl_dap_an FOREIGN KEY (dap_an_id)
    REFERENCES dap_an(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Index hỗ trợ truy vấn thường dùng
CREATE INDEX idx_cau_hoi_chu_de   ON cau_hoi(chu_de_id);
CREATE INDEX idx_de_thi_chu_de    ON de_thi(chu_de_id);
CREATE INDEX idx_dap_an_cau_hoi   ON dap_an(cau_hoi_id);
CREATE INDEX idx_luot_thi_nguoi   ON luot_thi(nguoi_dung_id);
CREATE INDEX idx_luot_thi_de      ON luot_thi(de_thi_id);
CREATE INDEX idx_luot_thi_han     ON luot_thi(trang_thai, han_nop_luc);

-- =====================================================
-- PHẦN 2: TRIGGER TÍNH HẠN NỘP
-- =====================================================
DELIMITER $$

-- 2.1 Khi tạo lượt thi: server tự tính giờ bắt đầu và hạn nộp
CREATE TRIGGER trg_luot_thi_truoc_khi_them
BEFORE INSERT ON luot_thi
FOR EACH ROW
BEGIN
  DECLARE v_phut INT;
  SELECT thoi_gian_phut INTO v_phut FROM de_thi WHERE id = NEW.de_thi_id;
  SET NEW.bat_dau_luc        = NOW();
  SET NEW.han_nop_luc        = DATE_ADD(NOW(), INTERVAL IFNULL(v_phut, 45) MINUTE);
  SET NEW.hoat_dong_cuoi_luc = NOW();
END$$

DELIMITER ;

-- Laravel ExamService thay thế các procedure và event của bản gốc.
-- Chạy php artisan migrate để thêm các trường phục vụ website.
