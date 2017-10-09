<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-23
 * Time: 15:15
 */
Yaf_Loader::import(MODULES_PATH.'V002/models/CallbackM.php');
Yaf_Loader::import(MODULES_PATH.'V002/controllers/Controller.php');

class CallbackController extends Controller
{    //定时任务
    public function liveListAction()
    {
        $call = new CallbackModel();
        $call->liveListAction();
        $call->liveFlowAction();
    }


    //IM回调
    public function closeGroupAction()
    {
        $call = new CallbackModel();
        $call->closeGroupAction($_POST);
    }
    public function aliPayAction()
    {
        $call = new CallbackModel();
        $call->aliPayAction($_POST);
    }

    public function wxPayAction()
    {
        $call = new CallbackModel();
        $call->wxPayAction($_POST);
        $data['Callback/wxPay'] = $_POST;
        Log::record(json_encode($data));
    }
}