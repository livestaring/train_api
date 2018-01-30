<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-23
 * Time: 15:15
 */

Yaf_Loader::import(MODULES_PATH.'V006/controllers/Controller.php');

class TestController extends Controller
{
    public function indexAction()
    {
        $where['udid'] = 10;
        $where['channel'] = 'asd-asd';
        $live = Db::name('live_list')->field('id,status')->where($where)->find();
        if($live['status'] == 1){
            echo 1;
        }else{
            echo 2;
        }
    }
}