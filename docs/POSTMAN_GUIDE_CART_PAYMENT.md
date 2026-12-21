# HƯỚNG DẪN TEST API GIỎ HÀNG & THANH TOÁN (COD, MoMo, OCB, PayPal) BẰNG POSTMAN

> **Base URL:** `http://127.0.0.1:8000/api`  
> **Header chung cho mọi request:**
> - `Accept`: `application/json`
> - `Content-Type`: `application/json` (với các request có Body JSON)
> - `Authorization`: `Bearer <TOKEN>` (với các API cần đăng nhập)

---

## BƯỚC 0: Khởi động Backend & Database

1. Bật **Apache + MySQL** trong XAMPP.
2. Đảm bảo database `shop_quanao` đã được import từ `docs/shop_quanao.sql`.
3. Mở PowerShell tại thư mục `backend` và chạy:
   ```powershell
   cd D:\THLTW_HUNG_KHANH_24B-main\THLTW_HUNG_KHANH_24B-main\backend
   php artisan migrate
   php artisan serve
   ```

---

## BƯỚC 1: Đăng ký hoặc Đăng nhập để lấy Token

### 1.1. Đăng ký tài khoản mới (khuyên dùng nếu DB chưa có user)
- **Method:** `POST`
- **URL:** `http://127.0.0.1:8000/api/auth/register`
- **Body (`raw` → `JSON`):**
  ```json
  {
    "full_name": "Test User",
    "email": "testuser@gmail.com",
    "password": "password",
    "password_confirmation": "password",
    "phone": "0912345678",
    "address": "123 Lê Lợi, Q1, TP.HCM"
  }
  ```

### 1.2. Hoặc Đăng nhập (nếu đã có tài khoản)
- **Method:** `POST`
- **URL:** `http://127.0.0.1:8000/api/auth/login`
- **Body (`raw` → `JSON`):**
  ```json
  {
    "email": "an@gmail.com",
    "password": "password"
  }
  ```
- **Kết quả:** Copy chuỗi `data.token` → dán vào tab **Authorization → Type: Bearer Token** cho các bước sau.

---

## BƯỚC 2: Lưu & Quản lý Giỏ hàng (Cart)

### 2.1. Xem danh sách sản phẩm để lấy `variant_id`
- **Method:** `GET`
- **URL:** `http://127.0.0.1:8000/api/products`
- *(Lấy ID sản phẩm, ví dụ `1`, rồi gọi `GET http://127.0.0.1:8000/api/products/1` để xem các `variants` và lấy `variant_id`, thường từ `1` trở lên.)*

### 2.2. Lưu / Đồng bộ toàn bộ giỏ hàng vào Database (`POST /api/cart/sync`)
- **Method:** `POST`
- **URL:** `http://127.0.0.1:8000/api/cart/sync`
- **Auth:** Bearer Token
- **Body (`raw` → `JSON`):**
  ```json
  {
    "mode": "replace",
    "items": [
      { "variant_id": 1, "quantity": 2 },
      { "variant_id": 2, "quantity": 1 }
    ]
  }
  ```
  - `mode`: `"replace"` (ghi đè giỏ hàng cũ) hoặc `"merge"` (cộng dồn vào giỏ hàng hiện tại).

### 2.3. Các API giỏ hàng khác
- **Xem giỏ hàng:** `GET http://127.0.0.1:8000/api/cart` (Bearer Token)
- **Thêm 1 sản phẩm vào giỏ:** `POST http://127.0.0.1:8000/api/cart` (Bearer Token)
  ```json
  {
    "variant_id": 1,
    "quantity": 1
  }
  ```
- **Cập nhật số lượng item:** `PUT http://127.0.0.1:8000/api/cart/{cart_item_id}` (Bearer Token)
  ```json
  {
    "quantity": 3
  }
  ```
- **Xóa 1 item:** `DELETE http://127.0.0.1:8000/api/cart/{cart_item_id}` (Bearer Token)
- **Xóa toàn bộ giỏ hàng:** `DELETE http://127.0.0.1:8000/api/cart` (Bearer Token)

---

## BƯỚC 3: Thanh toán / Đặt hàng (`POST /api/orders/checkout`)

> **Lưu ý:** Giỏ hàng phải có ít nhất 1 sản phẩm trước khi gọi checkout. Nếu đơn hàng >= 500.000đ sẽ được miễn phí ship, dưới 500.000đ phí ship là 30.000đ.

### 3.1. Thanh toán khi nhận hàng (COD)
- **Method:** `POST`
- **URL:** `http://127.0.0.1:8000/api/orders/checkout`
- **Auth:** Bearer Token
- **Body (`raw` → `JSON`):**
  ```json
  {
    "receiver_name": "Nguyễn Văn An",
    "receiver_phone": "0912345678",
    "shipping_address": "123 Lê Lợi, Quận 1, TP. HCM",
    "note": "Giao giờ hành chính",
    "payment_method": "cod",
    "coupon_code": "WELCOME10"
  }
  ```
- **Kết quả:** Đơn hàng được tạo với `payment_method: "cod"`, `payment_status: "unpaid"`, `status: "pending"`.

---

### 3.2. Thanh toán Online bằng MoMo
- **Bước A — Tạo đơn hàng MoMo:**
  - **Method:** `POST`
  - **URL:** `http://127.0.0.1:8000/api/orders/checkout`
  - **Auth:** Bearer Token
  - **Body (`raw` → `JSON`):**
    ```json
    {
      "receiver_name": "Nguyễn Văn An",
      "receiver_phone": "0912345678",
      "shipping_address": "123 Lê Lợi, Quận 1, TP. HCM",
      "payment_method": "momo"
    }
    ```
  - Copy giá trị `data.payment.transaction_code` từ kết quả trả về.

- **Bước B — Giả lập MoMo báo thanh toán thành công (IPN):**
  - **Method:** `POST`
  - **URL:** `http://127.0.0.1:8000/api/payments/momo/ipn`
  - **Body (`raw` → `JSON`):**
    ```json
    {
      "orderId": "DÁN_TRANSACTION_CODE_VÀO_ĐÂY",
      "requestId": "DÁN_TRANSACTION_CODE_VÀO_ĐÂY",
      "resultCode": 0,
      "transId": "2999888777",
      "message": "Successful."
    }
    ```
  - **Kết quả:** `payment_status` chuyển thành `"paid"`, `status` chuyển thành `"confirmed"`.

---

### 3.3. Thanh toán Online bằng OCB (VietQR / Chuyển khoản OCB)
- **Bước A — Tạo đơn hàng OCB:**
  - **Method:** `POST`
  - **URL:** `http://127.0.0.1:8000/api/orders/checkout`
  - **Auth:** Bearer Token
  - **Body (`raw` → `JSON`):**
    ```json
    {
      "receiver_name": "Nguyễn Văn An",
      "receiver_phone": "0912345678",
      "shipping_address": "123 Lê Lợi, Quận 1, TP. HCM",
      "payment_method": "ocb"
    }
    ```
  - Response trả về `data.order.id`, `data.payment.qr_url` (link ảnh VietQR OCB) và `data.payment.bank_info`.

- **Bước B — Xác nhận thanh toán OCB:**
  - **Cách 1 (Xác nhận nhanh trong Sandbox / Admin):**
    - **Method:** `POST`
    - **URL:** `http://127.0.0.1:8000/api/payments/ocb/confirm`
    - **Auth:** Bearer Token
    - **Body (`raw` → `JSON`):**
      ```json
      {
        "order_id": 1
      }
      ```
  - **Cách 2 (Giả lập Webhook Callback từ OCB):**
    - **Method:** `POST`
    - **URL:** `http://127.0.0.1:8000/api/payments/ocb/callback`
    - **Body (`raw` → `JSON`):**
      ```json
      {
        "order_code": "DÁN_ORDER_CODE_VÀO_ĐÂY",
        "status": "paid",
        "gateway_transaction_id": "OCB-TX-123456"
      }
      ```

---

### 3.4. Thanh toán Online bằng PayPal
- **Bước A — Tạo đơn hàng PayPal:**
  - **Method:** `POST`
  - **URL:** `http://127.0.0.1:8000/api/orders/checkout`
  - **Auth:** Bearer Token
  - **Body (`raw` → `JSON`):**
    ```json
    {
      "receiver_name": "Nguyễn Văn An",
      "receiver_phone": "0912345678",
      "shipping_address": "123 Lê Lợi, Quận 1, TP. HCM",
      "payment_method": "paypal"
    }
    ```
  - Copy `data.payment.paypal_order_id` (và có sẵn `data.payment.approve_url`, `data.payment.amount_usd`).

- **Bước B — Capture (xác nhận hoàn tất) thanh toán PayPal:**
  - **Method:** `POST`
  - **URL:** `http://127.0.0.1:8000/api/payments/paypal/capture`
  - **Body (`raw` → `JSON`):**
    ```json
    {
      "paypal_order_id": "DÁN_PAYPAL_ORDER_ID_VÀO_ĐÂY"
    }
    ```
  - **Kết quả:** `payment_status` chuyển thành `"paid"`, `status` chuyển thành `"confirmed"`.

---

## BƯỚC 4: Quản lý Đơn hàng & Kiểm tra Trạng thái Thanh toán

- **Xem danh sách đơn hàng của tôi:** `GET http://127.0.0.1:8000/api/orders` (Bearer Token)
- **Xem chi tiết 1 đơn hàng:** `GET http://127.0.0.1:8000/api/orders/{order_id}` (Bearer Token)
- **Kiểm tra trạng thái thanh toán:** `GET http://127.0.0.1:8000/api/payments/{order_id}/status` (Bearer Token)
- **Thanh toán lại / Đổi phương thức thanh toán:** `POST http://127.0.0.1:8000/api/payments/{order_id}/retry` (Bearer Token)
  ```json
  {
    "payment_method": "momo"
  }
  ```
- **Hủy đơn hàng (khi đang `pending` và chưa thanh toán):** `POST http://127.0.0.1:8000/api/orders/{order_id}/cancel` (Bearer Token)
