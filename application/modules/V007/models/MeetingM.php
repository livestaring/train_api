<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 17/12/18
 * Time: 10:12
 */

Yaf_Loader::import(MODULES_PATH.'V007/models/ModelM.php');

class MeetingModel extends ModelModel
{
    public function startAction($data,$user)
    {
        unset($data['token']);

        $play_time = date('Y-m-d H:i:s');
        $channel = dechex(strtotime($play_time));

        $video['udid'] = $user['id'];
        $video['fid'] = $user['fid'];
        $video['type'] = 2;
        $video['play_time'] = $play_time;
        $video['channel'] = $channel;
        $video['status']=2;
        $video['turn']=1;
        $vid= Db::name('video')->insertGetId($video);

        $data['udid']=$user['id'];
        $data['fid']=$user['fid'];
        $data['firm']=$user['firm'];
        $data['vid']=$vid;
        $data['status']=2;
        $data['play_time'] = $play_time;
        $data['channel'] = $channel;
        $data['click'] = 0;
        $data['viewing'] = 0;
        if(empty($data['notify'])){
            $data['notify'] = '';
        }
        $data['phone'] = '';
        $mid = Db::name('meeting')->insertGetId($data);
        $mike['udid'] = $user['id'];
        $mike['fid'] = $user['fid'];
        $mike['firm'] = $user['firm'];
        $mike['mid'] = $mid;
        $mike['status'] = 2;
        Db::name('mike')->insert($mike);
        $list['udid'] = $user['id'];
        $list['mid'] = $mid;
        $list['channel'] = $channel;
        $live = new Lives();
        $time = strtotime(date('Y-m-d H:i')) +300;
        $list['rtmp'] = $live->getPushUrl($channel.'_m_'.$user['id'],$time);
        $list['myurl'] = $live->rtmpLivePlay($channel.'_m_'.$user['id'],$time);
        $message = new Messages();
        $message->create_group(['AVChatRoom',$channel,(string)$user['id']]);
        $list['content'] ='Live training培训通知！目前有一个即时培训请您参加！';
        $list['message'] ='培训开启成功，上麦成功';
        $list['name'] =$data['name'];
        $list['status'] = '2';

        return $list;
    }

    public function enterAction($data,$user)
    {
        $where['id']=$data['mid'];
        $where['status']=2;
        $where['fid']=$user['fid'];
        $meeting = Db::name('meeting')
            ->field('udid,vid,channel,click')
            ->where($where)
            ->find();
        if(empty($meeting)){
            $data['status'] = 0;
        }
        switch ($data['status']){
            case 1:
                Db::name('meeting')->where(['id'=>$data['mid']])->inc('click')->setInc('viewing');
                $live = new Lives();
                $time = strtotime(date('Y-m-d H:i'))+300;
                unset($where['id']);
                $where['mid'] = $data['mid'];
                $mikes = Db::name('mike')->field('udid')->where($where)->select();
                $i = 0;
                $allurl[$i]['url'] = $live->rtmpLivePlay($meeting['channel'].'_m_'.$meeting['udid'], $time);//低延迟流
                $allurl[$i]['udid'] = $meeting['udid'];
                foreach ($mikes as $v){
                    if($meeting['udid'] != $v['udid']){
                        $i++;
                        $allurl[$i]['url'] = $live->rtmpLivePlay($meeting['channel'].'_s_'.$v['udid'], $time);//低延迟流
                        $allurl[$i]['udid'] = $v['udid'];
                    }
                }
                $list['allurl'] = $allurl;
                $list['info'] = $this->infoAction($data['mid'],$user['fid']);
                $list['mike'] = $this->mikeListsAction($data['mid'],$user['fid']);
                break;
            case 2:
                $mike['udid'] = $user['id'];
                $mike['fid'] = $user['fid'];
                $mike['mid'] = $data['mid'];
                $mike['status'] = 1;
                if(Db::name('mike')->where($mike)->count()){
                    Db::name('mike')->where($mike)->setField('status', 4);
                }
                Db::name('meeting')->where(['id'=>$data['mid']])->setDec('click');
                $list['message'] = '离开培训';
                break;
            default:
                $list['message'] = '未知房间';
        }
        return $list;
    }

    public function endAction($data,$udid)
    {
        $meeting = Db::name('meeting')->field('vid,channel')->where(['id'=>$data['mid'],'udid'=>$udid])->find();
        $where['id'] = $data['mid'];
        $where['udid'] = $udid;
        $where['status'] = 2;
        $where['channel'] = $meeting['channel'];
        $play = Db::name('meeting')->field('SEC_TO_TIME(TIMESTAMPDIFF(SECOND,play_time,NOW())) as play')->where($where)->find();
        Db::name('mike')->where(['mid'=>$data['mid'],'status'=>1])->update(['status'=>2]);
        $upData['play'] = $play['play'];
        $upData['status'] = 5;
        Db::name('meeting')->where($where)->update($upData);
        $list['channel'] = $meeting['channel'];
        $list['message'] = '培训关闭成功';
        if($meeting['vid']){
            $upData['turn']=6;
            Db::name('video')->where(['id'=>$meeting['vid'],'type'=>2])->update($upData);
        }
        sleep(1);
        $message = new Messages();
        $message->destroy_group([$meeting['channel']]);
        return $list;
    }

    public function onlineAction($content,$fid,$number=PAGE_NUMBER)
    {
        $where['id']=$content['mid'];
        $where['status']=2;
        $where['fid']=$fid;
        $meeting = Db::name('meeting')
            ->field('channel')
            ->where($where)
            ->find();
        $message = new Messages();
        $info = $message->get_group_member_info([$meeting['channel']]);
        $users = [];
        if(!empty($info['MemberNum'])){
            $detail = false;
            $i=$j=0;
            foreach ($info['MemberList'] as $v){
                if($v['Member_Account'] < 100000000){
                    if($i>=$number){
                        $j++;
                        $i=0;
                    }
                    $udid[$j][] = $v['Member_Account'];
                    $detail = true;
                    $i++;
                }
            }
            if($detail){
                foreach ($udid as $v){
                    $user = $this->usersAction($v,$content);
                    $users = array_merge($users,$user);
                }
            }
        }
        $data['lists'] = $users;
        $data['count'] = count($users);
        return $data;
    }

    public function sendSmsAction($content)
    {
        $meeting = Db::name('meeting')
            ->field('notify')
            ->where(['id'=>$content['mid'],'status'=>2])
            ->find();
        $phone = [];
        if($meeting){
            $userPhones = Db::name('users_detail')
                ->field('phone')
                ->where(['id'=>['in',$meeting['notify']],'status'=>1])
                ->select();
            foreach ($userPhones as $v){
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
        $where['fid'] = $user['fid'];
        $where['mid'] = $mid;
        $where['status'] = 2;
        $mikes = $mike->field('udid')->where($where)->select();
        $where['udid'] = $user['id'];
        $where['status'] = ['in','1,2'];
        $mikeDb = $mike->field('status')->where($where)->find();
        if($mikeDb){
            $status = $mikeDb['status'];
            if(count($mikes) >=2 && $status != 2){
                $msg['code'] = 400;
                $msg['message'] = '麦序已满';
            }else{
                $meeting = Db::name('meeting')->field('udid,channel')->where(['id'=>$mid])->find();
                $channel = $meeting['channel'];
                $schannel = $channel.'_s_'.$user['id'];
                $mchannel = $channel.'_m_'.$meeting['udid'];
                $time = strtotime(date('Y-m-d H:i'))+300;
                $live = new Lives();
                $channels[] = $mchannel;
                $i=0;
                foreach ($mikes as $v){
                    if($v['udid'] != $user['id']) {
                        if ($status == 2) {
                            if ($meeting['udid'] != $v['udid']) {
                                $channels[] = $channel.'_s_'.$v['udid'];
                            }
                        } else {
                            $msg['allurl'][$i]['udid'] = $v['udid'];
                            if ($meeting['udid'] != $v['udid']) {
                                $msg['allurl'][$i]['url'] = $live->rtmpLivePlay($channel.'_s_'.$v['udid'], $time);
                            } else {
                                $msg['allurl'][$i]['url'] = $live->rtmpLivePlay($mchannel, $time);
                            }
                            $i++;
                        }
                    }
                }

                switch ($status){
                    case 1:
                        $where['status'] = 1;
                        $mike->where($where)->setField('status', 2);
                        $msg['message'] = '上麦成功';
                        $msg['status'] = '2';
                        $msg['rtmp'] = $live->getPushUrl($schannel,$time);
                        $msg['myurl'] = $live->rtmpLivePlay($schannel,$time);
                        $live->channelSetStatus($time,$schannel,1);//开启推流
                        break;
                    case 2:
                        $msg['stream'] = $live->stream($channels,1);
                        $msg['message'] = '您已下麦';
                        $msg['status'] = '3';
                        $live->channelSetStatus($time,$schannel,0);//关闭推流
                        $where['status'] = 2;
                        $mike->where($where)->setField('status', 3);
                        break;
                    default:
                        $msg['message'] = '请先进入麦序';
                        $msg['status'] = '0';
                        break;
                }
                $msg['udid'] = $user['id'];
            }
        }else{
            $msg['code'] = 400;
            $msg['message'] = '当前用户不在麦序列表中';
        }
        return $msg;
    }

    public function streamAction($mid,$user)
    {
        $meeting = Db::name('meeting')->field('udid,channel')->where(['id'=>$mid])->find();
        $udids = Db::name('mike')->field('udid')->where(['fid'=>$user['fid'],'mid'=>$mid,'status'=>2,'udid'=>['not in',$meeting['udid']]])->select();
        $channel = $meeting['channel'];
        $channels[] = $channel.'_s_'.$user['id'];
        $channels[] = $channel.'_m_'.$meeting['udid'];
        foreach ($udids as $v){
            if($v['udid'] != $user['id']) {
                $channels[] = $channel . '_s_' . $v['udid'];
            }
        }
        $live = new Lives();
        $stream = $live->stream($channels,2);
        if(empty($stream)){
            $msg['message'] ='混流成功';
        }else{
            $where['mid'] = $mid;
            $where['status'] = 1;
            $where['udid'] = $user['id'];
            Db::name('mike')->where($where)->setField('status', 2);
            $msg['code'] =400;
            $msg['message'] =$stream;
        }
        return $msg;
    }

    public function listsAction($user,$page,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('meeting')
            ->field('m.id as mid,m.udid,m.name,m.password,m.click,m.viewing,left(v.play_time, 16) as play_time,v.play,v.channel,v.status,ud.nickname,ifnull(b.image,"") as bimage,ifnull(v.image,"") as limage')->alias('m')
            ->join('users_detail ud','m.udid = ud.id')
            ->join('backdrop b','m.bid = b.id','LEFT')
            ->join('video v','m.vid = v.id','LEFT')
            ->where(['v.fid'=>$user['fid'],'v.status'=>['in','2,7,8,9']])
            ->page($page,$number)
            ->order('v.status asc')
            ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('meeting')->alias('m')->join('video v','m.vid = v.id','LEFT')
            ->where(['v.fid'=>$user['fid'],'v.status'=>['in','2,7,8,9']])->count();
        return $data;
    }

    public function videoAction($mid,$user)
    {
        $meetingDb = Db::name('meeting') ->field('v.video')->alias('m')
            ->where(['m.id'=>$mid,'m.fid'=>$user['fid'],'m.status'=>9])
            ->join('video v','m.vid = v.id','LEFT')
            ->find();
        $video = new Videos();
        if($meetingDb['video']){
            $transcodeList = $video->getVideoInfo($meetingDb['video']);
            if(is_array($transcodeList)){
                foreach ($transcodeList['transcodeList'] as $v){
                    $data['url'][] =$v['url'];
                }
                Db::name('meeting')->where(['id'=>$mid,'fid'=>$user['fid']])->setInc('viewing');
            }else{
                $data['url'][] ='url地址出错,请联系开发人员检查';
                $data['message'] =$transcodeList;
            }
            $data['info'] = $this->infoAction($mid,$user['fid']);
        }else{
            $data['message'] ='回放暂未生成';
            $data['code'] =400;
        }
        return $data;
    }
    
    public function infoAction($mid,$fid)
    {
        $data = Db::name('meeting')
            ->field('m.id as mid,m.name,m.password,m.channel,m.play_time,m.play,m.click,m.status,m.viewing,ud.nickname,ud.avatar')->alias('m')
            ->join('users_detail ud','m.udid = ud.id')
            ->where(['m.id'=>$mid,'m.fid'=>$fid])
            ->find();
        if($data['status']==2){
            $where['id']=$mid;
            $where['status']=2;
            $where['fid']=$fid;
            $play = Db::name('meeting')->field('SEC_TO_TIME(TIMESTAMPDIFF(SECOND,play_time,NOW())) as play')->where($where)->find();
            $data['play'] = $play['play'];
        }
        return $data;
    }

    public function delAction($user,$mid)
    {
        $where['id'] =$mid;
        $where['status'] =9;
        $meeting = Db::name('meeting')->field('vid')->where($where)->find();
        if($meeting){
            $where['fid'] =$user['fid'];
            if(!$user['type']){
                $where['udid'] =$user['id'];
            }
            if(Db::name('meeting')->where($where)->update(['status'=>0])){
                $msg['message'] = '删除成功';
            }else{
                $msg['message'] = '删除失败';
                $msg['code'] = 400;
            }
        }else{
            $msg['message'] = '暂未生成回放,不可删除';
            $msg['code'] = 400;
        }
        return $msg;
    }

    public function radioAction($content)
    {
        $meeting = Db::name('meeting')->field('udid,channel')->where(['id'=>$content['mid']])->find();
        $channel = $meeting['channel'];
        $live = new Lives();
        if($meeting['udid'] == $content['udid']){
            $udids = Db::name('mike')->field('udid')->where(['mid'=>$content['mid'],'status'=>1])->select();
            $channels[] = $channel.'_m_'.$meeting['udid'];
            foreach ($udids as $v){
                if($v['udid'] != $meeting['udid']){
                    $channels[] = $channel.'_s_'.$v['udid'];
                }
            }
            $stream = $live->stream($channels,2);
        }else{
            $udids = Db::name('mike')->field('udid')->where(['mid'=>$content['mid'],'status'=>1])->select();
            $channels[] = $channel.'_m_'.$meeting['udid'];
            $channels[] = $channel.'_s_'.$content['udid'];
            foreach ($udids as $v){
                if($v['udid'] != $meeting['udid'] && $v['udid'] != $content['udid']){
                    $channels[] = $channel.'_s_'.$v['udid'];
                }
            }
            $stream = $live->stream($channels,3);
        }
        if(empty($stream)){
            $msg['message'] ='混流成功';
        }else{
            $msg['code'] =400;
            $msg['message'] =$stream;
        }
        return $msg;
    }

    public function usersAction($udid,$data)
    {
        if(empty($data['keywords'])){
            $users = Db::name('users_detail')
                ->field('ud.id as udid,ud.phone,ud.nickname,ud.section,ud.duties,ud.avatar,ifnull(m.status,0) as status')->alias('ud')
                ->join('mike m','m.udid = ud.id AND mid = '.$data['mid'],'LEFT')
                ->where(['ud.id'=>['in',$udid],'m.status'=>['in','1,2']])
                ->order('ud.nickname ASC')
                ->select();
        }else{
            $keywords = '%'.$data['keywords'].'%';
            $users = Db::name('users_detail')
                ->field('ud.id as udid,ud.phone,ud.nickname,ud.section,ud.duties,ud.avatar,ifnull(m.status,0) as status')->alias('ud')
                ->join('mike m','m.udid = ud.id AND mid = '.$data['mid'],'LEFT')
                ->where(['ud.id'=>['in',$udid],'ud.phone|ud.nickname|ud.section|ud.duties'=>['like',$keywords],'m.status'=>['in','1,2']])
                ->order('ud.nickname ASC')
                ->select();
        }
        return $users;
    }

    public function requestAction($data,$user)
    {
        $where['fid'] = $user['fid'];
        $where['udid'] = $data['udid'];
        $where['mid'] = $data['mid'];
        $where['status'] = ['in','1,2'];
        $mike = Db::name('mike')->field('udid')->where($where)->find();
        if($mike){
            if($user['id'] == $data['udid']){
                Db::name('mike')->where($where)->setField('status', 4);
                $msg['status'] = 4;
                $msg['message'] = '您已离开麦序';
            }else{
                Db::name('mike')->where($where)->setField('status', 5);
                $msg['status'] = 5;
                $msg['message'] = '已从麦序列表中移除';
            }
        }else{
            $msg['status'] = 1;
            $msg['message'] = '进入麦序';
            $where['status'] = 1;
            Db::name('mike')->insert($where);
        }
        $msg['user'] = Db::name('users_detail')->field('id as udid,nickname,avatar')
            ->where(['id'=>$data['udid']])
            ->find();
        return $msg;
    }

    public function mikeListsAction($mid,$fid)
    {
        $where['m.fid'] = $fid;
        $where['m.mid'] = $mid;
        $where['m.status'] = ['in','1,2'];
        $mike = Db::name('mike')->field('ud.id as udid,ud.nickname,ud.avatar,m.status')->alias('m')
            ->join('users_detail ud','m.udid = ud.id')
            ->where($where)
            ->order('m.status desc')
            ->select();

        return $mike;
    }
}