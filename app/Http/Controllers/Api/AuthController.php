<?php

namespace App\Http\Controllers\Api;

use App\Traits\ApiResponses;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    //
    use ApiResponses;
    public function login(LoginRequest $request){
        //this is additional because the request is already validated by the LoginRequest class
        // $request->validated($request->all());
        if(!Auth::attempt($request->only('email','password'))){
            return $this->error('Invalid Credentials',[],403);
        }
        $user=User::where('email',$request->email)->first();
        $token=$user->createToken('auth_token for '. $user->name)->plainTextToken;
        return $this->success('Login Successful',[
            'token'=>$token,
            'token_type'=>'Bearer',
        ],200);
    }
    public function logout(Request $request){
        $request->user()->currentAccessToken()->delete();
        return $this->success('Logout Successful',[],200);
    }
    public function register(RegisterRequest $request){
        // $request->validated($request->all());
        $user=User::create([
            'name'=>$request->name,
            'email'=>$request->email,
            //we can remove the bcrypt function from here because we aleready have the password hashed in the User Model
            'password'=>bcrypt($request->password),
        ]);
        $token=$user->createToken('auth_token for '. $user->name)->plainTextToken;
        return $this->success('Registration Successful',[
            'user'=>$user,
            'token'=>$token,
            'token_type'=>'Bearer',
        ],201);
    }
    public function me(Request $request){
        return $this->success('User Details',[
            'user'=>$request->user()->only('id','name','email'),
        ],200);
    }
}
