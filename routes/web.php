<?php

use Illuminate\Support\Facades\Route;

/** @var \Laravel\Lumen\Routing\Router $router */

/*
|--------------------------------------------------------------------------
| Application Routes
|--------------------------------------------------------------------------
|
| Here is where you can register all of the routes for an application.
| It is a breeze. Simply tell Lumen the URIs it should respond to
| and give it the Closure to call when that URI is requested.
|
*/

Route::get('/', function () use ($router) {
    return $router->app->version();
});

Route::group(['prefix' => 'api'], function () use ($router){
    // ### Auth
    $router->post('/login','AuthController@login');
    $router->post('/register','AuthController@register'); 

    // ### Auth

    // ###  Market 

    $router->get('/GetAllMarkets','MarketsController@GetAllMarkets');
    $router->get('/GetAllCurrencies','MarketsController@GetAllCurrencies');
    $router->get('/ResetApiLimit','MarketsController@ResetApiLimit');
    $router->get('/GetAllMarketPlace','MarketsController@GetAllMarketPlace');
    $router->get('/GetCollectionByMarketID/{id}','CollectionsController@GetCollectionByMarketID');
    
    // ###  Market 

    // ###  Collection  ### 
   
    $router->get('/AddSolseaCollections','CollectionsController@AddSolseaCollections');
    $router->post('/GetAllCollections','CollectionsController@GetAllCollections');

    $router->get('/AddMagicEdenCollections','CollectionsController@AddMagicEdenCollections');
    $router->get('/AddMagicEdenAssetsByCollection','CollectionsController@AddMagicEdenAssetsByCollection');

    // ###  Collection  ### 

    // ###  Controller  ### 
   
    $router->get('/Home','Controller@Home');
    $router->get('/PriceConversion','Controller@PriceConversion');
    $router->get('/GetCollectionsForMarketPlace','Controller@GetCollectionsForMarketPlace');

    // ###  Controller  ### 

    // ###  CollectionFloorController  ### 

    $router->get('/UpdatePrice','CollectionFloorController@UpdatePrice');
    $router->post('/FloorPriceFilter','CollectionFloorController@FloorPriceFilter');

    // ###  CollectionFloorController ### 
    
    // ###  NftAssetsController ### 

    $router->get('/AddAssets','NftAssetsController@AddAssets');
    $router->post('/GetAssetsByCollection','NftAssetsController@GetAssetsByCollection');
    $router->get('/GetNFTByID/{id}','NftAssetsController@GetNFTByID');

    $router->get('/GetImagesOfNftCrawler','NftAssetsController@GetImagesOfNftCrawler');

    // ###  NftAssetsController ### 

    // ###  ContentPagesController ### 

    $router->get('/GetAllContentPages','ContentPagesController@GetAllContentPages');
    $router->post('/GetPageDetailBySlug','ContentPagesController@GetPageDetailBySlug');

    // ###  ContentPagesController ### 

    // ###  NewsController ### 

    $router->get('/AddNews','NewsController@AddNews');
    $router->get('/GetLatestNews','NewsController@GetLatestNews');
    $router->get('/GetNFTSuggestions','Controller@GetNFTSuggestions');

    // ###  NewsController ### 

    // ###  UsersController ### 

    $router->get('/SendEmailVerification','UsersController@SendEmailVerification');
    $router->post('/ForgetPassword','UsersController@ForgetPassword');
    $router->post('/VerifyForgetPasswordCode','UsersController@VerifyForgetPasswordCode');
    $router->post('/ChangeUserPassword','UsersController@ChangeUserPassword');

    // ###  UsersController End ###
    
    $router->get('/AddPrice','PriceConverterController@AddPrice');
   
    // ### Checking For working ###
    $router->get('/Crawler','CollectionsController@Crawler');
    //$router->get('/NFTCrawler','NftAssetsController@NFTCrawler');
    //$router->get('/Renamer','NftAssetsController@Renamer');

    // ### Checking For working End ###

    // ### External API start from here ###
    $router->post('/AddNewCollection','CollectionsController@AddNewCollection');
    $router->get('/ShowAllMyCollection','CollectionsController@ShowAllMyCollection');
    $router->post('/AddNewNFTS','NftAssetsController@AddNewNFTS');

    $router->get('/ShowAllMyNfts','NftAssetsController@ShowAllMyNfts');
    $router->get('/GetAllMyNftsByCollectionId/{id}','NftAssetsController@ShowAllMyNfts');


    $router->group(['middleware' => 'auth'], function () use ($router) {
        // ### Users ### 
        $router->post('/getuserbytoken','UsersController@GetUserDetails');
        $router->post('/UpdateUserPassword','UsersController@UpdateUserPassword');
        $router->post('/UpdateUser','UsersController@UpdateUser');
        $router->post('/ValidateUser','AuthController@ValidateUser');
        $router->get('/GetAllCollectionByToken','UsersController@GetAllCollectionByToken');
        $router->get('/ResendEmailVerification','UsersController@ResendEmailVerification');

        // ### Users End Here ###

        // ### Users NFT's ###
        $router->post('/AddToCollection','UserNftsController@AddToCollection');
        $router->get('/GetAllMyCollection','UserNftsController@GetAllMyCollection');
        $router->post('/RemoveFromCollection','UserNftsController@RemoveFromCollection');
       
        // ### Users NFT's End Here ###
        
        // ### Market Start Here ###
        
        $router->post('/AddNewMarketPlace','MarketsController@AddNewMarketPlace');
        $router->get('/GetUserMarketPlace','MarketsController@GetUserMarketPlace');
        $router->get('/GetUserMarketPlace','MarketsController@GetUserMarketPlace');
        $router->get('/ReGenerateApiKey/{id}','MarketsController@ReGenerateApiKey');
        
        
        // ### Market End Here ###
        
        // ### Collection Start Here ###
        
        $router->post('/UploadCollectionImage','CollectionsController@UploadCollectionImage');
        $router->get('/GetMyCollections','CollectionsController@GetMyCollections');
        $router->post('/AddCollectionManually','CollectionsController@AddCollectionManually');
        $router->get('/GetMyMarketPlaceCollection','CollectionsController@GetMyMarketPlaceCollection');
        $router->get('/DeleteCollection/{id}','CollectionsController@DeleteCollection');
        $router->get('/GetMarketCollectionByID/{id}','CollectionsController@GetMarketCollectionByID');
        
        
        // ### Collection End Here ###
        
        // ### Collection Floor Start Here ###

        // ### NFT's Start Here ###
        $router->post('/UploadNFTImage','NftAssetsController@UploadNFTImage');
        $router->post('/AddNFT','NftAssetsController@AddNFT');
        $router->get('/GetSavedAssetsByCollection/{id}','NftAssetsController@GetSavedAssetsByCollection');
        $router->get('/DeleteNftAsset/{id}','NftAssetsController@DeleteNftAsset');
        $router->post('/AddMarketPlaceNFT','NftAssetsController@AddMarketPlaceNFT');
        // ### NFT's End Here ###
        
        //End Auth
        $router->post('/logout','AuthController@logout');
    });
    
});

$router->group(['prefix' => 'web'], function () use ($router){
    //Auth
    $router->post('/loginForWeb','AuthController@loginForWeb');
    $router->group(['middleware' => 'auth'], function () use ($router) {
        $router->post('/GetUserDetailsForWeb','UsersController@GetUserDetailsForWeb');
        $router->post('/GetAllUsers','UsersController@GetAllUsers');
        $router->post('/GetUserDetailsById/{id}','UsersController@GetUserDetailsById');
        $router->post('/UpdateUserForWeb','UsersController@UpdateUserForWeb');

        $router->post('/GetAllMarketsPlace','MarketsController@GetAllMarketsPlace');
        $router->post('/GetMarketDetailsById/{id}','MarketsController@GetMarketDetailsById');
        $router->post('/UpdateMarket','MarketsController@UpdateMarket');

        $router->post('/GetAllCollectionsForWeb','CollectionsController@GetAllCollectionsForWeb');
        $router->post('/UpdateCollection','CollectionsController@UpdateCollection');

        $router->post('/GetAllNFTS','NftAssetsController@GetAllNFTS');

        $router->post('/GetPageDetailBySlug','ContentPagesController@GetPageDetailBySlug');
        $router->post('/CreateContentPage','ContentPagesController@CreateContentPage');
        $router->post('/GetAllContentPages','ContentPagesController@GetAllContentPages');
        
        $router->post('/Dashboard','Controller@Dashboard');
        
    });
    
});