<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-15
 * Time: 16:08
 */

Yaf_Loader::import(MODULES_PATH.'V003/controllers/Controller.php');
Yaf_Loader::import(EXTEND_PATH.'/qlive/Lives.php');
Yaf_Loader::import(EXTEND_PATH.'/qmessage/Messages.php');
Yaf_Loader::import(EXTEND_PATH.'/jpush/Client.php');

class TestsController extends Controller
{
    public function indexAction()
    {

        $url = 'http://192.168.1.111:8090/V002/Login/signIn';
        $data['phone']= '13800138001';
        $data['code']= '1234';
        $data['firm']= '201314';
        $data['device']= '0';
//        $header = ['Content-type: application/json;charset=utf-8'];
        $call = $this->httpPost($url,$data);
        var_dump($call);

    }

    public function dbAction()
    {
        echo time();
    }

    public function infoAction()
    {
        die(phpinfo());
    }

    public function callAction()
    {
        $list=null;
        $live = new Lives();
        $stime = strtotime(date('Y-m-d H:i'))+300;
        $liveList = Db::name('live_list')->where('status',2)->select();
        if(!empty($liveList)){
            foreach ($liveList as$k=> $v){
                $getStatus = $live->channelGetStatus($stime,$v['channel']);

                if(!empty($getStatus['status'])){
                    if($getStatus['status'] != 1){
                        $message = new Messages();
                        $list[$k] = $message->destroy_group([$v['channel']]);
                        sleep(3);
                    }
                }else{
                    $where['id'] = $v['id'];
                    $where['channel'] = $v['channel'];
                    $where['status'] = 2;
                    Db::name('live_list')->where($where)->update(['status'=>3]);
                }
            }
        }
        echo "<pre>";
        print_r($list);
        echo "<pre>";
        die;
    }
    public function pushAction()
    {
        $push = $_GET['key'];
        $type = $_GET['type'];
        $client = new Client('b5186d3dd094e8a1dd6ed8be','a3d0ac6a4531c95b89dddbb3');//梦洁

//        $client = new Client('b077c4179746dfa2a6af35fe','fe14b53fa6ac04d6380f0f5a');//livestar
        $ios = $client->push()
            ->setPlatform('all')
            ->addRegistrationId($push)
            ->message('测试推送、IOS-Android共用方法测试-message',['extras'=>['type'=>1,'mbyte'=>4096,'consume'=>2048]])
            ->send();
        var_dump($ios);

    }
}
