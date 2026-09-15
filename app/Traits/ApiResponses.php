<?php
namespace App\Traits;
trait ApiResponses
{
    public function success($message="Success",$data=[],$statusCode=200){
        return response()->json([
            'message' => $message,
            'status' => $statusCode,
            'data' => $data
        ],$statusCode);
    }
    public function error($message="Error",$data=[],int $statusCode){
        return response()->json([
            'message' => $message,
            'status' => $statusCode,
            'data' => $data
        ],$statusCode);
    }
}