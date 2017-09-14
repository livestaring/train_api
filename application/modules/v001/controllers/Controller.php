<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-13
 * Time: 10:15
 */

class Controller extends Yaf_Controller_Abstract
{
    protected $key='v001';

    /**
     * 登录验证
     */
    public function authentication($token)
    {
        $key = $this->passport_decrypt($token);
        $redis = Yaf_Registry::get('redis');
        $sToken = $redis->hget('token',$key);
        if($sToken) {
            return $sToken;
        }else{
            return false;
        }
    }

    /**
     * 数据返回
     */
    public function returnApi($data = [], $code = 100, $content = [])
    {
        unset($content['s']);
        $result = [
            'data' => $data,
            'code' => $code,
            'time' => $_SERVER['REQUEST_TIME'],
            'content'  => $content,
        ];
        echo json_encode($result);
    }

    /**
     * token生成
     */
    public function tokenProduce($name, $content = [])
    {
        if($name){
            $token = $this->passport_encrypt($name);
            $redis = Yaf_Registry::get('redis');
            $redis->hset('token',$name, json_encode($content));
        }else{
            $token = NULL;
        }
        return $token;
    }

    /**
     * 功能：对字符串进行加密处理
     * @param string $str
     * 需要加密的内容.
     * @return string
     * 加密后的内容
     */
    private function passport_encrypt($str)
    {
        srand((double)microtime() * 1000000);
        $encrypt_key=md5(rand(0, 32000));
        $ctr=0;
        $tmp='';
        for($i=0;$i<strlen($str);$i++){
            $ctr=$ctr==strlen($encrypt_key)?0:$ctr;
            $tmp.=$encrypt_key[$ctr].($str[$i] ^ $encrypt_key[$ctr++]);
        }
        return base64_encode($this->passport_key($tmp,$this->key));
    }

    /**
     * 功能：对字符串进行解密处理
     * @param string $str
     * 需要解密的密文.
     * @return string
     * 解出的内容
     */
    private function passport_decrypt($str)
    {
        $str=$this->passport_key(base64_decode($str),$this->key);
        $tmp='';
        for($i=0;$i<strlen($str);$i++){
            $md5=$str[$i];
            $tmp.=$str[++$i] ^ $md5;
        }
        return $tmp;
    }

    /**
     *辅助函数
     */
    private function passport_key($str,$encrypt_key)
    {
        $encrypt_key=md5($encrypt_key);
        $ctr=0;
        $tmp='';
        for($i=0;$i<strlen($str);$i++){
            $ctr=$ctr==strlen($encrypt_key)?0:$ctr;
            $tmp.=$str[$i] ^ $encrypt_key[$ctr++];
        }
        return $tmp;
    }

    /**
     * 过滤表情
     */
    function filterEmoji($str)
    {
        $str = preg_replace_callback(
            '/./u',
            function (array $match) {
                return strlen($match[0]) >= 4 ? '' : $match[0];
            },
            $str);

        return $str;
    }

    /**
     * 生成验证码并返回
     *
     * @param string $phone 需要的手机号
     */
    public function verifyCode($phone)
    {
        $code = rand(1000,9999);
        $redis = Yaf_Registry::get('redis');
        $redis->hset('code',$phone, json_encode($code),15*60);
        $message = "提醒您本次操作的验证码是：$code 有效期15分钟。您不告诉别人验证码，也不会被打死哦。目前还没有客服热线【Live Train】";
//        $sms = new Sms();//下发功能
//        $send = $sms->bindipSend($message);
//        if(!$send['code']){
//            $user['message'] = '验证码已下发，请注意查收';
//        }else{
//            $user['code'] = 400;
//            $user['message'] = '验证码下发失败';
//        }
//        return $user;
        return 1;
    }
}