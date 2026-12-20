<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentMethodResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'method_name' => $this->method_name,
            'code' => $this->code,
            'category' => $this->getCategory(),
        ];
    }

    /**
     * Map a payment method code to its category for grouping in the mobile app.
     */
    private function getCategory(): ?string
    {
        $code = $this->code;

        if (!$code) {
            return null;
        }

        $ewalletCodes = ['gopay', 'shopeepay', 'dana', 'ovo', 'akulaku', 'kredivo'];
        $vaCodes = ['bca_va', 'bni_va', 'bri_va', 'echannel', 'permata_va', 'cimb_va', 'other_va', 'mandiri_va'];
        $onlineBanking = ['bca_klikpay', 'bca_klikbca', 'danamon_online', 'cimb_clicks', 'bri_epay', 'uob_ezpay'];
        $cstoreCodes = ['indomaret', 'alfamart'];

        if ($code === 'qris') {
            return 'qris';
        }
        if ($code === 'credit_card') {
            return 'credit_card';
        }
        if (in_array($code, $ewalletCodes)) {
            return 'ewallet';
        }
        if (in_array($code, $vaCodes)) {
            return 'virtual_account';
        }
        if (in_array($code, $onlineBanking)) {
            return 'online_banking';
        }
        if (in_array($code, $cstoreCodes)) {
            return 'cstore';
        }
        return null;
    }
}
