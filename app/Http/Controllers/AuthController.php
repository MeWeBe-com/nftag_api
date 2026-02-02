<?php

namespace App\Http\Controllers;

use App\Models\Users;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;

class AuthController extends Controller
{
    //
    public function login(Request $request){

        $email = $request->email_address;
        $password = $request->password;

        if(empty($email) OR empty($password) ){
            return response()->json(['status' => 'error', 'message' => 'You must fill all the fields']);
        }

        try{

            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL,config('service.passport.login_endpoint'));
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, 
                      http_build_query(array("client_secret" => config('service.passport.client_secret'),
                     "grant_type" => "password",
                     "client_id" => config('service.passport.client_id'),
                     "username" => $request->email_address,
                     "password" => $request->password)));

                // Receive server response ...
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

                $server_output = curl_exec($ch);

                curl_close ($ch);

                $user = Users::where('email', $request->email_address)->first();

                if(empty($user)){
                    return response()->json(['status' => false, 'message' => "Wrong email or password"]);
                }

                $check = Hash::check($password, $user->password);

            if($check){

                if($user->status == 3){
                    return response()->json(['status' => false, 'message' => "Account Deactivated. Please Contact to admin."]);
                }

                if($user->status == 4){
                    return response()->json(['status' => false, 'message' => "No User Found."]);
                }

                $token_data = json_decode($server_output);
                //$user->device_token = $request->device_token;
                
                $user->save();

                $token_data->status = true;
                return response()->json($token_data, 200);
               
            }else{
                return response()->json(['status' => false, 'message' => "Wrong email or password"]);
            }
           
        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }

    }

    public function loginForWeb(Request $request){

        $email = $request->email;
        $password = $request->password;

        if(empty($email) OR empty($password) ){
            return response()->json(['status' => 'error', 'message' => 'You must fill all the fields']);
        }

        try{

            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL,config('service.passport.login_endpoint'));
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, 
                      http_build_query(array("client_secret" => config('service.passport.client_secret'),
                     "grant_type" => "password",
                     "client_id" => config('service.passport.client_id'),
                     "username" => $request->email,
                     "password" => $request->password)));

                // Receive server response ...
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

                $server_output = curl_exec($ch);

                curl_close ($ch);

                $user = Users::where('email', $request->email)->first();

                if(empty($user)){
                    return response()->json(['status' => false, 'message' => "Wrong email or password"]);
                }

                $check = Hash::check($password, $user->password);

            if($check){

                if($user->status == 3){
                    return response()->json(['status' => false, 'message' => "Account Deactivated. Please Contact to admin."]);
                }

                if($user->status == 4){
                    return response()->json(['status' => false, 'message' => "No User Found."]);
                }

                $token_data = json_decode($server_output);
                //$user->device_token = $request->device_token;
                
                $user->save();

                $token_data->status = true;
                return response()->json($token_data, 200);
               
            }else{
                return response()->json(['status' => false, 'message' => "Wrong email or password"]);
            }
           
        }catch(BadRequestException $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }

    }
    
    public function register(Request $request){

        $fullname       = $request->full_name;
        $email          = $request->email_address;
        $username       = strtolower(preg_replace('/[^0-9a-zA-Z]/', '', $request->user_name));
        $password       = $request->password;
        $status         = "2";
        $verification_key = random_int(1000, 9999);
        $user_type = $request->user_type;
        //$device_token = $request->device_token;

        //Validate Email Address
        if(empty($fullname) OR empty($username)  OR empty($email) OR empty($password) ){
            return response()->json(['status' => false, 'message' => 'You must fill all the fields']);
        }

        //Validate Email Address
        if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
            return response()->json(['status' => false, 'message' => 'You must fill all the fields']);
        }

        //Check User Already Exists
        if(Users::where('email','=',$email)->where('status','!=',"4")->exists()){
            return response()->json(['status' => false, 'message' => 'Email already taken.']);
        }

        //Password Should be Greater Or Equal to 6 Characters
        if(strlen($password) < 6){
            return response()->json(['status' => false, 'message' => 'Password should be 6 characters ']);
        }

        try{
            
            $user = new Users;
            $user->full_name    = $fullname;
            $user->email        = $email;
            $user->username     = $username;
            $user->password     = app('hash')->make($password);
            $user->status       = $status;
            $user->verification_key    = $verification_key;
            $user->user_type    = $user_type;
            //$user->device_token    = $device_token;

            //Save User
            if($user->save()){
                //$data['message'] = "Register succesfully";
                //return response()->json(['status' => false, 'data' => $data]);
                
                $details = [
                    'subject' => 'Verify your NFTAG Account',
                    'heading' => 'E-mail Address Validation',
                    'text_one' => 'Please validate your account:',
                    'button_text' => $verification_key,
                    'text_two' => 'This code will be active for 60 minutes. If you dont enter it on the NFTAG page you just visited within that time, you can resend it from your transfer.',
                    'text_three' => 'If you dont recognize or expect this email, you can always report suspicious behaviour to our support team.'
                ];
        
                @Mail::to($email)->send(new \App\Mail\Validate($details));
                return response()->json(['status' => true, 'message' => "User Register Successfully"]);
               // return $this->login($request);
            }
           
        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
    }

    public function logout(Request $request){
        
        try{

            $userdata = $request->user();
            $userdata->device_token = NULL;
            $userdata->save();

           auth()->user()->tokens()->each(function($token){
               $token->delete();
           });

           return response()->json(['status' => true, 'message' => "Logout successfully"]);
           
        }catch(\Exception $e){
            return response()->json(['status' => false, 'message' => $e->getMessage()]);
        }
        

        
    }

    public function ValidateUser(Request $request){
        
        try{
            $userdata = $request->user();
            $user = Users::where('email',$userdata->email)->where('verification_key',$request->verification_key)->first();
            if(!empty($user)){
                if($user->verification_key == $request->verification_key){

                    $user->verification_key = "";
                    $user->status = "1" ;
                    $user->save();
    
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
}
