<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-23
 * Time: 15:15
 */
Yaf_Loader::import(MODULES_PATH.'V001/models/CallbackM.php');
Yaf_Loader::import(MODULES_PATH.'V001/controllers/Controller.php');

class CallbackController extends Controller
{
    //定时任务
    //yafcli文档
    //http://blog.phpdr.net/yaf%e4%b8%ad%e4%bd%bf%e7%94%a8%e5%91%bd%e4%bb%a4%e8%a1%8ccli%e6%a8%a1%e5%bc%8f.html
    public function liveListAction()
    {
        Log::write('Callback','auto');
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