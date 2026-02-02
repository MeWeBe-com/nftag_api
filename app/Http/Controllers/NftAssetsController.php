<?php

namespace App\Http\Controllers;

use App\Models\Users;
use App\Models\Markets;
use App\Models\UserNfts;
use App\Models\NftAssets;
use App\Models\Collections;
use Illuminate\Http\Request;
use App\Models\CollectionFloor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;

class NftAssetsController extends Controller
{
    //

    public function AddAssets(Request $request){
       
        try{ 

            $collections = Collections::all();

            foreach($collections as $collection){

                $curl = curl_init();

				$response = curl_exec($curl);
				$data = json_decode($response, true);
				header('Content-Type: application/json'); // Specify the type of data
				$ch = curl_init('https://api.all.art/v1/solana/?nft_collection='.$collection->slug); // Initialise cURL
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
				curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1); // This will follow any redirects
				$result = curl_exec($ch); // Execute the cURL statement
				curl_close($ch); // Close the cURL connection
				$result = json_decode($result); // Return the received data

				if(!empty($result->data)){
					foreach($result->data as $key => $row ){

                        $CollectionExist = NftAssets::where('name', $row->Title)
                        ->where('collection_id', $collection->id)
                        ->first();
                        if(empty($CollectionExist)){
                            $assets = New NftAssets();
                            $assets->collection_id		= $collection->id;
                            $assets->image	            = $this->FetchImageFromUrlAndSaved($row->Preview_URL,'nfts');
                            $assets->name		        = $row->Title;
                            $assets->description		= $row->Description;
                            $assets->market_link		= "https://solsea.io/nft/".$row->Mint;
                            $assets->json_log		    = json_encode($row);
                            $assets->save();
                        }
					}
				}

            }

            return response()->json(['status' => true, 'message' => "Value Updated."]);
           
        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function GetAssetsByCollection(Request $request){

        try{

            $assets = NftAssets::where('collection_id', $request->collection_id)->get();

            if($assets->isNotEmpty()){
                foreach($assets as $key => $asset){
                    $data['assets'][$key]['id']				= $asset->id;
                    $data['assets'][$key]['collection_id']	= $asset->collection_id;
					$data['assets'][$key]['name']	        = $asset->name;
					$data['assets'][$key]['description']	= $asset->Title;

                    if(empty($asset->image)){
                        $data['assets'][$key]['image']   = env('APP_URL').'uploads/noimg.jpg';
                    }else{
                        $file_path = env('APP_URL').'uploads/nfts/';
                        $data['assets'][$key]['image'] = $file_path.$asset->image;
                    }

                    $data['assets'][$key]['market_link']	= $asset->market_link;

                    $CollectionFloor = CollectionFloor::selectRaw("MIN(floor_price) as floor_price ")->where('collection_id', $asset->collection_id)->orderBy('id', 'desc')->first();
                   
                    if(empty($CollectionFloor->floor_price)){
                        $nftprice = CollectionFloor::select("floor_price")->where('nft_id', $asset->id)->orderBy('id', 'desc')->first();
                        $nftprice->floor_price = str_replace(',','',$nftprice->floor_price);
                        $data['assets'][$key]['floor_price']  = number_format($nftprice->floor_price, 2);
                    }else{
                        $CollectionFloor->floor_price = str_replace(',','',$CollectionFloor->floor_price);
                        $data['assets'][$key]['floor_price']  = number_format($CollectionFloor->floor_price, 2);
                    }
                }

                return response()->json(['status' => true, 'data' => $data]);
            }else{
                $data['assets'] = array();
                return response()->json(['status' => true, 'data' => $data]);
            }
           
        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }

    }

    public function GetAllNFTS(Request $request){

        try{
            $assets = NftAssets::where('collection_id', $request->collection_id)->get();
            if(!empty($assets)){
                foreach($assets as $key => $asset){
                    $data['assets'][$key]['id']				= $asset->id;
                    $data['assets'][$key]['collection_id']	= $asset->collection_id;
					$data['assets'][$key]['name']	        = $asset->name;
					$data['assets'][$key]['description']	= $asset->description;
                    if(empty($asset->image)){
                        $data['assets'][$key]['image']   = env('APP_URL').'uploads/noimg.jpg';
                    }else{
                        $file_path = env('APP_URL').'uploads/nfts/';
                        $data['assets'][$key]['image'] = $file_path.$asset->image;
                    }

                    $data['assets'][$key]['market_link']	= $asset->market_link;
                }
                return response()->json(['status' => true, 'data' => $data]);
            }else{
                $data['assets'] = array();
                return response()->json(['status' => false, 'data' => $data]);
            }
        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }

    }

    public function GetNFTByID(Request $request,$id){

        try{
            $assets = NftAssets::GetAssetsByID($id);

            if(!empty($assets)){
                $lastValue = CollectionFloor::where('collection_id',$assets->collection_id)->whereRaw('created_at >= DATE_SUB(NOW(),INTERVAL 24 HOUR)')->limit(1)->get();
                $currentValue = CollectionFloor::where('collection_id',$assets->collection_id)->orderBy('id','desc')->limit(1)->get();

                //$data['assets']['last_value'] = $last = $lastValue[0]['floor_price'];
                //$data['assets']['current_value'] = $current  = $currentValue[0]['floor_price'];
                //$data['assets']['diffrence'] = number_format($current - $last,2);

                $data['assets']['last_value'] = $last = "0.00";
                $data['assets']['current_value'] = $current  = "0.00";
                $data['assets']['diffrence'] = number_format($current - $last,2);

                $data['assets']['id']				= $assets->nft_id;
                $data['assets']['collection_id']	= $assets->collection_id;
                $data['assets']['collection_name']	= $assets->collection_name;
                $data['assets']['collection_link']	= $assets->collection_link;
                $data['assets']['name']	            = $assets->asset_name;
                $data['assets']['description']	    = $assets->asset_description;
                $data['assets']['market_name']	    = $assets->market_name;

                if(empty($assets->image)){
                    $data['assets']['image']   = env('APP_URL').'uploads/noimg.jpg';
                }else{
                    $file_path = env('APP_URL').'uploads/nfts/';
                    $data['assets']['image']  = $file_path.$assets->image;
                }

                $CollectionFloor = CollectionFloor::where('collection_id', $assets->collection_id)->orderBy('id', 'desc')->first();

                if(!empty($CollectionFloor)){
                    $data['assets']['floor']['floor_price']  = number_format($CollectionFloor->floor_price ,2);
                }else{
                    $nftFloor = CollectionFloor::where('nft_id', $assets->nft_id)->orderBy('id', 'desc')->first();
                    $nftFloor->floor_price = str_replace(',','',$nftFloor->floor_price);
                    $data['assets']['floor']['floor_price']  = number_format($nftFloor->floor_price ,2);
                }
                
                $data['assets']['nft_link']	    = $assets->market_link;
                
                $floors = CollectionFloor::GetFloorPrice($assets->collection_id,7);

                foreach($floors as $key => $floor){
                    $floor['floor_price'] = str_replace(',','',$floor['floor_price']);
                    $data['assets']['map_values'][$key]['value']	= $floor['floor_price'];
                    $date = date_create($floor['created_at']);
                    $data['assets']['map_values'][$key]['date'] =  date_format($date,"Y-m-d");
                }

                $GetTopRated = Users::GetTopRated();

                foreach($GetTopRated as $top => $row){

                    $data['otherassets'][$top]['id']				= $row->nft_id;
                    //$data['otherassets'][$top]['asset_image']		= $row->image;

                    if(empty($row->image)){
                        $data['otherassets'][$top]['asset_image']   = env('APP_URL').'uploads/noimg.jpg';
                    }else{
                        $file_path = env('APP_URL').'uploads/nfts/';
                        $data['otherassets'][$top]['asset_image']  = $file_path.$row->image;
                    }

                    $data['otherassets'][$top]['asset_name']		= $row->name;
                    $data['otherassets'][$top]['type']			= "top";
                    $data['otherassets'][$top]['percetage']		= rand(0,10);
                    $row->floor_price = str_replace(',','',$row->floor_price);
                    $data['otherassets'][$top]['price']			= number_format($row->floor_price  ,2);
                    $data['otherassets'][$top]['permalink']		= $row->market_link;

                    $floors = CollectionFloor::GetFloorPrice($row->collection_id,3);
                    
                    foreach($floors as $key => $floor){
                        $floor['floor_price'] = str_replace(',','',$floor['floor_price']);
                        $data['otherassets'][$top]['map_values'][$key]['value']	= $floor['floor_price'];
                        $date = date_create($floor['created_at']);
                        $data['otherassets'][$top]['map_values'][$key]['date'] =  date_format($date,"Y-m-d");
                    }

                }
                
                return response()->json(['status' => true, 'data' => $data]);
            }else{
                $data['assets'] = array();
                return response()->json(['status' => false, 'data' => $data]);
            }
        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }

    }

    public function AddNFT(Request $request){

        try{

            $userdata = $request->user();

            if(empty($request->id)){

                if(empty($request->collection_id)){
                    $title = "Untitled Collection #".rand(0000,9999);

                    $Collections = new Collections();
               
                    $Collections->user_id			= $userdata->id;
                    $Collections->name              = $title;
                    $Collections->collection_status = "2";

                    $Collections->save();

                    $collection_id = $Collections->id;

                }else{
                    $collection_id = $request->collection_id;
                }


                $assets = new NftAssets();
               
                $assets->collection_id	= $collection_id;
                $assets->name           = $request->name;
                $assets->description	= $request->description;
                $assets->image		    = $request->image;
                $assets->market_link	= $request->url;

                if($assets->save()){

                    $CollectionFloor = new CollectionFloor();
               
                    $CollectionFloor->collection_id	= $collection_id;
                    $CollectionFloor->floor_price    = $request->price;

                    $CollectionFloor->save();

                    $UserNfts = new UserNfts();
               
                    $UserNfts->nft_id	  = $assets->id;
                    $UserNfts->user_id    = $userdata->id;

                    $UserNfts->save();

                    $data['message'] = "NFT created Successfully";
                    return response()->json(['status' => true, 'data' => $data]);
                }else{
                    $data['message'] = "Something went wrong.";
                    return response()->json(['status' => false, 'data' => $data]);
                }

            }else{

                if(empty($request->collection_id)){
                    $title = "Untitled Collection #".rand(0000,9999);

                    $Collections = new Collections();
               
                    $Collections->user_id			= $userdata->id;
                    $Collections->name              = $title;
                    $Collections->collection_status = "2";

                    $Collections->save();

                    $collection_id = $Collections->id;

                }else{
                    $collection_id = $request->collection_id;
                }

                $assets = NftAssets::where('id',$request->id)->first();
               
                $assets->collection_id	= $collection_id;
                $assets->name           = $request->name;
                $assets->description	= $request->description;

                if(!str_contains($request->image, 'https://nftagapi')){
                    $assets->image		    = $request->image;
                }
                
                $assets->market_link	= $request->url;

                if($assets->save()){

                    $CollectionFloor = new CollectionFloor();
               
                    $CollectionFloor->collection_id	= $collection_id;
                    $CollectionFloor->floor_price    = $request->price;

                    $CollectionFloor->save();

                    $data['message'] = "NFT Updated Successfully";
                    return response()->json(['status' => true, 'data' => $data]);
                }else{
                    $data['message'] = "Something went wrong.";
                    return response()->json(['status' => false, 'data' => $data]);
                }

            }

        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }

    }

    //Upload Task Image
    public function UploadNFTImage(Request $request){

        try{
            
            $userdt = $request->user();
            
            $allowedfileExtension = ['svg','jpg','JPG','jpeg','png','gif'];
            $file = $request->file('image');

            $filename = date('Ymdhis').'_'.$file->getClientOriginalName();
            $extension = $file->getClientOriginalExtension();
            $media_type = explode('/',$file->getMimeType());

            $check = in_array($extension, $allowedfileExtension);

            if ($check){

                $upload = $file->move('uploads/nfts/',$filename); 
                
                $data['image']  = $filename; 
                $data['file']  = env('APP_URL').$upload; 
                
                return response()->json(['status' => true, 'data' => $data]);

            }else{
                $data['message'] = "Unsupported Media Type";
                return response()->json(['status' => false, 'data' => $data]);
            }
           
        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }

    }

    public function GetSavedAssetsByCollection(Request $request,$id){

        try{

            $userdt = $request->user();

            $assets = NftAssets::GetMyCollections($id,$userdt->id);

            $CollectionDetail = Collections::where('id', $id)->first();

            $SumAmount = UserNfts::GetTotalValueOfCollection($id,$userdt->id);
           
            $CollectionFloor = CollectionFloor::where('collection_id', $id)->orderBy('id', 'desc')->first();
            $count = $assets->count();

            if(!empty($CollectionFloor)){
                $data['TotalValue'] = number_format($CollectionFloor->floor_price * $count,2);
            }else{
                $nftFloor = CollectionFloor::GetUserNFTValuesWithNFTID($userdt->id,$id);
                $data['TotalValue'] = number_format($nftFloor[0]->floor_price,2);
            }
                
            $lastValue = CollectionFloor::where('collection_id',$id)->whereRaw('created_at <= DATE_SUB(NOW(),INTERVAL 24 HOUR)')->limit(1)->get();
            $currentValue = CollectionFloor::where('collection_id',$id)->orderBy('id','desc')->limit(1)->get();

            // $data['last_value'] = $last = $lastValue[0]['floor_price'];
            // $data['current_value'] = $current  = $currentValue[0]['floor_price'];
            // $data['diffrence'] = number_format($current - $last,2);

            $data['last_value'] = $last = "0.00";
            $data['current_value'] = $current  = "0.00";
            $data['diffrence'] = number_format($current - $last,2);
           
            $ChartValues = CollectionFloor::GetUserCollectionValuesWithCollectionID($userdt->id,$id);
           
            $initialvalue = 0 ;
            foreach($ChartValues as $key => $value){
                $floor_price = $initialvalue + $value->todayTotal;

                $data['map_values'][$key]['value']  = number_format($floor_price ,2);
                $date = date_create($value->created_at);
                $data['map_values'][$key]['date']   =  date_format($date,"Y-m-d");

                $initialvalue = $floor_price ;
            }

            if(!empty($assets)){
                foreach($assets as $key => $asset){
                    $data['assets'][$key]['id']				= $asset->asset_id;
                    $data['assets'][$key]['collection_id']	= $asset->collection_id;
					$data['assets'][$key]['name']	        = $asset->asset_name;
					$data['assets'][$key]['description']	= $asset->Title;

                    if(!empty($asset->owner)){
                        $data['assets'][$key]['creator']	= true;
                    }else{
                        $data['assets'][$key]['creator']	= false;
                    }

                    if(empty($asset->image)){
                        $data['assets'][$key]['image']   = env('APP_URL').'uploads/noimg.jpg';
                    }else{
                        $file_path = env('APP_URL').'uploads/nfts/';
                        $data['assets'][$key]['image']  = $file_path.$asset->image;
                    }

                    $CollectionFloor = CollectionFloor::where('collection_id', $id)->orderBy('id', 'desc')->first();
                    
                    if(empty($CollectionFloor)){
                        $CollectionFloor = CollectionFloor::where('nft_id', $asset->asset_id)->orderBy('id', 'desc')->first();
                        $data['assets'][$key]['floor_price']  = number_format($CollectionFloor->floor_price, 2);
                    }else{
                        $data['assets'][$key]['floor_price']  = number_format($CollectionFloor->floor_price, 2);
                    }

                    $data['assets'][$key]['market_link']	= $asset->market_link;

                }

                return response()->json(['status' => true, 'data' => $data]);
            }else{
                $data['assets'] = array();
                return response()->json(['status' => false, 'data' => $data]);
            }
           
        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }

    }

    public function AddNewNFTS(Request $request){

        $api_key = $request->header('x-api-key');
        try{

            $Market = Markets::where('api_key',$api_key)->first();

            if(empty($Market)){
                return response()->json(['status' => false, 'message' => "Invalid API key provided."]);
            }else{

                if($Market->api_limit > 0){

                    if(count($request[0]['items']) > 49 ){
                        return response()->json(['status' => false, 'message' => "You are exceeding the Limit. 50 Records per API"]);
                    }

                    foreach($request[0]['items'] as $key => $row){

                        if(empty($request->collection_id)){
                            return response()->json(['status' => false, 'message' => "All parameters are required. please check documentation."]);
                        }

                        $NftExist = NftAssets::where('name', $row->name)->where('collection_id', $row->collection_id)->first();

                        if(empty($NftExist)){

                            $asset = new NftAssets();
                            $asset->collection_id   = $row->collection_id;
                            $asset->name            = $row->name;
                            $asset->description     = $row->description;
                            $asset->image           = $this->FetchImageFromUrlAndSaved($row->image,'collection');;
                            $asset->market_link     = $row->market_link;
                            $asset->json_log        = json_encode($row);

                            if($asset->save()){
                                $collectionfloor = new CollectionFloor();
                                $collectionfloor->nft_id  = $asset->id;
                                $collectionfloor->floor_price = $request->price;
                                $collectionfloor->save();
                            }

                            $data['response'][$key]['message'] = "NFT added successfully.";
                            
                        }else{
                            $data['response'][$key]['message'] = "NFT already exist on this collection.";
                        }
                        
                    }

                    $Market->api_limit = $Market->api_limit - 1;
                    $Market->save();

                    return response()->json(['status' => true, 'data' => $data]);
                }
            }

        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function AddMarketPlaceNFT(Request $request){

        try{

            $userdata = $request->user();

            if(empty($request->id)){

                $assets = new NftAssets();
               
                $assets->collection_id	= $request->collection_id;
                $assets->name           = $request->name;
                $assets->description	= $request->description;
                $assets->image		    = $request->image;
                $assets->market_link	= $request->url;

                if($assets->save()){

                    $CollectionFloor = new CollectionFloor();
               
                    $CollectionFloor->collection_id	= $request->collection_id;
                    $CollectionFloor->floor_price    = $request->price;

                    $CollectionFloor->save();

                    $UserNfts = new UserNfts();
               
                    $UserNfts->nft_id	  = $assets->id;
                    $UserNfts->user_id    = $userdata->id;

                    $UserNfts->save();

                    $data['message'] = "NFT created Successfully";
                    return response()->json(['status' => true, 'data' => $data]);
                }else{
                    $data['message'] = "Something went wrong.";
                    return response()->json(['status' => false, 'data' => $data]);
                }

            }else{

               
                $collection_id = $request->collection_id;

                $assets = NftAssets::where('id',$request->id)->first();
               
                $assets->collection_id	= $collection_id;
                $assets->name           = $request->name;
                $assets->description	= $request->description;

                if(!str_contains($request->image, 'https://nftagapi')){
                    $assets->image		    = $request->image;
                }
                
                $assets->market_link	= $request->url;

                if($assets->save()){

                    $CollectionFloor = new CollectionFloor();
               
                    $CollectionFloor->collection_id	= $collection_id;
                    $CollectionFloor->floor_price    = $request->price;

                    $CollectionFloor->save();

                    $data['message'] = "NFT Updated Successfully";
                    return response()->json(['status' => true, 'data' => $data]);
                }else{
                    $data['message'] = "Something went wrong.";
                    return response()->json(['status' => false, 'data' => $data]);
                }

            }

        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }

    }

    public function DeleteNftAsset(Request $request,$id){
        try{
            $userdata = $request->user();
 
            $NftAssets = NftAssets::where('id', $id)->first();

            if(!empty($NftAssets)){

                DB::statement("SET foreign_key_checks=0");
                    $NftAssets->Delete();
                DB::statement("SET foreign_key_checks=1");

                $data['message'] = "NFT Deleted Successfully.";
                return response()->json(['status' => true, 'data' => $data]);
            }
            

        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function FetchImageFromUrlAndSaved($url,$type){

        if($type == "collection"){
            $info = pathinfo($url);
            $contents = @file_get_contents($url);

            $permitted_chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
            $newname = substr(str_shuffle($permitted_chars), 0, 16).'.png';

            $file = 'uploads/collection/' .$newname;
            file_put_contents($file, $contents);
            $uploaded_file = new UploadedFile($file, $newname);

            if(empty($newname)){
                $newname = "";
            }
            return $newname;
        }elseif($type == "nfts"){
            $info = pathinfo($url);
            $contents = @file_get_contents($url);

            $permitted_chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
            $newname = substr(str_shuffle($permitted_chars), 0, 16).'.png';

            $file = 'uploads/nfts/' .$newname;
            file_put_contents($file, $contents);
            $uploaded_file = new UploadedFile($file, $newname);

            if(empty($newname)){
                $newname = "";
            }

            return $newname;
        }
        
    }

    public function NFTCrawler(){

        $nfts = NftAssets::all();
 
        foreach($nfts as $nft){
            $NftAssets = NftAssets::where('id', $nft->id)->first();

            $newname = str_replace("?ext=png","",$NftAssets->image);
            $newname = str_replace("?ext=jpg","",$NftAssets->image);
            $newname = str_replace("?ext=","",$NftAssets->image);

            $NftAssets->image           = $newname;
            $NftAssets->save();
        }
    }

    public function Renamer(){

        $files = scandir('uploads/nfts');
 
        foreach($files as $file){

            if($file == '.' || $file == '..') {
                continue;
            }
            
            $newname = str_replace("?ext=png","",$file);
            $newname = str_replace("?ext=jpg","",$file);
            $newname = str_replace("?ext=","",$file);
            
            rename('uploads/nfts/'.$file,'uploads/nfts/'.$newname);
            
        }

    }

    public function ShowAllMyNfts(Request $request){

        $api_key = $request->header('x-api-key');
        try{

            $Market = Markets::where('api_key',$api_key)->first();

            if(empty($Market)){
                return response()->json(['status' => false, 'message' => "Invalid API key provided."]);
            }else{

                if($Market->api_limit > 0){

                    $assets = NftAssets::GetAllNftByMarketKey($api_key);

                    if($assets->isEmpty()){

                        $data['paginate']['current_page'] = "1";
                        $data['paginate']['next_page']    = "1";
                        $data['paginate']['last_page']     = "1";
                        $data['paginate']['total_counts']  = "0";

                        $data['assets'] = array();
                        return response()->json(['status' => true, 'data' => $data]);
                    }else{

                        $data['paginate']['current_page'] = $assets->currentPage();
                        $data['paginate']['next_page']    = $assets->currentPage() + 1;
                        $data['paginate']['last_page']     = $assets->lastPage();
                        $data['paginate']['total_counts']  = $assets->total();

                        foreach($assets as $key => $asset){

                            $data['assets'][$key]['collection_id']		= $asset->collection_id;
                            $data['assets'][$key]['collection_name']	= $asset->collection_name;
                            $data['assets'][$key]['asset_name']		    = $asset->asset_name;
                            $data['assets'][$key]['description']		= $asset->description;
    
                            if(empty($asset->image)){
                                $data['assets'][$key]['asset_image']   = env('APP_URL').'uploads/noimg.jpg';
                            }else{
                                $file_path = env('APP_URL').'uploads/nfts/';
                                $data['assets'][$key]['asset_image']  = $file_path.$asset->image;
                            }
    
                            $data['assets'][$key]['market_link']		= $asset->market_link;
    
                        }
    
                        $Market->api_limit = $Market->api_limit - 1;
                        $Market->save();
    
                        return response()->json(['status' => true, 'data' => $data]);
                    }

                }else{
                    return response()->json(['status' => false, 'message' => "API limit exceed."]);
                }
            }

        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }

    }

    public function GetAllMyNftsByCollectionId(Request $request,$id){

        $api_key = $request->header('x-api-key');
        try{

            
            $Market = Markets::where('api_key',$api_key)->first();

            if(empty($Market)){
                return response()->json(['status' => false, 'message' => "Invalid API key provided."]);
            }else{

                if($Market->api_limit > 0){

                    $assets = NftAssets::GetAllNftByMarketKeyAndCollectionID($api_key,$id);

                    if($assets->isEmpty()){

                        $data['paginate']['current_page'] = "1";
                        $data['paginate']['next_page']    = "1";
                        $data['paginate']['last_page']     = "1";
                        $data['paginate']['total_counts']  = "0";

                        $data['assets'] = array();
                        return response()->json(['status' => true, 'data' => $data]);
                    }else{

                        $data['paginate']['current_page'] = $assets->currentPage();
                        $data['paginate']['next_page']    = $assets->currentPage() + 1;
                        $data['paginate']['last_page']     = $assets->lastPage();
                        $data['paginate']['total_counts']  = $assets->total();

                        foreach($assets as $key => $asset){

                            $data['assets'][$key]['collection_id']		= $asset->collection_id;
                            $data['assets'][$key]['collection_name']	= $asset->collection_name;
                            $data['assets'][$key]['asset_name']		    = $asset->asset_name;
                            $data['assets'][$key]['description']		= $asset->description;
    
                            if(empty($asset->image)){
                                $data['assets'][$key]['asset_image']   = env('APP_URL').'uploads/noimg.jpg';
                            }else{
                                $file_path = env('APP_URL').'uploads/nfts/';
                                $data['assets'][$key]['asset_image']  = $file_path.$asset->image;
                            }
    
                            $data['assets'][$key]['market_link']		= $asset->market_link;
    
                        }
    
                        $Market->api_limit = $Market->api_limit - 1;
                        $Market->save();
    
                        return response()->json(['status' => true, 'data' => $data]);
                    }

                }else{
                    return response()->json(['status' => false, 'message' => "API limit exceed."]);
                }
            }

        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }

    }

    public function GetImagesOfNftCrawler(){
        try{

            $nfts = NftAssets::where('cron_status','0')->get();

            foreach($nfts as $nft){
                $nftdetail = NftAssets::where('id',$nft->id)->first();

                $json_data = json_decode($nftdetail->json_log);

                if(isset($json_data->Preview_URL)){
                    $nftdetail->image = $this->FetchImageFromUrlAndSaved($json_data->Preview_URL,'nfts');
                }else{
                    $nftdetail->image = $this->FetchImageFromUrlAndSaved($json_data->image,'nfts');
                }

                $nftdetail->cron_status = '1';
                
                $nftdetail->save();
            }

            return response()->json(['status' => false, 'message' => "API limit exceed."]);
                

        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

}
