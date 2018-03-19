<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-14
 * Time: 15:09
 */

Yaf_Loader::import(MODULES_PATH.'V007/controllers/Controller.php');
Yaf_Loader::import(MODULES_PATH.'V007/models/LoginM.php');
Yaf_Loader::import(EXTEND_PATH.'/qmessage/Messages.php');

class LoginController extends Controller
{
    /**
     * 验证码下发
     */
    public function codeAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'phone' => 'require|number|length:11',
            ]);
            $validate->message([
                'phone.require' => '手机号不能为空',
                'phone.number' => '手机号只能是数字',
                'phone.length' => '手机号长度错误',
            ]);
            if ($validate->check($content)) {
                $send = $this->verifyCode($content['phone']);
                if($send['code'] == 200){
                    $code = 200;
                    $data['message'] = $send['message'];
                }else{
                    $code = 400;
                    $data['message'] = $send['message'];
                }
            }else{
                $code = 400;
                $data['message'] = $validate->getError();
            }
        }else{
            $code = 500;
            $data['message'] = '请求错误';
            $content = $this->getRequest()->getParams();
        }
        $this->returnApi($data,$code,$content);
    }

    /**
     * 用户登录
     */
	public function signInAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'phone' => 'require|number|length:11',
                'code' => 'require|number|length:4',
                'firm' => 'require|alphaNum|length:6|exist:firm,code',
                'device' => 'alphaDash',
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
                'firm.alphaNum' => '企业码只能是字母和数字',
                'firm.length' => '企业码长度错误',
                'firm.exist' => '企业码不存在',
                'device.alphaDash' => '设备编码只能是字母、数字和下划线_及破折号-',
            ]);
            $redis = Yaf_Registry::get('redis');
            $vCode = json_decode($redis->hget('Code',$content['phone']),true);
            if ($validate->check($content) && $vCode['code'] == $content['code']){
                $login = new LoginModel();
                $ip = $this->ip(1,true);
                $data =  $login->signInAction($content,$ip);
                if($data['data']['status']){
                    $code = 200;
                    $redis->hdel('Code',$content['phone']);
                    $message = new Messages();
                    $message->account_import([(string)$data['data']['id'],$data['data']['nickname'],$data['data']['avatar']]);
                    $data['tim'] = $message->usrsig($data['data']['id']);
                    $data['device'] = $content['device'];
                    $data['token'] = $this->tokenProduce($data['data']['phone'],$data);
                    $data['udid'] = $data['data']['id'];
                    unset($data['data']['id']);
                    unset($data['device']);
                }elseif($data['code']){
                    $code = 400;
                    unset($data['code']);
                }else{
                    $code = 400;
                    $data['message'] = '账户已被禁用';
                }
            }elseif($vCode['code'] != $content['code']){
                $code = 400;
                $data['message'] = '验证码错误';
            }else{
                $code = 400;
                $data['message'] = $validate->getError();
            }
        }else{
            $code = 500;
            $data['message'] = '请求错误';
            $content = $this->getRequest()->getRequest();
        }
        $this->returnApi($data,$code,$content);
	}

    /**
     * 退出登录
     */
	public function signOutAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $code = 200;
                    $data['message'] = '成功退出登录';
                    $redis = Yaf_Registry::get('redis');
                    $redis->hdel('User',$content['phone']);
                }else{
                    $code = 300;
                    $data['message'] = '您的账户已在其他设备上登录';
                }
            }else{
                $code = 400;
                $data['message'] = $validate->getError();
            }
        }else{
            $code = 500;
            $data['message'] = '请求错误';
            $content = $this->getRequest()->getRequest();
        }
        $this->returnApi($data,$code,$content);
	}

    /**
     * 修改资料
     */
    public function editAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'nickname' => 'chsDash|min:1|max:16',
                'section' => 'chsAlphaNum|min:1|max:16',
                'duties' => 'chsAlphaNum|min:1|max:16',
                'sex' => 'number|between:0,3',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'nickname.chsDash' => '昵称只能是汉字、字母、数字和下划线_及破折号-',
                'nickname.min' => '昵称不能小于2个字符',
                'nickname.max' => '昵称不能大于16个字符',
                'section.chsAlphaNum' => '部门只能是汉字、字母和数字',
                'section.min' => '部门不能小于2个字符',
                'section.max' => '部门不能大于16个字符',
                'duties.chsAlphaNum' => '职务只能是汉字、字母和数字',
                'duties.min' => '职务不能小于2个字符',
                'duties.max' => '职务不能大于16个字符',
                'sex.number' => '性别错误',
                'sex.min' => '性别不在范围内',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $code = 200;
                    $login = new LoginModel();
                    $data = [];
                    if(!empty($content['nickname'])){
                        $data['nickname'] = $content['nickname'];
                    }
                    if(!empty($content['section'])){
                        $data['section'] = $content['section'];
                    }
                    if(!empty($content['duties'])){
                        $data['duties'] = $content['duties'];
                    }
                    if(!empty($content['sex'])){
                        $data['sex'] = $content['sex'];
                    }
                    if(!empty($content['path']) && !empty($content['file'])){
                        $path = $content['path'];
                        $file = $content['file'];
                    }else{
                        $path = 0;
                        $file = 0;
                    }
                    $data = $login->editAction($data,$user['id'],$path,$file);
                }else{
                    $code = 300;
                    $data['message'] = '您的账户已在其他设备上登录';
                }
            }else{
                $code = 400;
                $data['message'] = $validate->getError();
            }
        }else{
            $code = 500;
            $data['message'] = '请求错误';
            $content = $this->getRequest()->getRequest();
        }
        $this->returnApi($data,$code,$content);
    }

    /**
     * 充值记录
     */
    public function recordAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'page' => 'require|number|egt:1',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'page.require' => '页码不能为空',
                'page.number' => '页码类型错误',
                'page.egt' => '起始页过小',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $code = 200;
                    $login = new LoginModel();
                    $data = $login->recordAction($user['id'],$content['page']);
                }else{
                    $code = 300;
                    $data['message'] = '您的账户已在其他设备上登录';
                }
            }else{
                $code = 400;
                $data['message'] = $validate->getError();
            }
        }else{
            $code = 500;
            $data['message'] = '请求错误';
            $content = $this->getRequest()->getRequest();
        }
        $this->returnApi($data,$code,$content);
    }

    /**
     * 用户列表
     */
    public function listsAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'page' => 'require|number|egt:1',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'page.require' => '页码不能为空',
                'page.number' => '页码类型错误',
                'page.egt' => '起始页过小',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $code = 200;
                    $login = new LoginModel();
                    $data = $login->listsAction($user['fid'],$content['page']);
                }else{
                    $code = 300;
                    $data['message'] = '您的账户已在其他设备上登录';
                }
            }else{
                $code = 400;
                $data['message'] = $validate->getError();
            }
        }else{
            $code = 500;
            $data['message'] = '请求错误';
            $content = $this->getRequest()->getRequest();
        }
        $this->returnApi($data,$code,$content);
    }

    /**
     * 解除关系
     */
    public function removeAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'udid' => 'require|number|egt:1|exist:users_detail,id',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'udid.require' => '员工不能为空',
                'udid.number' => '员工类型错误',
                'udid.egt' => '员工错误',
                'udid.exist' => '员工不存在',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $code = 200;
                    $login = new LoginModel();
                    $data = $login->removeAction($user['firm'],$content['udid']);
                    if(!empty($data['phone'])){
                        $redis = Yaf_Registry::get('redis');
                        $redis->hdel('User',$content['phone']);
                        unset($data['phone']);
                    }
                }else{
                    $code = 300;
                    $data['message'] = '您的账户已在其他设备上登录';
                }
            }else{
                $code = 400;
                $data['message'] = $validate->getError();
            }
        }else{
            $code = 500;
            $data['message'] = '请求错误';
            $content = $this->getRequest()->getRequest();
        }
        $this->returnApi($data,$code,$content);
    }

    /**
     * 搜索用户
     */
    public function searchAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'keywords' => 'require|chsAlphaNum|max:16',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'keywords.require' => '搜索内容不能为空',
                'keywords.chsAlphaNum' => '搜索内容只能是汉字、字母和数字',
                'keywords.max' => '搜索内容不可超过16个字符',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $code = 200;
                    $login = new LoginModel();
                    $data = $login->searchAction($user['firm'],$content['keywords']);
                }else{
                    $code = 300;
                    $data['message'] = '您的账户已在其他设备上登录';
                }
            }else{
                $code = 400;
                $data['message'] = $validate->getError();
            }
        }else{
            $code = 500;
            $data['message'] = '请求错误';
            $content = $this->getRequest()->getRequest();
        }
        $this->returnApi($data,$code,$content);
    }
}