<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 17/12/18
 * Time: 10:12
 */

Yaf_Loader::import(EXTEND_PATH.'/qmessage/Messages.php');
Yaf_Loader::import(EXTEND_PATH.'/qlive/Lives.php');
Yaf_Loader::import(EXTEND_PATH.'/qvideo/Videos.php');

class MeetingModel
{
    public function startAction($data,$user)
    {
        unset($data['token']);

        $data['udid']=$user['id'];
        $data['firm']=$user['firm'];
        $data['status']=1;
        $play_time = date('Y-m-d H:i:s');
        $data['play_time'] = $play_time;
        $channel = $user['id'].'_'.dechex(strtotime($play_time));
        $data['channel'] = $channel;
        $data['click'] = 0;
        $data['viewing'] = 0;
        if(empty($data['notify'])){
            $data['notify'] = '';
        }
        if(empty($data['phone'])){
            $data['phone'] = '';
        }
        $mid = Db::name('meeting')->insertGetId($data);
        $list['udid'] = $user['id'];
        $list['mid'] = $mid;
        $list['channel'] = $data['channel'];
        $live = new Lives();
        $time = strtotime(date('Y-m-d H:i')) + 86400;
        $list['rtmp'] = $live->getPushUrl($channel,$time);
        $list['myUrl'] = $live->rtmpLivePlay($channel,$time);
        $message = new Messages();
        $message->create_group(['AVChatRoom',$channel,(string)$user['id']]);
        $list['content'] ='Live training会议通知！目前有一个会议请您参加！';
        $list['message'] ='会议开启成功，上麦成功';
        $list['name'] =$user['nickname'].'的视频会议';
        $list['status'] = '1';

        $mike['udid'] = $user['id'];
        $mike['firm'] = $user['firm'];
        $mike['mid'] = $mid;
        $mike['status'] = 1;
        Db::name('mike')->insert($mike);
        return $list;
    }

    public function enterAction($data,$firm)
    {
        $where['id']=$data['mid'];
        $where['status']=1;
        $where['firm']=$firm;
        $channel = Db::name('meeting')
            ->field('channel,click')
            ->where($where)
            ->find();
        if(!$channel){
            $data['status'] = 0;
        }
        switch ($data['status']){
            case 1:
                $list['channel'] = $channel['channel'];
                $play = Db::name('meeting')->field('SEC_TO_TIME(TIMESTAMPDIFF(SECOND,play_time,NOW())) as play')->where($where)->find();
                $list['play'] = $play['play'];
                $list['click'] = $channel['click']+1;
                Db::name('meeting')->where(['id'=>$data['llid']])->inc('click')->setInc('viewing');
                $live = new Lives();
                $list['url'] = $live->getPlayUrl($channel['channel']);
                $list['message'] = '进入会议';
                break;
            case 2:
                Db::name('meeting')->where(['id'=>$data['llid']])->setDec('click');
                $list['message'] = '离开会议';
                break;
            default:
                $list['message'] = '未知房间';
        }
        return $list;
    }

    public function endAction($data,$user)
    {
        $meeting = Db::name('meeting')->field('channel')->where(['id'=>$data['mid'],'udid'=>$user['id']])->find();
        $where['id'] = $data['mid'];
        $where['udid'] = $user['id'];
        $where['status'] = 1;
        $where['channel'] = $meeting['channel'];
        $play = Db::name('meeting')->field('SEC_TO_TIME(TIMESTAMPDIFF(SECOND,play_time,NOW())) as play')->where($where)->find();
        Db::name('meeting')->where($where)->update(['play'=>$play['play'],'status'=>5]);
        $msg = '{"headPic":"","msg":"会议已结束-会议室正在关闭","nickName":"【系统消息】","userAction":12}';
        $message = new Messages();
        $message->send_group_msg(['admin',$meeting['channel'],$msg]);
        $list['channel'] = $meeting['channel'];
        $list['message'] = '会议关闭成功';
        //不需要回放。删除视频
        $video = new Videos();
        $i=0;
        do{
            sleep(1);
            $plays = $video->describeVodPlayInfo($meeting['channel']);//依照视频名称前缀获取视频信息
            $i++;
            if($i > 9)
            {
                break;
            }
        }while(!is_array($plays));
        if(is_array($plays)){
            foreach ($plays as $v) {
                $video->deleteVodFile($v['fileId']);//删除视频
            }
        }
        $message->destroy_group([$meeting['channel']]);
        return $list;
    }

    public function onlineAction($data,$firm,$number=PAGE_NUMBER)
    {
        $where['id']=$data['mid'];
        $where['status']=1;
        $where['firm']=$firm;
        $channel = Db::name('meeting')
            ->field('channel')
            ->where($where)
            ->find();
        $offset = ($data['page']-1)*$number;
        $message = new Messages();
        $info = $message->get_group_member_info([$channel['channel'],$number,$offset]);
        $users = [];
        if(!empty($info['MemberNum'])){
            foreach ($info['MemberList'] as$k=> $v){
                if($v['Member_Account'] < 100000000){
                    $udid[] = $v['Member_Account'];
                }
            }
            if(!empty($udid)){
                $users = Db::name('users_detail')
                    ->field('ud.id as udid ,ud.nickname,ud.avatar,ifnull(m.status, 2) as mike')->alias('ud')
                    ->join('mike m','m.udid = ud.id AND mid = '.$data['mid'])
                    ->where(['ud.id'=>['in',$udid]])
                    ->select();
            }
        }
        $user['lists'] = $users;
        $user['page'] = $data['page'];
        $user['count'] = count($users);
        return $user;
    }

    public function sendSmsAction($content)
    {
        $meeting = Db::name('meeting')
            ->field('notify,phone')
            ->where(['id'=>$content['mid'],'status'=>1])
            ->find();
        $phone = [];
        if($meeting['notify']){
            $userPhones = Db::name('users_detail')
                ->field('phone')
                ->where(['id'=>['in',$meeting['notify']],'status'=>1])
                ->select();
            foreach ($userPhones as $v){
                $phone[] = $v['phone'];
            }
        }
        if($meeting['phone']){
            $addphones = Db::name('phones')
                ->field('phone')
                ->where(['id'=>['in',$meeting['phone']],'status'=>1])
                ->select();
            foreach ($addphones as $v){
                $phone[] = $v['phone'];
            }
        }
        $data['push']['phone'] = implode(',',$phone);
        $data['push']['content'] = $content['content'];
        return $data;
    }

    public function mikeAction($mid,$user)
    {
        $mike = Db::name('mike');
        $where['firm'] = $user['firm'];
        $where['mid'] = $mid;
        $where['status'] = 1;
        $number = $mike->where($where)->count();
        $where['udid'] = $user['id'];
        $mikeDb = $mike->field('status')->where($where)->find();
        unset($where['status']);
        $status = 0;
        if($mikeDb){
            $status = $mikeDb['status'];
        }
        if($number >=4 && $status != 1){
            $msg['code'] = 400;
            $msg['message'] = '麦序已满';
        }else{
            $meeting = Db::name('meeting')->field('udid,channel')->where(['id'=>$mid])->find();
            $channel = $meeting['channel'].'_'.$user['id'];
            $time = strtotime(date('Y-m-d H:i')) + 86400;
            $live = new Lives();
            switch ($status){
                case 1:
                    $where['status'] = 1;
                    $mike->where($where)->setField('status', 2);
                    $msg['message'] = '您已下麦';
                    $msg['status'] = '2';
                    $udids = Db::name('mike')
                        ->field('udid')
                        ->where(['firm'=>$user['firm'],'mid'=>$mid,'status'=>1])
                        ->select();
                    $channels[0] = $meeting['channel'];
                    foreach ($udids as$k=> $v){
                        $channels[$k+1] = $meeting['channel'].'_'.$v['udid'];
                    }
                    $msg['stream'] = $live->stream($channels);
                    $mikes = Db::name('mike')
                        ->field('udid')
                        ->where(['firm'=>$user['firm'],'mid'=>$mid,'status'=>1])
                        ->select();
                    $msg['allUrl'] = $mikes;
                    foreach ($mikes as$k=> $v){
                        $msg['allUrl'][$k] = $live->rtmpLivePlay($meeting['channel'].'_'.$v['udid'],$time);
                    }
                    $live->channelSetStatus(strtotime(date('Y-m-d H:i'))+300,$channel,0);//关闭推流
                    break;
                case 2:
                    $msg['message'] = '上麦成功';
                    $msg['status'] = '1';
                    $msg['rtmp'] = $live->getPushUrl($channel,$time);
                    $msg['myUrl'] = $live->rtmpLivePlay($channel,$time);
                    $mikes = Db::name('mike')
                        ->field('udid')
                        ->where(['firm'=>$user['firm'],'mid'=>$mid,'status'=>1])
                        ->select();
                    foreach ($mikes as$k=> $v){
                        $msg['allUrl'][$k] = $live->rtmpLivePlay($meeting['channel'].'_'.$v['udid'],$time);
                    }
                    $live->channelSetStatus(strtotime(date('Y-m-d H:i'))+300,$channel,1);//开启推流
                    $where['status'] = 2;
                    $mike->where($where)->setField('status', 1);
                    break;
                default:
                    $msg['message'] = '上麦成功';
                    $msg['status'] = '1';
                    $msg['rtmp'] = $live->getPushUrl($channel,$time);
                    $msg['myUrl'] = $live->rtmpLivePlay($channel,$time);
                    $mikes = Db::name('mike')
                        ->field('udid')
                        ->where(['firm'=>$user['firm'],'mid'=>$mid,'status'=>1])
                        ->select();
                    foreach ($mikes as$k=> $v){
                        $msg['allUrl'][$k] = $live->rtmpLivePlay($meeting['channel'].'_'.$v['udid'],$time);
                    }
                    $live->channelSetStatus(strtotime(date('Y-m-d H:i'))+300,$channel,1);//开启推流
                    $where['status'] = 1;
                    $mike->insert($where);
                    break;
            }
            $msg['udid'] = $user['id'];
        }
        return $msg;
    }

    public function streamAction($mid,$user)
    {
        $meeting = Db::name('meeting')->field('udid,channel')->where(['id'=>$mid])->find();
        $udids = Db::name('mike')->field('udid')->where(['firm'=>$user['firm'],'mid'=>$mid,'status'=>1,'udid'=>['not in',$meeting['udid']]])->select();
        $channels[0] = $meeting['channel'];
        foreach ($udids as$k=> $v){
            $channels[$k+1] = $meeting['channel'].'_'.$v['udid'];
        }
        $live = new Lives();
        $msg['message'] = $live->stream($channels);
        return $msg;
    }
}