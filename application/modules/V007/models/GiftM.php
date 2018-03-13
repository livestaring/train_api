<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 17/12/7
 * Time: 9:42
 */

class GiftModel
{
    public function listsAction()
    {
        $where['parent'] = 20;
        $where['type'] = 1;
        $where['enabled'] = 1;
        $data = Db::name('config')->field('id as cid,name,description as image')->where($where)->order('sort asc')->select();
        return $data;
    }

    public function sendAction($content,$user)
    {
        $live = Db::name('live_list')->field('id as cid,udid,status')->where('id',$content['llid'])->find();
        if($live['status'] != 2){
            $msg['message'] = '直播已结束';
            $msg['code'] = 400;
        }else{
            $data['udid'] = $user['id'];
            $data['firm'] = $user['firm'];
            $data['fid'] = $user['fid'];
            $data['llid'] = $content['llid'];
            $data['cid'] = $content['cid'];
            $data['receive'] = $live['udid'];
            $data['description'] = '礼物赠送';
            Db::name('prizes')->insert($data);
            $configDb = Db::name('config')->field('amount')->where('id',$content['cid'])->find();
            Db::name('live_list')->where('id',$content['llid'])->setInc('score',$configDb['amount']);
            $msg['message'] = '已向主播送出礼物';
        }
        return $msg;
    }

    public function recordAction($user,$page,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('prizes')
            ->field('p.llid,p.receive,ud.nickname,ud.avatar,ll.name,count(p.llid) as number')->alias('p')
            ->join('users_detail ud','p.receive = ud.id')
            ->join('live_list ll','p.cid = ll.id')
            ->where(['p.udid'=>$user['id'],'p.firm'=>$user['firm']])
            ->page($page,$number)
            ->group('p.llid')
            ->order('p.id desc')
            ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('prizes')
            ->where(['udid'=>$user['id'],'firm'=>$user['firm']])
            ->group('llid')
            ->count();
        return $data;
    }
}