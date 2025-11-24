<?php

namespace App\Services\OTP;
use App\Contracts\SendSms;

class Deelko implements SendSms
{
    public function send($to, $from, $text, $template_id)
    {
        $username = env("DEELKO_SMS_USER_NAME");
        $masking = env('MASKING_NAME');
        $password = env("DEELKO_SMS_PASSWORD");
        $url = env("DEELKO_SMS_API_URL");

        $mobile_no = $to;
        $length = strlen((string)$mobile_no);
        if ($length > 11) {
            $mobileNumber_ = substr_replace($mobile_no, "88", 0, 3);
        } else if ($length == 11) {
            $mobileNumber_ = substr_replace($mobile_no, "88", 0, 1);
        } else {
            $mobileNumber_ = substr_replace($mobile_no, "88", 0, 0);
        }

        $sms_api = $url . '?username=' . urlencode($username) . '&password=' . urlencode($password) . '&mobile=' . $mobileNumber_ . '&sms_title=' . urlencode($masking) . '&message=' . urlencode($text);

        $ch = curl_init(); // Initialize cURL
        curl_setopt($ch, CURLOPT_URL, $sms_api);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/json',
            'accept:application/json'
        ));

        $response = curl_exec($ch);

        curl_close($ch);

        \Log::info('SMS API Response: ' . $response);

        return $response;
    }
}
