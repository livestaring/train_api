<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-15
 * Time: 16:13
 */

Yaf_Loader::import(EXTEND_PATH.'/qlive/Lives.php');
Yaf_Loader::import(EXTEND_PATH.'/qvideo/Videos.php');
Yaf_Loader::import(EXTEND_PATH.'/qmessage/Messages.php');
Yaf_Loader::import(MODULES_PATH.'V002/models/AboutM.php');

class LiveModel
{
    public function myPriorAction($user,$page,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('live_list')
            ->field('id as llid,name,section,date')
            ->where(['firm'=>$user['firm'],'udid'=>$user['id'],'status'=>1])
            ->page($page,$number)
            ->order('id desc')
            ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('live_list')->where(['firm'=>$user['firm'],'udid'=>$user['id'],'status'=>1])->count();
        return $data;
    }

    public function delPriorAction($user,$llid)
    {
        $where['id'] =$llid;
        $where['firm'] =$user['firm'];
        $where['status'] =['in','1,9'];
        if(!$user['type']){
            $where['udid'] =$user['id'];
        }
        Db::name('live_list')->where($where)->update(['status'=>0]);
        $msg['message'] = '课程删除成功';
        return$msg;
    }

    public function priorListsAction($user,$page,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('live_list')
                ->field('ll.id as llid,ll.name,ll.section,ll.date,left(ll.start_time,5) as start_time,left(ll.end_time,5) as end_time,ll.volume,ll.enrol,ud.nickname,ud.avatar,ifnull(e.status, 2) as booked')->alias('ll')
                ->join('users_detail ud','ll.udid = ud.id')
                ->join('enroll e','ll.id = e.follow AND e.udid = '.$user['id'],'LEFT')
                ->where(['ll.firm'=>$user['firm'],'ll.status'=>1])
                ->page($page,$number)
                ->order('ll.id desc')
                ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('live_list')->where(['firm'=>$user['firm'],'status'=>1])->count();
        return $data;
    }

    public function liveListsAction($user,$page,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('live_list')
                ->field('ll.id as llid,ll.name,ll.section,ll.date,left(ll.start_time,5) as start_time,left(ll.end_time,5) as end_time,ll.volume,ll.click,ud.nickname,ud.avatar')->alias('ll')
                ->join('users_detail ud','ll.udid = ud.id')
                ->where(['ll.firm'=>$user['firm'],'ll.status'=>2])
                ->page($page,$number)
                ->order('ll.id desc')
                ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('live_list')->where(['firm'=>$user['firm'],'status'=>2])->count();
        return $data;
    }

    public function backListsAction($user,$page,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('live_list')
                ->field('ll.id as llid,ll.name,ll.section,ll.volume,ll.play_time,left(ll.play,5) as play,ifnull(FORMAT(sum(s.score)/count(s.udid),0), 0) as score,ll.viewing,ud.nickname,ud.avatar')->alias('ll')
                ->join('users_detail ud','ll.udid = ud.id')
                ->join('score s','ll.id = s.llid','LEFT')
                ->where(['ll.firm'=>$user['firm'],'ll.status'=>9])
                ->page($page,$number)
                ->group('s.llid')
                ->order('ll.id desc')
                ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('live_list')->where(['firm'=>$user['firm'],'status'=>9])->count();
        return $data;
    }

    public function detailedAction($llid,$udid)
    {
        $data = Db::name('live_list')
            ->field('ll.id as llid,ll.udid,ll.name,ll.date,left(ll.start_time,5) as start_time,left(ll.end_time,5) as end_time,ll.password,left(timediff(ll.end_time,ll.start_time), 5) as difference,FORMAT(ll.number * 256 * timestampdiff(SECOND,ll.start_time,ll.end_time)/1024/1024,2) as flow,ll.introduction,ll.section,ll.number,ll.volume,ll.status,ll.channel,ll.image,ifnull(e.status, 2) as booked,ud.nickname,ud.avatar')->alias('ll')
            ->join('users_detail ud','ud.id = ll.udid')
            ->join('enroll e','ll.id = e.follow AND e.udid = '.$udid,'LEFT')
            ->where(['ll.id'=>$llid,'ll.status'=>['neq',0]])
            ->find();
        return $data;
    }

    public function addAction($data,$user)
    {
        $data['udid']=$user['id'];
        $data['firm']=$user['firm'];
        $data['channel']=$user['firm'].'-'.dechex(strtotime($data['date'].' '.$data['start_time']));
        $data['status']=1;

        if(!empty($data['path']) && !empty($data['path'])){
            $path = $data['path'];
            $file = $data['file'];
            unset($data['path']);
            unset($data['file']);
            if($path && $file){
                $path = explode(',',$path);
                $file = explode(',',$file);
                if(count($path) && count($file)){
                    $filePath = [];
                    foreach ($path as $k => $v){
                        $model = new AboutModel;
                        $filePath[$k] = $model->moveImg($v,$file[$k],3);
                    }
                    $data['annex'] = implode(',',$filePath);
                }
            }
        }
        unset($data['token']);
        $llid = Db::name('live_list')->insertGetId($data);
        $msg['llid'] = $llid;
        $msg['message'] = '课程创建成功';
        return $msg;
    }

    public function editAction($llid,$user)
    {
        $data['live'] = Db::name('live_list')
            ->field('id as llid,name,date,start_time,end_time,password,section,number,volume,introduction')
            ->where(['id'=>$llid,'udid'=>$user['id'],'status'=>['neq',0]])
            ->find();
        $data['question'] = Db::name('question')
            ->where(['udid'=>$user['id'],'firm'=>$user['firm'],'channel'=>$data['live']['channel'],'status'=>['elt',1]])
            ->count();
        return $data;
    }

    public function editPostAction($data,$udid)
    {
        $llid = $data['llid'];
        unset($data['llid']);
        unset($data['token']);
        Db::name('live_list')
            ->where(['id'=>$llid,'udid'=>$udid,'status'=>['neq',0]])
            ->update($data);
        return $msg['message'] = '课程修改成功';
    }

    public function launchAction($data,$user)
    {
        $message = new Messages();
        $liveList = Db::name('live_list')->field('channel')->where(['id'=>$data['llid'],'udid'=>$user['id']])->find();
        switch ($data['status']){
            case 1:
                $message->create_group(['AVChatRoom',$liveList['channel'],(string)$user['id']]);
                $where['id'] = $data['llid'];
                $where['udid'] = $user['id'];
                $where['channel'] = $liveList['channel'];
                $where['status'] = 1;
                $ymd = date('Y-m-d H:i');
                $time = strtotime($ymd) + 86400;
                Db::name('live_list')->where($where)->update(['status'=>2,'play_time'=>$ymd]);
                $live = new Lives();
                $list['udid'] = $user['id'];
                $list['llid'] = $data['llid'];
                $list['channel'] = $liveList['channel'];
                $list['rtmp'] = $live->getPushUrl($liveList['channel'],$time);
                $list['info'] = $this->infoAction($data['llid'],$user['firm']);
                break;
            case 2:
                $where['id'] = $data['llid'];
                $where['udid'] = $user['id'];
                $where['status'] = 2;
                $where['channel'] = $liveList['channel'];
                $play = Db::name('live_list')->field('SEC_TO_TIME(TIMESTAMPDIFF(SECOND,play_time,NOW())) as play')->where($where)->find();
                Db::name('live_list')->where($where)->update(['play'=>$play['play'],'status'=>5]);
                $message->send_group_system_notification([$liveList['channel'],'课程已结束-聊天室正在关闭']);
                $list['channel'] = $liveList['channel'];
                $list['message'] = '课程结束';
                break;
            default:
                $list['message'] = '未知的状态';
        }
        return $list;
    }

    public function enterAction($data,$firm)
    {
        $where['id']=$data['llid'];
        $where['status']=2;
        $where['firm']=$firm;
        $channel = Db::name('live_list')
            ->field('channel')
            ->where($where)
            ->find();
        if(!$channel){
            $data['status'] = 0;
        }
        switch ($data['status']){
            case 1:
                $live = new Lives();
                $list['url'] = $live->getPlayUrl($channel['channel']);
                $list['info'] = $this->infoAction($data['llid'],$firm);
                $list['channel'] = $channel['channel'];
                Db::name('live_list')->where(['id'=>$data['llid']])->inc('click')->setInc('viewing');
                $list['message'] = '进入课堂';
                break;
            case 2:
                Db::name('live_list')->where(['id'=>$data['llid']])->setDec('viewing');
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
        $offset = ($data['page']-1)*$number;
        $message = new Messages();
        $info = $message->get_group_member_info([$channel['channel'],$number,$offset]);
        if(empty($info['MemberNum'])){
            $user = [];
        }else{
            $users = $member = [];
            foreach ($info['MemberList'] as$k=> $v){
                if($v['Member_Account'] < 100000000){
                    $udid[] = $v['Member_Account'];
                }else{
                    $member[$k]['udid']=$v['Member_Account'];
                    $member[$k]['nickname']='学员';
                    $member[$k]['avatar']='';
                }
            }
            if(empty($udid)){
                $user['lists'] = [];
                $user['page'] = 0;
                $user['count'] = 0;
            }else{
                $users = Db::name('users_detail')
                    ->field('id as udid ,nickname,avatar')
                    ->where(['id'=>['in',$udid]])
                    ->select();
            }
            $user['lists'] = array_merge($member,$users);
            $user['page'] = $data['page'];
            $user['count'] = $info['MemberNum'];
        }
        return $user;
    }

    public function enrollAction($data,$user)
    {
        $enroll = Db::name('enroll');
        $where['udid'] = $user['id'];
        $where['firm'] = $user['firm'];
        $where['follow'] = $data['llid'];
        $enrollDb = $enroll->where($where)->find();
        $status = 0;
        if($enrollDb){
            $status = $enrollDb['status'];
        }
        switch ($status){
            case 1:
                $msg['message'] = '您已取消关注';
                $msg['status'] = '2';
                $enroll->where($where)->setField('status', 2);
                $liveList = Db::name('live_list');
                $liveList->where('id',$data['llid'])->setDec('enrol');
                break;
            case 2:
                $msg['message'] = '关注成功';
                $msg['status'] = '1';
                $enroll->where($where)->setField('status', 1);
                $liveList = Db::name('live_list');
                $liveList->where('id',$data['llid'])->setInc('enrol');
                break;
            default:
                $msg['message'] = '关注成功';
                $msg['status'] = '1';
                $where['status'] = 1;
                $enroll->insert($where);
                $liveList = Db::name('live_list');
                $liveList->where('id',$data['llid'])->setInc('enrol');
                break;
        }
        $liveListDb = $liveList->where('id',$data['llid'])->find();
        $msg['llid'] = $data['llid'];
        $msg['number'] = $liveListDb['enrol'];
        return $msg;
    }

    public function infoAction($llid,$firm)
    {
        $data = Db::name('live_list')
            ->field('ll.name,ll.start_time,ll.end_time,ll.number,ll.volume,ll.click,ll.introduction,ll.annex,ud.nickname,ud.avatar')->alias('ll')
            ->join('users_detail ud','ll.udid = ud.id')
            ->where(['ll.id'=>$llid,'ll.firm'=>$firm,'ll.status'=>2])
            ->find();

        return $data;
    }

    public function endAction($llid,$firm)
    {
        $data = Db::name('live_list')
            ->field('ll.id as llid,ll.play,ll.volume,ll.viewing,ud.nickname,ud.avatar')->alias('ll')
            ->join('users_detail ud','ll.udid = ud.id')
            ->where(['ll.id'=>$llid,'ll.firm'=>$firm,'ll.status'=>['gt',4]])
            ->find();

        return $data;
    }

    public function videoAction($llid,$firm)
    {
        $live = Db::name('live_list');
        $live->where(['id'=>$llid,'firm'=>$firm])->setInc('viewing');
        $liveDb = $live->where(['id'=>$llid,'firm'=>$firm])->find();
        $video = new Videos();
        $data = $video->getVideoInfo($liveDb['video']);
        return $data;
    }

    public function scoreAction($data,$user)
    {
        $score = Db::name('score');
        if($score->where(['udid'=>$user['id'],'firm'=>$user['firm'],'llid'=>$data['llid']])->find()){
            $msg['message'] = '您已进行过评分';
        }else{
            $data['udid'] = $user['id'];
            $data['firm'] = $user['firm'];
            if(empty($data['comment'])){
                $data['comment'] = '';
            }
            unset($data['token']);
            $score->insert($data);
            $msg['message'] = '评分成功';
        }
        return $msg;
    }
}

