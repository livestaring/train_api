<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-14
 * Time: 15:09
 */


Yaf_Loader::import(MODULES.'v001/controllers/Controller.php');
Yaf_Loader::import(MODULES.'v001/models/LoginM.php');
Yaf_Loader::import(EXTEND.'/qmessage/Messages.php');

class LoginController extends Controller
{
    /**
     * 验证码下发
     */
    public function codeAction()
    {
        if($_POST){
            $content = $_POST;
            $validate = new Validate([
                'phone' => 'require|number|length:11',
            ]);
            $validate->message([
                'phone.require' => '手机号不能为空',
                'phone.number' => '手机号只能是数字',
                'phone.length' => '手机号长度错误',
            ]);
            if ($validate->check($content)) {
                if($this->verifyCode($content['phone'])){
                    $code = 200;
                    $data['message'] = '验证码已下发,请注意查收';
                }else{
                    $code = 400;
                    $data['message'] = '验证码下发失败,请稍后重试';
                }
            }else{
                $code = 400;
                $data['message'] = $validate->getError();
            }
        }else{
            $code = 500;
            $data['message'] = '请求错误';
            $content = $_REQUEST;
        }
        $this->returnApi($data,$code,$content);
    }

    /**
     * 用户登录
     */
	public function signInAction()
    {
        if($_POST){
            $content = $_POST;
            $validate = new Validate([
                'phone' => 'require|number|length:11',
                'code' => 'require|number|length:4',
                'firm' => 'require|number|length:6|exist:firm,code',
            ]);
            $validate->message([
                'phone.require' => '手机号不能为空',
                'phone.number' => '手机号只能是数字',
                'phone.length' => '手机号长度错误',
                'phone.exist' => '手机号未注册',
                'code.require' => '验证码不能为空',
                'code.number' => '验证码只能是数字',
                'code.length' => '验证码长度错误',
                'firm.require' => '企业码不能为空',
                'firm.number' => '企业码只能是数字',
                'firm.length' => '企业码长度错误',
                'firm.exist' => '企业码不存在',
            ]);
            if ($validate->check($content)){
                $code = 200;
                $login = new LoginModel();
                $ip = $this->ip(1,true);
                $data['data'] = $login->signInAction($content,$ip);
                if(!empty($data['data'])){
                    $data['token'] = $this->tokenProduce($data['data']['phone'],$data);
                    $message = new Messages();
                    $message->account_import([(string)$data['data']['id'],$data['data']['nickname'],$data['data']['avatar']]);
                    $data['tim'] = $message->usrsig($data['data']['id']);
                    unset($data['data']['id']);
                }
            }else{
                $code = 400;
                $data['message'] = $validate->getError();
            }
            /**
             * 无法下发验证码。传到服务器后用这部分代码
             *
            $redis = Yaf_Registry::get('redis');
            $vCode = $redis->get('Code-'.$content['phone']);
            if ($validate->check($content) && $vCode == $content['code']){
                $redis->del('Code-'.$content['phone']);
                $code = 200;
                $login = new LoginModel();
                $ip = $this->ip(1,true);
                $data['data'] = $login->signInAction($content,$ip);
                if(!empty($data['data'])){
                    $data['token'] = $this->tokenProduce($data['data']['phone'],$data);
                    $message = new Messages();
                    $message->account_import([(string)$data['data']['id'],$data['data']['nickname'],$data['data']['avatar']]);
                    $data['tim'] = $message->usrsig($data['data']['id']);
                    unset($data['data']['id']);
                }
                unset($data['data']['id']);
            }elseif($vCode != $content['code']){
                $code = 400;
                $data['message'] = '验证码错误';
            }else{
                $code = 400;
                $data['message'] = $validate->getError();
            }
             */
        }else{
            $code = 500;
            $data['message'] = '请求错误';
            $content = $_REQUEST;
        }
        $this->returnApi($data,$code,$content);
	}

    /**
     * 退出登录
     */
	public function signOutAction()
    {
        if($_POST){
            $content = $_POST;
            $validate = new Validate([
                'token' => 'require',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
            ]);
            if ($validate->check($content)) {
                if($this->authentication($content['token'])){
                    $code = 200;
                    $redis = Yaf_Registry::get('redis');
                    $redis->del('User-'.$content['phone']);
                    $data['message'] = '成功退出登录';
                }else{
                    $code = 300;
                    $data['message'] = '登录超时、请重新登录';
                }
            }else{
                $code = 400;
                $data['message'] = $validate->getError();
            }
        }else{
            $code = 500;
            $data['message'] = '请求错误';
            $content = $_REQUEST;
        }
        $this->returnApi($data,$code,$content);
	}
}