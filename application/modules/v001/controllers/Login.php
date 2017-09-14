<?php

Yaf_Loader::import(APP_PATH.'/application/modules/v001/controllers/Controller.php');
Yaf_Loader::import(APP_PATH.'/application/modules/v001/models/LoginM.php');

class LoginController extends Controller
{
    public function getVerifyCode()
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
                $code = 200;
                $types['data'] = $this->verifyCode($content);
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

    public function registAction()
    {
        if($_REQUEST){
            $content = $_REQUEST;
            $validate = new Validate([
                'phone' => 'require|number|length:11|unique:user_detail,phone',
                'code' => 'require|number|length:4',
                'firm' => 'require|number|length:6|unique:firm,code,code,code',
            ]);
            $validate->message([
                'phone.require' => '手机号不能为空',
                'phone.number' => '手机号只能是数字',
                'phone.length' => '手机号长度错误',
                'phone.unique' => '手机号已存在',
                'code.require' => '验证码不能为空',
                'code.number' => '验证码只能是数字',
                'code.length' => '验证码长度错误',
                'firm.require' => '企业码不能为空',
                'firm.number' => '企业码只能是数字',
                'firm.length' => '企业码长度错误',
                'firm.unique' => '企业码不存在',
            ]);
            if ($validate->check($content)) {
                $code = 200;
                $login = new LoginModel();
                $types['data'] = $login->registAction($content);
            }else{
                $code = 400;
                $types['message'] = $validate->getError();
            }
            var_dump(Db::name('firm')->getLastSql());
        }else{
            $code = 500;
            $types['message'] = '请求错误';
            $content = $_REQUEST;
        }
        $this->returnApi($types,$code,$content);
    }

	public function signInAction()
    {
        if($_POST){
            $content = $_POST;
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
        if($_POST){
            $content = $_POST;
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