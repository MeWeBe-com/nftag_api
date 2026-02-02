<?php

namespace App\Http\Controllers;

use App\Models\Users;
use App\Mail\Validate;
use App\Models\Collections;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;


class UsersController extends Controller
{
    // 

    public function GetUserDetails(Request $request){

        try{

            $userdata = $request->user();

            if(!empty($userdata)){

                $data['user_id']        =  $userdata['id'];
                $data['full_name']      =  $userdata['full_name'];
                $data['email']          =  $userdata['email'];
                $data['username']       =  $userdata['username'];

                if($userdata['status'] == "1"){
                    $data['status']  = 1;
                }else{
                    $data['status']  = 2;
                }

                $data['user_type']  = $userdata['user_type'];

               // $data['status']         =  $userdata['status'];

                return response()->json(['status' => true, 'data' => $data]);
            }else{
                $data['messsage'] = "Please login to continue";
                return response()->json(['status' => false, 'data' => $data]);
            }

        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    
    }

    public function GetUserDetailsForWeb(Request $request){

        try{

            $userdata = $request->user();

            if(!empty($userdata)){

                $data['user_id']        =  $userdata['id'];
                $data['full_name']      =  $userdata['full_name'];
                $data['email']          =  $userdata['email'];
                $data['username']       =  $userdata['username'];
                $data['status']         =  $userdata['status'];

                return response()->json(['status' => true, 'data' => $data]);
            }else{
                $data['messsage'] = "Please login to continue";
                return response()->json(['status' => false, 'data' => $data]);
            }

        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    
    }

    public function UpdateUserPassword(Request $request){

        try{

            $userdata = $request->user();
            $old_password = $request->old_password;
            $new_password = $request->new_password;

            if(!empty($userdata)){

                $user = Users::where('id', $userdata['id'])->first();

                $check = Hash::check($old_password, $user->password);

                if($check){
                    $user->password = app('hash')->make($new_password);
                    $user->save();
                    $data['message'] = "Password Updated Successfully.";

                    return response()->json(['status' => true, 'data' => $data]);
                }else{
                    $data['message'] = "Password Not Match.";
                    return response()->json(['status' => false, 'data' => $data]);
                }
            }else{
                $data['message'] = "No User Found.";
                    return response()->json(['status' => false, 'data' => $data]);
            }

        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
        
    }

    public function GetAllUsers(Request $request){

        try{

            $userdata = $request->user();

            $users = Users::all();
            
            if(!empty($users)){
                foreach($users as $key => $user){
                    $data['users'][$key]['user_id']        =  $user->id;
                    $data['users'][$key]['full_name']      =  $user->full_name;
                    $data['users'][$key]['email']          =  $user->email;
                    $data['users'][$key]['username']       =  $user->username;
                    $data['users'][$key]['status']         =  $user->status;
                }

                return response()->json(['status' => true, 'data' => $data]);

            }else{
                $data['users'] = array();
                return response()->json(['status' => true, 'data' => $data]);
            }

        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    
    }

    public function GetUserDetailsById(Request $request,$id){

        try{

            $userdata = Users::where('id',$id)->first();

            if(!empty($userdata)){

                $data['user']['user_id']        =  $userdata->id;
                $data['user']['full_name']      =  $userdata->full_name;
                $data['user']['email']          =  $userdata->email;
                $data['user']['username']       =  $userdata->username;
                
                $data['user']['status']         =  $userdata->status;

                return response()->json(['status' => true, 'data' => $data]);
            }else{
                $data['messsage'] = "Please login to continue";
                return response()->json(['status' => false, 'data' => $data]);
            }

        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    
    }

    public function UpdateUser(Request $request){

        $userdata = $request->user();

        $user =  Users::where('id', $request->id)->firstOrFail();

        try{
            $user->full_name    =  $request->full_name;
    
            if($user->save()){
                return response()->json(['status' => true, 'message' => 'User updated successfully']);
            }
        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function UpdateUserForWeb(Request $request){

        $userdata = $request->user();

        $user =  Users::where('id', $request->id)->firstOrFail();

        try{
            $user->full_name    =  $request->full_name;
            $user->username     =  $request->username;
            $user->email        =  $request->email;
            $user->status       =  $request->status;
           
    
            if($user->save()){
                return response()->json(['status' => true, 'message' => 'User updated successfully']);
            }
        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function GetAllCollectionByToken(Request $request){

        $userdata = $request->user();

        try{

            $Collections =  Collections::where('user_id', $userdata['id'])->get();

            if(!empty($Collections)){
                foreach($Collections as $key => $Collection){
                    $data['collections'][$key]['id'] = $Collection->id;
                    $data['collections'][$key]['name'] = $Collection->name;
                }
            }

            if(empty($data)){
                $data['collections'] = array();
            }

            return response()->json(['status' => true, 'data' => $data]);
        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function ResendEmailVerification(Request $request){

        $userdata = $request->user();

        $user =  Users::where('id', $userdata->id)->firstOrFail();

        try{
            $verification_key   = random_int(1000, 9999);
            $user->verification_key   = $verification_key;
    
            if($user->save()){
                $details = [
                    'subject' => 'Verify your NFTAG Account',
                    'heading' => 'E-mail Address Validation',
                    'text_one' => 'Please validate your account:',
                    'button_text' => $verification_key,
                    'text_two' => 'This code will be active for 60 minutes. If you dont enter it on the NFTAG page you just visited within that time, you can resend it from your transfer.',
                    'text_three' => 'If you dont recognize or expect this email, you can always report suspicious behaviour to our support team.'
                ];
        
                @Mail::to($user->email)->send(new \App\Mail\Validate($details));
                return response()->json(['status' => true, 'message' => "Email sent succesfully."]);
            }
        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function SendEmailVerification(Request $request){

        try{
            
            $details = [
                'subject' => 'Verify your NFTAG Account',
                'heading' => 'E-mail Address Validation',
                'text_one' => 'Please validate your account:',
                'button_text' => "3251",
                'text_two' => 'This code will be active for 60 minutes. If you dont enter it on the NFTAG page you just visited within that time, you can resend it from your transfer.',
                'text_three' => 'If you dont recognize or expect this email, you can always report suspicious behaviour to our support team.'
            ];
    
            @Mail::to("haseeb.idevation@gmail.com")->send(new Validate($details));
            return response()->json(['status' => true, 'message' => "Email sent succesfully."]);
            
        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function ForgetPassword(Request $request){

        try{

            $user = Users::where('email',$request->email)->first();

            if(empty($user)){

                $data['message'] = "User not found.";
                return response()->json(['status' => false, 'data' => $data]);

            }else{

                $verification_key = random_int(1000, 9999);
                $user->verification_key = $verification_key;
                $user->save();

                $details = [
                    'subject' => 'Reset Password Notification',
                    'heading' => 'Reset Password',
                    'text_one' => 'You are receiving this email because we received a password reset request for your account.',
                    'button_text' => $verification_key,
                    'text_two' => 'This password reset link will expire in 60 minutes',
                    'text_three' => 'If you did not request a password reset, no further action is required.'
                ];
        
                @Mail::to($request->email)->send(new \App\Mail\Validate($details));

                $data['message'] = "Email sent successfully.";
                return response()->json(['status' => true, 'data' => $data]);

            }
            
            
        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function VerifyForgetPasswordCode(Request $request){
        
        try{

            $userdata = $request->user();
            
            $user = Users::where('verification_key',$request->verification_key)->first();

            if(!empty($user)){
                if($user->verification_key == $request->verification_key){
                    $data['email'] = $user->email;
                    $data['message'] = "User Validated Successfully.";
                    return response()->json(['status' => true, 'data' => $data]);
                }else{
                    $data['message'] = "Invalid Code.";
                    return response()->json(['status' => false, 'data' => $data]);
                }
            }else{
                $data['message'] = "Invalid Code.";
                return response()->json(['status' => false, 'data' => $data]);
            }
            
        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function ChangeUserPassword(Request $request){

        try{
        
            $user = Users::where('email',$request->email)->first();

            $user->password         = app('hash')->make($request->password);
            $user->verification_key = "";

            if($user->save()){
                $data['message'] = 'Successfully reset password';
                return response()->json(['status' => true, 'data' => $data]);
            }else{
                $data['message'] = 'Something went wrong.';
                return response()->json(['status' => false, 'data' => $data]);
            }

        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

}
