<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;

class CollectionFloor extends Model
{
    //

    public static function GetFloorPrice($id,$days)
    {
        return self::selectraw('*,date(created_at) as Created_date')
        ->where('collection_id',$id)
        ->whereRaw('DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL '.$days.' DAY)')
        ->groupBy('Created_date')
        ->get();
    }

    public static function FloorPriceDateRange($id,$type)
    {
        $query = DB::table('collection_floors');
        $query->where('collection_id',$id);

        $query->selectraw('*,date(created_at) as Created_date');
    
        if($type == "all"){
            $query->groupBy('Created_date');
        }elseif($type == "7d"){
            $query->whereRaw('DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)');
            $query->groupBy('Created_date');
        }elseif($type == "30d"){
            $query->whereRaw('DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)');
            $query->groupBy('Created_date');
        }elseif($type == "24h"){
            $query->whereRaw('created_at >= DATE_SUB(NOW(),INTERVAL 24 HOUR)');
        }
        
        $result = $query->get();
        
        return $result;
    }


    public static function GetUserCollectionValuesWithCollectionID($user_id,$collection_id)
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
        
        where user_id = '.$user_id.' and nft_assets.collection_id = '.$collection_id.' group by created_at'
        ));

        // SELECT sum(V.floor_price) as todayTotal,cast(user_nfts.created_at as date) as created_at  FROM user_nfts

        // left join nft_assets 
        // on nft_assets.id = user_nfts.nft_id
        
        // left join (SELECT * FROM collection_floors WHERE id IN (SELECT MAX(id)
        // FROM collection_floors GROUP BY collection_id))
        
        // AS V ON V.collection_id = nft_assets.collection_id
        
        // where user_id = '.$user_id.' and nft_assets.collection_id = '.$collection_id.' group by created_at'
             
        return $query;
        
    }

    public static function GetUserNFTValuesWithCollectionID($user_id,$collection_id)
    {
        $query = DB::select(DB::raw('
        SELECT sum( nft.floor_price ) as floor_price,cast(user_nfts.created_at as date) as created_at   FROM user_nfts

        left join nft_assets 
        on nft_assets.id = user_nfts.nft_id

        
        left join collection_floors AS nft
        ON nft_assets.id = nft.nft_id 
        
        AND nft.id = (
            SELECT MAX(id)
            FROM collection_floors m2 
            WHERE m2.nft_id = nft_assets.id
        )
        
        where user_id = '.$user_id.' and nft_assets.collection_id = '.$collection_id.''
        ));

        return $query;
        
    }

    public static function GetUserNFTValuesWithNFTID($user_id = null,$nft_id)
    {
        $query = DB::select(DB::raw('
        SELECT sum( nft.floor_price ) as floor_price,cast(user_nfts.created_at as date) as created_at   FROM user_nfts

        left join nft_assets 
        on nft_assets.id = user_nfts.nft_id

        
        left join collection_floors AS nft
        ON nft_assets.id = nft.nft_id 
        
        AND nft.id = (
            SELECT MAX(id)
            FROM collection_floors m2 
            WHERE m2.nft_id = nft_assets.id
        )
        
        where user_id = '.$user_id.' and nft_assets.id = '.$nft_id.''
        ));

        return $query;
        
    }

    public static function GetUserNFTValuesWithOnlyNFTID($nft_id)
    {
        $query = DB::select(DB::raw('
        SELECT sum( nft.floor_price ) as floor_price,cast(user_nfts.created_at as date) as created_at   FROM user_nfts

        left join nft_assets 
        on nft_assets.id = user_nfts.nft_id

        
        left join collection_floors AS nft
        ON nft_assets.id = nft.nft_id 
        
        AND nft.id = (
            SELECT MAX(id)
            FROM collection_floors m2 
            WHERE m2.nft_id = nft_assets.id
        )
        
        where  and nft_assets.id = '.$nft_id.''
        ));

        return $query;
        
    }

}
