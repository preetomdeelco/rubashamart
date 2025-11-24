<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;

use App\Models\Order;
use App\Models\CourierCredential;
use App\Http\Controllers\OrderController;

class UpdateOrderStatus extends Command
{
    protected $signature = 'order:update-status';
    protected $description = 'Sync order delivery status with courier API';

    public function handle()
    {
        $this->info('Starting order status update...');
        Log::info('Starting order status update...');

        $orders = Order::whereNotNull('consignment_id')
            ->whereNotIn('delivery_status', ['cancelled', 'delivered'])
            ->get();


        $this->info("Found {$orders->count()} orders with consignment ID (excluding cancelled )");
        Log::info("Found {$orders->count()} orders with consignment ID (not cancelled or delivered)");

        foreach ($orders as $order) {
            $consignmentId = $order->consignment_id;
            $courierId = $order->courier_id;

            if (!$courierId) {
                Log::warning("❗ Order ID {$order->id} has no courier ID. Skipping.");
                continue;
            }

            $courier = CourierCredential::find($courierId);

            if (!$courier || !$courier->api_key || !$courier->secret_key) {
                Log::warning("❗ Missing courier credentials for Order ID {$order->id}, Courier ID {$courierId}");
                continue;
            }

            if (strtolower($courier->courier_name) === 'steadfast') {
                Log::info("Checking status for Order ID {$order->id} with consignment ID: {$consignmentId}");

                $headers = [
                    'Api-Key' => $courier->api_key,
                    'Secret-Key' => $courier->secret_key,
                    'Content-Type' => 'application/json',
                ];
                $baseUrl = env('STEADFAST_COURIER_BASE_URL');  // no fallback
                $response = Http::withHeaders($headers)
                    ->get($baseUrl."/status_by_cid/{$consignmentId}");

                if ($response->ok()) {
                    $data = $response->json();
                    $apiStatus = strtolower(trim($data['delivery_status'] ?? 'N/A'));

                    // === Status Map Defined Here ===
                    $statusMap = [
                        'in_review'                           => 'confirmed',
                        'pending'                             => 'picked_up',
                        'delivered_approval_pending'          => 'delivered',
                        'partial_delivered_approval_pending'  => 'delivered',
                        'cancelled_approval_pending'          => 'cancelled',
                        'unknown_approval_pending'            => 'pending',
                        'delivered'                           => 'delivered',
                        'partial_delivered'                   => 'delivered',
                        'cancelled'                           => 'cancelled',
                        'hold'                                => 'picked_up',
                        'unknown'                             => 'cancelled',
                    ];

                    $newStatus = $statusMap[$apiStatus] ?? null;

                    if ($newStatus && strtolower($order->delivery_status) !== $newStatus) {
                        $request = new \Illuminate\Http\Request();
                        $userType = $order->shop->user->user_type ?? 'admin';
                        $request->merge([
                            'order_id' => $order->id,
                            'status' => $newStatus,
                            'user_type' => 'admin' // ✅ Ensures correct processing path
                        ]);
                        // ✅ Log the user type before updating
                        Log::info("Updating Order ID {$order->id} with user_type: {$userType}");

                        // Call the same controller method as web update
                        try {
                            (new OrderController())->update_delivery_status($request);

                            $msg = "✅ Order ID {$order->id} updated from '{$order->delivery_status}' to '{$newStatus}' via controller.";
                            $this->info($msg);
                            Log::info($msg);

// ✅ If delivered, update payment status too
                            if ($newStatus == 'delivered') {
                                try {
                                    $paymentRequest = new \Illuminate\Http\Request();
                                    $paymentRequest->merge([
                                        'order_id' => $order->id,
                                        'status' => 'paid',
                                        'user_type' => 'admin' // ensures the else block runs in update_payment_status
                                    ]);

                                    (new OrderController())->update_payment_status($paymentRequest);
                                    Log::info("✅ Payment status updated to PAID for Order ID {$order->id}");
                                } catch (\Exception $e) {
                                    Log::error("❌ Failed to update payment status to PAID for Order ID {$order->id}: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
                                }
                            } else {
                                try {
                                    $paymentRequest = new \Illuminate\Http\Request();
                                    $paymentRequest->merge([
                                        'order_id' => $order->id,
                                        'status' => 'unpaid',
                                        'user_type' => 'admin'
                                    ]);

                                    (new OrderController())->update_payment_status($paymentRequest);
                                    Log::info("ℹ️ Payment status updated to UNPAID for Order ID {$order->id}");
                                } catch (\Exception $e) {
                                    Log::error("❌ Failed to update payment status to UNPAID for Order ID {$order->id}: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
                                }
                            }


                        } catch (\Exception $e) {
                            $msg = "❌ Failed to update status for Order ID {$order->id}: " . $e->getMessage() .
                                " in " . $e->getFile() . " on line " . $e->getLine();

                            $this->warn($msg);

                            Log::error($msg);
                        }
                    } else {
                        Log::info("No status change for Order ID {$order->id} | API: {$apiStatus} | DB: {$order->delivery_status}");
                    }
                } else {
                    $msg = "❌ API call failed for Order ID {$order->id}, HTTP status " . $response->status();
                    $this->warn($msg);
                    Log::warning($msg);
                }
            }

            else {
                Log::info("Skipping Order ID {$order->id} - Courier is not Steadfast ({$courier->courier_name})");
            }
        }

        $this->info('✅ Order status update completed.');
        Log::info('✅ Order status update completed.');

        return 0;
    }
}
