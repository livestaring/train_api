<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-23
 * Time: 15:15
 */
Yaf_Loader::import(MODULES_PATH.'V001/models/CallbackM.php');

class CallbackController
{    //定时任务
    public function liveList()
    {
        $call = new CallbackModel();
        $call->liveList();
        $call->liveFlow();
    }


    //IM回调
    public function closeGroup()
    {
        $call = new CallbackModel();
        $call->closeGroup($_POST);
    }
    public function aliPay()
    {
        $call = new CallbackModel();
        $call->aliPay($_POST);
        $data['Callbacks/aliPay'] = $_POST;
        Log::record(json_encode($data));
    }

    public function wxPay()
    {
        $call = new CallbackModel();
        $call->wxPay($_POST);
        $data['Callbacks/wxPay'] = $_POST;
        Log::record(json_encode($data));
    }
}