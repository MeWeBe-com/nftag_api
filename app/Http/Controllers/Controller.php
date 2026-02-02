<?php

namespace App\Http\Controllers;

use App\Models\News;
use App\Models\Users;
use App\Models\Collections;
use Illuminate\Http\Request;
use App\Models\CollectionFloor;
use Illuminate\Support\Facades\DB;
use Laravel\Lumen\Routing\Controller as BaseController;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;

class Controller extends BaseController
{
    //

    public function Dashboard(){

        try{

            $users = DB::table('users')->count();
            $markets = DB::table('markets')->count();
            $collections = DB::table('collections')->count();
            $nft_assets = DB::table('nft_assets')->count();

            $data['users'] = $users;
            $data['markets'] = $markets;
            $data['collections'] = $collections;
            $data['nft_assets'] = $nft_assets;

            return response()->json(['status' => true, 'data' => $data]);

        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
        
    }

    public function Home(Request $request){

        try{

            $GetTopRated = Users::GetTopRated();

            foreach($GetTopRated as $top => $row){

                $data['assets']['top'][$top]['id']				= $row->nft_id;

                if(empty($row->image)){
                    $data['assets']['top'][$top]['asset_image']   = env('APP_URL').'uploads/noimg.jpg';
                }else{
                    $data['assets']['top'][$top]['asset_image'] = env('APP_URL').'uploads/nfts/'.$row->image;
                }

                $data['assets']['top'][$top]['asset_name']		= $row->name;
                $data['assets']['top'][$top]['type']			= "top";
                $data['assets']['top'][$top]['percetage']		= rand(0,10);
                $data['assets']['top'][$top]['price']			= number_format($row->floor_price ,2);
                $data['assets']['top'][$top]['permalink']		= $row->market_link;

                $floors = CollectionFloor::GetFloorPrice($row->collection_id,2);
                foreach($floors as $key => $floor){
                    $data['assets']['top'][$top]['map_values'][$key]['value']	= $floor['floor_price'];
                    $date = date_create($floor['created_at']);
                    $data['assets']['top'][$top]['map_values'][$key]['date'] =  date_format($date,"Y-m-d");
                }

            }

            if(empty($data['assets']['top'])){
                $data['assets']['top'] = array();
            }

            $GetTopGainer = Users::GetTopGainer();

            foreach($GetTopGainer as $gainer => $row){
                $data['assets']['gainer'][$gainer]['id']				= $row->nft_id;

                if(empty($row->image)){
                    $data['assets']['gainer'][$gainer]['asset_image']   = env('APP_URL').'uploads/noimg.jpg';
                }else{
                    $file_path = env('APP_URL').'uploads/nfts/';
                    $data['assets']['gainer'][$gainer]['asset_image'] = $file_path.$row->image;
                }

                $data['assets']['gainer'][$gainer]['asset_name']		= $row->name;
                $data['assets']['gainer'][$gainer]['type']			= "top";
                $data['assets']['gainer'][$gainer]['percetage']		= rand(0,10);
                $data['assets']['gainer'][$gainer]['price']			= number_format($row->floor_price  ,2);
                $data['assets']['gainer'][$gainer]['permalink']		= $row->market_link;
                $floors = CollectionFloor::GetFloorPrice($row->collection_id,2);
                foreach($floors as $key => $floor){
                    $data['assets']['gainer'][$gainer]['map_values'][$key]['value']	= $floor['floor_price'];
                    $date = date_create($floor['created_at']);
                    $data['assets']['gainer'][$gainer]['map_values'][$key]['date'] =  date_format($date,"Y-m-d");
                }
            }

            if(empty($data['assets']['gainer'])){
                $data['assets']['gainer'] = array();
            }

            $GetTopLoser = Users::GetTopLoser();

            foreach($GetTopLoser as $losers => $row){
                $data['assets']['losers'][$losers]['id']				= $row->nft_id;

                if(empty($row->image)){
                    $data['assets']['losers'][$losers]['asset_image']   = env('APP_URL').'uploads/noimg.jpg';
                }else{
                    $file_path = env('APP_URL').'uploads/nfts/';
                    $data['assets']['losers'][$losers]['asset_image'] = $file_path.$row->image;
                }

                $data['assets']['losers'][$losers]['asset_name']		= $row->name;
                $data['assets']['losers'][$losers]['type']			= "top";
                $data['assets']['losers'][$losers]['percetage']		= rand(0,10);
                $data['assets']['losers'][$losers]['price']			= number_format($row->floor_price  ,2);
                $data['assets']['losers'][$losers]['permalink']		= $row->market_link;

                $floors = CollectionFloor::GetFloorPrice($row->collection_id,2);
                foreach($floors as $key => $floor){
                    $data['assets']['losers'][$losers]['map_values'][$key]['value']	= $floor['floor_price'];
                    $date = date_create($floor['created_at']);
                    $data['assets']['losers'][$losers]['map_values'][$key]['date'] =  date_format($date,"Y-m-d");
                }
            }

            if(empty($data['assets']['losers'])){
                $data['assets']['losers'] = array();
            }

            $news = News::GetNews();

            if(!empty($news)){
                foreach($news as $key => $row ){
                    $data['assets']['News'][$key]['news_by']    = $row->creator;
                    $data['assets']['News'][$key]['news_title']           = (!empty($row->title)) ? $row->title : "anonymous";
                    $data['assets']['News'][$key]['news_description']     = $row->description;
                    $data['assets']['News'][$key]['news_link']            = $row->link;
                    $data['assets']['News'][$key]['news_image']           = $row->image_url;
                    $data['assets']['News'][$key]['news_time']            = $row->publish_date;
                }
                return response()->json(['status' => true, 'data' => $data]);
            }

        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function GetNFTSuggestions(){

        try{

            $GetTopRated = Users::GetTopRated();

            foreach($GetTopRated as $key => $asset){

                $data['assets'][$key]['id']				= $asset->nft_id;
                $data['assets'][$key]['name']	        = $asset->name;
                $data['assets'][$key]['description']	= $asset->description;

                if(empty($asset->image)){
                    $data['assets'][$key]['image']   = env('APP_URL').'uploads/noimg.jpg';
                }else{
                    $file_path = env('APP_URL').'uploads/nfts/';
                    $data['assets'][$key]['image'] = $file_path.$asset->image;
                }

                
                $data['assets'][$key]['price']			= number_format($asset->floor_price ,2);
                $data['assets'][$key]['market_link']	= $asset->market_link;

            }

            return response()->json(['status' => true, 'data' => $data]); 

        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage() ]);
        }
        
    }

    public function PriceConversion(){

        try{

            $url = 'https://sandbox-api.coinmarketcap.com/v2/tools/price-conversion';
            $parameters = [
            'amount' => '1',
            'symbol' => 'SOL'
            ];

            $headers = [
            'Accepts: application/json',
            'X-CMC_PRO_API_KEY: c29c6404-adc6-48e2-8d45-5b6089434b76'
            ];
            $qs = http_build_query($parameters); // query string encode the parameters
            $request = "{$url}?{$qs}"; // create the request URL


            $curl = curl_init(); // Get cURL resource
            // Set cURL options
            curl_setopt_array($curl, array(
            CURLOPT_URL => $request,            // set the request URL
            CURLOPT_HTTPHEADER => $headers,     // set the headers 
            CURLOPT_RETURNTRANSFER => 1         // ask for raw response instead of bool
            ));

            $response = curl_exec($curl); // Send the request, save the response
            print_r(json_decode($response)); // print json decoded response
            curl_close($curl); // Close request

        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage() ]);
        }
        
    }

    public function GetCollectionsForMarketPlace(){

        try{

            $collections = Collections::paginate(20);

            $data['paginate']['current_page']   = $collections->currentPage();
            $data['paginate']['next_page']      = $collections->currentPage() + 1;
            $data['paginate']['lastPage']       = $collections->lastPage();
            $data['paginate']['total_pages']    = $collections->total();

            foreach($collections as $key => $collection){
                $data['collection'][$key]['id']  	= $collection['id'];
                $data['collection'][$key]['name']  	= $collection['name'];
                $data['collection'][$key]['link']  	= "https://solsea.io/collection/".$collection['slug'];

                $CollectionFloor = CollectionFloor::where('collection_id', $collection['id'])->orderBy('id', 'desc')->first();
                $data['collection'][$key]['floor_price']  	= number_format($CollectionFloor->floor_price,2);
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

    public function Checker(){
        dd("heelo");
    }
}
