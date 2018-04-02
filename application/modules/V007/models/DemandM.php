<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 17/12/7
 * Time: 9:46
 */

class DemandModel
{
    public function listsAction($user,$page,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('demand')
            ->field('d.content,d.createtime,ud.nickname,ud.avatar')->alias('d')
            ->join('users_detail ud','d.udid = ud.id')
            ->where(['d.fid'=>$user['fid'],'d.status'=>1])
            ->page($page,$number)
            ->order('d.id desc')
            ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('demand')->where(['fid'=>$user['fid'],'status'=>1])->count();
        return $data;
    }

    public function addAction($user,$content)
    {
        $data['udid'] = $user['id'];
        $data['firm'] = $user['firm'];
        $data['fid'] = $user['fid'];
        $data['content'] = $content['content'];
        $data['status'] = 1;
        Db::name('demand')->insert($data);
        $msg['message'] = '需求发布成功';
        return $msg;
    }
}