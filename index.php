<?php

class Index
{
	private $controller;
	private $method;
	private $params;
	private $error;
	private $response;
	private $config;

	public function __construct()
	{
		//error_reporting(E_ALL); // Error/Exception engine, always use E_ALL
		//ini_set('ignore_repeated_errors', TRUE); // always use TRUE
		//ini_set('display_errors', TRUE); // Error/Exception display, use FALSE only in production environment or real server. Use TRUE in development environment
		//ini_set('log_errors', TRUE); // Error/Exception file logging engine.

		if(file_exists('Config/Config.json'))
        {
        	$this->config = json_decode(file_get_contents('Config/Config.json'));
			$this->StartApp();
			$this->Autoload();
			$this->LoadController();
        }
		else
		{
			$this->PageNotFound('CONFIG FILE NOT FOUND');
		}
	}

	public function StartApp()
	{
		$url = isset($_GET['url']) ? $_GET['url'] : '';
		$arrUrl = explode('/', $url);

		$this->controller = $arrUrl[0];
		$this->method = $arrUrl[0];
		$this->params = '';

		// Se obienen los métodos
		if(!empty($arrUrl[1])){
			if($arrUrl[1] != ''){
				$this->method = $arrUrl[1];
			}
		}

		// Se obtienen los parámetros
		if(!empty($arrUrl[2])){
			$arrGet = [];
			for($i=2; $i < count($arrUrl); $i++){
				$arrayUrl = explode('=', $arrUrl[$i]);
				if(isset($arrayUrl[0]) && isset($arrayUrl[1])){
					$arrGet[$arrayUrl[0]] = $arrayUrl[1];
				}
			}
			$_GET = $arrGet;
		}
	}

	public function Autoload()
	{
		spl_autoload_register(function($class)
		{
			// echo $class.", ";

			// Carga de clases en el directorio Lib
			if(file_exists('Lib/'.$class.'.php')){
				require_once 'Lib/'.$class.'.php';
			}
		});
		
	}

	public function LoadController()
	{
		if(strpos($this->controller, '_'))
		{
			// [Directory_Controller/Controllers]
			list($directory, $controller) = explode('_', $this->controller);
			$pathController = $directory.'/Controllers/'.$controller.'Controller.php';

			if(!file_exists($pathController))
			{
				$this->PageNotFound();
			}
			
			require_once $pathController;
			$controller = $controller.'Controller';
			$objectController = new $controller($this->config);

			if(!method_exists($objectController, $this->method))
			{
				$this->PageNotFound();
			}
			$objectController->{$this->method}();
		}
		elseif(file_exists('Controllers/'.$this->controller.'Controller.php'))
		{
			// [Core/Controllers]
			require_once 'Controllers/'.$this->controller.'Controller.php';
			
			$controller = $this->controller.'Controller';

			$objectController = new $controller($this->config);
			if(!method_exists($objectController, $this->method))
			{
				$this->PageNotFound();
			}
			$objectController->{$this->method}();
		}
		elseif(file_exists($this->controller.'/Controllers/'.$this->controller.'Controller.php'))
		{
			// [Directory/Controllers]
			require_once $this->controller.'/Controllers/'.$this->controller.'Controller.php';
			$controller = $this->controller.'Controller';
			$objectController = new $controller($this->config);
			if(!method_exists($objectController, $this->method))
			{
				$this->PageNotFound();
			}
			$objectController->{$this->method}();
		}
		else
		{
			$this->PageNotFound();
		}
	}

	private function PageNotFound($msg = null)
	{
		header('Access-Control-Allow-Origin: *');
        header("Access-Control-Allow-Headers: X-API-KEY, Origin, X-Requested-With, Content-Type, Accept, Access-Control-Request-Method");
        header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
        header("Allow: GET, POST, PUT, DELETE");
        header('Content-Type: application/json');
        http_response_code(404);
		$response = new stdClass();
		$response->statusCode = 404;
		$response->statusText = 'ERROR';
		$response->description = 'NOT FOUND';
		$response->controller = is_null($this->controller) || is_null($this->method) ? '' : $this->controller.'/'.$this->method;
		$response->result = is_null($msg) ? 'Page not found' : $msg;
		die(json_encode($response));
	}
}

$index = new Index();