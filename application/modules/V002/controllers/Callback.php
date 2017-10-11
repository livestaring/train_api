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

    //直播回调
    public function editRoomAction()
    {
        $call = new CallbackModel();
        $data = $_POST;
        if($data['event_type'] == 1){
            $call->createRoomAction($data);
        }
        if($data['event_type'] == 0){
            $call->closeRoomAction($data);
        }
        echo '{ "code":0 }';
    }

    //IM回调
    public function closeGroupAction()
    {
        $call = new CallbackModel();
        $call->closeGroupAction($_POST);
    }

    //点播回调
    public function videoAction()
    {
        $call = new CallbackModel();
        $data = $_POST;
        if($data['eventType'] == 'ConcatComplete'){
            $call->changeAction($data['data']);
        }
        if($data['eventType'] == 'TranscodeComplete'){
            $call->updateAction($data['data']);
        }
    }

    //支付回调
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