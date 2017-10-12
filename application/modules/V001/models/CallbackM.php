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
Yaf_Loader::import(EXTEND_PATH.'/alipay/AopClient.php');


class CallbackModel
{
    /**
     * 检查关闭断流的直播室
     */
    public function liveListAction()
    {
        Log::write('Callback','liveList');
        $lives = new Lives();
        $stime = strtotime(date('Y-m-d H:i'))+300;
        $liveList = Db::name('live_list')->where('status',2)->select();
        $lastSql = Db::name('live_list')->getLastSql();
        Log::write($lastSql,'SQL');
        if(!empty($liveList)){
            foreach ($liveList as $v){
                $getStatus = $lives->channelGetStatus($stime,$v['channel']);
                if(!empty($getStatus['status'])){
                    if($getStatus['status'] != 1){
                        $message = new Messages();
                        $message->destroy_group([$v['channel']]);
                    }
                }else{
                    $where['id'] = $v['id'];
                    $where['channel'] = $v['channel'];
                    $where['status'] = 2;
                    Db::name('live_list')->where($where)->update(['status'=>3]);
                }
                Log::write($liveList,'array');
                sleep(1);
            }
        }
    }

    /**
     * 扣除流量,返回剩余流量
     */
    public function liveFlowAction()
    {
        Log::write('Callback','liveFlow');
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
                    Db::name('flow')->where($where)->setInc('consume',round($lists['total_bandwidth']*60));
                    $flow = Db::name('flow')
                        ->field('f.mbyte,f.consume,ud.phone')->alias('f')
                        ->join('users_detail ud','f.udid = ud.id')
                        ->where($where)
                        ->find();
                    $client = new Client('b5186d3dd094e8a1dd6ed8be','a3d0ac6a4531c95b89dddbb3');
                    $jsUser = json_decode($redis->get('User-'.$flow['phone']),true);
                    $jsFlow = json_decode($redis->get('Flow-'.$channel),true);
                    if(round($flow['mbyte']*0.8) <= $flow['consume'] && !empty($jsFlow)){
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
                    if($flow['mbyte'] <= $flow['consume']){
                        $client->push()
                            ->setPlatform('all')
                            ->addRegistrationId($jsUser['device'])
                            ->message('您的房间流量已用完、系统将自动关闭您的直播',['extras'=>['type'=>2]])
                            ->send();
                        $message = new Messages();
                        $message->destroy_group([$channel]);//解散群组
                    }
                }
                Log::write($channelStat,'array');
            }
        }
    }

    /**
     * @param array $array 解散直播室群组回调
     */
    public function closeGroupAction($array)
    {
        Log::write('Callback','closeGroup');
        $channel = $array['GroupId'];
        $liveSet = new Lives();
        $liveSet->channelSetStatus(strtotime(date('Y-m-d H:i'))+300,$channel,0);//关闭推流
        $where['udid'] = $array['Owner_Account'];
        $where['channel'] = $channel;
        $where['status'] = 2;
        Db::name('live_list')->where($where)->update(['status'=>5]);
        $lastSql = Db::name('live_list')->getLastSql();
        Log::write($lastSql,'SQL');
        Log::write($array,'array');
        sleep(1);
        $this->deleteChannelAction($channel);
    }
    /**
     * @param string $channel 删除视频
     */
    public function deleteChannelAction($channel)
    {
        Log::write('Callback','deleteChannel');
        $video = new Videos();
        $plays = $video->describeVodPlayInfo($channel);//依照视频名称前缀获取视频信息
        if(is_array($plays)) {
            foreach ($plays as $v2) {
                $video->deleteVodFile($v2['fileId']);//删除视频
            }
            Log::write($plays,'array');
        }
    }

    public function aliPayAction($content)
    {
        Log::write('Callback','aliPay');
        $aop = new AopClient;
        $aop->alipayrsaPublicKey = 'MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEAnAovl5swrFclV2BkKI7dLAf5rmMv9hSa3IvgixQ9KyJHlYnVklFLpTWs3PYd3O2A0x8z8ef8GFzQ5E0lgD8qS1+OAuj9IqccQrQns95HRLE1BxV1AeFcGP9PmpWu1cIyue3f4eeswn5UI7SFh3h89WmYd851+JmFhcs13LMb6uVAmLc5OYS2EEIjNGpmSuVvkB0ADEdcRCEjtXZVhxK1ZM89LctblpdZvJU5kPxypZV8QjDcn+QUv2+2Iz0iUVNjBCpCGVeB6UC6Qs3TecjjXdBtlFivR7yznHxrqE1ll/mQCV4jks/BbgJ6tgmbZugIyFqw6EoRVeoy4c6VuPgNFQIDAQAB';
        $redis = Yaf_Registry::get('redis');
        $jsOrder = json_decode($redis->get('Order-'.$content['out_trade_no']),true);
        $status = $aop->rsaCheckV1($content, null, "RSA2");
        if($status == true){
            if($this->paySuccessAction($jsOrder,$content)){
                Db::name('order')->where('id',$jsOrder['oid'])->update(['status'=>5,'callpost'=>json_encode($content)]);
            }else{
                Db::name('order')->where('id',$jsOrder['oid'])->update(['status'=>4,'callpost'=>json_encode($content)]);
            }
        }else{
            Db::name('order')->where('id',$jsOrder['oid'])->update(['status'=>3,'callpost'=>json_encode($content)]);
        }
        Log::write($content,'array');
        $redis->del('Order-'.$content['out_trade_no']);
    }

    public function wxPayAction($content)
    {
        return 0;
    }

    public function paySuccessAction($order,$pay)
    {
        Log::write('Callback','paySuccess');
        $config = Db::name('config')->field('id,value,amount')->where('id',$order['cid'])->find();
        if(round($config['value']/100,2) == $pay['receipt_amount'] && $config['amount'] == $order['amount']){
            $where['udid'] = $order['udid'];
            $where['llid'] = $order['llid'];
            $where['parent'] = 0;
            $where['cid'] = 0;
            $flow = Db::name('flow')->field('id')->where($where)->find();
            if($flow){
                $data['udid'] = $order['udid'];
                $data['llid'] = $order['llid'];
                $data['parent'] = $flow['id'];
                $data['cid'] = $config['id'];
                $data['mbyte'] = $config['amount'] * 1024;
                $data['consume'] = 0;
                Db::name('flow')->insert($data);
                Db::name('flow')->where('id',$flow['id'])->setInc('mbyte',$config['amount'] * 1024);
            }else{
                //创建主记录
                $where['mbyte'] = $config['amount']*1024;
                $where['consume'] = 0;
                $flowid = Db::name('flow')->insertGetId($where);
                //添加购买的子记录
                $data['udid'] = $order['udid'];
                $data['llid'] = $order['llid'];
                $data['parent'] = $flowid;
                $data['cid'] = $config['id'];
                $data['mbyte'] = $config['amount'] * 1024;
                $data['consume'] = 0;
                Db::name('flow')->insert($data);
            }
            $lastSql = Db::name('flow')->getLastSql();
            Log::write($lastSql,'SQL');
            return true;
        }else{
            return false;
        }
    }
}