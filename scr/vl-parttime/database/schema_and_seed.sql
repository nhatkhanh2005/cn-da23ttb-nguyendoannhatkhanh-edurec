-- =============================================================================
-- HỆ THỐNG HỖ TRỢ TÌM KIẾM VIỆC LÀM PART-TIME TẠI TỈNH VĨNH LONG (MỚI)
-- Cập nhật theo mô hình chính quyền địa phương 2 cấp (bỏ cấp huyện)
-- Nghị quyết số 202/2025/QH15 & Nghị quyết số 1687/NQ-UBTVQH15 (hiệu lực 01/07/2025)
-- Hợp nhất 3 tỉnh Vĩnh Long + Bến Tre + Trà Vinh thành Tỉnh Vĩnh Long mới
-- Database: MySQL / MariaDB (XAMPP) - UTF8MB4
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `vl_parttime`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `vl_parttime`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `job_comments`;
DROP TABLE IF EXISTS `job_reports`;
DROP TABLE IF EXISTS `saved_jobs`;
DROP TABLE IF EXISTS `applications`;
DROP TABLE IF EXISTS `job_shifts`;
DROP TABLE IF EXISTS `jobs`;
DROP TABLE IF EXISTS `employer_profiles`;
DROP TABLE IF EXISTS `candidate_profiles`;
DROP TABLE IF EXISTS `fraud_keywords`;
DROP TABLE IF EXISTS `shifts`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `wards`;
DROP TABLE IF EXISTS `districts`;
DROP TABLE IF EXISTS `users`;

-- 1. Bảng người dùng (Ứng viên, Nhà tuyển dụng, Quản trị viên)
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `phone` VARCHAR(20) NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('candidate', 'employer', 'admin') NOT NULL DEFAULT 'candidate',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_users_role` (`role`),
  INDEX `idx_users_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Bảng Khu vực địa lý thuộc Tỉnh Vĩnh Long mới (phân vùng hỗ trợ lọc theo vị trí)
CREATE TABLE `districts` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(120) NOT NULL UNIQUE,
  `type` VARCHAR(60) NOT NULL DEFAULT 'Khu vực'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Bảng Phường / Xã mới của Tỉnh Vĩnh Long (mô hình chính quyền 2 cấp, không còn cấp huyện)
CREATE TABLE `wards` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `district_id` INT NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  CONSTRAINT `fk_wards_district` FOREIGN KEY (`district_id`) REFERENCES `districts`(`id`) ON DELETE CASCADE,
  INDEX `idx_wards_district` (`district_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Bảng Ngành nghề việc làm part-time
CREATE TABLE `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL UNIQUE,
  `icon` VARCHAR(50) NOT NULL DEFAULT 'briefcase',
  `description` VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Bảng Ca làm việc linh hoạt
CREATE TABLE `shifts` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(30) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL,
  `time_range` VARCHAR(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Bảng Hồ sơ CV Sinh viên / Ứng viên
CREATE TABLE `candidate_profiles` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `school_name` VARCHAR(150) NULL,
  `major` VARCHAR(120) NULL,
  `academic_year` VARCHAR(50) NULL,
  `district_id` INT NULL,
  `ward_id` INT NULL,
  `address` VARCHAR(255) NULL,
  `skills` TEXT NULL,
  `experience` TEXT NULL,
  `bio` TEXT NULL,
  `available_days` VARCHAR(120) NULL,
  `available_shift_ids` VARCHAR(100) NULL,
  `cv_file_path` VARCHAR(255) NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_cand_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cand_district` FOREIGN KEY (`district_id`) REFERENCES `districts`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cand_ward` FOREIGN KEY (`ward_id`) REFERENCES `wards`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Bảng Hồ sơ Nhà tuyển dụng / Cơ sở kinh doanh
CREATE TABLE `employer_profiles` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `company_name` VARCHAR(180) NOT NULL,
  `business_type` VARCHAR(100) NULL,
  `tax_or_license_code` VARCHAR(60) NULL,
  `district_id` INT NULL,
  `ward_id` INT NULL,
  `address` VARCHAR(255) NULL,
  `latitude` DECIMAL(10, 7) NULL,
  `longitude` DECIMAL(10, 7) NULL,
  `website` VARCHAR(255) NULL,
  `description` TEXT NULL,
  `verification_status` ENUM('unverified', 'pending', 'verified', 'rejected') NOT NULL DEFAULT 'unverified',
  `verification_note` VARCHAR(255) NULL,
  `verified_at` DATETIME NULL,
  `verified_by` INT NULL,
  CONSTRAINT `fk_emp_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_emp_district` FOREIGN KEY (`district_id`) REFERENCES `districts`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_emp_ward` FOREIGN KEY (`ward_id`) REFERENCES `wards`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_emp_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Bảng Tin tuyển dụng Part-time
CREATE TABLE `jobs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `employer_id` INT NOT NULL,
  `category_id` INT NOT NULL,
  `district_id` INT NOT NULL,
  `ward_id` INT NULL,
  `title` VARCHAR(200) NOT NULL,
  `work_address` VARCHAR(255) NOT NULL,
  `latitude` DECIMAL(10, 7) NULL,
  `longitude` DECIMAL(10, 7) NULL,
  `salary_min` INT NOT NULL DEFAULT 0,
  `salary_max` INT NOT NULL DEFAULT 0,
  `salary_unit` ENUM('hour', 'shift', 'month') NOT NULL DEFAULT 'hour',
  `positions_count` INT NOT NULL DEFAULT 1,
  `work_days` VARCHAR(120) NOT NULL DEFAULT 'T2,T3,T4,T5,T6,T7,CN',
  `shift_note` VARCHAR(200) NULL,
  `description` TEXT NOT NULL,
  `requirements` TEXT NULL,
  `benefits` TEXT NULL,
  `deadline` DATE NULL,
  `status` ENUM('pending', 'approved', 'rejected', 'closed') NOT NULL DEFAULT 'pending',
  `fraud_flag` TINYINT(1) NOT NULL DEFAULT 0,
  `fraud_keywords_matched` VARCHAR(255) NULL,
  `moderation_note` VARCHAR(255) NULL,
  `moderated_by` INT NULL,
  `moderated_at` DATETIME NULL,
  `views_count` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_jobs_employer` FOREIGN KEY (`employer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_jobs_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`),
  CONSTRAINT `fk_jobs_district` FOREIGN KEY (`district_id`) REFERENCES `districts`(`id`),
  CONSTRAINT `fk_jobs_ward` FOREIGN KEY (`ward_id`) REFERENCES `wards`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_jobs_moderator` FOREIGN KEY (`moderated_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_jobs_status` (`status`),
  INDEX `idx_jobs_district` (`district_id`),
  INDEX `idx_jobs_category` (`category_id`),
  INDEX `idx_jobs_fraud` (`fraud_flag`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Bảng trung gian Tin tuyển dụng - Ca làm việc (N-N)
CREATE TABLE `job_shifts` (
  `job_id` INT NOT NULL,
  `shift_id` INT NOT NULL,
  PRIMARY KEY (`job_id`, `shift_id`),
  CONSTRAINT `fk_js_job` FOREIGN KEY (`job_id`) REFERENCES `jobs`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_js_shift` FOREIGN KEY (`shift_id`) REFERENCES `shifts`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Bảng Hồ sơ ứng tuyển
CREATE TABLE `applications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `job_id` INT NOT NULL,
  `candidate_id` INT NOT NULL,
  `cover_letter` TEXT NULL,
  `cv_file_path` VARCHAR(255) NULL,
  `status` ENUM('pending', 'viewed', 'interview', 'accepted', 'rejected') NOT NULL DEFAULT 'pending',
  `employer_note` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_job_candidate` (`job_id`, `candidate_id`),
  CONSTRAINT `fk_app_job` FOREIGN KEY (`job_id`) REFERENCES `jobs`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_app_candidate` FOREIGN KEY (`candidate_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Bảng Việc làm đã lưu
CREATE TABLE `saved_jobs` (
  `candidate_id` INT NOT NULL,
  `job_id` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`candidate_id`, `job_id`),
  CONSTRAINT `fk_saved_candidate` FOREIGN KEY (`candidate_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_saved_job` FOREIGN KEY (`job_id`) REFERENCES `jobs`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Bảng Báo cáo tin lừa đảo / vi phạm
CREATE TABLE `job_reports` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `job_id` INT NOT NULL,
  `reporter_id` INT NOT NULL,
  `reason` VARCHAR(150) NOT NULL,
  `details` TEXT NULL,
  `status` ENUM('open', 'resolved', 'dismissed') NOT NULL DEFAULT 'open',
  `admin_note` VARCHAR(255) NULL,
  `resolved_by` INT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `resolved_at` DATETIME NULL,
  CONSTRAINT `fk_rep_job` FOREIGN KEY (`job_id`) REFERENCES `jobs`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rep_user` FOREIGN KEY (`reporter_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rep_admin` FOREIGN KEY (`resolved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Bảng Từ điển từ khóa cảnh báo lừa đảo
CREATE TABLE `fraud_keywords` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `keyword` VARCHAR(100) NOT NULL UNIQUE,
  `severity` ENUM('medium', 'high') NOT NULL DEFAULT 'high',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Bảng Bình luận & Hỏi đáp trên tin tuyển dụng
CREATE TABLE `job_comments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `job_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `rating` TINYINT NULL,
  `content` TEXT NOT NULL,
  `fraud_flag` TINYINT(1) NOT NULL DEFAULT 0,
  `fraud_keywords_matched` VARCHAR(255) NULL,
  `is_hidden` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_jc_job` FOREIGN KEY (`job_id`) REFERENCES `jobs`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_jc_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_jc_job` (`job_id`),
  INDEX `idx_jc_hidden` (`is_hidden`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =============================================================================
-- ĐỊA BÀN HÀNH CHÍNH TỈNH VĨNH LONG MỚI (HỢP NHẤT VĨNH LONG + BẾN TRE + TRÀ VINH)
-- Chính quyền địa phương 2 cấp (không còn cấp huyện) - NQ 1687/NQ-UBTVQH15
-- =============================================================================

INSERT INTO `districts` (`id`, `name`, `type`) VALUES
(1, 'Khu vực Vĩnh Long (Trung tâm)', 'Trung tâm tỉnh lỵ'),
(2, 'Khu vực Bến Tre (Vĩnh Long mới)', 'Vùng hợp nhất'),
(3, 'Khu vực Trà Vinh (Vĩnh Long mới)', 'Vùng hợp nhất');

INSERT INTO `wards` (`id`, `district_id`, `name`) VALUES
-- 1. Khu vực Vĩnh Long trung tâm: 8 Phường mới + 27 Xã mới (đủ 35 đơn vị)
(1, 1, 'Phường Long Châu'),
(2, 1, 'Phường Phước Hậu'),
(3, 1, 'Phường Tân Hạnh'),
(4, 1, 'Phường Tân Ngãi'),
(5, 1, 'Phường Thanh Đức'),
(6, 1, 'Phường Bình Minh'),
(7, 1, 'Phường Cái Vồn'),
(8, 1, 'Phường Đông Thành'),
(9, 1, 'Xã An Bình'),
(10, 1, 'Xã Long Hồ'),
(11, 1, 'Xã Phú Quới'),
(12, 1, 'Xã Cái Nhum'),
(13, 1, 'Xã Tân Long Hội'),
(14, 1, 'Xã Nhơn Phú'),
(15, 1, 'Xã Bình Phước'),
(16, 1, 'Xã Quới Thiện'),
(17, 1, 'Xã Trung Thành'),
(18, 1, 'Xã Trung Ngãi'),
(19, 1, 'Xã Quới An'),
(20, 1, 'Xã Trung Hiệp'),
(21, 1, 'Xã Hiếu Phụng'),
(22, 1, 'Xã Hiếu Thành'),
(23, 1, 'Xã Lục Sỹ Thành'),
(24, 1, 'Xã Trà Ôn'),
(25, 1, 'Xã Trà Côn'),
(26, 1, 'Xã Vĩnh Xuân'),
(27, 1, 'Xã Hòa Bình'),
(28, 1, 'Xã Hòa Hiệp'),
(29, 1, 'Xã Tam Bình'),
(30, 1, 'Xã Ngãi Tứ'),
(31, 1, 'Xã Song Phú'),
(32, 1, 'Xã Hậu Lộc'),
(33, 1, 'Xã Tân Quới'),
(34, 1, 'Xã Tân Lược'),
(35, 1, 'Xã Mỹ Thuận'),

-- 2. Khu vực Bến Tre (thuộc Tỉnh Vĩnh Long mới): 5 Phường mới + các Xã mới
(36, 2, 'Phường An Hội'),
(37, 2, 'Phường Bến Tre'),
(38, 2, 'Phường Phú Khương'),
(39, 2, 'Phường Phú Tân'),
(40, 2, 'Phường Sơn Đông'),
(41, 2, 'Xã Ba Tri'),
(42, 2, 'Xã Bình Đại'),
(43, 2, 'Xã Giồng Trôm'),
(44, 2, 'Xã Thạnh Phú'),
(45, 2, 'Xã Mỏ Cày'),
(46, 2, 'Xã Chợ Lách'),
(47, 2, 'Xã Phú Túc'),
(48, 2, 'Xã Giao Long'),
(49, 2, 'Xã Tiên Thủy'),
(50, 2, 'Xã Tân Phú'),
(51, 2, 'Xã Phú Phụng'),
(52, 2, 'Xã Vĩnh Thành'),
(53, 2, 'Xã Hưng Khánh Trung'),
(54, 2, 'Xã Phước Mỹ Trung'),
(55, 2, 'Xã Tân Thành Bình'),
(56, 2, 'Xã Nhuận Phú Tân'),
(57, 2, 'Xã Lương Phú'),
(58, 2, 'Xã Tân Hào'),
(59, 2, 'Xã Phú Thuận'),
(60, 2, 'Xã An Qui'),

-- 3. Khu vực Trà Vinh (thuộc Tỉnh Vĩnh Long mới): 6 Phường mới + các Xã mới
(61, 3, 'Phường Trà Vinh'),
(62, 3, 'Phường Long Đức'),
(63, 3, 'Phường Nguyệt Hóa'),
(64, 3, 'Phường Hòa Thuận'),
(65, 3, 'Phường Duyên Hải'),
(66, 3, 'Phường Trường Long Hòa'),
(67, 3, 'Xã Long Hữu'),
(68, 3, 'Xã An Trường'),
(69, 3, 'Xã Tân An'),
(70, 3, 'Xã Nhị Long'),
(71, 3, 'Xã Bình Phú'),
(72, 3, 'Xã Châu Thành'),
(73, 3, 'Xã Song Lộc'),
(74, 3, 'Xã Hưng Mỹ'),
(75, 3, 'Xã Cầu Kè'),
(76, 3, 'Xã Phong Thạnh'),
(77, 3, 'Xã An Phú Tân'),
(78, 3, 'Xã Tam Ngãi'),
(79, 3, 'Xã Tiểu Cần'),
(80, 3, 'Xã Tân Hòa'),
(81, 3, 'Xã Hùng Hòa'),
(82, 3, 'Xã Tập Ngãi'),
(83, 3, 'Xã Cầu Ngang'),
(84, 3, 'Xã Mỹ Long'),
(85, 3, 'Xã Vinh Kim'),
(86, 3, 'Xã Nhị Trường'),
(87, 3, 'Xã Hiệp Mỹ'),
(88, 3, 'Xã Trà Cú'),
(89, 3, 'Xã Đại An'),
(90, 3, 'Xã Lưu Nghiệp Anh'),
(91, 3, 'Xã Hàm Giang'),
(92, 3, 'Xã Long Hiệp'),
(93, 3, 'Xã Tập Sơn'),
(94, 3, 'Xã Long Thành'),
(95, 3, 'Xã Đôn Châu'),
(96, 3, 'Xã Ngũ Lạc'),
(97, 3, 'Xã Long Hòa'),
(98, 3, 'Xã Đông Hải'),
(99, 3, 'Xã Long Vĩnh'),
(100, 3, 'Xã Hòa Minh');

INSERT INTO `categories` (`id`, `name`, `icon`, `description`) VALUES
(1, 'F&B / Cà phê - Trà sữa', 'coffee', 'Phục vụ, pha chế, thu ngân tại quán cà phê, trà sữa, nhà hàng'),
(2, 'Bán hàng / Siêu thị mini', 'shopping-bag', 'Nhân viên bán hàng, kiểm kho, thu ngân cửa hàng tiện lợi, shop thời trang'),
(3, 'Gia sư / Trợ giảng', 'book-open', 'Gia sư tại nhà, trợ giảng trung tâm ngoại ngữ, tin học tại Vĩnh Long'),
(4, 'Giao hàng / Kho vận', 'truck', 'Giao hàng nội ô, đóng gói đơn hàng, phụ kho siêu thị'),
(5, 'Văn phòng / Nhập liệu', 'laptop', 'Trực fanpage, nhập liệu bán thời gian, hỗ trợ hành chính'),
(6, 'Sự kiện / PG - PB', 'sparkles', 'Cộng tác viên sự kiện, lễ tân, phát sampling, hỗ trợ hội chợ'),
(7, 'Thiết kế / Content / Media', 'palette', 'Chụp ảnh, quay dựng TikTok, viết bài fanpage, thiết kế Canva');

INSERT INTO `shifts` (`id`, `code`, `name`, `time_range`) VALUES
(1, 'morning', 'Ca sáng', '06:00 - 12:00'),
(2, 'afternoon', 'Ca chiều', '12:00 - 18:00'),
(3, 'evening', 'Ca tối', '18:00 - 22:00'),
(4, 'night', 'Ca khuya', '22:00 - 06:00'),
(5, 'weekend', 'Cuối tuần (T7 - CN)', 'Theo ca T7 & Chủ nhật'),
(6, 'flexible', 'Linh hoạt theo lịch học', 'Tự đăng ký theo tuần');

INSERT INTO `fraud_keywords` (`keyword`, `severity`) VALUES
('đặt cọc', 'high'),
('đóng phí', 'high'),
('thu phí', 'high'),
('chuyển khoản trước', 'high'),
('việc nhẹ lương cao', 'high'),
('đa cấp', 'high'),
('nạp tiền', 'high'),
('mua đồng phục trước', 'medium'),
('giữ giấy tờ gốc', 'medium'),
('hoa hồng cao bất thường', 'medium');

-- =============================================================================
-- TÀI KHOẢN MẪU (Mật khẩu demo chuẩn cho mọi tài khoản: password)
-- =============================================================================
INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password_hash`, `role`, `is_active`) VALUES
(1, 'Quản trị viên Hệ thống', 'admin@vlparttime.vn', '02703888999', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1),
(2, 'Trần Minh Tuấn (The River Coffee)', 'tuyendung.river@vlparttime.vn', '0939112233', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employer', 1),
(3, 'Lê Thị Hồng Nhung (Cửa hàng Cửu Long)', 'hr.phuongnam@vlparttime.vn', '0918445566', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employer', 1),
(4, 'Phạm Quốc Bảo (Trung tâm Anh ngữ Á Châu)', 'english.achau@vlparttime.vn', '0907778899', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employer', 1),
(5, 'Nguyễn Minh Anh', 'minhanh.sv@vlparttime.vn', '0399123456', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'candidate', 1),
(6, 'Trần Thị Mỹ Duyên', 'duyen.sv@vlparttime.vn', '0388123456', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'candidate', 1);

INSERT INTO `employer_profiles` (`user_id`, `company_name`, `business_type`, `tax_or_license_code`, `district_id`, `ward_id`, `address`, `latitude`, `longitude`, `website`, `description`, `verification_status`, `verification_note`, `verified_at`, `verified_by`) VALUES
(2, 'The River Coffee & Tea Vĩnh Long', 'Quán cà phê / Trà sữa', '1501123456', 1, 2, '72 Phạm Thái Bường, Phường Phước Hậu, Tỉnh Vĩnh Long', 10.2476000, 105.9685000, 'https://fb.com/therivercoffeevl', 'Chuỗi cà phê sinh viên tại trung tâm Tỉnh Vĩnh Long, môi trường thân thiện, linh hoạt xoay ca theo lịch thi của sinh viên.', 'verified', 'Đã đối chiếu GPKD hộ kinh doanh hợp lệ tại Phường Phước Hậu.', NOW(), 1),
(3, 'Cửa hàng Tiện lợi & Văn phòng phẩm Cửu Long', 'Bán lẻ / Siêu thị mini', '1500987654', 1, 1, '118 Nguyễn Huệ, Phường Long Châu, Tỉnh Vĩnh Long', 10.2528000, 105.9722000, '', 'Chuyên cung cấp văn phòng phẩm, sách và đồ dùng học tập cho học sinh - sinh viên khu vực trung tâm tỉnh lỵ Vĩnh Long.', 'verified', 'Đã xác minh địa điểm kinh doanh thực tế.', NOW(), 1),
(4, 'Trung tâm Ngoại ngữ & Tin học Á Châu VL', 'Giáo dục / Đào tạo', '1501456789', 1, 5, 'Quốc lộ 1A, Phường Thanh Đức, Tỉnh Vĩnh Long', 10.2415000, 105.9840000, '', 'Trung tâm đào tạo tiếng Anh giao tiếp và luyện thi chứng chỉ cho sinh viên ĐH SPKT Vĩnh Long, ĐH Xây dựng Miền Tây và ĐH Trà Vinh.', 'pending', 'Đang chờ Admin kiểm tra giấy phép hoạt động.', NULL, NULL);

INSERT INTO `candidate_profiles` (`user_id`, `school_name`, `major`, `academic_year`, `district_id`, `ward_id`, `address`, `skills`, `experience`, `bio`, `available_days`, `available_shift_ids`) VALUES
(5, 'Trường ĐH Sư phạm Kỹ thuật Vĩnh Long (VLUTE)', 'Công nghệ thông tin', 'Năm 3', 1, 1, 'Đường Nguyễn Huệ, Phường Long Châu, Tỉnh Vĩnh Long', 'Tin học văn phòng, Thiết kế Canva, Giao tiếp tốt, Hỗ trợ trực fanpage', 'Từng làm cộng tác viên sự kiện nhập học và phục vụ quán trà sữa 6 tháng.', 'Sinh viên năm 3 năng động, tìm việc bán thời gian ca chiều/tối hoặc cuối tuần để tích lũy kinh nghiệm.', 'T2,T4,T6,T7,CN', '2,3,5,6'),
(6, 'Trường ĐH Xây dựng Miền Tây (MTU)', 'Kế toán doanh nghiệp', 'Năm 2', 1, 3, 'Phường Tân Hạnh, Tỉnh Vĩnh Long', 'Excel cơ bản, Thu ngân POS, Cẩn thận, Trung thực', 'Đã làm thu ngân cửa hàng tiện lợi dịp hè.', 'Mong muốn tìm công việc thu ngân hoặc bán hàng gần khu vực Phường Tân Hạnh - Phường Long Châu.', 'T3,T5,T7,CN', '1,3,5');

-- =============================================================================
-- TIN TUYỂN DỤNG MẪU TRÊN ĐỊA BÀN TỈNH VĨNH LONG MỚI
-- =============================================================================
INSERT INTO `jobs` (`id`, `employer_id`, `category_id`, `district_id`, `ward_id`, `title`, `work_address`, `latitude`, `longitude`, `salary_min`, `salary_max`, `salary_unit`, `positions_count`, `work_days`, `shift_note`, `description`, `requirements`, `benefits`, `deadline`, `status`, `fraud_flag`, `fraud_keywords_matched`, `moderation_note`, `moderated_by`, `moderated_at`, `views_count`) VALUES
(1, 2, 1, 1, 2, 'Nhân viên Pha chế & Phục vụ Part-time (Xoay ca linh hoạt)', '72 Phạm Thái Bường, Phường Phước Hậu, Tỉnh Vĩnh Long', 10.2476000, 105.9685000, 22000, 26000, 'hour', 4, 'T2,T3,T4,T5,T6,T7,CN', 'Đăng ký tối thiểu 4 ca/tuần, hỗ trợ đổi ca khi thi cử', 'Pha chế đồ uống theo công thức chuẩn của quán, order tại quầy, giữ vệ sinh khu vực làm việc và phục vụ khách hàng thân thiện.', 'Sinh viên đang học tại các trường ĐH/CĐ trên địa bàn Tỉnh Vĩnh Long. Không yêu cầu kinh nghiệm, sẽ được đào tạo miễn phí 3 ngày.', 'Lương 22.000đ - 26.000đ/giờ + Thưởng doanh thu cuối tháng + Hỗ trợ 1 phần nước mỗi ca.', DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'approved', 0, NULL, 'Tin hợp lệ, thông tin rõ ràng.', 1, NOW(), 142),
(2, 3, 2, 1, 1, 'Nhân viên Thu ngân & Sắp xếp sách Ca Tối', '118 Nguyễn Huệ, Phường Long Châu, Tỉnh Vĩnh Long', 10.2528000, 105.9722000, 23000, 25000, 'hour', 2, 'T2,T3,T4,T5,T6,T7', 'Ưu tiên sinh viên rảnh cố định 18:00 - 22:00', 'Đứng quầy thu ngân bằng máy POS, tư vấn khách tìm sách và văn phòng phẩm, kiểm đếm trưng bày hàng hóa lên kệ.', 'Trung thực, cẩn thận, biết sử dụng máy tính cơ bản. Ưu tiên sinh viên gần trung tâm Phường Long Châu.', 'Lương nhận vào ngày 05 hàng tháng hoặc theo tuần. Môi trường máy lạnh, sạch sẽ.', DATE_ADD(CURDATE(), INTERVAL 25 DAY), 'approved', 0, NULL, 'Đã duyệt.', 1, NOW(), 98),
(3, 4, 3, 1, 5, 'Trợ giảng Tiếng Anh Thiếu nhi (Ca Chiều / Cuối tuần)', 'Quốc lộ 1A, Phường Thanh Đức, Tỉnh Vĩnh Long', 10.2415000, 105.9840000, 35000, 45000, 'hour', 3, 'T4,T6,T7,CN', 'Lớp học 17:30-19:30 hoặc sáng T7-CN', 'Hỗ trợ giáo viên điểm danh, quản lý lớp, kèm phát âm và chấm bài tập cho học viên tiểu học - THCS.', 'Sinh viên có chứng chỉ tiếng Anh B1/IELTS 5.5+ hoặc chuyên ngành Ngôn ngữ Anh, phát âm chuẩn, yêu thích trẻ em.', 'Mức lương hấp dẫn 35k-45k/giờ, cơ hội thực hành giảng dạy và cấp giấy xác nhận thực tập.', DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'approved', 0, NULL, 'Tin rõ ràng, phù hợp sinh viên.', 1, NOW(), 87),
(4, 2, 1, 2, 36, 'Barista & Thu ngân Quán Cà phê Bến Tre (Ca Sáng / Chiều)', 'Đại lộ Đồng Khởi, Phường An Hội, Tỉnh Vĩnh Long', 10.2433000, 106.3756000, 22000, 25000, 'hour', 2, 'T2,T3,T4,T5,T6,T7,CN', 'Linh hoạt theo lịch học sinh viên khu vực Bến Tre', 'Pha chế cà phê, trà trái cây, hỗ trợ khách hàng tại khu vực Phường An Hội (trung tâm khu vực Bến Tre).', 'Nhanh nhẹn, vui vẻ, có thể làm ít nhất 4 buổi/tuần.', 'Lương 22k - 25k/giờ + Phụ cấp gửi xe + Thưởng lễ tết.', DATE_ADD(CURDATE(), INTERVAL 24 DAY), 'approved', 0, NULL, 'Đã kiểm duyệt.', 1, NOW(), 79),
(5, 3, 4, 1, 7, 'Phụ kho & Giao hàng VPP khu vực Phường Cái Vồn', 'Đường Phan Văn Năm, Phường Cái Vồn, Tỉnh Vĩnh Long', 10.0725000, 105.8225000, 160000, 200000, 'shift', 2, 'T2,T4,T6,T7', 'Ca sáng 07:30 - 11:30 hoặc Ca chiều 13:30 - 17:30', 'Đóng gói đơn hàng văn phòng phẩm, hỗ trợ giao các đơn nhẹ quanh khu vực Phường Cái Vồn - Phường Bình Minh bằng xe máy cá nhân.', 'Có xe máy và bằng lái A1, thông thạo đường khu vực Cái Vồn, Bình Minh, Đông Thành.', 'Lương theo ca + Phụ cấp xăng xe 20.000đ/ca.', DATE_ADD(CURDATE(), INTERVAL 22 DAY), 'approved', 0, NULL, 'Đã duyệt.', 1, NOW(), 64),
(6, 2, 7, 3, 61, 'Cộng tác viên Truyền thông & TikTok (Khu vực Trà Vinh)', 'Đường Nguyễn Đáng, Phường Trà Vinh, Tỉnh Vĩnh Long', 9.9347000, 106.3453000, 180000, 220000, 'shift', 2, 'T3,T5,T7,CN', 'Làm việc tại chi nhánh Trà Vinh 2-3 buổi/tuần', 'Quay dựng video ngắn giới thiệu đồ uống, chụp ảnh sản phẩm và trực fanpage cho chi nhánh khu vực Trà Vinh (gần ĐH Trà Vinh).', 'Biết dùng CapCut, Canva cơ bản. Ưu tiên sinh viên ĐH Trà Vinh.', 'Lương 180k - 220k/buổi 4 tiếng + Bao nước uống tại quán.', DATE_ADD(CURDATE(), INTERVAL 18 DAY), 'approved', 0, NULL, 'Đã duyệt.', 1, NOW(), 91),
(7, 4, 6, 1, 2, 'Cộng tác viên Tư vấn & Phát tờ rơi Tuyển sinh (Chờ duyệt)', 'Phường Phước Hậu, Tỉnh Vĩnh Long', 10.2452000, 105.9648000, 30000, 35000, 'hour', 5, 'T7,CN', 'Cuối tuần tại các khu vực cổng trường ĐH/THPT', 'Giới thiệu khóa học tiếng Anh sinh viên, phát tài liệu tư vấn và thu thập thông tin học viên quan tâm.', 'Nhanh nhẹn, giao tiếp tự tin, chịu khó.', 'Lương cứng 30k/giờ + Thưởng theo số lượng học viên đăng ký.', DATE_ADD(CURDATE(), INTERVAL 14 DAY), 'pending', 0, NULL, NULL, NULL, NULL, 12),
(8, 4, 5, 1, 5, 'Tuyển CTV Nhập liệu tại nhà việc nhẹ lương cao (Cần kiểm duyệt)', 'Phường Thanh Đức, Tỉnh Vĩnh Long', 10.2398000, 105.9810000, 50000, 90000, 'hour', 10, 'T2,T3,T4,T5,T6,T7,CN', 'Làm mọi lúc', 'Công việc nhập liệu đơn giản việc nhẹ lương cao tại nhà. Yêu cầu ứng viên đóng phí giữ chân hoặc đặt cọc 200.000đ để nhận tài khoản làm việc.', 'Không cần kinh nghiệm.', 'Hoa hồng cao bất thường mỗi ngày.', DATE_ADD(CURDATE(), INTERVAL 10 DAY), 'pending', 1, 'việc nhẹ lương cao, đóng phí, đặt cọc, hoa hồng cao bất thường', NULL, NULL, NULL, 5);

INSERT INTO `job_shifts` (`job_id`, `shift_id`) VALUES
(1, 1), (1, 2), (1, 3), (1, 6),
(2, 3), (2, 5),
(3, 2), (3, 3), (3, 5),
(4, 1), (4, 2), (4, 6),
(5, 1), (5, 2),
(6, 2), (6, 5), (6, 6),
(7, 5),
(8, 6);

-- Ứng tuyển mẫu
INSERT INTO `applications` (`job_id`, `candidate_id`, `cover_letter`, `status`, `employer_note`) VALUES
(1, 5, 'Em là sinh viên năm 3 ĐH SPKT Vĩnh Long, em rảnh các buổi chiều T2, T4, T6 và cả ngày cuối tuần. Em rất mong được làm việc tại quán ạ.', 'interview', 'Mời bạn 14h thứ 5 đến quán tại Phường Phước Hậu phỏng vấn trực tiếp nhé.'),
(2, 6, 'Em học Kế toán năm 2 ở ĐH Xây dựng Miền Tây, từng làm thu ngân POS nên có thể làm ca tối cố định ạ.', 'viewed', 'Đã xem hồ sơ, sẽ liên hệ sắp xếp lịch thử việc.'),
(6, 5, 'Em biết dùng Canva và CapCut, có thể hỗ trợ quay dựng video ngắn.', 'pending', NULL);

-- Lưu việc làm mẫu
INSERT INTO `saved_jobs` (`candidate_id`, `job_id`) VALUES
(5, 1), (5, 3), (6, 2);

-- Báo cáo vi phạm mẫu
INSERT INTO `job_reports` (`job_id`, `reporter_id`, `reason`, `details`, `status`) VALUES
(8, 5, 'Yêu cầu đóng phí / đặt cọc trước khi nhận việc', 'Tin đăng có dấu hiệu lừa đảo sinh viên vì yêu cầu đặt cọc 200.000đ để nhận tài khoản nhập liệu.', 'open');

-- Bình luận & hỏi đáp mẫu
INSERT INTO `job_comments` (`job_id`, `user_id`, `rating`, `content`, `fraud_flag`, `fraud_keywords_matched`, `is_hidden`) VALUES
(1, 5, 5, 'Quán có cho đăng ký ca chiều T2-T4-T6 cố định theo lịch học không ạ?', 0, NULL, 0),
(1, 2, NULL, 'Có bạn nhé, quán hỗ trợ sắp ca linh hoạt theo thời khóa biểu và đổi ca mùa thi.', 0, NULL, 0),
(2, 6, 4, 'Môi trường làm việc sạch sẽ, gần khu trung tâm nên đi lại rất tiện.', 0, NULL, 0);
