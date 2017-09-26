<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-13
 * Time: 20:25
 */

Yaf_Loader::import(MODULES_PATH.'V001/models/AboutM.php');

class LoginModel
{
    public function signInAction($data,$ip)
    {
        $database =  Db::name('users_detail')
            ->field('id,phone,avatar,nickname,firm,sex,section,duties')
            ->where('phone',$data['phone'])
            ->find();
        if(!$database){
            $user['type'] = $data['type'];
            $user['device'] = $data['device'];
            $user['phone'] = $data['phone'];
            $user['nickname'] = '新用户'.mb_substr($data['phone'],7,4);
            $user['firm'] = $data['firm'];
            $user['sex'] = 0;
            $user['status'] = 10;
            $user['createip'] = $ip;
            $user['lastip'] = $ip;
            $udid = Db::name('users_detail')->insertGetId($user);

            $database['id'] = $udid;
            $database['phone'] = $user['phone'];
            $database['avatar'] ='';
            $database['nickname'] =$user['nickname'];
            $database['firm'] = $data['firm'];
            $database['sex'] = 0;
            $database['section'] = '未填写';
            $database['duties'] = '未填写';
        }else{
            Db::name('users_detail')->where(['phone'=>$data['phone'],'status'=>1])->update(['lastip'=>$ip,'type'=>$data['type'],'device'=>$data['device']]);
        }
        return $database;
    }

    public function signOutAction($udid)
    {
        Db::name('users_detail')->where('id',$udid)->update(['type'=>0,'device'=>'']);
        $msg['message'] = '成功退出登录';
        return $msg;
    }

    public function editAction($data,$udid,$path,$file)
    {
        if($path && $file){
            $avatar = Db::name('users_detail')->field('avatar')->where('id',$udid)->find();
            $imgUrl = parse_url($avatar['avatar']);
            $hostUrl = parse_url(HTTP_WEB);
            $model = new AboutModel;
            if(!empty($imgUrl['host']) && !empty($hostUrl['host']) && ($imgUrl['host'] == $hostUrl['host'])){
                $model->deleteImg($imgUrl['path']);
            }
            $data['images'] = $model->moveImg($path,$file,1);
        }
        Db::name('users_detail')->where('id',$udid)->update($data);
        $msg['message'] = '资料修改成功';
        return $msg;
    }

    public function recordAction($udid,$page,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('order')
            ->field('o.number,o.money,o.lasttime,o.type,o.status,c.name')->alias('o')
            ->join('config c','c.id = o.cid')
            ->where('udid',$udid)
            ->page($page,$number)
            ->order('o.id desc')
            ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('order')->where('udid',$udid)->count();
        return $data;
    }
}