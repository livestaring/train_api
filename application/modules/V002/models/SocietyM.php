<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-22
 * Time: 11:40
 */

Yaf_Loader::import(MODULES_PATH.'V002/models/AboutM.php');

class SocietyModel
{
    public function societyListsAction($firm,$page,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('society')
            ->field('s.id as sid,s.title,s.comment,s.createtime,ud.nickname,ud.avatar')->alias('s')
            ->join('users_detail ud','s.udid = ud.id')
            ->where(['s.firm'=>$firm,'s.status'=>1])
            ->page($page,$number)
            ->order('s.id desc')
            ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('society')->where(['firm'=>$firm,'status'=>1])->count();
        return $data;
    }

    public function detailedAction($firm,$sid,$number=PAGE_NUMBER)
    {
        $data['society'] = Db::name('society')
            ->field('s.id as sid,s.title,s.images,s.content,s.createtime,s.comment,ud.nickname,ud.avatar')->alias('s')
            ->join('users_detail ud','s.udid = ud.id')
            ->where(['s.id'=>$sid,'s.firm'=>$firm,'s.status'=>1])
            ->find();
        $data['comment'] = Db::name('comment')
            ->field('c.content,c.createtime,ud.nickname,ud.avatar')->alias('c')
            ->join('users_detail ud','c.udid = ud.id')
            ->where(['c.sid'=>$sid,'c.firm'=>$firm,'c.status'=>1])
            ->order('c.id desc')
            ->page(1,$number)
            ->select();
        $data['page'] = 1;
        $data['count'] = Db::name('comment')->where(['sid'=>$sid,'firm'=>$firm,'status'=>1])->count();
        return $data;
    }

    public function commentListsAction($firm,$content,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('comment')
            ->field('c.content,c.createtime,ud.nickname,ud.avatar')->alias('c')
            ->join('users_detail ud','c.udid = ud.id')
            ->where(['c.sid'=>$content['sid'],'c.firm'=>$firm,'c.status'=>1])
            ->order('c.id desc')
            ->page($content['page'],$number)
            ->select();
        $data['page'] = $content['page'];
        $data['count'] = Db::name('comment')->where(['sid'=>$content['sid'],'firm'=>$firm,'status'=>1])->count();
        return $data;
    }

    public function addPostAction($user,$content)
    {
        $data['udid'] = $user['id'];
        $data['firm'] = $user['firm'];
        $data['title'] = $content['title'];
        $data['content'] = $content['content'];
        $data['status'] = 1;
        $path = $content['path'];
        $file = $content['file'];
        unset($content['path']);
        unset($content['file']);
        if($path && $file){
            $path = explode(',',$path);
            $file = explode(',',$file);
            if(count($path) && count($file)){
                $filePath = [];
                foreach ($path as $k => $v){
                    $model = new AboutModel;
                    $filePath[$k] = $model->moveImg($v,$file[$k],2);
                }
                $data['images'] = implode(',',$filePath);
            }
        }
        Db::name('society')->insert($data);
        $msg['message'] = '帖子发布成功';
        return $msg;
    }

    public function commentPostAction($user,$content)
    {
        $data['sid'] = $content['sid'];
        $data['content'] = $content['content'];
        $data['udid'] = $user['id'];
        $data['firm'] = $user['firm'];
        $data['status'] = 1;
        Db::name('comment')->insert($data);
        Db::name('society')->where(['id'=>$data['sid'],'firm'=>$user['firm']])->setInc('comment');
        $msg['message'] = '评论发布成功';
        return $msg;
    }

    public function demandListsAction($firm,$page,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('demand')
            ->field('d.content,d.createtime,ud.nickname,ud.avatar')->alias('d')
            ->join('users_detail ud','d.udid = ud.id')
            ->where(['d.firm'=>$firm,'d.status'=>1])
            ->page($page,$number)
            ->order('d.id desc')
            ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('demand')->where(['firm'=>$firm,'status'=>1])->count();
        return $data;
    }

    public function demandAddAction($user,$content)
    {
        $data['udid'] = $user['id'];
        $data['firm'] = $user['firm'];
        $data['content'] = $content['content'];
        $data['status'] = 1;
        Db::name('demand')->insert($data);
        $msg['message'] = '需求发布成功';
        return $msg;
    }

}