<?php

namespace App\Http\Controllers;

use App\Models\Collections;
use App\Models\Markets;
use App\Models\NftAssets;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;

class MarketsController extends Controller
{
    //

    public function GetAllMarkets(Request $request){

        try{

            $Markets = Markets::query()
                        ->where('status', "1")
                        ->get();
            if(!empty($Markets)){
                foreach($Markets as $key => $market){
                    $data['marketplace'][$key]['id']		= $market->id;
			        $data['marketplace'][$key]['name']		=  $market->name;
                }
                return response()->json(['status' => true, 'data' => $data]);
            }else{
                $data['collections'] = array();
                return response()->json(['status' => true, 'data' => $data]);
            }
           
        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }

    }

    public function GetAllMarketsPlace(Request $request){

        try{

            $Markets = Markets::all();
            if(!empty($Markets)){
                foreach($Markets as $key => $market){
                    $data['marketplace'][$key]['id']		= $market->id;
			        $data['marketplace'][$key]['name']		=  $market->name;
                    $data['marketplace'][$key]['status']	=  $market->status;
                }

                return response()->json(['status' => true, 'data' => $data]);
            }else{

                $data['collections'] = array();

                return response()->json(['status' => true, 'data' => $data]);
            }
           
        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }

    }

    public function GetMarketDetailsById(Request $request,$id){

        try{

            $marketdata = Markets::where('id',$id)->first();

            if(!empty($marketdata)){

                $data['user']['id']        =  $marketdata->id;
                $data['user']['name']      =  $marketdata->full_name;
                $data['user']['status']         =  $marketdata->status;

                return response()->json(['status' => true, 'data' => $data]);
            }else{
                $data['messsage'] = "No Market Place Found.";
                return response()->json(['status' => false, 'data' => $data]);
            }

        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    
    }

    public function UpdateMarket(Request $request){

        $userdata = $request->user();

        $Markets = Markets::where('id', $request->id)->firstOrFail();

        try{

            $key = bin2hex(random_bytes(64)); // 64 characters long

            $Markets->name =  $request->name;
            $Markets->status =  $request->status;

            if($request->id != "1" && $request->status == "1"){
                $Markets->api_key = $key;
            }
           
            if($Markets->save()){
                return response()->json(['status' => true, 'message' => 'Market updated successfully']);
            }
        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function AddNewMarketPlace(Request $request){

       $userdata = $request->user();

        try{
            //$key = bin2hex(random_bytes(64)); // 64 characters long

            $Markets = new Markets();
            $Markets->user_id       = $userdata['id'];
            $Markets->name          = $request->name;
            $Markets->link          = $request->link;
            $Markets->currency      = $request->currency;
            $Markets->status        = "2";

            if($Markets->save()){
                $data['message'] = "Request sent successfully. Please wait for admin approval.";
                return response()->json(['status' => true, 'data' => $data]);
            }

        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function GetAllCurrencies(Request $request){

         try{

            $data['currency'][0]['key']     = "SOL";
            $data['currency'][0]['value']   = "SOL";

            $data['currency'][1]['key']     = "ETH";
            $data['currency'][1]['value']   = "ETH";

            $data['currency'][2]['key']     = "BTC";
            $data['currency'][2]['value']   = "BTC";

            return response()->json(['status' => true, 'data' => $data]);
             
         }catch(\Exception $e){
             return response()->json(['status' => false, 'message' => $e->getMessage()]);
         }
    }

    public function GetUserMarketPlace(Request $request){

        $userdata = $request->user();

        try{

            $Markets = Markets::where('user_id', $userdata['id'])->first();

            if(empty($Markets)){
                $data['status'] = "0";
                $data['message'] = "No Marketplace found";
                return response()->json(['status' => true, 'data' => $data]);
            }else{
                if($Markets->status == "1"){
                    $data['id']         = $Markets->id;
                    $data['name']       = $Markets->name;
                    $data['link']       = $Markets->link;
                    $data['currency']   = $Markets->currency;
                    $data['status']     = $Markets->status;
                    $data['api_key']    = $Markets->api_key;
                    return response()->json(['status' => true, 'data' => $data]);
                }elseif($Markets->status == "2"){
                    $data['status'] = $Markets->status;
                    $data['message'] = "Request still pending.";
                    return response()->json(['status' => true, 'data' => $data]);
                }
            }

        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
   }

    public function ReGenerateApiKey(Request $request,$id){

        $userdata = $request->user();

        try{

            $Markets = Markets::where('id', $id)->where('user_id', $userdata['id'])->first();

            $key = bin2hex(random_bytes(64)); // 64 characters long

            if(empty($Markets)){
                $data['message'] = "No Marketplace found";
                return response()->json(['status' => true, 'data' => $data]);
            }else{
                $Markets->api_key      = $key;
                if( $Markets->save()){
                    $data['id']         = $Markets->id;
                    $data['name']       = $Markets->name;
                    $data['link']       = $Markets->link;
                    $data['currency']   = $Markets->currency;
                    $data['status']     = $Markets->status;
                    $data['api_key'] = $key;
                    return response()->json(['status' => true, 'data' => $data]);
                }
            }

        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function ResetApiLimit(Request $request){

        try{

            $Markets = Markets::whereNotNull('api_key')->get();

            if(empty($Markets)){
                foreach($Markets as $Market){
                    $Market->api_key = "";
                    $Market->save();
                }
                
                $data['message'] = "Reset Api Limit.";
                return response()->json(['status' => true, 'data' => $data]);
            }

        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function GetAllMarketPlace(){

        try{

            $Markets = Markets::paginate(20);

            $data['paginate']['current_page']   = $Markets->currentPage();
            $data['paginate']['next_page']      = $Markets->currentPage() + 1;
            $data['paginate']['lastPage']       = $Markets->lastPage();
            $data['paginate']['total_pages']    = $Markets->total();

            foreach($Markets as $key => $Market){
                $data['collection'][$key]['id']  	= $Market['id'];
                $data['collection'][$key]['name']  	= $Market['name'];
                $data['collection'][$key]['link']  	= $Market['link'];

                $countcollections = Collections::where('market_id', $Market['id'])->get();
                $data['collection'][$key]['TotalCollections'] =  $countcollections->count();

                $countnftcollections = NftAssets::leftjoin('collections','nft_assets.collection_id','=','collections.id')->where('market_id', $Market['id'])->get();
                $data['collection'][$key]['Totalnft'] =  $countnftcollections->count();
            }

            if(empty($data['collection'])){
                $data['collection'] = array();
                return response()->json(['status' => true, 'data' => $data ]);
            }else{
                return response()->json(['status' => true, 'data' => $data ]);
            }

        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage() ]);
        }
        
    }
}
