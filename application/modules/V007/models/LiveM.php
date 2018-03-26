<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-15
 * Time: 16:13
 */

Yaf_Loader::import(MODULES_PATH.'V007/models/ModelM.php');

class LiveModel extends ModelModel
{

    public function meetingAction($user,$page,$number=PAGE_NUMBER)
    {
        $meeting = Db::name('meeting')
            ->field('m.id as mid,m.udid,m.name,m.password,m.click,m.viewing,left(v.play_time, 16) as play_time,v.play,v.channel,v.status,ud.nickname,ifnull(b.image,"") as bimage,ifnull(v.image,"") as limage')->alias('m')
            ->join('users_detail ud','m.udid = ud.id')
            ->join('backdrop b','m.bid = b.id','LEFT')
            ->join('video v','m.vid = v.id','LEFT')
            ->where(['v.fid'=>$user['fid'],'v.status'=>['in','2,7,8,9']])
            ->page($page,$number)
            ->order('m.status asc,m.play_time desc')
            ->select();
        return $meeting;
    }

    public function homeAction($user)
    {
        $data = Db::name('live_list')->alias('ll')
            ->join('enroll e','ll.id = e.follow AND e.status = 1 AND e.udid = '.$user['id'])
            ->where(['ll.firm'=>$user['firm'],'ll.status'=>['in','1,2,3']])
            ->count();
        return $data;
    }

    public function priorListsAction($user,$page,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('live_list')
                ->field('ll.id as llid,ll.name,ll.udid,ll.date,left(ll.start_time,5) as start_time,left(ll.end_time,5) as end_time,ll.volume,ll.enrol,ud.nickname,ifnull(e.status, 2) as booked,ifnull(b.image,"") as image')->alias('ll')
                ->join('users_detail ud','ll.udid = ud.id')
                ->join('enroll e','ll.id = e.follow AND e.udid = '.$user['id'],'LEFT')
                ->join('backdrop b','ll.bid = b.id','LEFT')
                ->where(['ll.firm'=>$user['firm'],'ll.status'=>['in','1,3']])
                ->whereTime('date','>=','today')
                ->page($page,$number)
                ->order('ll.id desc')
                ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('live_list')->where(['firm'=>$user['firm'],'status'=>['in','1,3']])->count();
        return $data;
    }

    public function liveListsAction($user,$page,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('live_list')
                ->field('ll.id as llid,ll.name,ll.date,left(ll.start_time,5) as start_time,left(ll.end_time,5) as end_time,ll.volume,ll.click,ud.nickname,ifnull(b.image,"") as image')->alias('ll')
                ->join('users_detail ud','ll.udid = ud.id')
                ->join('backdrop b','ll.bid = b.id','LEFT')
                ->where(['ll.firm'=>$user['firm'],'ll.status'=>2])
                ->page($page,$number)
                ->order('ll.id desc')
                ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('live_list')->where(['firm'=>$user['firm'],'status'=>2])->count();
        return $data;
    }

    public function turnListsAction($user,$page,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('live_list')
            ->field('ll.id as llid,ll.udid,ll.name,ll.volume,left(v.play_time,10) as play_time,left(v.play,5) as play,ll.viewing,v.status,ll.viewing,ud.nickname,ifnull(b.image,"") as image')->alias('ll')
            ->join('users_detail ud','ll.udid = ud.id')
            ->join('backdrop b','ll.bid = b.id','LEFT')
            ->join('video v','ll.vid = v.id','LEFT')
            ->where(['ll.firm'=>$user['firm'],'v.status'=>['in','5,7,8']])
            ->page($page,$number)
            ->order('v.play_time desc')
            ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('live_list')->where(['firm'=>$user['firm'],'status'=>['in','5,7,8']])->count();
        return $data;
    }

    public function backListsAction($user,$page,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('live_list')
                ->field('ll.id as llid,ll.udid,ll.name,ll.volume,left(v.play_time,10) as play_time,left(v.play,5) as play,ll.viewing,ud.nickname,ifnull(v.image,"") as image')->alias('ll')
                ->join('users_detail ud','ll.udid = ud.id')
                ->join('video v','ll.vid = v.id','LEFT')
                ->where(['ll.firm'=>$user['firm'],'ll.status'=>9])
                ->page($page,$number)
                ->order('ll.play_time desc')
                ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('live_list')->where(['firm'=>$user['firm'],'status'=>9])->count();
        return $data;
    }

    public function detailedAction($llid,$udid)
    {
        $data = Db::name('live_list')
            ->field('ll.id as llid,ll.udid,ll.name,ll.date,left(ll.start_time,5) as start_time,left(ll.end_time,5) as end_time,ll.password,left(timediff(ll.end_time,ll.start_time), 5) as difference,FORMAT(ll.number * 256 * timestampdiff(SECOND,ll.start_time,ll.end_time)/1024/1024,2) as flow,ll.introduction,ll.section,ll.notify,ll.number,ll.volume,ll.status,ll.channel,ll.image,ifnull(e.status, 2) as booked,ud.nickname,ud.avatar')->alias('ll')
            ->join('users_detail ud','ud.id = ll.udid')
            ->join('enroll e','ll.id = e.follow AND e.udid = '.$udid,'LEFT')
            ->where(['ll.id'=>$llid,'ll.status'=>['neq',0]])
            ->find();
        $data['users'] = Db::name('users_detail')
            ->field('id as udid,phone,nickname')
            ->where(['id'=>['in',$data['notify']]])
            ->select();
        return $data;
    }

    public function launchAction($data,$user)
    {
        $message = new Messages();
        $liveList = Db::name('live_list')->field('vid,volume,channel')->where(['id'=>$data['llid'],'udid'=>$user['id']])->find();
        switch ($data['status']){
            case 1:
                $message->create_group(['AVChatRoom',$liveList['channel'],(string)$user['id']]);
                $where['id'] = $data['llid'];
                $where['udid'] = $user['id'];
                $where['channel'] = $liveList['channel'];
                $where['status'] = ['in','1,3'];
                $time = strtotime(date('Y-m-d H:i')) +300;
                if($liveList['volume']){
                    $question = Db::name('question')->where(['udid'=>$user['id'],'firm'=>$user['firm'],'llid'=>$data['llid'],'status'=>1])->count();
                    if(!$question){
                        $update['volume'] = 0;
                    }
                }
                $play_time = date('Y-m-d H:i:s');
                $vid = $liveList['vid'];
                if($vid){
                    $video['play_time'] = $play_time;
                    $video['status'] = 2;
                    $vid= Db::name('video')->where(['id'=>$vid])->update($video);
                }else{
                    $video['udid'] = $user['id'];
                    $video['fid'] = $user['fid'];
                    $video['type'] = 1;
                    $video['play_time'] = $play_time;
                    $video['channel'] = $liveList['channel'];
                    $video['click'] = 0;
                    $video['viewing'] = 0;
                    $video['status'] = 2;
                    $vid= Db::name('video')->insertGetId($video);
                }

                $update['status'] = 2;
                $update['play_time'] = $play_time;
                $update['vid'] = $vid;
                Db::name('live_list')->where($where)->update($update);
                $live = new Lives();
                $list['udid'] = $user['id'];
                $list['llid'] = $data['llid'];
                $list['channel'] = $liveList['channel'];
                $list['rtmp'] = $live->getPushUrl($liveList['channel'],$time);
                $live->channelSetStatus($time,$liveList['channel'],1);//开启推流
                $list['info'] = $this->infoAction($data['llid'],$user['firm']);

                break;
            case 2:
                $where['id'] = $data['llid'];
                $where['udid'] = $user['id'];
                $where['status'] = 2;
                $where['channel'] = $liveList['channel'];
                $play = Db::name('live_list')->field('SEC_TO_TIME(TIMESTAMPDIFF(SECOND,play_time,NOW())) as play')->where($where)->find();
                $upData['play'] = $play['play'];
                $upData['status'] = 5;
                Db::name('live_list')->where($where)->update($upData);
                if($liveList['vid']){
                    Db::name('video')->where(['id'=>$liveList['vid'],'type'=>1])->update($upData);
                }
                $msg = '{"headPic":"","msg":"课程已结束-聊天室正在关闭","nickName":"【系统消息】","userAction":12}';
                $message->send_group_msg(['admin',$liveList['channel'],$msg]);
                sleep(1);
                $message->destroy_group([$liveList['channel']]);
                $list['channel'] = $liveList['channel'];
                $list['message'] = '课程结束';
                break;
            default:
                $list['message'] = '未知的状态';
        }
        return $list;
    }

    public function enterAction($data,$user)
    {
        $where['id']=$data['llid'];
        $where['status']=2;
        $where['firm']=$user['firm'];
        if($data['password']){
            $where['password']=$data['password'];
        }
        $channel = Db::name('live_list')
            ->field('vid,channel')
            ->where($where)
            ->find();
        if(!$channel){
            $data['status'] = 0;
        }
        switch ($data['status']){
            case 1:
                $list['channel'] = $channel['channel'];
                Db::name('live_list')->where(['id'=>$data['llid']])->inc('click')->setInc('viewing');
                $live = new Lives();
                $list['url'] = $live->getPlayUrl($channel['channel']);
                $list['info'] = $this->infoAction($data['llid'],$user['firm']);
                $list['message'] = '进入课堂';
                break;
            case 2:
                Db::name('live_list')->where(['id'=>$data['llid']])->setDec('click');
                $list['message'] = '离开课堂';
                break;
            default:
                $list['message'] = '未知房间';
        }
        return $list;
    }

    public function onlineAction($data,$firm,$number=PAGE_NUMBER)
    {
        $where['id']=$data['llid'];
        $where['status']=2;
        $where['firm']=$firm;
        $channel = Db::name('live_list')
            ->field('channel')
            ->where($where)
            ->find();
        $user['lists'] = [];
        $user['page'] = 0;
        $user['count'] = 0;
        $message = new Messages();
        $info = $message->get_group_member_info([$channel['channel']]);
        if(!empty($info['MemberNum'])){
            $users = $member = [];
            $detail = false;
            $i=$j=0;
            foreach ($info['MemberList'] as$k=> $v){
                if($v['Member_Account'] < 100000000){
                    if($i>=$number){
                        $j++;
                        $i=0;
                    }
                    $udid[$j][] = $v['Member_Account'];
                    $detail = true;
                    $i++;
                }else{
                    $member[$k]['udid']=$v['Member_Account'];
                    $member[$k]['nickname']='学员';
                    $member[$k]['avatar']='http://train.img.livestaring.com/log.png';
                }
            }
            if($detail){
                foreach ($udid as $v){
                    $user = $this->users($v,$data);
                    $users = array_merge($users,$user);
                }
            }
            $user['lists'] = array_merge($member,$users);
            $user['page'] = $data['page'];
            $user['count'] = $info['MemberNum'];
        }
        return $user;
    }

    public function users($udid,$data)
    {
        if(empty($data['keywords'])){
            $users = Db::name('users_detail')
                ->field('id as udid,phone,nickname,section,duties,avatar')
                ->where(['id'=>['in',$udid]])
                ->order('nickname ASC')
                ->select();
        }else{
            $keywords = '%'.$data['keywords'].'%';
            $users = Db::name('users_detail')
                ->field('id as udid,phone,nickname,section,duties,avatar')
                ->where(['id'=>['in',$udid],'phone|nickname|section|duties'=>['like',$keywords]])
                ->order('nickname ASC')
                ->select();
        }
        return $users;
    }

    public function infoAction($llid,$firm)
    {
        $data = Db::name('live_list')
            ->field('ll.udid,ll.name,ll.start_time,ll.end_time,ll.share,ll.view,ll.number,ll.volume,ll.click,ll.introduction,ll.annex,ud.nickname,ud.avatar')->alias('ll')
            ->join('users_detail ud','ll.udid = ud.id')
            ->where(['ll.id'=>$llid,'ll.firm'=>$firm])
            ->find();

        $play = Db::name('live_list')
            ->field('SEC_TO_TIME(TIMESTAMPDIFF(SECOND,play_time,NOW())) as play')
            ->where(['id'=>$llid,'firm'=>$firm])
            ->find();
        $data['play'] = $play['play'];
        $data['annex']=json_decode($data['annex'],true);
        if(empty($data['annex'])){
            $data['annex'] = ['http://train.img.livestaring.com/annex.jpg'];
        }
        return $data;
    }

    public function endAction($llid,$firm)
    {
        $data = Db::name('live_list')
            ->field('ll.id as llid,ll.name,left(ll.play_time,16) as start_time,substring(DATE_ADD(ll.play_time, interval ll.play hour_second),12,5) as end_time,ll.password,ll.play,ll.view,ll.volume,ll.viewing,ll.score,ll.annex,ud.id as udid,ud.nickname,ud.avatar')->alias('ll')
            ->join('users_detail ud','ll.udid = ud.id')
            ->where(['ll.id'=>$llid,'ll.firm'=>$firm,'ll.status'=>['gt',4]])
            ->find();
        $data['annex']=json_decode($data['annex'],true);
        if(empty($data['annex'])){
            $data['annex'] = ['http://train.img.livestaring.com/annex.jpg'];
        }
        $rate = Db::name('score')
            ->field('ifnull(FORMAT(sum(score)/count(udid),0), 100) as score')
            ->where(['firm'=>$firm,'llid'=>$llid,'status'=>1])
            ->group('llid')
            ->select();
        if(empty($rate)){
            $data['rate'] = 100;
        }else{
            $data['rate'] = $rate[0]['score'];
        }
        return $data;
    }

    public function videoAction($llid,$user)
    {
        $live = Db::name('live_list');
        $live->where(['id'=>$llid,'firm'=>$user['firm']])->setInc('viewing');
        $liveDb = $live->field('vid,video')->where(['id'=>$llid,'firm'=>$user['firm']])->find();
        $video = new Videos();
        $transcodeList = $video->getVideoInfo($liveDb['video']);
        foreach ($transcodeList['transcodeList'] as $v){
            $data['url'][] =$v['url'];
        }
        $data['info'] = $this->infoAction($llid,$user['firm']);
        $data['watch'] = Db::name('watch')
                        ->where(['llid'=>$llid,'udid'=>$user['id'],'fid'=>$user['fid']])
                        ->count();
        return $data;
    }

    public function watchAction($llid,$user)
    {
        if(Db::name('watch')->where(['llid'=>$llid,'udid'=>$user['id'],'fid'=>$user['fid']])->count()){
            Db::name('watch')->where(['llid'=>$llid,'udid'=>$user['id'],'fid'=>$user['fid']])->setInc('hits');
            $msg['message'] = '已观看过此培训';
        }else{
            $data['llid'] = $llid;
            $data['udid'] = $user['id'];
            $data['fid'] = $user['fid'];
            $data['hits'] = 1;
            Db::name('watch')->insert($data);
            $msg['message'] = '已观看完此培训';
        }
        return $msg;
    }

    public function watchListAction($user,$content,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('watch')
            ->field('w.hits,ud.phone,ud.nickname,ud.section,ud.duties,ud.avatar')->alias('w')
            ->join('users_detail ud','w.udid = ud.id')
            ->where(['w.llid'=>$content['llid'],'w.fid'=>$user['fid']])
            ->page($content['page'],$number)
            ->select();
        $data['page'] = $content['page'];
        $data['count'] = Db::name('watch')->where(['llid'=>$content['llid'],'fid'=>$user['fid']])->count();
        return $data;
    }

    public function groupListsAction($user,$content,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('live_list')
            ->field('
            ll.id as llid,
            ll.name,
            ll.udid,
            ll.date,
            left(ll.start_time,5) as start_time,
            left(ll.end_time,5) as end_time,
            ll.volume,
            ll.enrol,
            ll.click,
            ll.viewing,
            ll.status,
            v.play_time,
            v.play,
            ud.nickname,
            ifnull(e.status, 2) as booked,
            ifnull(b.image,"") as bimage,
            ifnull(v.image,"") as limage'
            )->alias('ll')
            ->join('users_detail ud','ll.udid = ud.id')
            ->join('enroll e','ll.id = e.follow AND e.udid = '.$user['id'],'LEFT')
            ->join('backdrop b','ll.bid = b.id','LEFT')
            ->join('video v','ll.vid = v.id','LEFT')
            ->where(['ll.fid'=>$user['fid'],'ll.gid'=>$content['gid'],'ll.status'=>['in','1,2,3,5,7,8,9']])
            ->page($content['page'],$number)
            ->order('ll.status asc')
            ->select();

        $data['page'] = $content['page'];
        $data['count'] = Db::name('live_list')->where(['firm'=>$user['firm'],'status'=>9])->count();
        return $data;
    }
}

