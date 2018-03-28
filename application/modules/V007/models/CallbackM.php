<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-23
 * Time: 15:16
 */

Yaf_Loader::import(EXTEND_PATH.'/jpush/Client.php');
Yaf_Loader::import(EXTEND_PATH.'/alipay/AopClient.php');
Yaf_Loader::import(EXTEND_PATH.'/wxpay/WxPayApi.php');
Yaf_Loader::import(MODULES_PATH.'V007/models/ModelM.php');

class CallbackModel extends ModelModel
{
    /**
     * 检查关闭断流的直播室
     */
    public function liveListAction()
    {
        Log::write('liveList','call');
        $lives = new Lives();
        $message = new Messages();
        $stime = strtotime(date('Y-m-d H:i'))+300;
        $liveList = Db::name('live_list')->field('id,vid,channel')->where('status',2)->select();
        if($liveList){
            $where = [];
            foreach ($liveList as $v){
                $getStatus = $lives->channelGetStatus($stime,$v['channel']);
                if(!empty($getStatus['status'])){
                    if($getStatus['status'] != 1){
                        $msg = '{"headPic":"","msg":"主播已断开","nickName":"【系统消息】","userAction":12}';
                        $message->send_group_msg(['admin',$v['channel'],$msg]);
                        $where['id'] = $v['id'];
                        $where['channel'] = $v['channel'];
                        $where['status'] = 2;
                        Db::name('live_list')->where($where)->update(['status'=>3]);
                        if($v['vid']){
                            Db::name('video')->where(['id'=>$v['vid'],'type'=>1,'status'=>2])->update(['status'=>3]);
                        }
                    }
                }else{
                    $where['id'] = $v['id'];
                    $where['channel'] = $v['channel'];
                    $where['status'] = 2;
                    Db::name('live_list')->where($where)->update(['status'=>3]);
                    if($v['vid']){
                        Db::name('video')->where(['id'=>$v['vid'],'type'=>1,'status'=>2])->update(['status'=>3,'turn'=>2]);
                    }
                }
                Log::write($getStatus,'liveListStatus');
                sleep(1);
            }
            $lastSql = Db::name('live_list')->getLastSql();
            Log::write($lastSql,'live_listSql');
            Log::write($liveList,'liveListArray');
        }

        $meeting = Db::name('meeting')->field('id,vid,udid,channel')->where(['status'=>['in','1,2']])->select();
        if($meeting){
            $where = [];
            foreach ($meeting as $v1){
                $where['m.mid'] = $v1['id'];
                $where['m.status'] = 2;
                $mikes = Db::name('mike')
                    ->field('m.udid,ud.nickname')->alias('m')
                    ->join('users_detail ud','m.udid = ud.id','LEFT')
                    ->where($where)
                    ->select();
                if($mikes){
                    foreach ($mikes as $v2){
                        if ($v1['udid'] != $v2['udid']) {
                            $channel = $v1['channel'] . '_s_' . $v2['udid'];
                            $getStatus = $lives->channelGetStatus($stime, $channel);
                            if($getStatus['status'] != 1){
                                $msg = '{"headPic":"","msg":"小主播【'.$v2['nickname'].'】已断开,'.$v2['udid'].'","nickName":"【系统消息】","userAction":12}';
                                $message->send_group_msg(['admin',$v1['channel'],$msg]);
                                $where['m.udid'] = $v2['udid'];
                                Db::name('mike')->alias('m')->where($where)->update(['status'=>5]);
                                $udids = Db::name('mike')->field('udid')->where(['mid'=>$v1['id'],'status'=>1,'udid'=>['not in',$v1['udid']]])->select();
                                $channels[] = $v1['channel'];
                                foreach ($udids as $v3){
                                    $channels[] = $v3['udid'].'_'.$v1['channel'];
                                }
                                $lives->stream($channels);
                                $lives->channelSetStatus($stime,$channel,0);
                            }
                        }else{
                            $channel = $v1['channel'] . '_m_' . $v1['udid'];
                            $getStatus = $lives->channelGetStatus($stime, $channel);
                            if($getStatus['status'] != 1){
                                $msg = '{"headPic":"","msg":"房主【'.$v2['nickname'].'】已离开，培训结束","nickName":"【系统消息】","userAction":9}';
                                $message->send_group_msg(['admin',$channel,$msg]);
                                Db::name('mike')->alias('m')->where($where)->update(['status'=>5]);
                                $lives->channelSetStatus($stime,$channel,0);
                                $play = Db::name('meeting')->field('SEC_TO_TIME(TIMESTAMPDIFF(SECOND,play_time,NOW())) as play')->where('id',$v1['id'])->find();
                                $update['status'] = 5;
                                $update['play'] = $play['play'];
                                Db::name('meeting')->where('id',$v1['id'])->update($update);
                                if($v1['vid']){
                                    $update['turn'] = 6;
                                    Db::name('video')->where(['id'=>$v1['vid'],'type'=>2,'status'=>['in','1,2']])->update($update);
                                }
                                sleep(1);
                                $message->destroy_group([$channel]);
                                $redis = Yaf_Registry::get('redis');
                                $redis->hdel('Meeting',$channel);
                            }
                        }
                        sleep(1);
                    }
                }else{
                    Db::name('meeting')->where(['id'=>$v1['id'],'status'=>['in','1,2']])->update(['status'=>3]);
                    if($v1['vid']){
                        Db::name('video')->where(['id'=>$v1['vid'],'type'=>2,'status'=>['in','1,2']])->update(['status'=>3,'turn'=>7]);
                    }
                }
            }
            $mikeSql = Db::name('mike')->getLastSql();
            Log::write($mikeSql,'mikeSql');
            Log::write($meeting,'meetingArray');
        }
    }

    /**
     * 扣除流量,返回剩余流量
     */
    public function liveFlowAction()
    {
        Log::write('liveFlow','call');
        $lives = new Lives();
        $stime = strtotime(date('Y-m-d H:i'))+300;
        $lists = $lives->channelList($stime,null,1);
        if(!empty($lists) && is_array($lists)){
            foreach($lists as $k => $list){
                $channelStat = $lives->channelStat($stime,$list['channel_id'],1);
                if(!empty($channelStat) && is_array($channelStat)){
                    $channel = substr($list['channel_id'],5);
                    $redis = Yaf_Registry::get('redis');
                    $jsLive = json_decode($redis->hget('Live',$channel),true);
                    if(!empty($jsLive)) {
                        $firm = Db::name('users_detail')
                            ->field('fi.id,fi.code,ud.phone')->alias('ud')
                            ->join('firm fi','fi.id = ud.fid or fi.code = ud.firm')
                            ->where(['ud.id' => $jsLive['udid']])
                            ->find();
                        $where['fid'] = $firm['id'];
                        $where['parent'] = 0;
                        $where['cid'] = 0;
                        Db::name('flow')->where($where)->setInc('consume', round($channelStat['total_bandwidth'] * 60));
                        $flow = Db::name('flow')->field('mbyte,consume')->where($where)->find();
                        $jsUser = json_decode($redis->hget('User',$firm['phone']), true);
                        $jsFlow = json_decode($redis->hget('Flow',$channel), true);
                        if (round($flow['mbyte'] * 0.8) <= $flow['consume'] && empty($jsFlow)) {
                            $client = new Client('b5186d3dd094e8a1dd6ed8be', 'a3d0ac6a4531c95b89dddbb3');
                            $client->push()
                                ->setPlatform('all')
                                ->addRegistrationId($jsUser['device'])
                                ->message('您的企业流量不足，请及时充值！', ['extras' => ['type' => 1, 'mbyte' => $flow['mbyte'], 'consume' => $flow['consume']]])
                                ->send();
                            $data['time'] = time();
                            $data['udid'] = $jsLive['udid'];
                            $data['channel'] = $channel;
                            $redis->hset('Flow',$channel, json_encode($data));
                        }
                        if (!empty($jsFlow)) {
                            if ($jsFlow['time'] + 300 < time()) {
                                $redis->hdel('Flow',$channel);
                            }
                        }
                        if ($flow['mbyte'] <= $flow['consume']) {
                            $message = new Messages();
                            $msg = '{"headPic":"","msg":"企业流量已用完，直播关闭","nickName":"【系统消息】","userAction":16}';
                            $message->send_group_msg(['admin', $channel, $msg]);

                            $where = [];
                            $where['id'] = $jsLive['llid'];
                            $where['udid'] = $jsLive['udid'];
                            $where['status'] = 2;
                            $where['channel'] = $channel;
                            $play = Db::name('live_list')->field('SEC_TO_TIME(TIMESTAMPDIFF(SECOND,play_time,NOW())) as play')->where($where)->find();
                            Db::name('live_list')->where($where)->update(['play'=>$play['play'],'status'=>5]);
                            if($jsLive['vid']){
                                Db::name('video')->where(['id'=>$jsLive['vid'],'type'=>1,'status'=>['in','2']])->update(['status'=>3,'turn'=>6]);
                            }

                            sleep(1);
                            $message->destroy_group([$channel]);
                        }
                    }
                    $lastSql = Db::name('flow')->getLastSql();
                    Log::write($lastSql,'sql');
                }
                Log::write($channelStat,'array');
            }
        }
    }

    public function meetingFlowAction()
    {
        Log::write('meetingFlow','call');
        $lives = new Lives();
        $stime = strtotime(date('Y-m-d H:i'))+300;
        $lists = $lives->channelList($stime,null,1);
        if(!empty($lists) && is_array($lists)){
            foreach($lists as $k => $list){
                $channelStat = $lives->channelStat($stime,$list['channel_id'],1);
                if(!empty($channelStat) && is_array($channelStat)){
                    $channel = substr($list['channel_id'],5,8);
                    $redis = Yaf_Registry::get('redis');
                    $jsMeeting = json_decode($redis->hget('Meeting',$channel),true);
                    if(!empty($jsMeeting)){
                        $firm = Db::name('users_detail')
                            ->field('fi.id,fi.code,ud.phone')->alias('ud')
                            ->join('firm fi','fi.id = ud.fid or fi.code = ud.firm')
                            ->where(['ud.id'=>$jsMeeting['udid']])
                            ->find();
                        $where['fid'] = $firm['id'];
                        $where['parent'] = 0;
                        $where['cid'] = 0;
                        Db::name('flow')->where($where)->setInc('consume',round($channelStat['total_bandwidth']*60));
                        $flow = Db::name('flow')->field('mbyte,consume')->where($where)->find();
                        $jsUser = json_decode($redis->hget('User',$firm['phone']),true);
                        $jsFlow = json_decode($redis->hget('Flow',$channel),true);
                        if(round($flow['mbyte']*0.8) <= $flow['consume'] && empty($jsFlow)){
                            $client = new Client('b5186d3dd094e8a1dd6ed8be','a3d0ac6a4531c95b89dddbb3');
                            $client->push()
                                ->setPlatform('all')
                                ->addRegistrationId($jsUser['device'])
                                ->message('您的企业流量不足，请及时充值！',['extras'=>['type'=>1,'mbyte'=>$flow['mbyte'],'consume'=>$flow['consume']]])
                                ->send();
                            $data['time'] = time();
                            $data['udid'] = $jsMeeting['udid'];
                            $data['channel'] = $channel;
                            $redis->hset('Flow',$channel, json_encode($data));
                        }
                        if(!empty($jsFlow)){
                            if($jsFlow['time']+300 < time()){
                                $redis->hdel('Flow',$channel);
                            }
                        }
                        if($flow['mbyte'] <= $flow['consume']){
                            $message = new Messages();
                            $msg = '{"headPic":"","msg":"企业流量已用完，培训关闭","nickName":"【系统消息】","userAction":16}';
                            $message->send_group_msg(['admin',$channel,$msg]);

                            $where = [];
                            $where['id'] = $jsMeeting['mid'];
                            $where['udid'] = $jsMeeting['udid'];
                            $where['status'] = ['in','1,2'];
                            $where['channel'] = $channel;
                            $play = Db::name('meeting')->field('SEC_TO_TIME(TIMESTAMPDIFF(SECOND,play_time,NOW())) as play')->where($where)->find();
                            Db::name('mike')->where(['mid'=>$data['mid'],'status'=>['in','1,2']])->update(['status'=>5]);
                            Db::name('meeting')->where($where)->update(['play'=>$play['play'],'status'=>5]);

                            sleep(1);
                            $message->destroy_group([$channel]);
                        }
                    }
                    $lastSql = Db::name('flow')->getLastSql();
                    Log::write($lastSql,'sql');
                }
                Log::write($channelStat,'array');
            }
        }
    }

    /**
     * 预播定时推送
     */
    public function priorPushAction()
    {
        Log::write('priorPush','call');
        $time = strtotime(date('Y-m-d h:i'));
        $redis = Yaf_Registry::get('redis');
        $jsPush = json_decode($redis->hget('Push',$time),true);
        if($jsPush){
            $this->pushAction($jsPush['users'],$jsPush['llid']);
            $redis->hdel('Push',$time);
            Log::write($jsPush,'array');
        }
    }

    public function pushAction($users,$llid)
    {
        $live = Db::name('live_list')
            ->field('name,date')
            ->where(['id'=>$llid])
            ->find();
        $users = Db::name('users_detail')
            ->field('phone')
            ->where(['id'=>['in',$users]])
            ->select();
        if(!empty($users)){
            $redis = Yaf_Registry::get('redis');
            foreach ($users as $v){
                $devices = json_decode($redis->hget('User',$v['phone']),true);
                if($devices['device']){
                    $device[] = $devices['device'];
                }
            }

            if(!empty($device)){
                $alert ='Live training新培训通知！ 培训名称：'.$live['name'].'；培训时间：'.$live['date'].' '.$live['start_time'].'-'.$live['end_time'].'；请您准时参加！【天满星科技】';
                $client = new Client('b5186d3dd094e8a1dd6ed8be','a3d0ac6a4531c95b89dddbb3');
                $push = $client->push()
                    ->setPlatform('all')
                    ->addRegistrationId($device)
                    ->setNotificationAlert($alert)
                    ->send();
            }else{
                $push = '无有效设备，不推送';
            }
        }else{
            $push = '未选择用户，不推送';
        }
        return $push;
    }
    /**
     * @param array $array 创建视频文件架和群组
     */
    public function createRoomAction($array)
    {
        Log::write('createRoom','call');
        $redis = Yaf_Registry::get('redis');
        $channel = substr($array['channel_id'],5);
        $jsData = json_decode($redis->hget('Live',$channel),true);
        if(empty($jsData)){
            $channel = substr($array['channel_id'],5,8);
            $jsData = json_decode($redis->hget('Meeting',$channel),true);
        }
        $usersDetail = Db::name('users_detail');
        $class = $usersDetail->field('id,firm,class')->where('id',$jsData['udid'])->find();
        if(!$class['class']){
            $video = new Videos();
            $classid = $video->createClass($class['firm'].'-'.$class['id']);
            $usersDetail->where('id',$jsData['udid'])->update(['class'=>$classid]);
        }
        $lastSql = Db::name('users_detail')->getLastSql();
        Log::write($lastSql,'sql');
        Log::write($array,'array');
    }

    /**
     * @param array $array 关闭推流回调
     */
    public function closeRoomAction($array)
    {
        Log::write('closeRoom','call');
        $channel = substr($array['channel_id'],5);
        $liveSet = new Lives();
        $liveSet->channelSetStatus(strtotime(date('Y-m-d H:i'))+300,$channel,0);//关闭推流
        Log::write($array,'array');
    }

    /**
     * 解散群组后视频拼接
     */
    public function closeGroupAction($array)
    {
        Log::write('closeGroup','call');
        $channel = $array['GroupId'];
        $video = new Videos();
        $i=0;
        $where['udid'] = $array['Owner_Account'];
        $where['channel'] = $channel;
        $live = Db::name('live_list')->field('id,vid,status')->where($where)->find();
        $meeting = Db::name('meeting')->field('id,vid,status')->where($where)->find();
        $redis = Yaf_Registry::get('redis');
        if($live['status'] == 5){
            do{
                sleep(6);
                $plays = $video->describeVodPlayInfo($channel);//依照视频名称前缀获取视频信息
                $i++;
                if($i > 99)
                {
                    $msg = '依照视频名称前缀获取视频信息失败超过 99 次,强制结束';
                    Log::write($msg,'error');
                    die;
                }
            }while(!is_array($plays));
            $TaskId = $video->concatVideo($plays,$channel);//视频拼接
            $task['id'] = $live['id'];
            $task['udid'] = $array['Owner_Account'];
            $task['channel'] = $channel;
            $task['task'] = $TaskId;
            $task['type'] = 'live_list';
            $task['time'] = time();
            $task['status'] = 7;
            $redis->hset('Task',$TaskId,json_encode($task));
            $upData['status'] = 7;
            $upData['task'] = $TaskId;
            $where['id'] = $live['id'];
            Db::name('live_list')->where($where)->update($upData);
            if($live['vid']){
                $where['id'] = $live['vid'];
                $where['type'] = 1;
                $upData['turn']=5;
                Db::name('video')->where($where)->update($upData);
            }
        }elseif($meeting['status'] == 5){
            do{
                sleep(6);
                $plays = $video->describeVodPlayInfo($channel.'_m_');//依照视频名称前缀获取视频信息
                $i++;
                if($i > 99)
                {
                    $msg = '依照视频名称前缀获取视频信息失败超过 99 次,强制结束';
                    Log::write($msg,'error');
                    die;
                }
            }while(!is_array($plays));
            $TaskId = $video->concatVideo($plays,$channel);//视频拼接
            $task['id'] = $meeting['id'];
            $task['udid'] = $array['Owner_Account'];
            $task['channel'] = $channel;
            $task['task'] = $TaskId;
            $task['type'] = 'meeting';
            $task['time'] = time();
            $task['status'] = 7;
            $redis->hset('Task',$TaskId,json_encode($task));
            $upData['status'] = 7;
            $upData['task'] = $TaskId;
            $where['id'] = $meeting['id'];
            Db::name('meeting')->where($where)->update($upData);
            if($meeting['vid']){
                $where['id'] = $meeting['vid'];
                $where['type'] = 2;
                $upData['turn']=5;
                Db::name('video')->where($where)->update($upData);
            }

        }else{
            $plays = $video->describeVodPlayInfo($channel);//依照视频名称前缀获取视频信息
            foreach ($plays as $v) {
                $video->deleteVodFile($v['fileId']);//删除视频
            }
        }
        $lastSql = Db::name('live_list')->getLastSql();
        Log::write($lastSql,'sql');
        Log::write($array,'array');
    }

    /**
     * 拼接结束转码回掉
     */
    public function changeAction($data)
    {
        Log::write('splice','call');
        if(empty($data['status'])){
            $redis = Yaf_Registry::get('redis');
            $task = json_decode($redis->hget('Task',$data['vodTaskId']),true);
            $redis->hdel('Task',$data['vodTaskId']);
            $video = new Videos();
            $fileId = $data['fileInfo'][0]['fileId'];
            $TaskId = $video->convertVodFile($fileId);
            $task['task'] = $TaskId;
            $task['status'] = 8;
            $where['id'] = $task['id'];
            $where['status'] = 7;
            $redis->hset('Task',$TaskId,json_encode($task));

            if($task['type'] == 'live_list'){
                $liveDb = Db::name('live_list')->field('id,vid,task')->where($where)->find();
                if($data['vodTaskId'] == $liveDb['task'])
                {
                    $where['id'] = $liveDb['id'];
                    $upData['status'] = 8;
                    $upData['task'] = $TaskId;
                    Db::name('live_list')->where($where)->update($upData);
                    if($liveDb['vid']){
                        $where['id'] = $liveDb['vid'];
                        $where['type'] = 1;
                        $upData['turn']=4;
                        Db::name('video')->where($where)->update($upData);
                    }
                }
                $lastSql = Db::name('live_list')->getLastSql();
            }

            if($task['type'] == 'meeting'){
                $meeting = Db::name('meeting')->field('id,vid,task')->where($where)->find();
                if($data['vodTaskId'] == $meeting['task'])
                {
                    $where['id'] = $meeting['id'];
                    $upData['status'] = 8;
                    $upData['task'] = $TaskId;
                    Db::name('meeting')->where($where)->update($upData);
                    if($meeting['vid']){
                        $where['id'] = $meeting['vid'];
                        $where['type'] = 2;
                        $upData['turn']=4;
                        Db::name('video')->where($where)->update($upData);
                    }
                }
                $lastSql = Db::name('meeting')->getLastSql();
            }
            Log::write($lastSql,'sql');
        }
        Log::write($data,'array');
    }

    /**
     * 转码结束更新回放
     */
    public function updateAction($data)
    {
        Log::write('change','call');
        $redis = Yaf_Registry::get('redis');
        $task = json_decode($redis->hget('Task',$data['vodTaskId']),true);
        $redis->hdel('Task',$data['vodTaskId']);
        $where['id'] = $task['id'];
        $where['status'] = 8;
        if($task['type'] == 'live_list'){
            $liveDb = Db::name('live_list')->field('id,vid,task')->where($where)->find();
            if($data['vodTaskId'] == $liveDb['task'])
            {
                $upData['status'] = 9;
                if(!empty($data['coverUrl'])){
                    $upData['image'] = $data['coverUrl'];
                }
                $upData['video'] = $data['fileId'];
                Db::name('live_list')->where($where)->update($upData);
                if($liveDb['vid']){
                    $where['id'] = $liveDb['vid'];
                    $where['type'] = 1;
                    $upData['turn']=3;
                    Db::name('video')->where($where)->update($upData);
                }
                $class = Db::name('users_detail')->field('class')->where('id',$task['udid'])->find();
                $video = new Videos();
                $video->modifyVodInfo($data['fileId'],$class['class'],$task['channel']);//修改视频属性
                $plays = $video->describeVodPlayInfo($task['channel']);//依照视频名称前缀获取视频信息
                if(is_array($plays)) {
                    foreach ($plays as $k => $v) {
                        $video->deleteVodFile($v['fileId']);//删除视频
                    }
                }
            }
            $lastSql = Db::name('live_list')->getLastSql();
        }

        if($task['type'] == 'meeting'){
            $meeting = Db::name('meeting')->field('id,vid,task')->where($where)->find();
            if($data['vodTaskId'] == $meeting['task'])
            {
                $upData['status'] = 9;
                if(!empty($data['coverUrl'])){
                    $upData['image'] = $data['coverUrl'];
                }
                $upData['video'] = $data['fileId'];
                Db::name('meeting')->where($where)->update($upData);
                if($meeting['vid']){
                    $where['id'] = $meeting['vid'];
                    $where['type'] = 2;
                    $upData['turn']=3;
                    Db::name('video')->where($where)->update($upData);
                }
                $class = Db::name('users_detail')->field('class')->where('id',$task['udid'])->find();
                $video = new Videos();
                $video->modifyVodInfo($data['fileId'],$class['class'],$task['channel']);//修改视频属性
                $plays = $video->describeVodPlayInfo($task['channel']);//依照视频名称前缀获取视频信息
                if(is_array($plays)) {
                    foreach ($plays as $k => $v) {
                        $video->deleteVodFile($v['fileId']);//删除视频
                    }
                }
            }
            $lastSql = Db::name('meeting')->getLastSql();
        }
        Log::write($lastSql,'sql');
        Log::write($data,'array');
    }

    public function aliPayAction($content)
    {
        Log::write('aliPay','call');
        $aop = new AopClient;
        $aop->alipayrsaPublicKey = 'MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEAnAovl5swrFclV2BkKI7dLAf5rmMv9hSa3IvgixQ9KyJHlYnVklFLpTWs3PYd3O2A0x8z8ef8GFzQ5E0lgD8qS1+OAuj9IqccQrQns95HRLE1BxV1AeFcGP9PmpWu1cIyue3f4eeswn5UI7SFh3h89WmYd851+JmFhcs13LMb6uVAmLc5OYS2EEIjNGpmSuVvkB0ADEdcRCEjtXZVhxK1ZM89LctblpdZvJU5kPxypZV8QjDcn+QUv2+2Iz0iUVNjBCpCGVeB6UC6Qs3TecjjXdBtlFivR7yznHxrqE1ll/mQCV4jks/BbgJ6tgmbZugIyFqw6EoRVeoy4c6VuPgNFQIDAQAB';
        $redis = Yaf_Registry::get('redis');
        $jsOrder = json_decode($redis->hget('Order',$content['out_trade_no']),true);
        $status = $aop->rsaCheckV1($content, null, "RSA2");
        if($status == true){
            $fee = $content['receipt_amount']*100;
            if($this->paySuccessAction($jsOrder,$fee)){
                Db::name('order')->where('id',$jsOrder['oid'])->update(['status'=>5,'callpost'=>json_encode($content)]);
                Db::name('users_detail')->where('id',$jsOrder['udid'])->setInc('consume',$fee);
            }else{
                Db::name('order')->where('id',$jsOrder['oid'])->update(['status'=>4,'callpost'=>json_encode($content)]);
            }
        }else{
            Db::name('order')->where('id',$jsOrder['oid'])->update(['status'=>3,'callpost'=>json_encode($content)]);
        }
        Log::write($content,'array');
        $redis->hdel('Order',$content['out_trade_no']);
    }

    public function wxPayAction($content)
    {
        Log::write('wxPay','call');
        $wxPay = new WxPayApi;
        $array = $wxPay->fromXml($content);
        unset($wxPay->valves['sign']);
        $redis = Yaf_Registry::get('redis');
        $jsOrder = json_decode($redis->hget('Order',$array['out_trade_no']),true);
        if($array['sign'] == $wxPay->makeSign()){
            if(!empty($array['result_code']) && $array['result_code'] == 'SUCCESS'){
                $fee = $array['total_fee'];
                if($this->paySuccessAction($jsOrder,$fee)){
                    Db::name('order')->where('id',$jsOrder['oid'])->update(['status'=>5,'callpost'=>json_encode($array)]);
                    Db::name('users_detail')->where('id',$jsOrder['udid'])->setInc('consume',$fee);
                    $result = ['return_code'=>'SUCCESS','return_msg'=>'OK'];
                }else{
                    Db::name('order')->where('id',$jsOrder['oid'])->update(['status'=>4,'callpost'=>json_encode($array)]);
                    $result = ['return_code'=>'FAIL','return_msg'=>'订单金额验证错误'];
                }
            }else{
                Db::name('order')->where('id',$jsOrder['oid'])->update(['status'=>4,'callpost'=>json_encode($array)]);
                $result = ['return_code'=>'FAIL','return_msg'=>'订单支付失败'];
            }
        }else{
            Db::name('order')->where('id',$jsOrder['oid'])->update(['status'=>3,'callpost'=>json_encode($array)]);
            $result = ['return_code'=>'FAIL','return_msg'=>'签名验证失败'];
        }
        $toXml = $wxPay->toXml($result);
        $wxPay->replyNotify($toXml);
        Log::write($array,'array');
        $redis->hdel('Order',$array['out_trade_no']);
    }

    public function paySuccessAction($order,$amount)
    {
        Log::write('paySuccess','call');
        $config = Db::name('config')->field('id,value,amount')->where('id',$order['cid'])->find();
        if($config['value'] == $amount && $config['amount'] == $order['amount']){
            $firm = Db::name('users_detail')
                ->field('fi.id,fi.code')->alias('ud')
                ->join('firm fi','fi.id = ud.fid or fi.code = ud.firm')
                ->where(['ud.id'=>$order['udid']])
                ->find();
            $where['parent'] = 0;
            $where['cid'] = 0;
            $where['fid'] = $firm['id'];
            $flow = Db::name('flow')->field('id')->where($where)->find();
            if($flow){
                $data['udid'] = $order['udid'];
                $data['fid'] = $firm['id'];
                $data['parent'] = $flow['id'];
                $data['cid'] = $config['id'];
                $data['mbyte'] = $config['amount'] * 1024;
                $data['consume'] = 0;
                Db::name('flow')->insert($data);
                Db::name('flow')->where('id',$flow['id'])->setInc('mbyte',$config['amount'] * 1024);
            }else{
                //创建主记录
                $where['udid'] = $order['udid'];
                $where['mbyte'] = $config['amount']*1024;
                $where['consume'] = 0;
                $flowid = Db::name('flow')->insertGetId($where);
                //添加购买的子记录
                $data['udid'] = $order['udid'];
                $data['fid'] = $firm['id'];
                $data['parent'] = $flowid;
                $data['cid'] = $config['id'];
                $data['mbyte'] = $config['amount'] * 1024;
                $data['consume'] = 0;
                Db::name('flow')->insert($data);
            }
            $lastSql = Db::name('flow')->getLastSql();
            Log::write($lastSql,'sql');
            return true;
        }else{
            return false;
        }
    }
}