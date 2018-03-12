<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-13
 * Time: 20:25
 */

Yaf_Loader::import(MODULES_PATH.'V007/models/AboutM.php');

class LoginModel
{
    public function signInAction($data,$ip)
    {
        $firm = Db::name('firm')
            ->field('id,title,content,image')
            ->where(['code'=>$data['firm']])
            ->find();
        $firmId = $firm['id'];
        unset($firm['id']);

        $database =  Db::name('users_detail')
            ->field('id,phone,avatar,nickname,firm,sex,status,type,section,duties')
            ->where(['phone'=>$data['phone']])
            ->find();
        if($database['firm'] != $data['firm']){
            '企业码与用户不匹配';
        }
        if(!$database){
            $nickname = '新用户'.mb_substr($data['phone'],7,4);
            $user['phone'] = $data['phone'];
            $user['nickname'] = $nickname;
            $user['firm'] = $data['firm'];
            $user['sex'] = 0;
            $user['status'] = 1;
            $user['type'] = 0;
            $user['createip'] = $ip;
            $user['lastip'] = $ip;
            $udid = Db::name('users_detail')->insertGetId($user);

            $database['id'] = $udid;
            $database['phone'] = $user['phone'];
            $database['avatar'] ='';
            $database['nickname'] =$nickname;
            $database['firm'] = $data['firm'];
            $database['sex'] = 0;
            $database['status'] = 1;
            $database['type'] = 0;
            $database['section'] = '未填写';
            $database['duties'] = '未填写';
        }else{
            if(empty($database['firm'])){
                $updata['firm'] = $data['firm'];
                $database['firm'] =$data['firm'];
            }
            $updata['lastip'] =$ip;
            Db::name('users_detail')->where(['phone'=>$data['phone'],'status'=>1])->update($updata);
        }

        $data['data'] = $database;
        $data['share'] = $share;
        return $data;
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
            $data['avatar'] = $model->moveImg($path,$file,1);
        }
        Db::name('users_detail')->where('id',$udid)->update($data);
        $msg['data'] =  Db::name('users_detail')
            ->field('phone,avatar,nickname,firm,sex,type,section,duties')
            ->where('id',$udid)
            ->find();
        $msg['message'] = '资料修改成功';
        return $msg;
    }

    public function recordAction($udid,$page,$number=PAGE_NUMBER)
    {
        $data['lists'] = Db::name('order')
            ->field('o.number,FORMAT(o.money /100,2) as money,o.lasttime,o.type,o.status,c.name')->alias('o')
            ->join('config c','c.id = o.cid')
            ->where('udid',$udid)
            ->page($page,$number)
            ->order('o.id desc')
            ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('order')->where('udid',$udid)->count();
        return $data;
    }

    public function listsAction($firm,$page,$number=PAGE_NUMBER)
    {
        $where['firm']=$firm;
        $where['status']=1;
        $data['lists'] = Db::name('users_detail')
            ->field('id as udid,phone,avatar,nickname,sex,section,duties')
            ->where($where)
            ->page($page,$number)
            ->order('id desc')
            ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('users_detail')->where('firm',$firm)->count();
        return $data;
    }

    public function removeAction($firm,$udid)
    {
        $phone = Db::name('users_detail')->field('phone')->where(['id'=>$udid,'firm'=>$firm])->find();
        Db::name('users_detail')->where(['id'=>$udid,'firm'=>$firm])->update(['firm'=>'']);
        $msg['phone'] = $phone['phone'];
        $msg['message'] = '已解除与该员工的关系';
        return $msg;
    }
}