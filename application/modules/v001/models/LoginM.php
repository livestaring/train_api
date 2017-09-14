<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-13
 * Time: 20:25
 */

class LoginModel extends Model
{
    private $user;
    public function signInAction($content)
    {
        $this->user = Helper::load('user_detail');
        $data  = $this->user->Where(['phone' => $content['phone']])->SelectOne();
        return $data;
    }

    public function signOutAction($content)
    {
        $this->user = Helper::load('user_detail');
        $data  = $this->user->Where(['phone' => $content['phone']])->SelectOne();
        return $data;
    }
}