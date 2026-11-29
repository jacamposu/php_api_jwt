<?php
require 'Lib/php-jwt-main/src/\JWT.php';
require 'Lib/php-jwt-main/src/\SignatureInvalidException.php';
require 'Lib/php-jwt-main/src/\JWTExceptionWithPayloadInterface.php';
require 'Lib/php-jwt-main/src/\BeforeValidException.php';
require 'Lib/php-jwt-main/src/\ExpiredException.php';
require 'Lib/php-jwt-main/src/\Key.php';

use \Firebase\JWT\JWT;
use \Firebase\JWT\Key;

class JsonWebTokenController // extends MainController 
{
	private object $_config;
    private HttpRequest $response;
	
	public function __construct($config)
	{
		$this->_config = $config;
        $this->response = new HttpRequest();
	}

    public function GetToken()
    {
        try{
            $this->response->VerifyMethod("POST");
            $data = json_decode(file_get_contents("php://input"));
            $payload = [
                'exp' => strtotime("now") + 3600,
                'iat' => strtotime("now"),
                'jti' => bin2hex(random_bytes(16)),
                'iss' => 'php_api_jwt',
                'aud' => 'portal clientes',
                'nbf' => strtotime("now"),
                'data' => $data
            ];
            $jwt = JWT::encode($payload, $this->_config->jwt->secret, 'HS256');
            $this->response->Response(200, $jwt);
        }
        catch (Exception $e) 
        {
			$this->response->Response($e->getCode(), $e->getMessage());
        }
    }

    public function ValidateTokenBearer()
    {
        try 
        {
            $this->response->VerifyMethod("POST");
            $headers = apache_request_headers();
            $authorization = $headers['authorization'];
            $authorizationArray = explode(" ", $authorization);
            $jwtToken = $authorizationArray[1];
            $key = $this->_config->jwt->secret;
            $decoded = JWT::decode($jwtToken, new Key($key, 'HS256'));
            $this->response->Response(200, $decoded);
        } 
        catch (Exception $e) 
        {
            $this->response->Response($e->getCode(), $e->getMessage());
        }
    }

    public function DecodeToken()
    {
        try 
        {
            $this->response->VerifyMethod("GET");
            $headers = apache_request_headers();
            $jwtToken = $headers['token'];
            $key = $this->_config->jwt->secret;
            $jwt = JWT::decode($jwtToken, new Key($key, 'HS256'));
            $this->response->Response(200, $jwt);          
        } 
        catch (Exception $e) 
        {
            $this->response->Response($e->getCode(),  $e->getMessage());
        }
    }

    public function IsValidToken()
    {
        try 
        {
            $this->response->VerifyMethod("GET");
            $headers = apache_request_headers();
            $jwtToken = $headers['token'];
            $key = $this->_config->jwt->secret;
            $jwt = JWT::decode($jwtToken, new Key($key, 'HS256'));
            $this->response->Response(200, true);          
        } 
        catch (Exception $e) 
        {
            $this->response->Response(400,  $e->getMessage());
        }
    }
}