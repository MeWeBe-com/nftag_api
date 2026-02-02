<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;
use App\Models\ContentPages;
use Illuminate\Http\Request;

class ContentPagesController extends Controller
{
    //

       //Create New Task
       public function GetAllContentPages(Request $request){

        try{
            
            $ContentPages = ContentPages::all();

            if(!empty($ContentPages)){
                foreach($ContentPages as $key => $page){
                    $data['pages'][$key]['id']            = $page->id;
                    $data['pages'][$key]['page_name']     = $page->page_name;
                    $data['pages'][$key]['page_slug']     = $page->page_slug;
                    $data['pages'][$key]['page_content']  = $page->page_content;
                }
            }else{
                $data['pages'] = array();
            }

            return response()->json(['status' => true, 'data' => $data]);
           
        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function GetPageDetailBySlug(Request $request){

        try{
            
            $ContentPages = ContentPages::where('page_slug',$request->page)->first();

            if(!empty($ContentPages)){
                $data['id']            = $ContentPages->id;
                $data['page_name']     = $ContentPages->page_name;
                $data['page_slug']     = $ContentPages->page_slug;
                $data['page_content']  = $ContentPages->page_content;
                
            }else{
                $data['message'] = "No page Found.";
            }

            return response()->json(['status' => true, 'data' => $data]);
           
        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }


     //Create New Task
     public function CreateContentPage(Request $request){

        try{

            if(empty($request->id)){
                $faqs = new ContentPages();    

                $faqs->page_name         = $request->page_name;
                $faqs->page_slug         = Str::slug($request->page_name, "-");
                $faqs->page_content      = $request->page_content;

                if($faqs->save()){

                    $data['message'] = "Page Created Successfully.";
                    return response()->json(['status' => true, 'data' => $data]);
                }

            }else{

                $faqs = ContentPages::where('id',$request->id)->first();

                $faqs->page_name         = $request->page_name;
                $faqs->page_content      = $request->page_content;

                if($faqs->save()){

                    $data['message'] = "Page Updated Successfully.";
                    return response()->json(['status' => true, 'data' => $data]);
                }
            }
           
        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }
}
