<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 17/11/6
 * Time: 10:42
 */

Yaf_Loader::import(MODULES_PATH.'V007/models/AboutM.php');

class PriorModel
{

    public function myAction($user,$page,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('live_list')
            ->field('id as llid,name,date')
            ->where(['fid'=>$user['fid'],'udid'=>$user['id'],'status'=>['in','1,3']])
            ->page($page,$number)
            ->order('id desc')
            ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('live_list')->where(['fid'=>$user['fid'],'udid'=>$user['id'],'status'=>['in','1,3']])->count();
        return $data;
    }

    public function issueAction($user,$page,$number=PAGE_NUMBER)
    {
        //if(s.status,FORMAT(sum(s.score)/count(s.udid),0),100)//批量计算评分暂时不可用
        $data['lists'] = Db::name('live_list')
            ->field('ll.id as llid,ll.name,ll.date,left(ll.start_time,5) as start_time,left(ll.end_time,5) as end_time,ll.volume,ll.viewing,ll.enrol,ll.status,100 as score,ud.nickname,ud.avatar')->alias('ll')
            ->join('users_detail ud','ll.udid = ud.id')
//            ->join('score s','ll.id = s.llid','LEFT')//批量计算评分暂时不可用
            ->where(['ll.fid'=>$user['fid'],'ll.udid'=>$user['id'],'ll.status'=>['in','1,3,9']])
            ->page($page,$number)
            ->order('ll.id desc')
            ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('live_list')->where(['fid'=>$user['fid'],'udid'=>$user['id'],'status'=>['in','1,3,9']])->count();
        return $data;
    }

    public function waitAction($user,$page,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('live_list')
            ->field('ll.id as llid,ll.name,ll.date,left(ll.start_time,5) as start_time,left(ll.end_time,5) as end_time,ll.status,ll.volume,ll.click,ll.enrol,ud.nickname,ud.avatar')->alias('ll')
            ->join('users_detail ud','ll.udid = ud.id')
            ->join('enroll e','ll.id = e.follow AND e.status = 1 AND e.udid = '.$user['id'])
            ->where(['ll.fid'=>$user['fid'],'ll.status'=>['in','1,2']])
            ->page($page,$number)
            ->order('ll.id desc')
            ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('live_list')->alias('ll')
            ->join('enroll e','ll.id = e.follow AND e.status = 1 AND e.udid = '.$user['id'])
            ->where(['ll.fid'=>$user['fid'],'ll.status'=>['in','1,2']])
            ->count();
        return $data;
    }

    public function endAction($user,$page,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('live_list')
            ->field('ll.id as llid,ll.name,ll.date,left(ll.start_time,5) as start_time,left(ll.end_time,5) as end_time,ll.password,ll.volume,ll.viewing,100 as score,ud.nickname,ud.avatar')->alias('ll')
            ->join('users_detail ud','ll.udid = ud.id')
            ->join('enroll e','ll.id = e.follow AND e.status = 1 AND e.udid = '.$user['id'])
//            ->join('score s','ll.id = s.llid AND s.firm ='.$user['firm'],'LEFT')//批量计算评分暂时不可用
            ->where(['ll.fid'=>$user['fid'],'ll.status'=>9])
            ->page($page,$number)
            ->order('ll.id desc')
            ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('live_list')->alias('ll')
            ->join('enroll e','ll.id = e.follow AND e.status = 1 AND e.udid = '.$user['id'])
            ->where(['ll.fid'=>$user['fid'],'ll.status'=>9])
            ->count();
        return $data;
    }
    public function addAction($data,$user)
    {
        $data['udid']=$user['id'];
        $data['firm']=$user['firm'];
        $data['fid']=$user['fid'];
        $data['channel']=$user['firm'].'-'.dechex(strtotime($data['date'].' '.$data['start_time']));
        $data['status']=1;
        $userId = explode(',',$data['notify']);
        $data['enrol'] = count($userId);
        $filePath = [];
        if(!empty($data['path']) && !empty($data['file'])){
            $path = $data['path'];
            $file = $data['file'];
            unset($data['path']);
            unset($data['file']);
            if($path && $file) {
                $path = json_decode($path,true);
                $file = json_decode($file,true);
                if (count($path) && count($file)) {
                    foreach ($path as $k => $v) {
                        $model = new AboutModel;
                        $filePath[$k] = $model->moveImg($v, $file[$k], 3);
                    }
                }
            }
        }
        $data['annex'] = json_encode($filePath);
        unset($data['token']);
        $llid = Db::name('live_list')->insertGetId($data);

        if(!empty($userId[0])){
            $add = [];
            foreach ($userId as $k => $v){
                $add[$k]['udid'] = $v;
                $add[$k]['firm'] = $user['firm'];
                $add[$k]['fid'] = $user['fid'];
                $add[$k]['follow'] = $llid;
                $add[$k]['status'] = 1;
            }
            Db::name('enroll')->insertAll($add);
            $msg['content'] ='Live training新培训通知！ 培训名称：'.$data['name'].'；培训时间：'.$data['date'].' '.substr($data['start_time'],0,5).'-'.substr($data['end_time'],0,5).'；请您准时参加！';
            $time = strtotime($data['date'].' '.substr($data['start_time'],0,5)) - 1800;
            $redis = Yaf_Registry::get('redis');
            $redis->hset('Push',$time, json_encode(['users'=>$data['notify'],'llid'=>$llid]));
        }
        $msg['llid'] = $llid;
        $msg['message'] = '课程创建成功';
        return $msg;
    }

    public function editAction($llid,$user)
    {
        $data['live'] = Db::name('live_list')
            ->field('id as llid,name,date,left(start_time,5) as start_time,left(end_time,5) as end_time,password,section,notify,phone,number,share,view,volume,introduction,annex')
            ->where(['id'=>$llid,'udid'=>$user['id'],'status'=>['in','1,3']])
            ->find();
        $data['live']['annex']=array_slice(json_decode($data['live']['annex'],true), 0, 9);
        $data['users'] = Db::name('users_detail')
            ->field('id as udid,nickname,phone')
            ->where(['id'=>['in',$data['live']['notify']]])
            ->select();
        $data['phones'] = Db::name('phones')
            ->field('id as pid,phone')
            ->where(['id'=>['in',$data['live']['phone']]])
            ->select();
        $data['question'] = Db::name('question')
            ->where(['udid'=>$user['id'],'fid'=>$user['fid'],'llid'=>$llid,'status'=>1])
            ->count();
        return $data;
    }

    public function editPostAction($data,$user)
    {
        $llid = $data['llid'];
        unset($data['llid']);
        unset($data['token']);
        $live = Db::name('live_list')
            ->field('notify,phone,annex')
            ->where(['id'=>$llid,'udid'=>$user['id'],'status'=>['in','1,3']])
            ->find();
        if(empty($live['notify'])){
            $userDec = [];
            $decNotify = 0;
        }else{
            $userDec = explode(',',$live['notify']);
            $decNotify = count($userDec);
        }
        if(empty($data['phone'])){
            $phone = 0;
        }else{
            $phoneDec = explode(',',$data['phone']);
            $phone = count($phoneDec);
        }
        Db::name('live_list')
            ->where('id',$llid)
            ->dec('number',$decNotify+$phone)
            ->setDec('enrol',$decNotify);
        if($decNotify){
            $where['udid'] = ['in',$live['notify']];
            $where['firm'] = $user['firm'];
            $where['fid'] = $user['fid'];
            $where['follow'] = $llid;
            Db::name('enroll')
                ->where($where)
                ->setField('status', 2);
        }

        $model = new AboutModel;
        $dataAnnex = json_decode($data['annex'],true);
        $liveAnnex = json_decode($live['annex'],true);
        if(!$dataAnnex){
            $dataAnnex = [];
        }
        if(!$liveAnnex){
            $liveAnnex = [];
        }
        $del = array_diff($liveAnnex,$dataAnnex);

        if(!empty($del)){
            foreach ($del as $v){
                $url = parse_url($v);
                $model->deleteImg($url['path']);
            }
        }
        $filePath = array_intersect($liveAnnex,$dataAnnex);
        if(!empty($data['path']) && !empty($data['file'])){
            $path = $data['path'];
            $file = $data['file'];
            unset($data['path']);
            unset($data['file']);
            $path = json_decode($path,true);
            $file = json_decode($file,true);
            if(count($path) && count($file)){
                foreach ($path as $k => $v){
                    $filePath[] = $model->moveImg($v,$file[$k],3);
                }
            }
        }
        $data['annex'] = json_encode(array_merge($filePath));


        Db::name('live_list')
            ->where(['id'=>$llid,'udid'=>$user['id'],'status'=>['in','1,3']])
            ->update($data);

        if(empty($data['notify'])){
            $userInc = [];
            $incNotify = 0;
        }else{
            $userInc = explode(',',$data['notify']);
            $incNotify = count($userInc);
        }

        Db::name('live_list')
            ->where('id',$llid)
            ->inc('number',$incNotify+$phone)
            ->setInc('enrol',$incNotify);

        if($incNotify){
            $notify = implode(',',array_intersect($userDec,$userInc));
            $where['udid'] = ['in',$notify];
            $where['firm'] = $user['firm'];
            $where['fid'] = $user['fid'];
            $where['follow'] = $llid;
            Db::name('enroll')
                ->where($where)
                ->setField('status', 1);
            $add = [];
            $diff = array_diff($userInc,$userDec);
            foreach ($diff as $k => $v){
                $add[$k]['udid'] = $v;
                $add[$k]['firm'] = $user['firm'];
                $add[$k]['fid'] = $user['fid'];
                $add[$k]['follow'] = $llid;
                $add[$k]['status'] = 1;
            }
            Db::name('enroll')->insertAll($add);
            $msg['content'] ='Live training新培训通知！ 培训名称：'.$data['name'].'；培训时间：'.$data['date'].' '.substr($data['start_time'],0,5).'-'.substr($data['end_time'],0,5).'；请您准时参加！';
            $time = strtotime($data['date'].' '.substr($data['start_time'],0,5)) - 1800;
            $redis = Yaf_Registry::get('redis');
            $redis->hset('Push',$time, json_encode(['users'=>$data['notify'],'llid'=>$llid]));
        }
        $msg['llid'] = $llid;
        $msg['message'] = '课程修改成功';
        return $msg;
    }

    public function delAction($user,$llid)
    {
        $where['id'] =$llid;
        $where['firm'] =$user['firm'];
        $where['fid'] =$user['fid'];
        $where['status'] =['in','1,3,9'];
        if(!$user['type']){
            $where['udid'] =$user['id'];
        }
        Db::name('live_list')->where($where)->update(['status'=>0]);
        $msg['message'] = '课程删除成功';
        return$msg;
    }

    public function enrollAction($data,$user)
    {
        $enroll = Db::name('enroll');
        $where['udid'] = $user['id'];
        $where['firm'] = $user['firm'];
        $where['fid'] =$user['fid'];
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

    public function addPhoneAction($user,$phone)
    {
        $where['udid'] = $user['id'];
        $where['firm'] =$user['firm'];
        $where['fid'] =$user['fid'];
        $where['phone'] = $phone;
        $phone = Db::name('phones')->field('id as pid,phone')->where($where)->find();
        if($phone){
            $msg['phone'] = $phone;
            $msg['message'] = '手机号已存在';
        }else{
            $where['status'] = 1;
            $pid = Db::name('phones')->insertGetId($where);
            $msg['phone'] = ['pid'=>$pid,'phone'=>$where['phone']];
            $msg['message'] = '手机号加入成功';
        }
        return $msg;
    }

    public function phoneListsAction($user)
    {
        $data['phone'] = Db::name('phones')
            ->field('id as pid,phone')
            ->where(['fid'=>$user['fid'],'status'=>1])
            ->order('id desc')
            ->select();
        $data['user'] = Db::name('users_detail')
            ->field('id as udid,phone,nickname,section,duties')
            ->where(['fid'=>$user['fid'],'status'=>1])
            ->order('id desc')
            ->select();
        return $data;
    }

    public function editPeopleAction($content)
    {
        if($content['notify']){
            $data['notify'] = $content['notify'];
        }
        if($content['phone']){
            $data['phone'] = $content['phone'];
        }
        if($data){
            $live = Db::name('live_list')
                ->field('notify,phone,annex')
                ->where(['id'=>$content['llid'],'status'=>['in','1,3']])
                ->find();
            $userDec = explode(',',$live['notify']);
            $user = count($userDec);
            $phoneDec = explode(',',$live['phone']);
            $phone = count($phoneDec);
            Db::name('live_list')
                ->where('id',$content['llid'])
                ->dec('enrol',$user)
                ->setDec('number',$user+$phone);


            Db::name('live_list')
                ->where(['id'=>$content['llid'],'status'=>['in','1,3']])
                ->update($data);
            $userInc = explode(',',$data['notify']);
            $incUser = count($userInc);
            Db::name('live_list')
                ->where('id',$content['llid'])
                ->inc('enrol',$incUser)
                ->setInc('number',$content['count']);
        }
        $data['message'] = '修改成功';
        return $data;
    }

    public function sendSmsAction($content)
    {
        $live = Db::name('live_list')
        ->field('notify,phone')
        ->where(['id'=>$content['llid'],'status'=>['in','1,3']])
        ->find();
        $phone = [];
        if($live['notify']){
            $userPhones = Db::name('users_detail')
                ->field('phone')
                ->where(['id'=>['in',$live['notify']],'status'=>1])
                ->select();
            foreach ($userPhones as $v){
                $phone[] = $v['phone'];
            }
        }
        if($live['phone']){
            $addphones = Db::name('phones')
                ->field('phone')
                ->where(['id'=>['in',$live['phone']],'status'=>1])
                ->select();
            foreach ($addphones as $v){
                $phone[] = $v['phone'];
            }
        }
        $data['push']['phone'] = implode(',',$phone);
        $data['push']['content'] = $content['content'];
        $data['message'] = '短信已下发';
        return $data;
    }
}
