<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-13
 * Time: 20:25
 */

class LoginModel
{
    public function signInAction($data,$ip)
    {
        $database = Db::name('user_detail')
            ->field('phone,avatar,nickname,sex,section,duties')
            ->where('phone',$data['phone'])
            ->find();
        if(!$database){
            $user['phone'] = $data['phone'];
            $user['nickname'] = '新用户'.mb_substr($data['phone'],7,4);
            $user['firm_code'] = $data['firm_code'];
            $user['status'] = 10;
            $user['createip'] = $ip;
            $user['lastip'] = $ip;
            Db::name('user_detail')->insert($user);

            $database['phone'] = $user['phone'];
            $database['avatar'] ='';
            $database['nickname'] =$user['nickname'];
            $database['sex'] = 0;
            $database['section'] = '未填写';
            $database['duties'] = '未填写';
        }else{
            Db::name('user_detail')->where(['phone'=>$data['phone'],'status'=>1])->update(['lastip'=>$ip]);
        }
        return $database;
    }
}