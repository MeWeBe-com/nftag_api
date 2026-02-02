<?php

namespace App\Http\Controllers;

use App\Models\Markets;
use App\Models\NftAssets;
use App\Models\Collections;
use Illuminate\Http\Request;
use App\Models\PriceConverter;
use App\Models\CollectionFloor;
use App\Models\TokenMint;
use Illuminate\Http\UploadedFile;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;

class CollectionsController extends Controller
{
    //

    public function AddSolseaCollections(Request $request){
       
        try{

            $curl = curl_init();

            $response = curl_exec($curl);
            $data = json_decode($response, true);
            header('Content-Type: application/json'); // Specify the type of data
            $ch = curl_init('https://api.all.art/v1/solana'); // Initialise cURL
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1); // This will follow any redirects
            $result = curl_exec($ch); // Execute the cURL statement
            curl_close($ch); // Close the cURL connection
            $result = json_decode($result); // Return the received data

            $solconverter = PriceConverter::where('type','SOLUSDT')->first();


            if(!empty($result->data)){
                foreach($result->data as $key => $row ){
                    if(isset($row->nft_collection->title)){
                        $CollectionExist = Collections::where('name', $row->nft_collection->title)->first();
                        if(empty($CollectionExist)){
                                $collection = new Collections();
                                $collection->market_id      = "1";
                                $collection->name           = $row->nft_collection->title;
                                $collection->description    = $row->nft_collection->description;
                                $collection->slug           = $row->nft_collection->_id;
                                $collection->json_log       = json_encode($row);

                                if($collection->save()){

                                    $collectionfloor = new CollectionFloor();

                                    $collectionfloor->collection_id  = $collection->id;
                                   
                                    $actual_price = $row->nft_collection->floorPrice / 1000000000;
                                    $into_price = $actual_price *  $solconverter->into_usd;
                    
                                    $collectionfloor->floor_price = number_format($into_price,2,'.','');

                                    $collectionfloor->save();

                                }
                        }else{

                            $CollectionFloor = CollectionFloor::where('collection_id', $CollectionExist->id)->orderBy('id', 'desc')->first();
                            if(empty($CollectionFloor)){

                                $actual_price = $row->nft_collection->floorPrice / 1000000000;
                                $into_price = $actual_price *  $solconverter->into_usd;

                                $collectionfloor = new CollectionFloor();
                                $collectionfloor->collection_id  = $CollectionExist->id;
                                $collectionfloor->floor_price    = number_format($into_price,2,'.','');
                                $collectionfloor->save();
                            }else{

                                $actual_price = $row->nft_collection->floorPrice / 1000000000;
                                $into_price = $actual_price *  $solconverter->into_usd;
                               
                                if($CollectionFloor->floor_price != $into_price){
                                    $collectionfloor = new CollectionFloor();
                                    $collectionfloor->collection_id  = $CollectionFloor->collection_id;
                                    $collectionfloor->floor_price    = number_format($into_price,2,'.','');
                                    $collectionfloor->save();
                                }
                            }
                        }
                    }
                }
            }

            return response()->json(['status' => true, 'message' => "Value Updated."]);

        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function GetAllCollections(Request $request){

        try{

            $collections = Collections::where('market_id', $request->id)->get();

            if(!empty($collections)){
                foreach($collections as $key => $collection){
                    $data['collections'][$key]['id']		= $collection->id;
			        $data['collections'][$key]['name']		=  $collection->name;
                    $data['collections'][$key]['slug']		=  $collection->slug;
                }

                return response()->json(['status' => true, 'data' => $data]);
            }else{
                $data['collections'] = array();
                return response()->json(['status' => false, 'data' => $data]);
            }
           
        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }

    }

    public function GetAllCollectionsForWeb (Request $request){

        try{

            $collections = Collections::GetAllCollections($request->market_id);

            if(!empty($collections)){
                foreach($collections as $key => $collection){
                    $data['collections'][$key]['id']		  = $collection->collection_id;
                    $data['collections'][$key]['market_name'] = $collection->market_name;
			        $data['collections'][$key]['name']		  =  $collection->collection_name;
                    $data['collections'][$key]['slug']		  =  $collection->slug;
                }

                return response()->json(['status' => true, 'data' => $data]);
            }else{
                $data['collections'] = array();
                return response()->json(['status' => false, 'data' => $data]);
            }
           
        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }

    }

    public function UpdateCollection(Request $request){

        $userdata = $request->user();

        $Collections =  Collections::where('id', $request->id)->firstOrFail();

        try{
            $Collections->name =  $request->name;
           
            if($Collections->save()){
                return response()->json(['status' => true, 'message' => 'Collection updated successfully']);
            }
        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function GetMyCollections(Request $request){

        try{

            $userdata = $request->user();

            $collections = Collections::GetMyCollections($userdata->id);

            if($collections->isNotEmpty()){
                foreach($collections as $key => $collection){
                    $data['collections'][$key]['id']		= $collection->collection_id;
			        $data['collections'][$key]['name']		=  $collection->collection_name;

                    if($collection->collection_status == "2"){
                        $data['collections'][$key]['creator']		=  true;
                    }else{
                        $data['collections'][$key]['creator']		=  false;
                    }

                }

                return response()->json(['status' => true, 'data' => $data]);
            }else{
                $data['collections'] = array();
                return response()->json(['status' => false, 'data' => $data]);
            }
           
        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }

    }

    public function AddNewCollection(Request $request){
        try{
            $api_key = $request->header('x-api-key');
            
            $Market = Markets::where('api_key',$api_key)->first();

            if(empty($Market)){
                return response()->json(['status' => false, 'message' => "Invalid API key provided."]);
            }else{

                if($Market->api_limit > 0){
                    $CollectionExist = Collections::where('name', $request->name)->first();
                    if(empty($CollectionExist)){
                        $collection = new Collections();
                        $collection->market_id      = $Market->id;
                        $collection->name           = $request->name;
                        $collection->description    = $request->name;
                        $collection->featured_image = $this->FetchImageFromUrlAndSaved($request->featured_image,'collection');
                        $collection->link           = $request->market_url;
                        $collection->collection_status         = "1";
                        $collection->json_log       = json_encode($request);
                        if($collection->save()){
                            $collectionfloor = new CollectionFloor();
                            $collectionfloor->collection_id  = $collection->id;
                            $collectionfloor->floor_price = $request->collection_price;
                            $collectionfloor->save();
                        }

                        $Market->api_limit = $Market->api_limit - 1;
                        $Market->save(); 

                        $data['message'] = "Collection added successfully.";
                        return response()->json(['status' => true, 'data' => $data]);
                     
                    }else{
                        $data['message'] = "Collection Name already exist.";
                        return response()->json(['status' => false, 'data' => $data]);
                    }
                }else{
                    $data['message'] = "API limit exceeded.";
                    return response()->json(['status' => false, 'data' => $data]);
                }
                
            }

        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    //Upload Task Image
    public function UploadCollectionImage(Request $request){

        try{
            
            $userdt = $request->user();
            
            $allowedfileExtension = ['svg','jpg','JPG','jpeg','png','gif'];
            $file = $request->file('image');

            $filename = date('Ymdhis').'_'.$file->getClientOriginalName();
            $extension = $file->getClientOriginalExtension();
            $media_type = explode('/',$file->getMimeType());

            $check = in_array($extension, $allowedfileExtension);

            if ($check){

                $upload = $file->move('uploads/collection/',$filename); 
                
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

    public function AddCollectionManually(Request $request){
        try{
            $userdata = $request->user();

            if(empty($request->id)){
                $Market = Markets::where('user_id',$userdata['id'])->first();
            
                $CollectionExist = Collections::where('name', $request->name)->first();
                if(empty($CollectionExist)){
                    $collection = new Collections();
                    $collection->market_id      = $Market->id;
                    $collection->name           = $request->title;
                    $collection->description    = $request->description;
                    $collection->featured_image = $request->image;
                    $collection->link           = $request->url;
                    $collection->collection_status  = "1";
                    $collection->json_log       = json_encode($request);
                    $collection->save() ; 
    
                    $data['message'] = "Collection added successfully.";
                    return response()->json(['status' => true, 'data' => $data]);
                        
                }else{
                    $data['message'] = "Collection Name already exist.";
                    return response()->json(['status' => false, 'data' => $data]);
                }
            }else{
                $CollectionExist = Collections::where('id', $request->id)->first();

                $CollectionExist->name           = $request->title;
                $CollectionExist->description    = $request->description;
                $CollectionExist->featured_image = $request->image;
                $CollectionExist->link           = $request->url;
                
                $CollectionExist->save();

                $data['message'] = "Collection updated successfully.";
                return response()->json(['status' => true, 'data' => $data]);

            }

        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function GetMyMarketPlaceCollection(Request $request){
        try{
            $userdata = $request->user();

            $Market = Markets::where('user_id',$userdata['id'])->first();

            if(empty($Market)){

                $data['message'] = "No Marketplace collection found.";
                return response()->json(['status' => false, 'data' => $data]);

            }else{

                $Collections = Collections::where('market_id', $Market->id)->get();

                foreach($Collections as $key => $collection){
                    $data['collections'][$key]['id']            = $collection->id;
                    $data['collections'][$key]['name']          = $collection->name;
                    $data['collections'][$key]['description']   = $collection->description;
                    $taskfile_path = env('APP_URL').'uploads/collection/';
                    $data['collections'][$key]['image']         = $taskfile_path.$collection->featured_image;
                    $data['collections'][$key]['link']          = $collection->link;

                    $totalnfts = NftAssets::where('collection_id',$collection->id)->get();

                    $data['collections'][$key]['count']          = $totalnfts->count();
                }
               
                return response()->json(['status' => true, 'data' => $data]);
            }

        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function DeleteCollection(Request $request,$id){
        try{
            $userdata = $request->user();

            $Market = Markets::where('user_id',$userdata['id'])->first();

            if(empty($Market)){

                $data['message'] = "Something went wrong.";
                return response()->json(['status' => false, 'data' => $data]);

            }else{
                
                $Collections = Collections::where('id', $id)->where('market_id', $Market->id)->first();

                if(!empty($Collections)){
                    $Collections->Delete();

                    $data['message'] = "Collection Deleted Successfully.";
                    return response()->json(['status' => true, 'data' => $data]);
                }
                
            }

        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function GetMarketCollectionByID(Request $request,$id){
        try{
            $userdata = $request->user();
                
            $Collection = Collections::where('id', $id)->first();

            if(!empty($Collection)){
                $data['collection']['id'] = $Collection->id;
                $data['collection']['name'] = $Collection->name;
                $data['collection']['description'] = $Collection->description;
                $data['collection']['url'] = $Collection->link;
                $data['collection']['image'] = $Collection->featured_image;
                $taskfile_path = env('APP_URL').'uploads/collection/';
                $data['collection']['file']         = $taskfile_path.$Collection->featured_image;
                $data['collection']['status'] = $Collection->collection_status;

                return response()->json(['status' => true, 'data' => $data]);
            }else{
                $data['collection'] = array();
                return response()->json(['status' => true, 'data' => $data]);
            }
                
           

        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function FetchImageFromUrlAndSaved($url,$type){

        if($type == "collection"){
            $info = pathinfo($url);
            $contents = file_get_contents($url);

            $permitted_chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
            $original = substr(str_shuffle($permitted_chars), 0, 16).'.png';

            $file = 'uploads/collection/' . $original;
            file_put_contents($file, $contents);
            $uploaded_file = new UploadedFile($file, $original);

            return $original;

        }elseif($type == "nfts"){
            $info = pathinfo($url);
            $contents = file_get_contents($url);
            $permitted_chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
            $original = substr(str_shuffle($permitted_chars), 0, 16).'.png';

            $file = 'uploads/nfts/' . $original;
            file_put_contents($file, $contents);
            $uploaded_file = new UploadedFile($file, $original);

            return $original;
        }
        
    }

    public function Crawler(){

       $collections = Collections::where('market_id','1')->get();

        foreach( $collections as $collection){

            $CollectionExist = Collections::where('id', $collection->id)->first();

            $CollectionExist->link           = 'https://solsea.io/collection/'.$collection->slug;
            
            $CollectionExist->save();
            
            
        }
        
    }

    public function GetCollectionByMarketID(Request $request,$id){
        try{
            $userdata = $request->user();
                
            $Collection = Collections::where('market_id', $id)->get();

            if($Collection->isNotEmpty()){
                foreach($Collection as $key => $collection){

                    $data['collection'][$key]['id'] = $collection['id'];
                    $data['collection'][$key]['name'] = $collection['name'];
                    $data['collection'][$key]['description'] = $collection['description'];
                    $data['collection'][$key]['url'] = $collection['link'];

                    if(empty($collection['featured_image'])){
                        $nofile_path = env('APP_URL').'uploads/';
                        $data['collection'][$key]['image']   = env('APP_URL').'uploads/noimg.jpg';
                    }else{
                        $file_path = env('APP_URL').'uploads/collection/';
                        $data['collection'][$key]['image'] = $file_path.$collection['featured_image'];
                    }
                    
                    $data['collection'][$key]['status'] = $collection['collection_status']; 
                }

                return response()->json(['status' => true, 'data' => $data]);
            }else{
                $data['collection'] = array();
                return response()->json(['status' => true, 'data' => $data]);
            }
                
           

        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }


    public function ShowAllMyCollection(Request $request){
        try{
            $api_key = $request->header('x-api-key');
            
            $Market = Markets::where('api_key',$api_key)->first();

            if(empty($Market)){
                return response()->json(['status' => false, 'message' => "Invalid API key provided."]);
            }else{

                if($Market->api_limit > 0){
                    $Collections = Collections::where('market_id', $Market->id)->get();

                    foreach($Collections as $key => $collection){
                        $data['Collections'][$key]['id'] = $collection->id;
                        $data['Collections'][$key]['description'] = $collection->description;
                        $data['Collections'][$key]['featured_image'] = $collection->featured_image;
                        $data['Collections'][$key]['link'] = $collection->link;
                    }

                    $Market->api_limit = $Market->api_limit - 1;
                    $Market->save();
                        
                    $data['message'] = "Collection added successfully.";
                    return response()->json(['status' => true, 'data' => $data]);

                }else{
                    $data['message'] = "API limit exceeded.";
                    return response()->json(['status' => false, 'data' => $data]);
                }
                
            }

        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function AddMagicEdenCollections(Request $request){
       
        try{
 
            $ch = curl_init();
            header('Content-Type: application/json'); // Specify the type of data
            $ch = curl_init('api-mainnet.magiceden.dev/v2/collections?offset=0&limit=500'); // Initialise cURL
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1); // This will follow any redirects
            $result = curl_exec($ch); // Execute the cURL statement
            curl_close($ch); // Close the cURL connection
            $result = json_decode($result); // Return the received data

            //$solconverter = PriceConverter::where('type','SOLUSDT')->first();
            $market_id = "2";
            if(!empty($result)){
                foreach($result as $key => $row ){
                    if(isset($row->name)){
                        $CollectionExist = Collections::where('name', $row->name)->where('market_id', $market_id)->first();
                        if(empty($CollectionExist)){
                            $collection = new Collections();
                            $collection->market_id      = $market_id;
                            $collection->name           = $row->name;
                            $collection->description    = $row->description;
                            $collection->slug           = $row->symbol;
                            $collection->featured_image = $this->FetchImageFromUrlAndSaved($row->image,'collection');
                            $collection->json_log       = json_encode($row);
                            if($collection->save()){
                            //if(1 == 1){
                                $collection_id = $collection->id;
                                $ch = curl_init();
                                header('Content-Type: application/json'); // Specify the type of data
                                $ch = curl_init('https://api-mainnet.magiceden.dev/v2/collections/'.$row->symbol.'/listings?offset=0&limit=20'); // Initialise cURL
                                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1); // This will follow any redirects
                                $result = curl_exec($ch); // Execute the cURL statement
                                curl_close($ch); // Close the cURL connection
                                $results = json_decode($result); // Return the received data
                                foreach($results as $row){
                                    $tokenExist = TokenMint::where('collection_id', $collection_id)->where('token_mint', $row->tokenMint)->first();
                                    if(empty($tokenExist)){
                                        $TokenMint = new TokenMint();
                                        $TokenMint->collection_id      = $collection_id;
                                        $TokenMint->token_mint         = $row->tokenMint;
                                        $TokenMint->save();
                                    }
                                }
                            }
                        }
                    }
                }
            }

            return response()->json(['status' => true, 'message' => "Value Updated."]);

        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function AddMagicEdenAssetsByCollection(Request $request){
        try{
            $tokens = TokenMint::all();
            $solconverter = PriceConverter::where('type','SOLUSDT')->first();
            foreach($tokens as $token){
                $ch = curl_init();
                header('Content-Type: application/json'); // Specify the type of data
                $ch = curl_init('https://api-mainnet.magiceden.dev/v2/tokens/'.$token->token_mint.'/'); // Initialise cURL
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1); // This will follow any redirects
                $result = curl_exec($ch); // Execute the cURL statement
                curl_close($ch); // Close the cURL connection
                $results = json_decode($result); // Return the received data
                
                if(!empty($results)){  
                    if(isset($results->name)){
                        $nftExist = NftAssets::where('name', $results->name)->where('collection_id', $token->collection_id)->first();
                        if(empty($nftExist)){
                            $asset = new NftAssets();
                            $asset->collection_id  =  $token->collection_id;
                            $asset->name           = $results->name;
                            $asset->image           = $this->FetchImageFromUrlAndSaved($results->image,'nfts');
                            $asset->market_link    = "https://magiceden.io/item-details/".$results->mintAddress;
                            $asset->json_log       = json_encode($results);

                            if($asset->save()){
                                $ch = curl_init();
                                header('Content-Type: application/json'); // Specify the type of data
                                $ch = curl_init('https://api-mainnet.magiceden.dev/v2/tokens/'.$results->mintAddress.'/listings'); // Initialise cURL
                                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1); // This will follow any redirects
                                $result = curl_exec($ch); // Execute the cURL statement
                                curl_close($ch); // Close the cURL connection
                                $newresult = json_decode($result); // Return the received data

                                if(!empty($newresult)){
                                    $CollectionFloor = CollectionFloor::where('nft_id', $asset->id)->orderBy('id', 'desc')->first();
                                    if(empty($CollectionFloor)){
                                        $collectionfloor = new CollectionFloor();
                                        
                                        $into_price = $newresult[0]->price *  $solconverter->into_usd;

                                        $collectionfloor->nft_id  = $asset->id;
                                        $collectionfloor->floor_price    = number_format($into_price,2,'.','');
                                        $collectionfloor->save();
                                    }else{
                                        $into_price = $newresult[0]->price *  $solconverter->into_usd;
                                    
                                        if($CollectionFloor->floor_price != $into_price){
                                            $collectionfloor = new CollectionFloor();
                                            $collectionfloor->nft_id  = $asset->id;
                                            $collectionfloor->floor_price    = number_format($into_price,2,'.','');
                                            $collectionfloor->save();
                                        }
                                    }
                                }
                                
                            }else{
                                continue;
                            }
                        }
                    }
                }
            }
            
            return response()->json(['status' => true, 'message' => "Value Updated."]);
        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    
}
