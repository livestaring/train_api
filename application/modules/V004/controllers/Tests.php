<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-15
 * Time: 16:08
 */

Yaf_Loader::import(MODULES_PATH.'V004/controllers/Controller.php');

class TestsController extends Controller
{
    public function indexAction()
    {
        $data['user'] = Db::name('users_detail')
            ->field('id as udid,phone,nickname,section,duties')
            ->where(['firm'=>'100000','status'=>1])
            ->order('id desc')
            ->select();
        echo "<pre>";
        print_r($data);
        echo "<pre>";
    }

}
