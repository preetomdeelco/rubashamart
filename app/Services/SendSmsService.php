<?php

namespace App\Services;

use App\Models\OtpConfiguration;

class SendSmsService
{
    public function sendSMS($to, $from, $text, $template_id)
    {
        $otpConfiguration = OtpConfiguration::where('value', 1)->first();

        if (!$otpConfiguration) {
            \Log::error('No active OTP configuration found.');
            return;
        }

        $otp = $otpConfiguration->type;
        $otp_class = __NAMESPACE__ . '\\OTP\\' . str_replace(' ', '', ucwords(str_replace('_', ' ', $otp)));

        if (class_exists($otp_class)) {
            \Log::info('Sending SMS using ' . $otp . ' OTP provider.');
            $response = (new $otp_class)->send($to, $from, $text, $template_id);
            \Log::info('SMS sent successfully.');
            return $response;
        } else {
            \Log::error('OTP provider class not found: ' . $otp_class);
            return;
        }
    }
}
