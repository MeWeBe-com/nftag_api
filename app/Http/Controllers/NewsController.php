<?php

namespace App\Http\Controllers;

use App\Models\News;
use Illuminate\Http\Request;

class NewsController extends Controller
{
    //
    public function AddNews(Request $request){
       
        try{

            $result = file_get_contents('https://newsdata.io/api/1/news?apikey=pub_4498ae77b72aa3775cea8608c8daf80879fa&q=nft');
            $result = json_decode($result,true);

            if(!empty($result['results'])){
                foreach($result['results'] as $key => $row ){
                    $News = new News();
                    $News->creator              = $row['creator'][0];
                    $News->title                = $row['title'];
                    $News->description          = $row['description'];
                    $News->link                 = $row['link'];
                    $News->featured_image       = $row['image_url'];
                    $date = date_create($row['pubDate']);
                    $News->publish_date          =  date_format($date,"Y-m-d H:i:s");
                    $News->save();
                }
            }

        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function GetLatestNews(Request $request){
       
        try{

            $news = News::GetNews();

            $data['news']['slider'][0]['news_image']		= "https://cdn.pixabay.com/photo/2018/01/18/07/31/bitcoin-3089728_960_720.jpg";
			$data['news']['slider'][0]['news_title']		= "Bitcoin price can't find its footing, but BTC fundamentals nspire confidence, as ETH is goin up and up.";
			$data['news']['slider'][0]['news_by']		=  "John Doe";
			$data['news']['slider'][0]['news_time']		=  "3h ago";
            $data['news']['slider'][0]['news_link']     = "https://www.binance.com/en/support/announcement/eb1ac42669f94590a0e7366c049f9849";
		
			$data['news']['slider'][1]['news_image']		="https://media.istockphoto.com/vectors/futuristic-golden-bitcoin-digital-currency-computer-circuit-board-vector-id1299615596?s=612x612";
			$data['news']['slider'][1]['news_title']		="Introducing Anchor Protocol (ANC) on Binance Launchpool! Farm ANC by Staking BNB, LUNA and BUSD Tokens";
			$data['news']['slider'][1]['news_by']		="Jane Doe";
			$data['news']['slider'][1]['news_time']		= "4h ago";
            $data['news']['slider'][1]['news_link']     = "https://www.binance.com/en/support/announcement/881aa8c6572d403b9eec22c814614153";
		
			$data['news']['slider'][2]['news_image']		="https://media.istockphoto.com/vectors/investment-and-exchange-electronic-currencies-concept-vector-id1323184958?s=612x612";
			$data['news']['slider'][2]['news_title']		="Notice Regarding the Helium (HNT) Issue";
			$data['news']['slider'][2]['news_by']		= "Micheal Jackson";
			$data['news']['slider'][2]['news_time']		= "5h ago";
            $data['news']['slider'][2]['news_link']     = "https://www.binance.com/en/support/announcement/c2302b0424864ac6a102411d1dee303e";
		
			$data['news']['slider'][3]['news_image']		="https://cdn.pixabay.com/photo/2017/12/17/14/12/bitcoin-3024279_960_720.jpg";
			$data['news']['slider'][3]['news_title']		="Dual Investment Giveaway - 30,000 BUSD to Be Shared!";
			$data['news']['slider'][3]['news_by']		="Shane Watson";
			$data['news']['slider'][3]['news_time']		= "6h ago";
            $data['news']['slider'][3]['news_link']     = "https://www.binance.com/en/support/announcement/e6de0a1dca5e49bea0b334304535934a";
		
			$data['news']['slider'][4]['news_image']		="https://cdn.pixabay.com/photo/2018/01/26/18/21/matrix-3109378_960_720.jpg";
			$data['news']['slider'][4]['news_title']		="SAND Staking Special: Enjoy Up to 24.50% APY and Share 18,900 SAND in Rewards";
			$data['news']['slider'][4]['news_by']		= "James Clarke";
			$data['news']['slider'][4]['news_time']		= "7h ago";
            $data['news']['slider'][4]['news_link']     = "https://www.binance.com/en/support/announcement/8bd474c77c55450fbe828ec536963162";
           
            if(!empty($news)){
                foreach($news as $key => $row ){
                    $data['news']['latest'][$key]['news_by']              = $row->creator;
                    $data['news']['latest'][$key]['news_title']                = $row->title;
                    $data['news']['latest'][$key]['news_description']          = $row->description;
                    $data['news']['latest'][$key]['news_link']                 = $row->link;
                    $data['news']['latest'][$key]['news_image']       = $row->image_url;

                    $date = date_create($row->pubDate);

                    $data['news']['latest'][$key]['news_time']         =  date_format($date,"Y-m-d H:i:s");
        
                }
                
                return response()->json(['status' => true, 'data' => $data]);
            }else{
                $data['message'] = "Something went wrong.";
                return response()->json(['status' => false, 'data' => $data]);
            }

        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }
}
