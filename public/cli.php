<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 17/10/13
 * Time: 9:54
 */

header('content-Type:text/html;charset=utf-8;');
define('APP_PATH',  realpath(dirname(__FILE__) . '/../'));

Yaf_Loader::import(APP_PATH.'/application/init.php');

$app = new Yaf_Application(APP_PATH.'/conf/application.ini');
// 以下设置为自定义错误处理, 但不要 NOTICE 错误
$app->getDispatcher()->throwException(FALSE)->setErrorHandler('yofErrorHandler', E_ALL ^E_NOTICE);
$app->bootstrap()->getDispatcher()->dispatch(new Yaf_Request_Simple());
