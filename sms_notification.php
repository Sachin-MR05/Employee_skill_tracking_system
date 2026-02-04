<?php
require __DIR__ . '/vendor/autoload.php';
use Twilio\Rest\Client;

function sendSMSNotification($to, $message) {
    $sid = "your_twilio_sid";
    $token = "your_twilio_auth_token";
    $twilio_number = "+your_twilio_number";

    $client = new Client($sid, $token);
    $client->messages->create($to, [
        'from' => $twilio_number,
        'body' => $message
    ]);
}
?>
