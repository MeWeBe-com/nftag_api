<?php

namespace App\Http\Controllers;

use App\Models\PriceConverter;
use Illuminate\Http\Request;

class PriceConverterController extends Controller
{
    //
    public function AddPrice(Request $request){
       
        try{

            $ch = curl_init();

            header('Content-Type: application/json'); // Specify the type of data
            $ch = curl_init('https://api.binance.com/api/v3/ticker/price?symbol=SOLUSDT'); // Initialise cURL
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1); // This will follow any redirects
            $result = curl_exec($ch); // Execute the cURL statement
            curl_close($ch); // Close the cURL connection
            $result = json_decode($result); // Return the received data

            $solconverter = PriceConverter::where('type','SOLUSDT')->first();
            $solconverter->into_usd = $result->price;

            $solconverter->save();

            $ch = curl_init();
            header('Content-Type: application/json'); // Specify the type of data
            $ch = curl_init('https://api.binance.com/api/v3/ticker/price?symbol=BTCUSDT'); // Initialise cURL
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1); // This will follow any redirects
            $result = curl_exec($ch); // Execute the cURL statement
            curl_close($ch); // Close the cURL connection
            $result = json_decode($result); // Return the received data

            $BTCUSDTconverter = PriceConverter::where('type','BTCUSDT')->first();
            $BTCUSDTconverter->into_usd = $result->price;

            $BTCUSDTconverter->save();

            $ch = curl_init();
            header('Content-Type: application/json'); // Specify the type of data
            $ch = curl_init('https://api.binance.com/api/v3/ticker/price?symbol=ETHUSDT'); // Initialise cURL
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1); // This will follow any redirects
            $result = curl_exec($ch); // Execute the cURL statement
            curl_close($ch); // Close the cURL connection
            $result = json_decode($result); // Return the received data

            $ETHUSDTconverter = PriceConverter::where('type','ETHUSDT')->first();
            $ETHUSDTconverter->into_usd = $result->price;

            $ETHUSDTconverter->save();

            return response()->json(['status' => true, 'message' => "Value Updated."]);
            
        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }
}
