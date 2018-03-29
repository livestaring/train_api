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
            ->where(['firm'=>$user['firm'],'udid'=>$user['id'],'status'=>['in','1,3']])
            ->page($page,$number)
            ->order('id desc')
            ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('live_list')->where(['firm'=>$user['firm'],'udid'=>$user['id'],'status'=>['in','1,3']])->count();
        return $data;
    }

    public function issueAction($user,$page,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('live_list')
            ->field('
            ll.id as llid,
            ll.name,
            ll.date,
            left(ll.start_time,5) as start_time,
            left(ll.end_time,5) as end_time,
            ll.volume,
            ll.enrol,
            ll.viewing,
            ll.status,
            left(ifnull(v.play_time, "0000-00-00 00:00:00"),10) as play_time,
            left(ifnull(v.play, "00:00:00"),5) as play,
            ud.nickname,
            ifnull(b.image,"") as bimage,
            ifnull(v.image,"") as limage,
            ifnull(v.turn, 2) as turn
            ')->alias('ll')
            ->join('users_detail ud','ll.udid = ud.id')
            ->join('backdrop b','ll.bid = b.id','LEFT')
            ->join('video v','ll.vid = v.id','LEFT')
            ->where(['ll.fid'=>$user['fid'],'ll.udid'=>$user['id'],'ll.status'=>['in','1,3,7,8,9']])
            ->page($page,$number)
            ->order('turn asc')
            ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('live_list')->where(['fid'=>$user['fid'],'udid'=>$user['id'],'status'=>['in','1,3,7,8,9']])->count();
        return $data;
    }

    public function partakeAction($user,$page,$number=PAGE_NUMBER)
    {
        if(!empty($content['status'])){
            $where['ll.status'] = ['in',$content['status']];
        }else{
            $where['ll.status'] = ['in','1,2,3,5,7,8,9'];
        }
        $where['ll.fid'] = $user['fid'];
        $data['lists'] = Db::name('live_list')
            ->field('
            ll.id as llid,
            ll.name,
            ll.udid,
            ll.date,
            left(ll.start_time,5) as start_time,
            left(ll.end_time,5) as end_time,
            ll.password,
            ll.volume,
            ll.enrol,
            ll.click,
            ll.viewing,
            ll.status,
            left(ifnull(v.play_time, "0000-00-00 00:00:00"),10) as play_time,
            left(ifnull(v.play, "00:00:00"),5) as play,
            ud.nickname,
            ifnull(e.status, 2) as booked,
            ifnull(b.image,"") as bimage,
            ifnull(v.image,"") as limage,
            ifnull(v.turn, 2) as turn
            ')->alias('ll')
            ->join('users_detail ud','ll.udid = ud.id')
            ->join('enroll e','ll.id = e.follow AND e.status = 1 AND e.udid = '.$user['id'])
            ->join('backdrop b','ll.bid = b.id','LEFT')
            ->join('video v','ll.vid = v.id','LEFT')
            ->where($where)
            ->page($page,$number)
            ->order('turn asc')
            ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('live_list')->alias('ll')
            ->join('enroll e','ll.id = e.follow AND e.status = 1 AND e.udid = '.$user['id'])
            ->where($where)
            ->count();
        return $data;
    }

    public function addAction($data,$user)
    {
        $data['udid']=$user['id'];
        $data['firm']=$user['firm'];
        $data['fid']=$user['fid'];
        $data['vid'] = 0;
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
        $data['phone']='';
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
        $msg['message'] = '创建成功';
        return $msg;
    }

    public function editAction($llid,$user)
    {
        $data['live'] = Db::name('live_list')
            ->field('
            ll.id as llid,
            ll.name,
            ll.date,
            left(ll.start_time,5) as start_time,
            left(ll.end_time,5) as end_time,
            ll.password,
            ll.share,
            ll.view,
            ll.section,
            ll.notify,
            ll.number,
            ll.volume,
            ll.introduction,
            ll.gid,
            ll.bid,
            ll.annex,
            ifnull(b.image,"") as bimage
            ')->alias('ll')
            ->join('backdrop b','ll.bid = b.id','LEFT')
            ->where(['ll.id'=>$llid,'ll.udid'=>$user['id'],'ll.status'=>['in','1,3']])
            ->find();
        $annex = json_decode($data['live']['annex'],true);
        if($annex){
            $data['live']['annex']=array_slice($annex, 0, 9);
        }else{
            $data['live']['annex']=[];
        }
        $data['users'] = Db::name('users_detail')
            ->field('id as udid,nickname,phone')
            ->where(['id'=>['in',$data['live']['notify']]])
            ->select();
        $data['question'] = Db::name('question')
            ->where(['udid'=>$user['id'],'firm'=>$user['firm'],'llid'=>$llid,'status'=>1])
            ->count();
        return $data;
    }

    public function editPostAction($data,$user)
    {
        $llid = $data['llid'];
        unset($data['llid']);
        unset($data['token']);
        $live = Db::name('live_list')
            ->field('notify,annex')
            ->where(['id'=>$llid,'udid'=>$user['id'],'status'=>['in','1,3']])
            ->find();
        if(empty($live['notify'])){
            $userDec = [];
            $decNotify = 0;
        }else{
            $userDec = explode(',',$live['notify']);
            $decNotify = count($userDec);
        }
        Db::name('live_list')
            ->where('id',$llid)
            ->dec('number',$decNotify)
            ->setDec('enrol',$decNotify);
        if($decNotify){
            $where['udid'] = ['in',$live['notify']];
            $where['firm'] = $user['firm'];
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
            ->inc('number',$incNotify)
            ->setInc('enrol',$incNotify);

        if($incNotify){
            $notify = implode(',',array_intersect($userDec,$userInc));
            $where['udid'] = ['in',$notify];
            $where['firm'] = $user['firm'];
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
        $msg['message'] = '修改成功';
        return $msg;
    }

    public function delAction($user,$llid)
    {
        $where['id'] =$llid;
        $where['status'] =['in','1,3,9'];
        $liveList = Db::name('live_list')->field('vid')->where($where)->find();
        if($liveList){
            $where['fid'] =$user['fid'];
            if(!$user['type']){
                $where['udid'] =$user['id'];
            }
            if(Db::name('live_list')->where($where)->update(['status'=>0])){
                $msg['message'] = '删除成功';
            }else{
                $msg['message'] = '删除失败';
                $msg['code'] = 400;
            }
        }else{
            $msg['message'] = '暂未生成回放,不可删除';
            $msg['code'] = 400;
        }
        return$msg;
    }

    public function enrollAction($data,$user)
    {
        $liveList = Db::name('live_list');
        $start =$liveList->field('date,start_time')->where('id',$data['llid'])->find();
        $time = strtotime($start['date'].' '.$start['start_time'].':00');
        if(time() > $time){
            $msg['code'] = 400;
            $msg['message'] = '已过期的培训不可报名';
        }else{
            $where['udid'] = $user['id'];
            $where['firm'] = $user['firm'];
            $where['fid'] = $user['fid'];
            $where['follow'] = $data['llid'];
            $enrollDb = Db::name('enroll')->where($where)->find();
            if($enrollDb){
                $status = $enrollDb['status'];
            }
            switch ($status){
                case 1:
                    $msg['message'] = '您已取消报名';
                    $msg['status'] = '2';
                    $liveList->where('id',$data['llid'])->setDec('enrol');
                    Db::name('enroll')->where($where)->setField('status', 2);
                    break;
                case 2:
                    $msg['message'] = '报名成功';
                    $msg['status'] = '1';
                    $liveList->where('id',$data['llid'])->setInc('enrol');
                    Db::name('enroll')->where($where)->setField('status', 1);
                    break;
                default:
                    $msg['message'] = '报名成功';
                    $msg['status'] = '1';
                    $where['status'] = 1;
                    $liveList->where('id',$data['llid'])->setInc('enrol');
                    Db::name('enroll')->insert($where);
                    break;
            }
            $liveListDb = $liveList->where('id',$data['llid'])->find();
            $msg['llid'] = $data['llid'];
            $msg['number'] = $liveListDb['enrol'];
        }
        return $msg;
    }

    public function editPeopleAction($content)
    {
        if($content['notify']){
            $data['notify'] = $content['notify'];
        }
        if($data){
            $live = Db::name('live_list')
                ->field('notify,annex')
                ->where(['id'=>$content['llid'],'status'=>['in','1,3']])
                ->find();
            $userDec = explode(',',$live['notify']);
            $user = count($userDec);
            Db::name('live_list')
                ->where('id',$content['llid'])
                ->dec('enrol',$user)
                ->setDec('number',$user);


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
        ->field('notify')
        ->where(['id'=>$content['llid'],'status'=>['in','1,3']])
        ->find();
        $phone = [];
        if($live){
            $userPhones = Db::name('users_detail')
                ->field('phone')
                ->where(['id'=>['in',$live['notify']],'status'=>1])
                ->select();
            foreach ($userPhones as $v){
                $phone[] = $v['phone'];
            }
        }
        $data['push']['phone'] = implode(',',$phone);
        $data['push']['content'] = $content['content'];
        $data['message'] = '短信已下发';
        return $data;
    }
}
