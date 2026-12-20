<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\PaymentMethod;

class MidtransPaymentMethodSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Temukan id metode pembayaran lama yang digunakan di transaksi untuk mencegah error foreign key constrains (bisa di set null)
        DB::table('payment_methods')->delete();

        $methods = [
            [
                'method_name' => 'QRIS',
                'code' => 'qris',
                'icon_url' => 'https://docs.midtrans.com/asset/image/main/qris-logo.svg'
            ],
            [
                'method_name' => 'GoPay',
                'code' => 'gopay',
                'icon_url' => 'https://upload.wikimedia.org/wikipedia/commons/8/86/Gopay_logo.svg'
            ],
            [
                'method_name' => 'ShopeePay',
                'code' => 'shopeepay',
                'icon_url' => 'https://upload.wikimedia.org/wikipedia/commons/f/fe/Shopee.svg'
            ],
            [
                'method_name' => 'BCA Virtual Account',
                'code' => 'bca_va',
                'icon_url' => 'https://upload.wikimedia.org/wikipedia/commons/5/5c/Bank_Central_Asia.svg'
            ],
            [
                'method_name' => 'Mandiri Virtual Account',
                'code' => 'echannel',
                'icon_url' => 'https://upload.wikimedia.org/wikipedia/commons/a/ad/Bank_Mandiri_logo_2016.svg'
            ],
            [
                'method_name' => 'BNI Virtual Account',
                'code' => 'bni_va',
                'icon_url' => 'https://upload.wikimedia.org/wikipedia/id/5/55/BNI_logo.svg'
            ],
            [
                'method_name' => 'BRI Virtual Account',
                'code' => 'bri_va',
                'icon_url' => 'https://upload.wikimedia.org/wikipedia/commons/2/2e/BRI_2020.svg'
            ],
            [
                'method_name' => 'Permata Virtual Account',
                'code' => 'permata_va',
                'icon_url' => 'https://upload.wikimedia.org/wikipedia/id/3/38/PermataBank_logo.svg'
            ],
            [
                'method_name' => 'CIMB Virtual Account',
                'code' => 'cimb_va',
                'icon_url' => 'https://upload.wikimedia.org/wikipedia/commons/4/4b/CIMB_Niaga_logo.svg'
            ],
            [
                'method_name' => 'Kartu Kredit / Debit',
                'code' => 'credit_card',
                'icon_url' => 'https://upload.wikimedia.org/wikipedia/commons/0/04/Visa.svg'
            ],
            [
                'method_name' => 'Indomaret',
                'code' => 'indomaret',
                'icon_url' => 'https://upload.wikimedia.org/wikipedia/commons/9/9d/Logo_Indomaret.png'
            ],
            [
                'method_name' => 'Alfamart',
                'code' => 'alfamart',
                'icon_url' => 'https://upload.wikimedia.org/wikipedia/commons/8/86/Alfamart_logo.svg'
            ],
            [
                'method_name' => 'Dana',
                'code' => 'dana',
                'icon_url' => 'https://upload.wikimedia.org/wikipedia/commons/7/72/Logo_dana_%28dompet_digital%29.png'
            ],
            [
                'method_name' => 'OVO',
                'code' => 'ovo',
                'icon_url' => 'https://upload.wikimedia.org/wikipedia/commons/1/1f/Ovo_logo.png'
            ],
            [
                'method_name' => 'Kredivo',
                'code' => 'kredivo',
                'icon_url' => 'https://upload.wikimedia.org/wikipedia/commons/4/4e/Logol_Kredivo.png'
            ],
            [
                'method_name' => 'Akulaku',
                'code' => 'akulaku',
                'icon_url' => 'https://upload.wikimedia.org/wikipedia/commons/2/21/Akulaku_logo.png'
            ],
            [
                'method_name' => 'Other Virtual Account',
                'code' => 'other_va',
                'icon_url' => 'https://upload.wikimedia.org/wikipedia/commons/b/b2/Generic_bank_logo.png'
            ],
            [
                'method_name' => 'Danamon Online Banking',
                'code' => 'danamon_online',
                'icon_url' => 'https://upload.wikimedia.org/wikipedia/commons/2/2e/Danamon_logo.png'
            ],
            [
                'method_name' => 'BCA KlikPay',
                'code' => 'bca_klikpay',
                'icon_url' => 'https://upload.wikimedia.org/wikipedia/commons/5/5c/Bank_Central_Asia.svg'
            ],
            [
                'method_name' => 'BCA KlikBCA',
                'code' => 'bca_klikbca',
                'icon_url' => 'https://upload.wikimedia.org/wikipedia/commons/5/5c/Bank_Central_Asia.svg'
            ],
            [
                'method_name' => 'CIMB Clicks',
                'code' => 'cimb_clicks',
                'icon_url' => 'https://upload.wikimedia.org/wikipedia/commons/4/4b/CIMB_Niaga_logo.svg'
            ],
            [
                'method_name' => 'BRI E-Pay',
                'code' => 'bri_epay',
                'icon_url' => 'https://upload.wikimedia.org/wikipedia/commons/2/2e/BRI_2020.svg'
            ],
            [
                'method_name' => 'Cash',
                'code' => 'cash',
                'icon_url' => 'https://cdn-icons-png.flaticon.com/512/3135/3135706.png'
            ],
            [
                'method_name' => 'Piutang / Kasbon',
                'code' => 'receivable',
                'icon_url' => null
            ],
        ];

        foreach ($methods as $method) {
            PaymentMethod::create($method);
        }
    }
}
