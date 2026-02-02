<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Collections extends Model
{
    //

    public static function GetAllCollections($id)
    {
        return self::select('*','collections.id as collection_id','markets.name as market_name','collections.name as collection_name')
        ->leftJoin('markets','markets.id','=','collections.market_id')
        ->where('collections.market_id',$id)
        ->get();
    }

    public static function GetMyCollections($id)
    {
        
        return self::select('collections.id as collection_id',
        'collections.collection_status as collection_status','collections.name as collection_name')
        ->leftJoin('nft_assets','nft_assets.collection_id','=','collections.id')
        ->leftJoin('user_nfts','nft_assets.id','=','user_nfts.nft_id')
        ->where('collections.user_id',$id)
        ->orwhere('user_nfts.user_id',$id)
        ->groupBy('collections.id')
        ->get();
    }
}
