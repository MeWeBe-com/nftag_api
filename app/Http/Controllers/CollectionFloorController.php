<?php

namespace App\Http\Controllers;

use App\Models\CollectionFloor;
use Illuminate\Http\Request;
use App\Models\PriceConverter;

class CollectionFloorController extends Controller
{
    //

    public function UpdatePrice (Request $request){
       
        try{

            $CollectionFloor = CollectionFloor::all();
            $solconverter = PriceConverter::where('type','SOLUSDT')->first();

            foreach($CollectionFloor as $floor){
                $collection_price = CollectionFloor::where('id',$floor->id)->first();

                $actual_price = $collection_price->floor_price / 1000000000;
                $into_price = $actual_price * $solconverter->into_usd;

                $collection_price->floor_price = number_format($into_price,2);;
                $collection_price->save();

            }

            return response()->json(['status' => true, 'message' => "Value Updated."]);
            
        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function FloorPriceFilter(Request $request){
       
        try{

            $floors = CollectionFloor::FloorPriceDateRange($request->collection_id,$request->type);

            if(!empty( $floors)){
                foreach($floors as $key => $floor){
                    $data['map_values'][$key]['value']	= $floor->floor_price;
                    $date = date_create($floor->created_at);
                    $data['map_values'][$key]['date'] =  date_format($date,"Y-m-d");
                }
            }else{
                $data['map_values'] = array();
            }

            return response()->json(['status' => true, 'data' => $data]);
            
        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    
}
