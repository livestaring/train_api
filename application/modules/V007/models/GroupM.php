<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 18/3/19
 * Time: 17:07
 */

Yaf_Loader::import(MODULES_PATH.'V007/models/AboutM.php');

class GroupModel
{
    public function listsAction($user)
    {
        $data = Db::name('group')
            ->field('id as gid,name,image,status')
            ->where(['firm'=>$user['firm']])
            ->select();
        return $data;
    }

    public function addAction($content,$user)
    {
        $data['udid']=$user['id'];
        $data['firm']=$user['firm'];
        $data['fid']=$user['fid'];
        $data['name'] = $content['name'];
        $data['status'] = $content['status'];
        if(!empty($content['path']) && !empty($content['file'])){
            $model = new AboutModel;
            $data['image'] = $model->moveImg($content['path'], $content['file'], 4);
        }
        Db::name('group')->insert($data);
        $msg['message'] = '分组创建成功';
        return $msg;
    }

    public function editAction($content)
    {
        if(!empty($data['path']) && !empty($data['file'])){
            $image = Db::name('group')->field('image')->where(['id'=>$content['gid']])->find();
            $imgUrl = parse_url($image['image']);
            $model = new AboutModel;
            $model->deleteImg($imgUrl['path']);
            $data['image'] = $model->moveImg($data['path'], $data['file'], 4);
            unset($data['path']);
            unset($data['file']);
        }
        $data['name'] = $content['name'];
        $data['status'] = $content['status'];
        Db::name('group')->where(['id'=>$content['gid']])->update($data);
        $msg['message'] = '分组修改成功';
        return $msg;
    }
}