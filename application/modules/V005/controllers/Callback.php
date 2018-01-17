<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-23
 * Time: 15:15
 */

Yaf_Loader::import(MODULES_PATH.'V005/models/CallbackM.php');
Yaf_Loader::import(MODULES_PATH.'V005/controllers/Controller.php');

class CallbackController extends Controller
{
    //定时任务
    public function liveListAction()
    {
        Log::write('Callback','auto');
        $call = new CallbackModel();
        $call->liveListAction();
        $call->liveFlowAction();
        $call->meetingFlowAction();
        $call->priorPushAction();
    }

    //直播回调
    public function editRoomAction()
    {
        $data = json_decode(file_get_contents("php://input"),true);
        if(is_array($data)){
            $call = new CallbackModel();
            if($data['event_type'] == 1){
                $call->createRoomAction($data);
            }
            if($data['event_type'] == 0){
                $call->closeRoomAction($data);
            }
        }
        echo json_encode(['code'=>0]);
    }

    //IM回调
    public function closeGroupAction()
    {
        $data = json_decode(file_get_contents("php://input"),true);
        if(is_array($data)){
            $call = new CallbackModel();
            $call->closeGroupAction($data);
        }
    }

    //点播回调
    public function videoAction()
    {
        $data = json_decode(file_get_contents("php://input"),true);
        if(is_array($data)){
            $call = new CallbackModel();
            if($data['eventType'] == 'ConcatComplete'){
                $call->changeAction($data['data']);
            }
            if($data['eventType'] == 'TranscodeComplete'){
                $call->updateAction($data['data']);
            }
        }
    }

    //支付婊支付回调
    public function aliPayAction()
    {
        $call = new CallbackModel();
        $data = json_decode(file_get_contents("php://input"),true);
        $call->aliPayAction($data);
    }
    //微信支付回调
    public function wxPayAction()
    {
        $call = new CallbackModel();
        $data = json_decode(file_get_contents("php://input"),true);
        $call->wxPayAction($data);
    }
}