<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 17/11/4
 * Time: 15:15
 */

class ScoreModel
{
    public function listsAction($content,$user,$number=PAGE_NUMBER)
    {
        $data['myScore'] = Db::name('score')
            ->field('score,comment,createtime')
            ->where(['udid'=>$user['id'],'fid'=>$user['fid'],'llid'=>$content['llid'],'status'=>1])
            ->page($content['page'],$number)
            ->find();
        if(empty($data['myScore'])){
            $data['myScore']['score']='';
            $data['myScore']['comment']='';
            $data['myScore']['createtime']='';
        }
        $rate = Db::name('score')
            ->field('FORMAT(sum(score)/count(udid),0) as score')
            ->where(['fid'=>$user['fid'],'llid'=>$content['llid'],'status'=>1])
            ->group('llid')
            ->select();
        if(empty($rate)){
            $data['rate'] = 100;
        }else{
            $data['rate'] = $rate[0]['score'];
        }
        $data['lists'] = Db::name('score')
            ->field('s.score,s.comment,s.createtime,ud.nickname,ud.avatar,ud.section')->alias('s')
            ->join('users_detail ud','s.udid = ud.id')
            ->where(['s.fid'=>$user['fid'],'s.llid'=>$content['llid'],'s.status'=>1])
            ->page($content['page'],$number)
            ->order('s.id desc')
            ->select();
        $data['page'] = $content['page'];
        $data['count'] = Db::name('score')->where(['fid'=>$user['fid'],'llid'=>$content['llid'],'status'=>1])->count();
        return $data;
    }

    public function addAction($content,$user)
    {
        $data['udid'] = $user['id'];
        $data['firm'] = $user['firm'];
        $data['fid'] = $user['fid'];
        $data['llid'] = $content['llid'];
        $score = Db::name('score');
        if($score->where($data)->find()){
            $score->where($data)->update(['comment'=>$content['comment'],'score'=>$content['score'],'status'=>1]);
        }else{
            $data['status'] = 1;
            $data['score'] = $content['score'];
            $data['comment'] = $content['comment'];
            $score->insert($data);
        }
        $msg['message'] = '评分成功';
        return $msg;
    }

    public function delAction($content,$user)
    {
        $data['udid'] = $user['id'];
        $data['firm'] = $user['firm'];
        $data['fid'] = $user['fid'];
        $data['llid'] = $content['llid'];
        $data['status'] = 1;
        Db::name('score')->where($data)->update(['status'=>0]);
        $msg['message'] = '删除成功';
        return $msg;
    }
}