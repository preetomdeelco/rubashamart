<?php

namespace App\Utility;

use App\Models\OtpConfiguration;
use App\Utility\MimoUtility;
use Twilio\Rest\Client;

class SendSMSUtility
{
    public static function sendSMS($to, $from, $text, $template_id)
    {
        if (OtpConfiguration::where('type', 'nexmo')->first()->value == 1) {
            $api_key = env("NEXMO_KEY"); //put ssl provided api_token here
            $api_secret = env("NEXMO_SECRET"); // put ssl provided sid here

            $params = [
                "api_key" => $api_key,
                "api_secret" => $api_secret,
                "from" => $from,
                "text" => $text,
                "to" => $to
            ];

            $url = "https://rest.nexmo.com/sms/json";
            $params = json_encode($params);

            $ch = curl_init(); // Initialize cURL
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
            curl_setopt($ch, CURLOPT_POSTFIELDS, $params);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                'Content-Type: application/json',
                'Content-Length: ' . strlen($params),
                'accept:application/json'
            ));
            $response = curl_exec($ch);
            curl_close($ch);

            return $response;
        }

        elseif (OtpConfiguration::where('type', 'deelko')->first()->value == 1) {

            $username = env("DEELKO_SMS_USER_NAME"); //put ssl provided api_token here
            $masking = env('MASKING_NAME');
            $password = env("DEELKO_SMS_PASSWORD"); // put ssl provided sid here
            $url = env("DEELKO_SMS_API_URL");

            $mobile_no = $to;
            $lenght = strlen((string)$mobile_no);
            if ($lenght > 11) {
                $mobileNumber_ = substr_replace($mobile_no, "88", 0, 3) . "";
            } else if ($lenght == 11) {
                $mobileNumber_ = substr_replace($mobile_no, "88", 0, 1) . "";
            } else {
                $mobileNumber_ = substr_replace($mobile_no, "88", 0, 0) . "";
            }

            $SMS_API = $url . '?username=' . urlencode($username) . '&password=' . urlencode($password) . '&mobile=' . $mobileNumber_ . '&sms_title=' . urlencode($masking) . '&message=' . urlencode($text) . '';

            $ch = curl_init(); // Initialize cURL
            curl_setopt($ch, CURLOPT_URL, $SMS_API);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            //curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
            //            curl_setopt($ch, CURLOPT_POSTFIELDS, $params);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                'Content-Type: application/json',
                'accept:application/json'
            ));

            $response = curl_exec($ch);

            curl_close($ch);
            \Log::info('SMS API Response: ' . $response);
            return $response;
        }
        return true;
    }
}
