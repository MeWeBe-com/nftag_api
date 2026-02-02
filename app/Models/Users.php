<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;
use Laravel\Passport\HasApiTokens;
use Illuminate\Auth\Authenticatable;
use Laravel\Lumen\Auth\Authorizable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;

class Users extends Model implements AuthenticatableContract, AuthorizableContract
{
    use Authenticatable, Authorizable, HasFactory, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'email',
    ];

    /**
     * The attributes excluded from the model's JSON form.
     *
     * @var array
     */
    protected $hidden = [
        'password',
    ];

    public  static 
    function GetTopRated(){

        $query = DB::table('nft_assets');
        $query->leftJoin('collection_floors','nft_assets.collection_id','=','collection_floors.collection_id');
        
        $query->selectraw('*,nft_assets.id as nft_id,max(collection_floors.floor_price) as highest');

        $query->orderBy('highest','desc');
        $query->groupBy('collection_floors.collection_id');
        $query->limit(6)->get();

        $result = $query->limit(10)->get();

        return $result;
    }

    public  static 
    function GetTopGainer(){

        $query = DB::table('nft_assets');
        $query->leftJoin('collection_floors','nft_assets.collection_id','=','collection_floors.collection_id');
     
        $query->select('*','nft_assets.id as nft_id');
        $query->groupBy('collection_floors.collection_id');
        $result = $query->limit(10)->get(); 

        return $result;
    }

    public  static 
    function GetTopLoser(){

        $query = DB::table('nft_assets');
        $query->leftJoin('collection_floors','nft_assets.collection_id','=','collection_floors.collection_id');

        $query->select('*','nft_assets.id as nft_id');
        $query->groupBy('collection_floors.collection_id');
        $result = $query->limit(10)->get(); 

        return $result;

    }
}
