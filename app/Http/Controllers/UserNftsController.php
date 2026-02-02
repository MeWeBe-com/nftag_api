<?php

namespace App\Http\Controllers;

use App\Models\UserNfts;
use App\Models\NftAssets;
use Illuminate\Http\Request;
use App\Models\CollectionFloor;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;

class UserNftsController extends Controller
{
    //

    public function AddToCollection(Request $request){

        try{

            $userdata = $request->user();
            $nft_id =  $request->nft_id;

            $NFTExists = UserNfts::where('user_id',$userdata['id'])->where('nft_id',$request->nft_id)->first();

            if(empty($NFTExists)){
                $user_nft = New UserNfts();

                $user_nft->nft_id	= $nft_id;
                $user_nft->user_id	= $userdata['id'];
                
                $user_nft->save();

                $data['message'] = "NFT successfully added to your collection.";
                return response()->json(['status' => true, 'data' => $data]);
            }else{

                $data['message'] = "NFT already exist.";
                return response()->json(['status' => false, 'data' => $data]);

            }

        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }

    }

    public function RemoveFromCollection(Request $request){

        try{

            $userdata = $request->user();
            $nft_id =  $request->nft_id;

            $NFTExists = UserNfts::where('user_id',$userdata['id'])->where('nft_id',$request->nft_id)->first();

            if(!empty($NFTExists)){

                $NFTExists->delete();
               
                $data['message'] = "NFT successfully remove from your collection.";
                return response()->json(['status' => true, 'data' => $data]);
            }else{

                $data['message'] = "No Nft collection found.";
                return response()->json(['status' => false, 'data' => $data]);

            }

        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }

    }

    public function GetAllMyCollection(Request $request){

        try{

            $userdata = $request->user();

            if($userdata['user_type'] == 3){
                $data = array();
                return response()->json(['status' => true, 'data' => $data]);
            }

            $assets = UserNfts::where('user_id', $userdata->id)->orderby('user_nfts.id','desc')->get();

            $ChartValues = UserNfts::GetUserCollectionValues($userdata->id);
           
            $lastvalue = 0 ;
            foreach($ChartValues as $key => $value){
                $floor_price = $lastvalue + $value->todayTotal;

                $data['chartvalue'][$key]['floor_price']  = number_format($floor_price ,2);
                $date = date_create($value->created_at);
                $data['chartvalue'][$key]['created_at']   =  date_format($date,"Y-m-d");

                $lastvalue = $floor_price ;
            }

            //$SumAmount = UserNfts::GetTotalValueOfNFT($userdata->id);

            $data['TotalValue'] = 0;

            if(!empty($assets)){
                foreach($assets as $key => $asset){

                    $UserNFT = NftAssets::where('id', $asset->nft_id)->first();
                    $data['assets'][$key]['id']				= $UserNFT->id;
                    $data['assets'][$key]['collection_id']	= $UserNFT->collection_id;
					$data['assets'][$key]['name']	        = $UserNFT->name;
					$data['assets'][$key]['description']	= $UserNFT->description;

                    if(empty( $UserNFT->image)){
                        $data['assets'][$key]['image']   = env('APP_URL').'uploads/noimg.jpg';
                    }else{
                        $data['assets'][$key]['image'] = env('APP_URL').'uploads/nfts/'.$UserNFT->image;
                    }

                    $data['assets'][$key]['market_link']	= $UserNFT->market_link;

                    $CollectionFloor = CollectionFloor::where('collection_id', $UserNFT->collection_id)->orderBy('id', 'desc')->first();
                    
                    if(!empty($CollectionFloor)){
                        $data['assets'][$key]['floor']['floor_price']  = number_format($CollectionFloor->floor_price ,2);
                        $date = date_create($CollectionFloor->created_at);
                        $data['assets'][$key]['floor']['created_at']   =  date_format($date,"d-m-Y");

                        $data['TotalValue'] += $CollectionFloor->floor_price;
                    }else{
                        $nftFloor = CollectionFloor::GetUserNFTValuesWithNFTID($userdata->id,$UserNFT->id);
                        $data['assets'][$key]['floor']['floor_price']  = number_format($nftFloor[0]->floor_price ,2);
                        $date = date_create($nftFloor[0]->created_at);
                        $data['assets'][$key]['floor']['created_at']   =  date_format($date,"d-m-Y");

                        $data['TotalValue'] += $nftFloor[0]->floor_price;
                    }
                }
            }

            $data['TotalValue'] = number_format($data['TotalValue'],2);

            return response()->json(['status' => true, 'data' => $data]);
           
        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }

    }

   

}
