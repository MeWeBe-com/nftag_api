<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;

class UserNfts extends Model
{
    //

    public static function GetTotalValueOfNFT($id)
    {
        return self::selectraw('sum(collection_floors.floor_price) as sum')
        ->leftJoin('nft_assets','nft_assets.id','=','user_nfts.nft_id')
        ->leftJoin('collections','collections.id','=','nft_assets.collection_id')
        ->leftJoin('collection_floors','collection_floors.collection_id','=','collections.id')
        ->where('user_nfts.user_id',$id)
        
        ->first();
    }

    public static function GetTotalValueOfCollection($id,$user_id)
    {
        return self::selectraw('sum(collection_floors.floor_price) as sum')
        ->leftJoin('nft_assets','nft_assets.id','=','user_nfts.nft_id')
        ->leftJoin('collections','collections.id','=','nft_assets.collection_id')
        ->leftJoin('collection_floors','collection_floors.collection_id','=','collections.id')
        ->where('collection_floors.collection_id',$id)
        ->where('user_nfts.user_id',$user_id)
        ->first();
    }

    public static function GetUserCollectionValues($user_id)
    {
       

        $query = DB::select(DB::raw('
        SELECT sum(CASE WHEN V.floor_price IS NULL THEN nft.floor_price ELSE V.floor_price END) as todayTotal,cast(user_nfts.created_at as date) as created_at   FROM user_nfts

        left join nft_assets 
        on nft_assets.id = user_nfts.nft_id

        left join collection_floors AS V
        ON nft_assets.collection_id = V.collection_id 
        
        AND V.id = (
            SELECT MAX(id)
            FROM collection_floors m2 
            WHERE m2.collection_id = nft_assets.collection_id
        )
        
        left join collection_floors AS nft
        ON nft_assets.id = nft.nft_id 
        
        AND nft.id = (
            SELECT MAX(id)
            FROM collection_floors m2 
            WHERE m2.nft_id = nft_assets.id
        )
        
        where user_id = '.$user_id.' group by created_at
        
        '));

        // SELECT sum(V.floor_price) as todayTotal,cast(user_nfts.created_at as date) as created_at  FROM user_nfts

        // left join nft_assets 
        // on nft_assets.id = user_nfts.nft_id
        
        // left join (SELECT * FROM collection_floors WHERE id IN (SELECT MAX(id)
        // FROM collection_floors GROUP BY collection_id))
        
        // AS V ON V.collection_id = nft_assets.collection_id
        
        // where user_id = '.$user_id.' group by created_at

        
                
        return $query;
        
    }
}
