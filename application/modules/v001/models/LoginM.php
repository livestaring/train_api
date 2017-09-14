<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-13
 * Time: 20:25
 */

class LoginModel
{
    public function registAction($content)
    {
        $database = Db::name('user_detail')->select();
        return $database;
    }

    public function signInAction($content)
    {
        $database = Db::name('user_detail')->where('phone',$content['phone'])->select();
        return $database;
    }

    public function signOutAction($content)
    {
        $database = Db::name('user_detail')->select();
        return $database;
    }
}