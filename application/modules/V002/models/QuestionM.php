<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-18
 * Time: 17:31
 */

class QuestionModel
{
    public function addAction($content,$user)
    {
        $data['udid']=$user['id'];
        $data['firm']=$user['firm'];
        $data['llid']=$content['llid'];
        $data['topic']=$content['topic'];
        $data['option_a']=$content['option_a'];
        $data['option_b']=$content['option_b'];
        $data['option_c']=$content['option_c'];
        $data['option']=$content['option'];
        $data['status']=0;
        Db::name('question')->insert($data);
        $data['message'] = '试题添加成功';
        $data['count'] = Db::name('question')->where(['udid'=>$user['id'],'firm'=>$user['firm'],'llid'=>$content['llid'],'status'=>0])->count();
        return $data;
    }

    public function addPostAction($content,$user)
    {
        $data['udid']=$user['id'];
        $data['firm']=$user['firm'];
        $data['llid']=$content['llid'];
        $data['topic']=$content['topic'];
        $data['option_a']=$content['option_a'];
        $data['option_b']=$content['option_b'];
        $data['option_c']=$content['option_c'];
        $data['option']=$content['option'];
        $data['status']=0;
        Db::name('question')->insert($data);
        $data['message'] = '试题添加成功并已启用';
        Db::name('question')->where(['udid'=>$user['id'],'firm'=>$user['firm'],'llid'=>$content['llid'],'status'=>0])->update(['status'=>1]);
        return $data;
    }

    public function listsAction($content,$user)
    {
        $data['lists'] = Db::name('question')
            ->field('id as qid,topic,option_a,option_b,option_c')
            ->where(['firm'=>$user['firm'],'llid'=>$content['llid'],'status'=>1])
            ->page($content['page'],1)
            ->order('id desc')
            ->select();
        $data['page'] = $content['page'];
        $data['count'] = Db::name('question')->where(['firm'=>$user['firm'],'llid'=>$content['llid'],'status'=>1])->count();
        $data['answer'] = Db::name('answer')->where(['udid'=>$user['id'],'firm'=>$user['firm'],'llid'=>$content['llid']])->count();
        return $data;
    }

    public function answerAction($content,$user)
    {
        $result = json_decode($content['result'],true);
        $correct=0;
        foreach ($result as $k=>$v){
            $question = Db::name('question')->field('id ,option')->where(['id'=>$v['qid']])->find();
            $data[$k]['qid'] = $question['id'];
            $data[$k]['udid'] = $user['id'];
            $data[$k]['firm'] = $user['firm'];
            $data[$k]['llid'] = $content['llid'];
            $data[$k]['q_option'] = $question['option'];
            $data[$k]['y_option'] = $v['option'];
            if($question['option'] == $v['option']){
                $correct++;
            }
        }
        if(!empty($data)){
            Db::name('answer')->insertAll($data);
            $ranking['udid'] = $user['id'];
            $ranking['firm'] = $user['firm'];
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
            ->field('q_option,y_option')
            ->where(['udid'=>$user['id'],'firm'=>$user['firm'],'llid'=>$content['llid']])
            ->select();
        return $answer;
    }

    public function rankingAction($content,$firm,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('ranking')
            ->field('r.total,r.correct,ud.nickname,ud.section,ud.avatar')->alias('r')
            ->join('users_detail ud','r.udid = ud.id')
            ->where(['r.firm'=>$firm,'r.llid'=>$content['llid']])
            ->page($content['page'],$number)
            ->order('r.id desc,r.correct desc')
            ->select();
        $data['page'] = $content['page'];
        $data['count'] = Db::name('ranking')->where(['firm'=>$firm,'llid'=>$content['llid']])->count();
        return $data;
    }

    public function excellentAction($firm,$number=PAGE_NUMBER)
    {
        $data['top'] = Db::name('ranking')
            ->field('sum(r.total) as total,sum(r.correct) as correct,ud.nickname,ud.section,ud.avatar')->alias('r')
            ->join('users_detail ud','r.udid = ud.id')
            ->where(['r.firm'=>$firm])
            ->group('r.udid')
            ->page(1,$number)
            ->order('correct desc , total desc')
            ->select();
        return $data;
    }
}