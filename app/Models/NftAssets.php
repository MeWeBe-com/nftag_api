<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NftAssets extends Model
{
    //

    public static function GetAssetsByID($id)
    {
        return self::select('*','nft_assets.id as nft_id','collections.user_id as owner','collections.name as collection_name','collections.link as collection_link','nft_assets.name as asset_name','markets.name as market_name','nft_assets.description as asset_description' )
        ->leftJoin('collections','nft_assets.collection_id','=','collections.id')
        ->leftJoin('markets','collections.market_id','=','markets.id')
        ->where('nft_assets.id',$id)->first();
    }

    public static function GetMyCollections($id,$user_id)
    {
        return self::select('*','collections.user_id as owner','nft_assets.id as asset_id','collections.id as collection_id','collections.name as collection_name','nft_assets.name as asset_name')
        ->leftJoin('collections','nft_assets.collection_id','=','collections.id')
        ->leftJoin('user_nfts','nft_assets.id','=','user_nfts.nft_id')
        ->where('collections.id',$id)
        ->where('user_nfts.user_id',$user_id)
        ->get();
    }

    
    public static function GetAllNftByMarketKey($key)
    {
        return self::select('*','collections.user_id as owner','nft_assets.id as asset_id','nft_assets.name as asset_name','collections.id as collection_id','collections.name as collection_name')
        ->leftJoin('collections','nft_assets.collection_id','=','collections.id')
        ->leftJoin('markets','collections.market_id','=','markets.id')
        ->where('markets.api_key',$key)
        ->paginate(20);
    }

    public static function GetAllNftByMarketKeyAndCollectionID($key,$id)
    {
        return self::select('*','collections.user_id as owner','nft_assets.id as asset_id','nft_assets.name as asset_name','collections.id as collection_id','collections.name as collection_name')
        ->leftJoin('collections','nft_assets.collection_id','=','collections.id')
        ->leftJoin('markets','collections.market_id','=','markets.id')
        ->where('markets.api_key',$key)
        ->where('nft_assets.collection_id',$id)
        ->paginate(20);
    }
}
