<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 18/1/31
 * Time: 10:32
 */

Yaf_Loader::import(EXTEND_PATH.'/qlive/Lives.php');
Yaf_Loader::import(EXTEND_PATH.'/qvideo/Videos.php');
Yaf_Loader::import(EXTEND_PATH.'/qmessage/Messages.php');

class ModelModel extends Yaf_Exception_LoadFailed_Module
{

}