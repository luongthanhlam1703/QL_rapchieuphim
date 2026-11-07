# Tai khoan test thanh toan

File nay luu cac thong tin test dung cho moi truong sandbox, khong dung cho thanh toan that.

## VNPay sandbox

- URL thanh toan: `https://sandbox.vnpayment.vn/paymentv2/vpcpay.html`
- Terminal ID dang dung trong `.env`: `UPNXDK2Z`
- Route nhan ket qua nguoi dung quay ve: `/dat-ve/payment-return/vnpay`
- Route IPN: `/dat-ve/payment-ipn/vnpay`

Khong luu `VNPAY_HASH_SECRET` trong file tai lieu. Xem trong `.env` khi can cau hinh local.

## The test thanh cong

Chon phuong thuc:

```text
The noi dia va tai khoan ngan hang
Ngan hang: NCB
```

Thong tin the:

```text
9704198526191432198
NGUYEN VAN A
![alt text](image.png)
123456
```

Ket qua mong doi:

```text
VNPay tra vnp_ResponseCode = 00
Ve duoc cap nhat thanh da_thanh_toan
```

## The test khong du so du

Chon phuong thuc:

```text
The noi dia va tai khoan ngan hang
Ngan hang: NCB
```

Thong tin the:

```text
So the: 9704195798459170488
Ten chu the: NGUYEN VAN A
Ngay phat hanh: 07/15
```

Ket qua mong doi:

```text
VNPay tra vnp_ResponseCode = 51
Ve khong duoc cap nhat thanh da_thanh_toan
```

## Test qua thoi gian thanh toan

Trong `.env`, giam thoi gian het han:

```env
VNPAY_EXPIRE_MINUTES=1
```

Sau do chay:

```bash
php artisan config:clear
```

Tao giao dich VNPay moi, doi qua 1 phut roi moi thanh toan.

Ket qua mong doi:

```text
VNPay tra vnp_ResponseCode = 11
Ve khong duoc cap nhat thanh da_thanh_toan
```

Sau khi test xong, doi lai:

```env
VNPAY_EXPIRE_MINUTES=15
```

va chay:

```bash
php artisan config:clear
```

## Ma loi VNPay hay dung khi demo

```text
00: Giao dich thanh cong
11: Het han cho thanh toan
24: Khach hang huy giao dich
51: Tai khoan khong du so du
97: Sai chu ky/checksum
99: Loi khac
```
