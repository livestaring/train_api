<?php

Yaf_Loader::import(APP_PATH.'/application/modules/v001/controllers/Controller.php');
Yaf_Loader::import(APP_PATH.'/application/modules/v001/models/LoginM.php');
Yaf_Loader::import(APP_PATH.'/application/library/Db.php');

class LoginController extends Controller
{

    public function registAction()
    {

        $redis = Yaf_Registry::get('redis');
//        $abc = $this->tokenProduce('13800138002','abcdefg');
//        var_dump($abc);

//        $def = $redis->hget('token','13800138001');
//        var_dump($def);
//        if($_POST){
//            $code = 200;
//            $types['message'] = 'post请求';
//            $content = $_POST;
//        }else{
//            $code = 500;
//            $types['message'] = '请求错误';
//            $content = $_REQUEST;
//        }
//        $this->returnApi($types,$code,$content);

    }

	public function signInAction()
    {
        if($_REQUEST){
            $content = $_REQUEST;
            $validate = new Validate([
                'phone' => 'require|number|length:11',
                'code' => 'require|number|length:6',
            ]);
            $validate->message([
                'phone.require' => '手机号不能为空',
                'phone.number' => '手机号只能是数字',
                'phone.length' => '手机号长度错误',
                'code.require' => '验证码不能为空',
                'code.number' => '验证码只能是数字',
                'code.length' => '验证码长度错误',
            ]);
            if ($validate->check($content)) {
                $code = 200;
                $login = new LoginModel();
                $types['data'] = $login->signInAction($content);
                if(!empty($types['data'])){
                    $types['token'] = $this->tokenProduce($types['data']['phone'],$types);
                }
            }else{
                $code = 400;
                $types['message'] = $validate->getError();
            }
        }else{
            $code = 500;
            $types['message'] = '请求错误';
            $content = $_REQUEST;
        }
        $this->returnApi($types,$code,$content);
	}

	public function signOutAction()
    {
        if($_REQUEST){
            $content = $_REQUEST;
            $validate = new Validate([
                'phone' => 'require|number|length:11',
                'code' => 'require|number|length:6',
            ]);
            $validate->message([
                'phone.require' => '手机号不能为空',
                'phone.number' => '手机号只能是数字',
                'phone.length' => '手机号长度错误',
                'code.require' => '验证码不能为空',
                'code.number' => '验证码只能是数字',
                'code.length' => '验证码长度错误',
            ]);
            if ($validate->check($content)) {
                if($this->authentication($content['token'])){
                    $code = 200;
                    $login = new LoginModel();
                    $types['data'] = $login->signOutAction($content);
                }else{
                    $code = 300;
                    $types['message'] = '登录超时、请重新登录!';
                }
            }else{
                $code = 400;
                $types['message'] = $validate->getError();
            }
        }else{
            $code = 500;
            $types['message'] = '请求错误';
            $content = $_REQUEST;
        }
        $this->returnApi($types,$code,$content);
	}
}