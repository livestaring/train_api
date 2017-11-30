<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 17/11/6
 * Time: 10:42
 */

Yaf_Loader::import(MODULES_PATH.'V004/models/AboutM.php');

class PriorModel
{

    public function myAction($user,$page,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('live_list')
            ->field('id as llid,name,date')
            ->where(['firm'=>$user['firm'],'udid'=>$user['id'],'status'=>1])
            ->page($page,$number)
            ->order('id desc')
            ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('live_list')->where(['firm'=>$user['firm'],'udid'=>$user['id'],'status'=>1])->count();
        return $data;
    }

    public function issueAction($user,$page,$number=PAGE_NUMBER)
    {
        //if(s.status,FORMAT(sum(s.score)/count(s.udid),0),100)//批量计算评分暂时不可用
        $data['lists'] = Db::name('live_list')
            ->field('ll.id as llid,ll.name,ll.date,left(ll.start_time,5) as start_time,left(ll.end_time,5) as end_time,ll.volume,ll.viewing,ll.enrol,ll.status,100 as score,ud.nickname,ud.avatar')->alias('ll')
            ->join('users_detail ud','ll.udid = ud.id')
//            ->join('score s','ll.id = s.llid','LEFT')//批量计算评分暂时不可用
            ->where(['ll.firm'=>$user['firm'],'ll.udid'=>$user['id'],'ll.status'=>['in','1,9']])
            ->page($page,$number)
            ->order('ll.id desc')
            ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('live_list')->where(['firm'=>$user['firm'],'udid'=>$user['id'],'status'=>['in','1,9']])->count();
        return $data;
    }

    public function waitAction($user,$page,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('live_list')
            ->field('ll.id as llid,ll.name,ll.date,left(ll.start_time,5) as start_time,left(ll.end_time,5) as end_time,ll.status,ll.volume,ll.click,ll.enrol,ud.nickname,ud.avatar')->alias('ll')
            ->join('users_detail ud','ll.udid = ud.id')
            ->join('enroll e','ll.id = e.follow AND e.status = 1 AND e.udid = '.$user['id'])
            ->where(['ll.firm'=>$user['firm'],'ll.status'=>['in','1,2']])
            ->page($page,$number)
            ->order('ll.id desc')
            ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('live_list')->alias('ll')
            ->join('enroll e','ll.id = e.follow AND e.status = 1 AND e.udid = '.$user['id'])
            ->where(['ll.firm'=>$user['firm'],'ll.status'=>['in','1,2']])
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
            ->where(['ll.firm'=>$user['firm'],'ll.status'=>9])
            ->page($page,$number)
            ->order('ll.id desc')
            ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('live_list')->alias('ll')
            ->join('enroll e','ll.id = e.follow AND e.status = 1 AND e.udid = '.$user['id'])
            ->where(['ll.firm'=>$user['firm'],'ll.status'=>9])
            ->count();
        return $data;
    }
    public function addAction($data,$user)
    {
        $data['udid']=$user['id'];
        $data['firm']=$user['firm'];
        $data['channel']=$user['firm'].'-'.dechex(strtotime($data['date'].' '.$data['start_time']));
        $data['status']=1;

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

        $msg['push'] = false;
        $userId = explode(',',$data['notify']);
        if(!empty($userId[0])){
            $add = [];
            $inc = count($userId);
            foreach ($userId as $k => $v){
                $add[$k]['udid'] = $v;
                $add[$k]['firm'] = $user['firm'];
                $add[$k]['follow'] = $llid;
                $add[$k]['status'] = 1;
            }
            Db::name('enroll')->insertAll($add);
            Db::name('live_list')->where('id',$llid)->setInc('enrol',$inc);
            $msg['push'] = $this->smsAction($data['notify'],$llid);
            $time = strtotime($data['date'].' '.$data['start_time']) - 1800;
            $redis = Yaf_Registry::get('redis');
            $redis->set('Push-'.$time, json_encode(['users'=>$data['notify'],'llid'=>$llid]),$time - strtotime(date('Y-m-d h:i')));
        }
        $msg['llid'] = $llid;
        $msg['message'] = '课程创建成功';
        return $msg;
    }

    public function editAction($llid,$user)
    {
        $data['live'] = Db::name('live_list')
            ->field('id as llid,name,date,left(start_time,5) as start_time,left(end_time,5) as end_time,password,section,notify,number,volume,introduction,annex')
            ->where(['id'=>$llid,'udid'=>$user['id'],'status'=>1])
            ->find();
        $data['live']['annex']=array_slice(json_decode($data['live']['annex'],true), 0, 9);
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
            ->where(['id'=>$llid,'udid'=>$user['id'],'status'=>1])
            ->find();
        $userDec = explode(',',$live['notify']);
        if(!empty($userDec[0])){
            $dec = count($userDec);
            Db::name('live_list')
                ->where('id',$llid)
                ->setDec('enrol',$dec);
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
            ->where(['id'=>$llid,'udid'=>$user['id'],'status'=>1])
            ->update($data);
        $msg['push'] = false;
        $userInc = explode(',',$data['notify']);
        if(!empty($userInc[0])){
            $inc = count($userInc);
            Db::name('live_list')
                ->where('id',$llid)
                ->setInc('enrol',$inc);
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
                $add[$k]['follow'] = $llid;
                $add[$k]['status'] = 1;
            }
            Db::name('enroll')->insertAll($add);
            $msg['push'] = $this->smsAction($data['notify'],$llid);
            $time = strtotime($data['date'].' '.$data['start_time']) - 1800;
            $redis = Yaf_Registry::get('redis');
            $redis->set('Push-'.$time, json_encode(['users'=>$data['notify'],'llid'=>$llid]),$time - strtotime(date('Y-m-d h:i')));
        }

        $msg['message'] = '课程修改成功';
        return $msg;
    }

    public function smsAction($users,$llid)
    {
        $live = Db::name('live_list')
            ->field('name,date,left(start_time,5) as start_time,left(end_time,5) as end_time')
            ->where(['id'=>$llid])
            ->find();
        $users = Db::name('users_detail')
            ->field('phone')
            ->where(['id'=>['in',$users]])
            ->select();
        if(!empty($users)){
            $phone = [];
            foreach ($users as $v){
                $phone[] =$v['phone'];
            }
            $data['phone'] = implode(',',$phone);
            $data['content'] ='Live training新培训通知！ 培训名称：'.$live['name'].'；培训时间：'.$live['date'].' '.$live['start_time'].'-'.$live['end_time'].'；请您准时参加！【天满星科技】';
        }else{
            $data = false;
        }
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

    public function addPhoneAction($user,$phone)
    {
        $where['udid'] = $user['id'];
        $where['firm'] =$user['firm'];
        $where['phone'] = $phone;
        if(Db::name('phones')->where($where)->find()){
            $msg['message'] = '手机号已存在';
        }else{
            $where['status'] = 1;
            Db::name('phones')->insert($where);
            $msg['message'] = '手机号加入成功';
        }
        return $msg;
    }

    public function phoneListsAction($user)
    {
        $data['phone'] = Db::name('phones')
            ->field('phone')
            ->where(['udid'=>$user['id'],'status'=>1])
            ->order('id desc')
            ->select();
        $data['user'] = Db::name('users_detail')
            ->field('id as udid,phone,nickname,section,duties')
            ->where(['firm'=>$user['firm'],'status'=>1])
            ->order('id desc')
            ->select();
        return $data;
    }
}