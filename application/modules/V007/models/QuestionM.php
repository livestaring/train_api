<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-18
 * Time: 17:31
 */

class QuestionModel
{
    public function addPostAction($llid,$content,$user)
    {
        $data = [];
        foreach ($content as $k=>$v){
            $data[$k]['udid']=$user['id'];
            $data[$k]['firm']=$user['firm'];
            $data[$k]['fid']=$user['fid'];
            $data[$k]['llid']=$llid;
            $data[$k]['topic']=$v['topic'];
            $data[$k]['option_a']=$v['option_a'];
            $data[$k]['option_b']=$v['option_b'];
            $data[$k]['option_c']=$v['option_c'];
            $data[$k]['option_d']=$v['option_d'];
            $data[$k]['correct']=$v['correct'];
            $data[$k]['type']=$v['type'];
            $data[$k]['status']=1;
        }
        if(!empty($data)){
            Db::name('question')->insertAll($data);
            $msg['message'] = '试题添加成功并已启用';
        }else{
            $msg['message'] = '你未提交试题';
        }
        return $msg;
    }

    public function listsAction($content,$user)
    {
        $data['lists'] = Db::name('question')
            ->field('id as qid,topic,option_a,option_b,option_c,option_d,type')
            ->where(['fid'=>$user['fid'],'llid'=>$content['llid'],'status'=>1])
            ->page($content['page'],1)
            ->order('id desc')
            ->select();
        $data['page'] = $content['page'];
        $data['count'] = Db::name('question')->where(['fid'=>$user['fid'],'llid'=>$content['llid'],'status'=>1])->count();
        $data['answer'] = Db::name('answer')->where(['udid'=>$user['id'],'fid'=>$user['fid'],'llid'=>$content['llid']])->count();
        return $data;
    }

    public function answerAction($content,$user)
    {
        $result = json_decode($content['result'],true);
        $correct=0;
        foreach ($result as $k=>$v){
            $question = Db::name('question')->field('id ,correct')->where(['id'=>$v['qid']])->find();
            $data[$k]['qid'] = $question['id'];
            $data[$k]['udid'] = $user['id'];
            $data[$k]['firm'] = $user['firm'];
            $data[$k]['fid'] = $user['fid'];
            $data[$k]['llid'] = $content['llid'];
            $data[$k]['q_correct'] = $question['correct'];
            $data[$k]['m_correct'] = $v['correct'];
            if($question['correct'] == $v['correct']){
                $correct++;
            }
        }
        if(!empty($data)){
            Db::name('answer')->insertAll($data);
            $ranking['udid'] = $user['id'];
            $ranking['firm'] = $user['firm'];
            $ranking['fid'] = $user['fid'];
            $ranking['llid'] = $content['llid'];
            $ranking['total'] = count($result);
            $ranking['correct'] = $correct;
            Db::name('ranking')->insert($ranking);
        }
        $msg['message'] = '试卷提交成功';
        return $msg;
    }

    public function resultsAction($content,$user)
    {
        $answer = Db::name('answer')
            ->field('q_correct,m_correct')
            ->where(['udid'=>$user['id'],'fid'=>$user['fid'],'llid'=>$content['llid']])
            ->select();
        return $answer;
    }

    public function rankingAction($content,$fid,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('ranking')
            ->field('r.total,r.correct,ud.nickname,ud.section,ud.avatar')->alias('r')
            ->join('users_detail ud','r.udid = ud.id')
            ->where(['r.fid'=>$fid,'r.llid'=>$content['llid']])
            ->page($content['page'],$number)
            ->order('r.id desc,r.correct desc')
            ->select();
        $data['page'] = $content['page'];
        $data['count'] = Db::name('ranking')->where(['fid'=>$fid,'llid'=>$content['llid']])->count();
        return $data;
    }

    public function excellentAction($fid,$number=PAGE_NUMBER)
    {
        $data['top'] = Db::name('ranking')
            ->field('sum(r.total) as total,sum(r.correct) as correct,ud.nickname,ud.section,ud.avatar')->alias('r')
            ->join('users_detail ud','r.udid = ud.id')
            ->where(['r.fid'=>$fid])
            ->group('r.udid')
            ->page(1,$number)
            ->order('correct desc , total desc')
            ->select();
        return $data;
    }

    public function previewAction($content,$user)
    {
        $data = Db::name('question')
            ->field('id as qid,topic,option_a,option_b,option_c,option_d,type,correct')
            ->where(['fid'=>$user['fid'],'udid'=>$user['id'],'llid'=>$content['llid'],'status'=>1])
            ->order('id asc')
            ->select();
        return $data;
    }

    public function editAction($content,$user)
    {
        $data = Db::name('question')
            ->field('id as qid,topic,option_a,option_b,option_c,option_d,type,correct')
            ->where(['fid'=>$user['fid'],'udid'=>$user['id'],'llid'=>$content['llid'],'id'=>$content['qid']])
            ->find();
        return $data;
    }

    public function editPostAction($content,$user)
    {
        $data['topic']=$content['topic'];
        $data['option_a']=$content['option_a'];
        $data['option_b']=$content['option_b'];
        $data['option_c']=$content['option_c'];
        $data['option_d']=$content['option_d'];
        $data['correct']=$content['correct'];
        $data['type']=$content['type'];
        Db::name('question')
            ->where(['id'=>$content['qid'],'fid'=>$user['fid'],'udid'=>$user['id'],'llid'=>$content['llid'],'status'=>1])
            ->update($data);
        $msg['message'] = '题目修改成功';
        return $msg;
    }

    public function delAction($content,$user)
    {
        $where['id']=$content['qid'];
        $where['udid']=$user['id'];
        $where['firm']=$user['firm'];
        $where['fid']=$user['fid'];
        $where['llid']=$content['llid'];
        $where['type']=$content['type'];
        $where['status']=1;
        Db::name('question')
            ->where($where)
            ->update(['status'=>0]);
        $msg['message'] = '题目删除成功';
        return $msg;
    }
}