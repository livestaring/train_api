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
        $liveList = Db::name('live_list')->where('status',2)->select();
        if(!empty($liveList)){
            foreach ($liveList as $v){
                $getStatus = $lives->channelGetStatus($stime,$v['channel']);
                if($getStatus['status'] == 3){
                    $message = new Messages();
                    $message->destroy_group([$v['channel']]);
                    sleep(3);
                }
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
                    $jsLive = json_decode($redis->get('Live-'.$channel),true);
                    $where['udid'] = $jsLive['udid'];
                    $where['channel'] = $channel;
                    $where['parent'] = 0;
                    $where['cid'] = 0;
                    Db::name('flow')->where($where)->setInc('use',round($lists['total_bandwidth']*60));
                    $flow = Db::name('flow')
                        ->field('f.mbyte,f.use,ud.phone')->alias('f')
                        ->join('users_detail ud','f.udid = ud.id')
                        ->where($where)
                        ->find();
                    $client = new Client('b5186d3dd094e8a1dd6ed8be','a3d0ac6a4531c95b89dddbb3');
                    $jsUser = json_decode($redis->get('User-'.$flow['phone']),true);
                    $jsFlow = json_decode($redis->get('Flow-'.$channel),true);
                    if(round($flow['mbyte']*0.8) <= $flow['use'] && !empty($jsFlow)){
                            $client->push()
                                ->setPlatform('all')
                                ->addRegistrationId($jsUser['device'])
                                ->message('您的房间流量不足，请及时充值！',['extras'=>['type'=>1,'mbyte'=>$flow['mbyte'],'use'=>$flow['use']]])
                                ->send();
                            $data['time'] = date('Y-m-d H:i:s');
                            $data['udid'] = $jsLive['udid'];
                            $data['channel'] = $channel;
                            $redis->set('Flow-'.$channel, json_encode($data),5*60);
                    }
                    if($flow['mbyte'] <= $flow['use']){
                        $client->push()
                            ->setPlatform('all')
                            ->addRegistrationId($jsUser['device'])
                            ->message('您的房间流量已用完、系统将自动关闭您的直播',['extras'=>['type'=>2]])
                            ->send();
                        $message = new Messages();
                        $message->destroy_group([$channel]);//解散群组
                    }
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
        $liveSet = new Lives();
        $liveSet->channelSetStatus(strtotime(date('Y-m-d H:i'))+300,$channel,0);//关闭推流
        $where['udid'] = $array['Owner_Account'];
        $where['channel'] = $channel;
        $where['status'] = 2;
        Db::name('live_list')->where($where)->update(['status'=>5]);
        sleep(3);
        $this->deleteChannel($channel);
    }
    /**
     * @param string $channel 删除视频
     */
    public function deleteChannel($channel)
    {
        $video = new Videos();
        $plays = $video->describeVodPlayInfo($channel);//依照视频名称前缀获取视频信息
        if(is_array($plays)) {
            foreach ($plays as $v2) {
                $video->deleteVodFile($v2['fileId']);//删除视频
            }
        }
    }

    public function aliPay($content)
    {
        $aop = new AopClient;
        $aop->alipayrsaPublicKey = 'MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEAnAovl5swrFclV2BkKI7dLAf5rmMv9hSa3IvgixQ9KyJHlYnVklFLpTWs3PYd3O2A0x8z8ef8GFzQ5E0lgD8qS1+OAuj9IqccQrQns95HRLE1BxV1AeFcGP9PmpWu1cIyue3f4eeswn5UI7SFh3h89WmYd851+JmFhcs13LMb6uVAmLc5OYS2EEIjNGpmSuVvkB0ADEdcRCEjtXZVhxK1ZM89LctblpdZvJU5kPxypZV8QjDcn+QUv2+2Iz0iUVNjBCpCGVeB6UC6Qs3TecjjXdBtlFivR7yznHxrqE1ll/mQCV4jks/BbgJ6tgmbZugIyFqw6EoRVeoy4c6VuPgNFQIDAQAB';
        $flag = $aop->rsaCheckV1($content, null, "RSA2");
//        $order = Db::name('Order');
//        $where['description'] = json_encode($flag);
//        $where['content'] = json_encode($content);
//        $order->insert(json_encode($flag));
        return $flag;
    }

    public function wxPay($content)
    {
        return 0;
    }

    public function paySuccess()
    {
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