<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-15
 * Time: 16:13
 */

Yaf_Loader::import(EXTEND_PATH.'/qlive/Lives.php');
Yaf_Loader::import(EXTEND_PATH.'/qmessage/Messages.php');

class LiveModel
{
    public function myPriorAction($user,$page,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('live_list')
            ->field('id as llid,name,section,date,channel')
            ->where(['firm'=>$user['firm'],'udid'=>$user['id'],'status'=>1])
            ->page($page,$number)
            ->order('id desc')
            ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('live_list')->where(['firm'=>$user['firm'],'udid'=>$user['id'],'status'=>1])->count();
        return $data;
    }

    public function priorListsAction($user,$page,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('live_list')
                ->field('ll.id as llid,ll.name,ll.section,ll.date,left(ll.start_time,5) as start_time,left(ll.end_time,5) as end_time,ll.channel,ll.enrol,ud.nickname,ud.avatar,ifnull(e.status, 2) as booked')->alias('ll')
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
                ->field('ll.id as llid,ll.name,ll.section,ll.date,left(ll.start_time,5) as start_time,left(ll.end_time,5) as end_time,ll.channel,ll.click,ud.nickname,ud.avatar')->alias('ll')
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
                ->field('ll.id as llid,ll.name,ll.section,ll.date,left(ll.start_time,5) as start_time,left(ll.end_time,5) as end_time,ll.channel,ll.viewing,ud.nickname,ud.avatar')->alias('ll')
                ->join('users_detail ud','ll.udid = ud.id')
                ->where(['ll.firm'=>$user['firm'],'ll.status'=>5])
                ->page($page,$number)
                ->order('ll.id desc')
                ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('live_list')->where(['firm'=>$user['firm'],'status'=>5])->count();
        return $data;
    }

    public function detailedAction($llid)
    {
        return Db::name('live_list')
            ->field('ll.id as llid,ll.udid,ll.name,ll.date,left(ll.start_time,5) as start_time,left(ll.end_time,5) as end_time,ll.introduction,ll.section,ll.number,ll.volume,ll.status,ll.channel,ud.nickname,ud.avatar')->alias('ll')
            ->join('users_detail ud','ll.udid = ud.id')
            ->where(['ll.id'=>$llid,'ll.status'=>['neq',0]])
            ->find();
    }

    public function addAction($data,$user)
    {
        unset($data['token']);
        $data['udid']=$user['id'];
        $data['firm']=$user['firm'];
        $data['channel']=$user['firm'].'-'.dechex(strtotime($data['date'].' '.$data['start_time']));
        $data['status']=1;
        Db::name('live_list')->insert($data);
        $msg['channel'] = $data['channel'];
        $msg['message'] = '课程创建成功';
        return$msg;
    }

    public function editAction($llid,$user)
    {
        $data['live'] = Db::name('live_list')
            ->field('id as llid,name,date,start_time,end_time,section,number,volume,introduction')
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

    public function launchAction($data,$udid)
    {
        $liveList = Db::name('live_list')->field('channel')->where(['id'=>$data['llid'],'udid'=>$udid])->find();
        switch ($data['status']){
            case 1:
                $time = strtotime(date('Y-m-d H:i'));
                $live = new Lives();
                $list['channel'] = $liveList['channel'];
                $list['rtmp'] = $live->getPushUrl($liveList['channel'],$time + 86400);
                $message = new Messages();
                $message->create_group(array('AVChatRoom',(string)$liveList['channel'],(string)$udid));

                $where['id'] = $data['llid'];
                $where['udid'] = $udid;
                $where['channel'] = $liveList['channel'];
                $where['status'] = 1;
                Db::name('live_list')->where($where)->update(['status'=>2]);
                break;
            case 2:
                $where['id'] = $data['llid'];
                $where['udid'] = $udid;
                $where['status'] = 2;
                $where['channel'] = $liveList['channel'];
                $play = Db::name('live_list')->field('SEC_TO_TIME(TIMESTAMPDIFF(SECOND,createtime,NOW())) as play')->where($where)->find();
                Db::name('live_list')->where($where)->update(['play'=>$play['play'],'status'=>3]);
                $liveSet = new Lives();
                $liveSet->channelSetStatus(strtotime(date('Y-m-d H:i'))+300,$liveList['channel'],0);//关闭推流
                $message = new Messages();
                $message->destroy_group([$liveList['channel']]);//解散群组
                $list['message'] = '课程结束';
                break;
            default:
                $list['message'] = '未知的状态';
        }
        return $list;
    }

    public function enterAction($data)
    {
        switch ($data['status']){
            case 1:
                $live = new Lives();
                $list['url'] = $live->getPlayUrl($data['channel']);
                Db::name('live_list')->where(['id'=>$data['llid']])->inc('click')->setInc('viewing');
                $list['message'] = '进入课堂';
                break;
            case 2:
                Db::name('live_list')->where(['id'=>$data['llid']])->setDec('viewing');
                $list['message'] = '离开课堂';
                break;
            default:
                $list['message'] = '未知的状态';
        }
        return $list;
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
}

