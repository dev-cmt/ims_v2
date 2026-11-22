<?php
    if (!function_exists('api_call')) {
        function api_call($url, $method, $data)
        {
            $curl = curl_init();

            curl_setopt_array($curl, array(
                CURLOPT_HTTPHEADER => [
                    'accept: application/json',
                    'content-type: application/json'
                ],
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_POSTFIELDS => json_encode($data),
            ));

            $response = curl_exec($curl);
            $response = json_decode($response);
            // dd($response);
            curl_close($curl);
            return $response;
        }
    }

    /**-------------------------------------------------------------------------------------
     *                              Helper Functions For Sales
     *--------------------------------------------------------------------------------------*/
    if (!function_exists('normalize_phone')) {
        function normalize_phone($phone, $strict = true)
        {
            $phone = \App\BanglaToEnglishConverter::bn2en($phone);
            $phone = preg_replace('/\D/', '', $phone);
            $phone = preg_replace('/^880/', '0', $phone);

            if (strlen($phone) === 10 && $phone[0] === '1') {
                $phone = '0' . $phone;
            }

            if ($strict) {
                return preg_match('/^01\d{9}$/', $phone) ? $phone : null;
            }

            return $phone !== '' ? $phone : null;
        }
    }

    if (!function_exists('normalized_phone_sql')) {
        function normalized_phone_sql($column = 'customer_phone')
        {
            $clean = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE($column, '+', ''), ' ', ''), '-', ''), '(', ''), ')', ''), '.', ''), '/', '')";

            return "CASE
                WHEN $clean LIKE '880%' THEN CONCAT('0', SUBSTRING($clean, 4))
                WHEN LENGTH($clean) = 10 AND $clean LIKE '1%' THEN CONCAT('0', $clean)
                ELSE $clean
            END";
        }
    }

    if (!function_exists('product_sku_base')) {
        function product_sku_base($name)
        {
            $bnToEnMap = [
                '০'=>'0', '১'=>'1', '২'=>'2', '৩'=>'3', '৪'=>'4', '৫'=>'5', '৬'=>'6', '৭'=>'7', '৮'=>'8', '৯'=>'9',
                'অ'=>'o', 'আ'=>'a', 'ই'=>'i', 'ঈ'=>'i', 'উ'=>'u', 'ঊ'=>'u', 'ঋ'=>'r', 'এ'=>'e', 'ঐ'=>'oi', 'ও'=>'o', 'ঔ'=>'ou',
                'ক'=>'k', 'খ'=>'kh', 'গ'=>'g', 'ঘ'=>'gh', 'ঙ'=>'ng', 'চ'=>'c', 'ছ'=>'ch', 'জ'=>'j', 'ঝ'=>'jh', 'ঞ'=>'n',
                'ট'=>'t', 'ঠ'=>'th', 'ড'=>'d', 'ঢ'=>'dh', 'ণ'=>'n', 'ত'=>'t', 'থ'=>'th', 'দ'=>'d', 'ধ'=>'dh', 'ন'=>'n',
                'প'=>'p', 'ফ'=>'f', 'ব'=>'b', 'ভ'=>'v', 'ম'=>'m', 'য'=>'j', 'র'=>'r', 'ল'=>'l', 'শ'=>'s', 'ষ'=>'s', 'স'=>'s', 'হ'=>'h',
                'ড়'=>'r', 'ঢ়'=>'rh', 'য়'=>'y', 'ৎ'=>'t', 'ং'=>'ng', 'ঃ'=>'h', 'ঁ'=>'n',
            ];

            $convertedName = strtr(trim($name), $bnToEnMap);
            $words = preg_split('/[\s()]+/', $convertedName, -1, PREG_SPLIT_NO_EMPTY);
            $base = '';

            foreach ($words as $word) {
                $base .= strtolower(substr($word, 0, 1));
            }

            $base = preg_replace('/[^a-z0-9-]/', '', $base);

            return $base ?: 'sku';
        }
    }
?>
