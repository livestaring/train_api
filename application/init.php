<?php

error_reporting(E_ALL ^E_NOTICE);
date_default_timezone_set('Asia/Chongqing');

define('CUR_DATE',      date('Y-m/d'));
define('CUR_DATETIME',  date('Y-m-d H:i:s'));
define('CUR_TIMESTAMP', time());
define('ENV', strtoupper(ini_get('yaf.environ')));

switch(ENV) {
    case 'DEV':
        ini_set('display_errors', 'on');
        define('HTTP_LIVESTAR',  'http://192.168.1.111:8090');
        define('HTTP_WEB', 'http://192.168.1.111:8092/');
        define('VERSION_LIVESTAR', 'v001');
    break;
    case 'PRODUCT':
        $logFile = APP_PATH.'/runtime/'.CUR_DATE.'php.log';
        ini_set('display_errors', 'off');
        ini_set('log_errors', 'on');
        ini_set('error_log', $logFile);

        define('HTTP_WEB', 'http://train.img.livestaring.com/');
        define('HTTP_LIVESTAR',  'http://train.api.livestaring.com/');
        define('VERSION_LIVESTAR', 'v001');
    break;
}

define('IMG_LIVESTAR', APP_PATH.'/../trainimg_livestar/');
// 以下为需要 define 的常量
define('LIB_PATH',     APP_PATH.'/application/library');
define('START_TIME', microtime(true));
define('START_MEM', memory_get_usage());
define('MODULES_PATH',  APP_PATH.'/application/modules/');
define('EXTEND_PATH',  APP_PATH.'/application/extend/');
define('PAGE_NUMBER',  3);

// PHP log file
define('LOG_FILE', $logFile);

function yofErrorHandler($errno, $errstr, $errfile, $errline, $sql = ''){
    if(ENV != 'DEV'){
        file_put_contents(LOG_FILE, CUR_DATETIME.' '.$errno.PHP_EOL,   FILE_APPEND);
        file_put_contents(LOG_FILE, CUR_DATETIME.' '.$errstr.PHP_EOL,  FILE_APPEND);
        file_put_contents(LOG_FILE, CUR_DATETIME.' '.$errfile.PHP_EOL, FILE_APPEND);
        file_put_contents(LOG_FILE, CUR_DATETIME.' '.$errline.PHP_EOL, FILE_APPEND);
        /**
         *
        header('HTTP/1.1 500 Internal Server Error');
        $result = [
        'data' => ['message'=>'不...不要...不要这样!!!你会把我玩坏的::>_<::'],
        'code' => 666,
        'time' => $_SERVER['REQUEST_TIME'],
        'content'  => $_REQUEST,
        ];
        die(json_encode($result));
         */
    }else{
        $error = '<link href="/css/bootstrap.min.css" rel="stylesheet">
            <link href="/css/bootstrap-responsive.min.css" rel="stylesheet">
            <link href="/css/docs.css" rel="stylesheet">
            <script src="/js/jquery-1.7.min.js"></script>';
        
        $error .= '<style>
                body{
                        font-family:"ff-tisa-web-pro-1","ff-tisa-web-pro-2","Lucida Grande","Helvetica Neue",Helvetica,Arial,"Hiragino Sans GB","Hiragino Sans GB W3","Microsoft YaHei UI","Microsoft YaHei","WenQuanYi Micro Hei",sans-serif;
                        padding: 10px;
                    }
                </style>';
        $error .= '<link href="/css/prettify.css" rel="stylesheet">';
        $error .= "<script> 
                  $(function(){
                    $('#errorTab a').click(function(e){
                        e.preventDefault();
                        $('#errorTab a').parent().removeClass('active'); 
                        $(this).parent().addClass('active');

                        // 切换 DIV
                        $('.tab-content div').removeClass('active');
                        var id = $(this).attr('val');
                        $('#'+id).addClass('active');
                    }) 
                  }) 
                </script>";
        $error .= '<h4>Error : [ERROR_DESC]</h4>
                    <ul class="nav nav-tabs" id="errorTab"> 
                      <li class="active"><a val="general" href="#general">General</a></li> 
                      <li><a val="request" href="#request">Request</a></li> 
                      <li><a val="router" href="#router">Router</a></li>
                      <li><a val="modules" href="#modules">Modules</a></li>
                      <li><a val="config" href="#config">Config</a></li> 
                      <li><a val="get" href="#get">GET</a></li>
                      <li><a val="post" href="#post">POST</a></li> 
                      <li><a val="cookie" href="#cookie">COOKIE</a></li> 
                      <li><a val="session" href="#session">SESSION</a></li> 
                      <li><a val="server" href="#server">SERVER</a></li>
                      <li><a val="sql" href="#sql">SQL</a></li>
                    </ul>';

        $error .= '<div class="tab-content">
                      <div class="tab-pane active" id="general">[GENERAL_ERR]</div> 
                      <div class="tab-pane" id="request">[REQUEST_ERR]</div> 
                      <div class="tab-pane" id="router">[ROUTER_ERR]</div> 
                      <div class="tab-pane" id="modules">[MODULES_ERR]</div>
                      <div class="tab-pane" id="config">[CONFIG_ERR]</div>
                      <div class="tab-pane" id="get">[GET_ERR]</div>
                      <div class="tab-pane" id="post">[POST_ERR]</div>
                      <div class="tab-pane" id="cookie">[COOKIE_ERR]</div>
                      <div class="tab-pane" id="session">[SESSION_ERR]</div>
                      <div class="tab-pane" id="server">[SERVER_ERR]</div>
                      <div class="tab-pane" id="sql">[SQL_ERR]</div>
                    </div>';

        // Environ
        $environ = Yaf_Application::app()->environ();

        // General
        $generalErr = '<ul>';
        $generalErr .= '<li>Environ: '.$environ.'</li>';
        $generalErr .= '<li>Error NO: '.$errno.'</li>';
        $generalErr .= '<li>Error: '.$errstr.'</li>';
        $generalErr .= '<li>File: '.$errfile.'</li>';
        $generalErr .= '<li>Line: '.$errline.'</li>';
        $generalErr .= '<li>URL: http://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'].'</li>';
        $generalErr .= '</ul>';

        $error = str_replace('[ERROR_DESC]',  $errstr, $error);
        $error = str_replace('[GENERAL_ERR]', $generalErr, $error);

        // Request
        $request = Yaf_Dispatcher::getInstance()->getRequest();
        $requestErr = '<ul>';
        $requestErr .= '<li>Module: '.$request->module.'</li>';
        $requestErr .= '<li>Controller: '.$request->controller.'</li>';
        $requestErr .= '<li>Action: '.$request->action.'</li>';
        $requestErr .= '<li>URI: '.$request->getRequestUri().'</li>';
        $requestErr .= '</ul>';

        $error = str_replace('[REQUEST_ERR]', $requestErr, $error);

        // Routers
        $router = Yaf_Dispatcher::getInstance()->getRouter();
        $routers = $router->getRoutes();

        // TODO: Convert each route to array !
        // if($routers){
        //     Helper::import('Array');
        //     foreach($routers as $key => $val){
        //         //$val = [$val];
        //         //pr($key);
        //         pr($val); continue;
        //     }
        // }

        // Current Router
        $currentRouter = $router->getCurrentRoute();
        $routerErr = '<ul>';
        $routerErr .= '<li>Current Router: '.$currentRouter.'</li>';
        $routerErr .= '</ul>';
        $error = str_replace('[ROUTER_ERR]', $routerErr, $error);

        // Modules
        $modules = Yaf_Application::app()->getModules();

        $moduleErr = '<ul>';
        foreach($modules as $val){
            $moduleErr .= '<li>'.$val.'</li>';
        }
        $moduleErr .= '</ul>';

        $error = str_replace('[MODULES_ERR]', $moduleErr, $error);

        // Config
        $config = Yaf_Application::app()->getConfig();
        $configErr = '<ul>';
        foreach($config as $key => $val){
            if($key != 'application'){
                // Hide PSWD of MySQL
                if(strpos($key, 'PSWD') !== FALSE){
                    $val = '******';
                }   
                $configErr .= '<li>'.$key. ' => '.$val.'</li>';
            }
        }
        $configErr .= '</ul>';
        $error = str_replace('[CONFIG_ERR]', $configErr, $error);

        // $_GET
        $getErr = '<ul>';
        foreach($_GET as $key => $val){
            $getErr .= '<li>'.$key. ' => '.$val.'</li>';
        }
        $getErr .= '</ul>';
        $error = str_replace('[GET_ERR]', $getErr, $error);

        // $_POST
        $postErr = '<ul>';
        foreach($_POST as $key => $val){
            $postErr .= '<li>'.$key. ' => '.$val.'</li>';
        }
        $postErr .= '</ul>';
        $error = str_replace('[POST_ERR]', $postErr, $error);

        // $_COOKIE
        $cookieErr = '<ul>';
        foreach($_COOKIE as $key => $val){
            $cookieErr .= '<li>'.$key. ' => '.$val.'</li>';
        }
        $cookieErr .= '</ul>';
        $error = str_replace('[COOKIE_ERR]', $cookieErr, $error);

        // $_SESSION
        $sessionErr = '<ul>';
        if($_SESSION){
            foreach($_SESSION as $key => $val){
                $sessionErr .= '<li>'.$key. ' => '.$val.'</li>';
            }
        }
        $sessionErr .= '</ul>';
        $error = str_replace('[SESSION_ERR]', $sessionErr, $error);

        // $_SERVER
        $serveErr = '<ul>';
        foreach($_SERVER as $key => $val){
            $serveErr .= '<li>'.$key. ' => '.$val.'</li>';
        }
        $serveErr .= '</ul>';
        $error = str_replace('[SERVER_ERR]', $serveErr, $error);

        // SQL
        if($sql){
            $sqlErr = '<ul>';
            $sqlErr .= '<li>'.$sql.'</li>';
            $sqlErr .= '</ul>';
            $error = str_replace('[SQL_ERR]', $sqlErr, $error);
        }else{
            $error = str_replace('[SQL_ERR]', '', $error);
        }

        echo $error; die;
    }
}