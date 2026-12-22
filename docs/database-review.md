# Đối chiếu CSDL v2 của đề tài

Nguồn: thi_trac_nghiem_erd_v2.sql của Nguyễn Anh Tuấn, không chứa bản ghi cá nhân hoặc dữ liệu seed. Chín bảng nghiệp vụ đều được giữ nguyên tên và ý nghĩa.

| Bảng | Đánh giá và chỉnh sửa khi chạy website |
|---|---|
| nguoi_dung | Email UNIQUE, mật khẩu băm; giữ admin, giao_vien, sinh_vien và hoat_dong/khoa. Thêm remember_token chuẩn Laravel. |
| mon_hoc | Giữ ten_mon, không dùng ten_mon_hoc. |
| chu_de | FK môn học; app ngăn xóa môn/chủ đề đang được sử dụng. |
| cau_hoi | Giữ đúng mức độ de/trung_binh/kho. |
| dap_an | Mỗi câu 4 phương án, chỉ một đúng; kiểm tra phía server. |
| de_thi | Giữ nhap/cong_khai/dong, thoi_gian_phut. Thêm huong_dan và hien_dap_an để hỗ trợ mục tiêu báo cáo. |
| de_thi_cau_hoi | UNIQUE(de_thi_id,cau_hoi_id), điểm DECIMAL(5,2). |
| luot_thi | Giữ dang_lam/da_nop/het_gio, han_nop_luc, hoat_dong_cuoi_luc, gia_han_phut, so_lan_mat_ket_noi. |
| chi_tiet_bai_lam | UNIQUE(luot_thi_id,cau_hoi_id), cap_nhat_luc, đáp án nullable. Thêm phien_ban, client_token cho gửi lại khi mất phản hồi và ngăn ghi đè từ tab khác. |

## Những điểm cần lưu ý trong SQL gửi ban đầu

- Script gốc DROP DATABASE sẽ hủy toàn bộ dữ liệu. Bản schema_v2.sql không DROP, chỉ dùng để tạo database mới.
- Các FK ON DELETE CASCADE từ người dùng/đề thi sang lượt thi sẽ làm mất lịch sử khi xóa; bản tạo mới đổi thành RESTRICT (môn học cũng dùng RESTRICT). Với CSDL đã nhập, migration không tự thay đổi ràng buộc hiện có; controller không cho xóa người dùng hoặc đề thi đã có lịch sử.
- Dap_an phải thuộc cau_hoi được chọn; hai FK riêng không đủ đảm bảo. Laravel kiểm tra quan hệ này trong ExamService.
- Tổng điểm tối đa của DECIMAL(5,2) là 999.99. App kiểm tra trước khi lưu/mở đề.
- Trigger v2 tính han_nop_luc theo thời gian máy chủ. Laravel dùng UTC cho connection và Carbon; gia hạn được cộng một lần vào hạn gốc. Trên DB mới, migration tạo trigger MySQL giống cơ chế v2.
- Các stored procedure gốc không khóa đồng thời lưu/chấm điểm. App không gọi chúng; dịch vụ Laravel xử lý tương đương với transaction và lockForUpdate. Event gốc phải tắt nếu đã import; scheduler Laravel chạy mỗi phút. Không bật lại event cũ hoặc gọi thủ tục cũ từ Frontend.
- Chỉ số so_lan_mat_ket_noi ghi nhận lần trình duyệt gửi yêu cầu kết nối lại, không đo chính xác số lần mất mạng. Refresh tiếp tục cùng lượt, không reset hạn.
- Hệ thống không đóng băng thông tin theo phiên bản đề; thay vào đó chặn sửa câu đã được sử dụng và đề có lượt thi. Thao tác SQL trực tiếp bên ngoài Laravel có thể phá vỡ ràng buộc nghiệp vụ, không thực hiện khi đang thi.

## Quyết định triển khai

Giáo viên có quyền quản lý ngân hàng, đề và lượt thi chung vì sơ đồ không có trường giáo viên sở hữu đề. Chỉ admin được đổi quyền tài khoản. Đề đã từng sử dụng có thể đóng/công khai, không thay đổi câu hỏi, thời gian gốc, đáp án đúng và thang điểm. Nếu cần sửa, tạo đề/câu hỏi mới. Thời gian gia hạn được cộng tối đa 180 phút (mỗi yêu cầu tối đa 120 phút), không tự động tặng thời gian khi mất mạng để tránh gian lận.

Các kết quả chưa đồng bộ sau hạn thi không được nhận. Giao diện có cảnh báo. Khi truyền mạng lỗi, bộ nhớ trình duyệt có thể lưu câu trả lời tạm, nếu người dùng không tắt/xóa dữ liệu trình duyệt. Tác vụ scheduler và heartbeat chốt bài dựa trên giờ máy chủ.

## Các bảng kiểm thử

Run `composer test` trên SQLite memory và workflow MySQL smoke test. Kiểm tra thủ công Offline/Online, đóng tab, kết nối lại, gia hạn và hết thời gian trên MySQL trước khi sử dụng thi chính thức.
