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
    public function signInAction($content,$ip)
    {
        $uDetail =  Db::name('users_detail')
            ->field('id,firm,fid')
            ->where(['phone'=>$content['phone']])
            ->find();
        if($uDetail['fid']){
            $where = ['id'=>$uDetail['fid']];
        }elseif($uDetail['firm']){
            $where = ['code'=>$uDetail['firm']];
        }else{
            $where = ['code'=>$content['firm']];
        }
        $firm = Db::name('firm')
            ->field('id,title,code,content,image')
            ->where($where)
            ->find();
        if($uDetail){
            if($firm['code'] == $content['firm']){
                if(empty($uDetail['firm']) || empty($uDetail['fid'])){
                    $updata['firm'] = $content['firm'];
                    $updata['fid'] = $firm['id'];
                }
                $updata['lastip'] =$ip;
                Db::name('users_detail')->where(['phone'=>$content['phone'],'status'=>1])->update($updata);
            }else{
                $data['code'] = 400;
                $data['message'] = '您所对应的企业码错误';
                return $data;
            }
            $udid = $uDetail['id'];
        }else{
            $nickname = '新用户'.mb_substr($content['phone'],7,4);
            $user['phone'] = $content['phone'];
            $user['avatar'] ='';
            $user['nickname'] = $nickname;
            $user['firm'] = $content['firm'];
            $user['fid'] = $firm['id'];
            $user['sex'] = 0;
            $user['status'] = 1;
            $user['type'] = 0;
            $user['section'] = '未填写';
            $user['duties'] = '未填写';
            $user['createip'] = $ip;
            $user['lastip'] = $ip;
            $udid = Db::name('users_detail')->insertGetId($user);
        }
        $data['data'] = $this->infoAction($udid);
        unset($firm['id']);
        $data['share'] = $firm;
        return $data;
    }

    public function infoAction($udid)
    {
        return Db::name('users_detail')
            ->field('id,phone,avatar,nickname,firm,fid,sex,status,type,section,duties')
            ->where(['id'=>$udid])
            ->find();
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
        $msg['data'] =  $this->infoAction($udid);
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

    public function listsAction($fid,$page,$number=PAGE_NUMBER)
    {
        $where['fid']=$fid;
        $where['status']=1;
        $data['lists'] = Db::name('users_detail')
            ->field('id as udid,phone,avatar,nickname,sex,section,duties')
            ->where($where)
            ->page($page,$number)
            ->order('id desc')
            ->select();
        $data['page'] = $page;
        $data['count'] = Db::name('users_detail')->where(['fid'=>$fid])->count();
        return $data;
    }

    public function removeAction($firm,$udid)
    {
        $phone = Db::name('users_detail')->field('phone')->where(['id'=>$udid,'firm'=>$firm])->find();
        Db::name('users_detail')->where(['id'=>$udid,'firm'=>$firm])->update(['firm'=>'','fid'=>0,'type'=>0]);
        $msg['phone'] = $phone['phone'];
        $msg['message'] = '已解除与该员工的关系';
        return $msg;
    }

    public function searchAction($firm,$keywords)
    {
        $keywords = '%'.$keywords.'%';
        $data['lists'] = Db::name('users_detail')
            ->field('phone,nickname,section,duties')
            ->where(['firm'=>$firm,'phone|nickname|section|duties'=>['like',$keywords]])
            ->order('section asc')
            ->select();
        $data['count'] = count($data['lists']);
        return $data;
    }
}