<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-23
 * Time: 15:16
 */
Yaf_Loader::import(EXTEND_PATH.'/qlive/Lives.php');
Yaf_Loader::import(EXTEND_PATH.'/qmessage/Messages.php');
Yaf_Loader::import(EXTEND_PATH.'/qvideo/Videos.php');
Yaf_Loader::import(EXTEND_PATH.'/jpush/Client.php');


class CallbackModel
{
    /**
     * 检查关闭断流的直播室
     */
    public function liveList()
    {
        $lives = new Lives();
        $stime = strtotime(date('Y-m-d H:i'))+300;
        $lists = $lives->channelList($stime,null,0);
        if(!empty($lists) && is_array($lists)){
            $groups = null;
            foreach($lists as $k => $list){
                $groups[$k] = substr($list['channel_id'],5);
            }
            $where['channel'] = ['in',$groups];
            $where['status'] = 2;
            Db::name('live_list')->where($where)->update(['status'=>2]);
            $message = new Messages();
            foreach ($groups as $group){
                $lives->channelSetStatus($stime,$group,0);
                $message->destroy_group([$group]);
                $video = new Videos();
                $plays = $video->describeVodPlayInfo((string)$group);//依照视频名称前缀获取视频信息
                if(is_array($plays)) {
                    foreach ($plays as $k => $v) {
                        $video->deleteVodFile($v['fileId']);//删除视频
                    }
                }
                sleep(3);
            }
        }
        $play = $lives->channelList($stime,null,1);
        if(empty($play) && is_array($play)){
            $liveDb = Db::name('live_list')->where('status',2)->select();
            if($liveDb){
                $message = new Messages();
                foreach ($liveDb as $live){
                    $group = $live['channel'];
                    $message->destroy_group([$group]);
                    $video = new Videos();
                    $plays = $video->describeVodPlayInfo((string)$group);//依照视频名称前缀获取视频信息
                    if(is_array($plays)) {
                        foreach ($plays as $k => $v) {
                            $video->deleteVodFile($v['fileId']);//删除视频
                        }
                    }
                    sleep(3);
                }
                Db::name('live_list')->where('status',2)->update(['status'=>3]);
            }

        }
    }

    /**
     * 扣除流量,返回剩余流量
     */
    public function liveFlow()
    {
        $lives = new Lives();
        $stime = strtotime(date('Y-m-d H:i'))+300;
        $lists = $lives->channelList($stime,null,1);
        if(!empty($lists) && is_array($lists)){
            foreach($lists as $k => $list){
                $channelStat = $lives->channelStat($stime,$list['channel_id'],1);
                if(!empty($channelStat) && is_array($channelStat)){
                    $channel = substr($list['channel_id'],5);
                    $redis = Yaf_Registry::get('redis');
                    $jsToken = json_decode($redis->get('Live-'.$channel),true);
                    $where['udid'] = $jsToken['udid'];
                    $where['channel'] = $channel;
                    $where['parent'] = 0;
                    $where['cid'] = 0;
                    Db::name('flow')->where($where)->inc('use',round($lists['total_bandwidth']*60));
                    $flow = Db::name('flow')->where($where)->find();
                    if(round($flow['mbyte']*0.8) <= $flow['use']){
                        $usersDetail = Db::name('users_detail')->where('id',$flow['udid'])->find();
                        $client = new Client('b5186d3dd094e8a1dd6ed8be','a3d0ac6a4531c95b89dddbb3');
                        if($usersDetail['type'] == 1){
                            $client->push()->setPlatform('ios')->addRegistrationId($usersDetail['u_device'])->iosNotification('您的房间流量不足，请及时充值！',['extras'=>['type'=>10]])->send();
                        }
                        if($usersDetail['type'] == 2){
                            $client->push()->setPlatform('android')->addRegistrationId($usersDetail['u_device'])->androidNotification('您的房间流量不足，请及时充值！',['extras'=>['type'=>10]])->send();
                        }
                    }
//                    超过流量时关闭房间，暂时不启用
//                    if($flow['mbyte'] <= $flow['use']){
//                        $this->closeRoom(['channel_id'=>$channel]);
//                    }
                }
            }
        }
    }

    /**
     * @param array $array 解散直播室群组回调
     */
    public function closeGroup($array)
    {
        $channel = $array['GroupId'];
        $udid = $array['Owner_Account'];
        $video = new Videos();
        do{
            sleep(5);
            $plays = $video->describeVodPlayInfo($channel);//依照视频名称前缀获取视频信息
        }while(!is_array($plays));
        $TaskId = $video->concatVideo($plays,$channel);//视频拼接
        if(!empty($TaskId)){
            $live = Db::name('Live');
            $where['udid'] = $udid;
            $where['channel'] = $channel;
            $upData['task'] = $TaskId;
            $upData['status'] = 5;
            $live->where($where)->update($upData);
        }

    }

    public function aliPay($content)
    {
        $aop = new AopClient;
        $aop->alipayrsaPublicKey = 'MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEAr5Rl1mZEmdUbuQaGRX8NuVq25u7SvqNjWX21FKVjSHMyJyM3PVqkqAalzq8TlXj7BgEVmrnH4qdCVkyQfOB7fZCPSXDSWFp+94PAzlQhEKvd6MmW94f/t3c2/xid7KPwLpMfeUodD9YBJkqlPJ3NYr6M13+95r929UOupBh9a5TIFD3nXUBOh0Z1ZHB7hkvqqtM5ZffCyqYBT59s2MjBIngY1lRf9+BMl5+zyoZaTgo0Hqph7UsyELN7l6sYg7GWB88C8Yru0w3OHNbF+uT7PDKfPPYbMX4GYciIcx/h65kAc+nIhDzFXhhXUp1TTsabka9oxZCVY3fuwaej2/v7CwIDAQAB';
        $flag = $aop->rsaCheckV1($content, NULL, "RSA2");
        $order = Db::name('Order');
        $where['description'] = json_encode($flag);
        $where['content'] = json_encode($content);
        $order->insert(json_encode($flag));
        return $flag;
    }

    public function wxPay($content)
    {
        return 0;
    }

    public function paySuccess(){

        $where['udid'] = $udId;
        $where['llid'] = $content['llid'];
        $where['parent'] = 0;
        $where['cid'] = 0;
        $flow = Db::name('flow')->where($where)->find();
        if($flow){
            //主记录添加流量
            Db::name('flow')->where('id',$flow['id'])->setInc('mbyte',$config['value'] * 1024);
            //添加购买的子记录
            $data['udid'] = $udId;
            $data['llid'] = $content['llid'];
            $data['parent'] = $flow['id'];
            $data['cid'] = $content['cid'];
            $data['mbyte'] = $config['value'] * 1024;
            $data['use'] = 0;
            Db::name('flow')->insert($data);
        }else{
            //创建主记录
            $where['mbyte'] = $config['value']*1024;
            $where['use'] = 0;
            $flowid = Db::name('flow')->insertGetId($where);
            //添加购买的子记录
            $data['udid'] = $udId;
            $data['llid'] = $content['llid'];
            $data['parent'] = $flowid;
            $data['cid'] = $content['cid'];
            $data['mbyte'] = $config['value'] * 1024;
            $data['use'] = 0;
            Db::name('flow')->insert($data);
        }
    }
}