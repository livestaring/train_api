<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 18/3/22
 * Time: 17:36
 */

Yaf_Loader::import(MODULES_PATH.'V007/models/AboutM.php');

class BackdropModel
{
    public function listsAction($user)
    {
        $data['lists'] = Db::name('backdrop')
            ->field('id as bid,image,status')
            ->where(['fid'=>$user['fid'],'status'=>1])
            ->select();
        return $data;
    }

    public function addAction($content,$user)
    {
        $data['udid']=$user['id'];
        $data['fid']=$user['fid'];
        $data['status'] = $content['status'];
        if(!empty($content['path']) && !empty($content['file'])){
            $model = new AboutModel;
            $data['image'] = $model->moveImg($content['path'], $content['file'], 4);
        }
        Db::name('backdrop')->insert($data);
        $msg['message'] = '图片上传成功';
        return $msg;
    }

    public function editAction($content)
    {
        if(!empty($content['path']) && !empty($content['file'])){
            $image = Db::name('backdrop')->field('image')->where(['id'=>$content['bid']])->find();
            $imgUrl = parse_url($image['image']);
            $model = new AboutModel;
            $model->deleteImg($imgUrl['path']);
            $data['image'] = $model->moveImg($content['path'], $content['file'], 5);
        }
        $data['status'] = $content['status'];
        Db::name('backdrop')->where(['id'=>$content['bid']])->update($data);
        $msg['message'] = '图片修改成功';
        return $msg;
    }
}