<?php

namespace App\Http\Controllers;

use App\Models\CourierCredential;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
class CourierController extends Controller
{
    public function index()
    {
        $credentials = CourierCredential::first();
        return view('backend.setup_configurations.courier.index', compact('credentials'));
    }


    public function steadfast()
    {
        $credentials = CourierCredential::where('courier_name', 'steadfast')->first();
        return view('backend.setup_configurations.courier.steadfast', compact('credentials'));
    }

    public function pathao()
    {
        $credentials = CourierCredential::where('courier_name', 'pathao')->first();

        $stores = [];
        if ($credentials && $credentials->access_token) {
            $baseUrl = config('services.pathao.base_url', 'https://api-hermes.pathao.com');

            try {
                $storeResponse = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $credentials->access_token,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])->get(rtrim($baseUrl, '/') . '/aladdin/api/v1/stores');

                if ($storeResponse->successful()) {
                    $stores = $storeResponse->json()['data']['data'] ?? [];
                } else {
                    Log::error('Pathao Store API Error', [
                        'status' => $storeResponse->status(),
                        'response' => $storeResponse->body()
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('Pathao API Connection Error', [
                    'error' => $e->getMessage()
                ]);
            }
        }

        return view('backend.setup_configurations.courier.pathao', [
            'credentials' => $credentials,
            'stores' => $stores
        ]);
    }


    public function toggleStatus($id)
    {
        try {
            $credential = CourierCredential::findOrFail($id);
            $credential->status = $credential->status ? 0 : 1;
            $credential->save();

            $message = $credential->status
                ? 'Courier activated successfully.'
                : 'Courier deactivated successfully.';

            return redirect()->back()->with('success', $message);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Something went wrong. Please try again.');
        }
    }
//    protected function sendToSteadfast($order, $courier)
//    {
//        $shipping = json_decode($order->shipping_address);
//        $itemDescription = $order->orderDetails->map(function ($detail) {
//            return $detail->product->getTranslation('name') . ' x ' . $detail->quantity;
//        })->implode(', ');
//
//        $totalWeight = $order->orderDetails->sum(function ($detail) {
//            return $detail->product->weight * $detail->quantity;
//        });
//
//        $itemDescription .= ' | Total Weight: ' . $totalWeight . ' kg';
//
//        $payload = [
//            'invoice' => $order->code,
//            'recipient_name' => $shipping->name ?? 'Unnamed Customer',
//            'recipient_phone' => $shipping->phone ?? '',
//            'alternative_phone' => null,
//            'recipient_email' => $shipping->email ?? null,
//            'recipient_address' => $shipping->address . ', ' . $shipping->city . ', ' . $shipping->state. ', ' . $shipping->postal_code,
//            'cod_amount' => $order->grand_total,
//            'note' => $order->additional_info ?? '',
////            'item_description' => 'Order ID: ' . $order->id,
//            'item_description' => $itemDescription,
//            'total_lot' => null,
//            'delivery_type' => 0
//        ];
//
//        \Log::info('Sending order to Steadfast', ['payload' => $payload, 'order_id' => $order->id]);
////        \Log::info('Using API keys', [
////            'api_key' => $courier->api_key,
////            'secret_key' => $courier->secret_key,
////        ]);
//
//        $response = Http::withHeaders([
//            'Api-Key' => $courier->api_key,
//            'Secret-Key' => $courier->secret_key,
//            'Content-Type' => 'application/json',
//        ])->post('https://portal.packzy.com/api/v1/create_order', $payload);
//
//        if ($response->successful()) {
//            $data = $response->json();
//            \Log::info('Steadfast success response', $data); // ✅ Log full response
//            $order->tracking_code = $data['consignment']['tracking_code'] ?? null;
//            //    $order->courier_id = $courier->id;
//            $order->save();
//
//            return back()->with('success', 'Order sent to Steadfast successfully!');
//        } else {
//            //     \Log::info('Steadfast API response', ['response' => $response->body(), 'order_id' => $order->id]);
//            return back()->with('error', 'Failed to send order. ' . $response->body());
//        }
//    }



    public function send(Request $request, $id)
    {

        $request->validate([
            'courier_id' => 'required|exists:courier_credential,id',
        ]);

        $order = Order::findOrFail($id);
        $courier = CourierCredential::where('id', $request->courier_id)
            ->where('status', 1) // Only active couriers
            ->first();

        if (!$courier) {
            return back()->with('error', 'Courier not found or inactive.');
        }

        $courierName = strtolower($courier->courier_name);

        switch ($courierName) {
            case 'steadfast':
                return $this->sendToSteadfast($order, $courier);

            case 'pathao':
                return $this->sendToPathao($order, $courier,$request);

            default:
                return back()->with('error', 'Courier "' . $courier->courier_name . '" is not supported.');
        }
    }

    protected function sendToSteadfast($order, $courier)
    {
        $shipping = json_decode($order->shipping_address);

        // Create item description without weight
        $itemDescription = $order->orderDetails->map(function ($detail) {
            return $detail->product->getTranslation('name') . ' x ' . $detail->quantity;
        })->implode(', ');

        $payload = [
            'invoice' => $order->code,
            'recipient_name' => $shipping->name ?? 'Unnamed Customer',
            'recipient_phone' => $shipping->phone ?? '',
            'alternative_phone' => null,
            'recipient_email' => $shipping->email ?? null,
            'recipient_address' => $shipping->address . ', ' . $shipping->city . ', ' . $shipping->state. ', ' . $shipping->postal_code,
            'cod_amount' => $order->grand_total,
            'note' => $order->additional_info ?? '',
            'item_description' => $itemDescription,
            'total_lot' => null,
            'delivery_type' => 0
        ];

        \Log::info('Sending order to Steadfast', ['payload' => $payload, 'order_id' => $order->id]);
        $baseUrl = env('STEADFAST_COURIER_BASE_URL');  // no fallback

        $response = Http::withHeaders([
            'Api-Key' => $courier->api_key,
            'Secret-Key' => $courier->secret_key,
            'Content-Type' => 'application/json',
        ])->post($baseUrl.'/create_order', $payload);

        if ($response->successful()) {
            $data = $response->json();
            \Log::info('Steadfast response', $data);

            if (isset($data['consignment'])) {
                // ✅ Success
                $order->tracking_code = $data['consignment']['tracking_code'] ?? null;
                $order->consignment_id = $data['consignment']['consignment_id'] ?? null;
                $order->courier_id = $courier->id;
                $order->save();

                return back()->with('success', 'Order sent to Steadfast successfully!');
            } elseif (isset($data['data']) && is_array($data['data'])) {
                // ❌ Structured API error response
                $errors = collect($data['data'])->filter(fn($entry) => $entry['status'] === 'error')->all();

                if (!empty($errors)) {
                    \Log::error('Steadfast order error', $errors);
                    return back()->with('error', 'Steadfast API error: ' . $errors[0]['invoice'] . ' failed to process.');
                }
            }

            // ❌ Unknown format
            \Log::error('Unexpected Steadfast response format', $data);
            return back()->with('error', 'Unexpected response from Steadfast API.');
        } else {
            // ❌ HTTP request failed, show validation errors if present
            $data = $response->json();
            \Log::error('Steadfast courier error', $data);

            if (isset($data['errors']) && is_array($data['errors'])) {
                // Flatten and get first error message
                $flatErrors = collect($data['errors'])->flatten();
                $errorMessage = $flatErrors->first() ?? 'Unknown error occurred.';
                return back()->with('error', 'Steadfast API error: ' . $errorMessage);
            }

            return back()->with('error', 'Failed to send order to Steadfast: ' . $response->body());
        }


    }

    protected function sendToPathao($order, $courier, $request)
    {
        $shipping = json_decode($order->shipping_address);

        // Log incoming request values
//        \Log::info('Pathao Send Request Received', [
//            'recipient_city' => $request->recipient_city,
//            'recipient_zone' => $request->recipient_zone,
//            'recipient_area' => $request->recipient_area,
//            'recipient_weight' => $request->weight,
//            'courier_id' => $courier->id ?? null,
//        ]);

        if (empty($courier->access_token)) {
            return back()->with('error', 'Pathao access token not found. Please reauthenticate.');
        }

        // Location from request (not order model!)
        $recipientCityId = $request->recipient_city;
        $recipientZoneId = $request->recipient_zone;
        $recipientAreaId = $request->recipient_area;

        // Prepare item description
        $itemDescription = $order->orderDetails->map(function ($detail) {
            return $detail->product->getTranslation('name') . ' x ' . $detail->quantity;
        })->implode(', ');
        $itemQuantity = $order->orderDetails->sum('quantity');

        $payload = [
            "store_id" => $courier->store_id ?? null,
            "merchant_order_id" => $order->code,
            "recipient_name" => $shipping->name ?? 'Unnamed Customer',
            "recipient_phone" => preg_replace('/^\+88/', '', $shipping->phone ?? ''),
            "recipient_address" => $shipping->address . ', ' . $shipping->city . ', ' . $shipping->state,
            "recipient_city" => $recipientCityId,
            "recipient_zone" => $recipientZoneId,
            "recipient_area" => $recipientAreaId,
            "delivery_type" => 48,
            "item_type" => 2,
            "special_instruction" => $order->additional_info ?? 'Handle with care',
            "item_quantity" => $itemQuantity,
            "item_weight" => $request->weight ?? '0',
            "item_description" => $itemDescription,
            "amount_to_collect" => $order->grand_total,
        ];

        // Log payload before sending
//        \Log::info('Sending order to Pathao', [
//            'payload' => $payload,
//            'order_id' => $order->id,
//        ]);

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $courier->access_token,
        ])->post(env('PATHAO_COURIER_BASE_URL') . '/aladdin/api/v1/orders', $payload);

        $data = $response->json();

        // Log full Pathao API response
//        \Log::info('Pathao API Response', [
//            'response' => $data,
//            'status' => $response->status(),
//        ]);

        if ($response->successful() && isset($data['code']) && $data['code'] == 200 && isset($data['data']['consignment_id'])) {
            // ✅ Success
            $order->tracking_code = $data['data']['consignment_id'];
            $order->consignment_id = $data['data']['consignment_id'];
            $order->courier_id = $courier->id;
            $order->save();

            return back()->with('success', 'Order sent to Pathao successfully!');
        }

        // ❌ Failure: Log the raw body if not JSON
        if (!$response->successful()) {
            \Log::error('Pathao API HTTP Error', ['body' => $response->body()]);
        }

        $errorMsg = $data['message'] ?? 'Failed to send order to Pathao.';
        return back()->with('error', 'Pathao API Error: ' . $errorMsg);
    }


    public function pathaoCities()
    {
        $token = $this->getPathaoToken();
        if (!$token) {
            return response()->json(['error' => 'Pathao token not found'], 401);
        }

        $res = Http::withToken($token)->get(env('PATHAO_COURIER_BASE_URL') . '/aladdin/api/v1/city-list');

        if ($res->successful()) {
            return response()->json($res['data']['data']);
        }

        \Log::error('Pathao Cities API Failed', ['response' => $res->body()]);
        return response()->json(['error' => 'Failed to fetch cities'], 500);
    }

    public function pathaoZones($cityId)
    {
        $token = $this->getPathaoToken();
        if (!$token) {
            return response()->json(['error' => 'Pathao token not found'], 401);
        }

        $res = Http::withToken($token)->get(env('PATHAO_COURIER_BASE_URL') . "/aladdin/api/v1/cities/{$cityId}/zone-list");

        if ($res->successful()) {
            return response()->json($res->json('data.data')); // ✅ Proper nested access
        }

        \Log::error("Pathao Zones API Failed for city_id {$cityId}", ['response' => $res->body()]);
        return response()->json(['error' => 'Failed to fetch zones'], 500);
    }

    public function pathaoAreas($zoneId)
    {
        $token = $this->getPathaoToken();
        if (!$token) {
            return response()->json(['error' => 'Pathao token not found'], 401);
        }

        $res = Http::withToken($token)->get(env('PATHAO_COURIER_BASE_URL') . "/aladdin/api/v1/zones/{$zoneId}/area-list");

        if ($res->successful()) {
            return response()->json($res->json('data.data')); // ✅ Proper nested access
        }

        \Log::error("Pathao Areas API Failed for zone_id {$zoneId}", ['response' => $res->body()]);
        return response()->json(['error' => 'Failed to fetch areas'], 500);
    }

    private function getPathaoToken()
    {
        $credentials = CourierCredential::where('courier_name', 'pathao')
            ->where('status', 1)
            ->first();

        if (!$credentials) {
            \Log::error('Pathao credentials not found or inactive.');
            return null;
        }

        // Return cached token if available
        if (!empty($credentials->access_token)) {
            return $credentials->access_token;
        }

        // Otherwise, request a new token
        $response = Http::asForm()->post(env('PATHAO_COURIER_BASE_URL') . '/aladdin/token', [
            'client_id'     => $credentials->api_key,
            'client_secret' => $credentials->secret_key,
            'username'      => $credentials->username,
            'password'      => $credentials->password,
            'grant_type'    => 'password'
        ]);

        if ($response->successful() && isset($response['access_token'])) {
            $credentials->access_token  = $response['access_token'];
            $credentials->refresh_token = $response['refresh_token'] ?? null;
            $credentials->save();

            return $response['access_token'];
        }

        \Log::error('Failed to fetch Pathao token', ['response' => $response->body()]);
        return null;
    }




    public function store(Request $request)
    {
        Log::info('pathao request: ' . json_encode($request->all()));
        $request->validate([
            'api_key' => 'required|string',       // steadfast, pathao
            'secret_key' => 'required|string',    // steadfast, pathao
            'content_type' => 'nullable|string',  // steadfast
            'courier_name' => 'required|string',  // steadfast, pathao
            'grant_type' => 'nullable|string',    // for pathao
            'password' => 'nullable|string',      // for pathao
            'username' => 'nullable|string',      // for pathao
        ]);

        if ($request->courier_name === 'steadfast') {
            // Handle Steadfast
            $tempCourier = new \stdClass();
            $tempCourier->api_key = $request->api_key;
            $tempCourier->secret_key = $request->secret_key;
            $tempCourier->courier_name = $request->courier_name;

            $balance = $this->getCurrentBalance($tempCourier);

            if ($balance !== null) {
                CourierCredential::updateOrCreate(
                    ['courier_name' => $request->courier_name],
                    $request->only(
                        'api_key',
                        'secret_key',
                        'content_type',
                        'courier_name',
                        'grant_type',
                        'password',
                        'username'
                    )
                );

                return redirect()->back()->with('success', 'Steadfast credentials saved and verified. Current balance: ' . $balance);
            } else {
                return redirect()->back()->with('error', 'Invalid Steadfast API credentials.');
            }
        }

        if ($request->courier_name === 'pathao') {
            $baseUrl = env('PATHAO_COURIER_BASE_URL');

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post($baseUrl . '/aladdin/api/v1/issue-token', [
                'client_id' => $request->api_key,
                'client_secret' => $request->secret_key,
                'grant_type' => $request->grant_type ?? 'password',
                'username' => $request->username,
                'password' => $request->password,
                'status' => 0, // inactive by default until store is selected
            ]);

            $data = $response->json();
            \Log::info('Pathao token response', $data);

            if ($response->successful() && isset($data['access_token'])) {
                // Save credentials and token
                CourierCredential::updateOrCreate(
                    ['courier_name' => $request->courier_name],
                    $request->only(
                        'api_key',
                        'secret_key',
                        'content_type',
                        'courier_name',
                        'grant_type',
                        'password',
                        'username'
                    ) + [
                        'access_token' => $data['access_token'],
                        'refresh_token' => $data['refresh_token'] ?? null,
                    ]
                );

                // Fetch store list
                $storeResponse = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $data['access_token'],
                    'Content-Type' => 'application/json',
                ])->get($baseUrl . '/aladdin/api/v1/stores');

                \Log::info('Pathao store info response', $storeResponse->json());

                if ($storeResponse->successful()) {
                    $stores = $storeResponse->json()['data']['data'] ?? [];

                    $storeHtml = collect($stores)->map(function ($store) {
                        $status = $store['is_active'] ? '🟢 Active' : '🔴 Inactive';
                        return "<li><strong>{$store['store_name']}</strong><br>📍 {$store['store_address']}<br>Status: {$status}</li>";
                    })->implode('');

                    session()->flash('success', 'Pathao credentials saved and verified.');
                    session()->flash('store_info_html', "<ul style='list-style:none;padding-left:0;'>{$storeHtml}</ul>");
                }

                return redirect()->back();
            } else {
                return redirect()->back()->with('error', 'Invalid Pathao API credentials.');
            }
        }

        return redirect()->back()->with('error', 'Unsupported courier type.');
    }

    public function updateStore(Request $request)
    {

        $request->validate([
            'store_id' => 'required|integer'
        ]);

        $credentials = CourierCredential::where('courier_name', 'pathao')->first();
        if ($credentials) {

            $credentials->update(['store_id' => $request->store_id]);
            return back()->with('success', 'Store updated successfully');
        }

        return back()->with('error', 'No Pathao credentials found');
    }
    protected function getCurrentBalance($courier)
    {
        $baseUrl = env('STEADFAST_COURIER_BASE_URL');

        $response = Http::withHeaders([
            'Api-Key' => $courier->api_key,
            'Secret-Key' => $courier->secret_key,
            'Content-Type' => 'application/json',
        ])->get($baseUrl . '/get_balance');

        $data = $response->json();

        // Log full response for debugging
        \Log::info('Balance API response:', $data);

        // Example: check if 'status' is 200 and if there's no error message
        if ($response->successful() && isset($data['status']) && $data['status'] == 200 && !isset($data['error'])) {
            return $data['current_balance'] ?? 0;
        } else {
            \Log::error('Failed to fetch balance from Steadfast', [
                'response' => $response->body(),
                'courier_id' => property_exists($courier, 'id') ? $courier->id : 'unknown',
            ]);
            return null;
        }
    }




}
