<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 17/12/18
 * Time: 10:11
 */

Yaf_Loader::import(MODULES_PATH.'V007/controllers/Controller.php');
Yaf_Loader::import(MODULES_PATH.'V007/models/MeetingM.php');

class MeetingController extends Controller
{
    /**
     * 开始培训
     */
    public function startAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'name' => 'require|chsSymbol|min:2|max:16',
                'password' => 'number|length:6|between:100000,999999',
                'number' => 'number|egt:0',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'name.require' => '课程名称不能为空',
                'name.chsSymbol' => '课程名称只允许汉字、字母、数字和全角标点符号',
                'name.min' => '课程名称不能小于2个字符',
                'name.max' => '课程名称不能超过16个字符',
                'password.number' => '密码只能是数字',
                'password.length' => '密码长度只能为6位',
                'password.between' => '密码范围只能在100000~999999之间',
                'number.number' => '人数只能是数字',
                'number.length' => '人数不正确',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $meeting = new MeetingModel();
                    $data = $meeting->startAction($content,$user);
                    $send = $meeting->sendSmsAction(['mid'=>$data['mid'],'content'=>$data['content']]);
                    $this->bindipSend($send['push']);
                    $redis = Yaf_Registry::get('redis');
                    $redis->hset('Meeting',$data['channel'], json_encode($data));
                    $code = 200;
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
     * 进入培训
     */
    public function enterAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'mid' => 'require|number|egt:1|exist:meeting,id',
                'status' => 'require|number|between:1,2',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'mid.require' => '培训不能为空',
                'mid.number' => '培训类型错误',
                'mid.egt' => '培训错误',
                'mid.exist' => '培训不存在',
                'status.require' => '房间操作类型不能为空',
                'status.number' => '房间操作类型错误',
                'status.between' => '房间操作类型不在范围内',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $meeting = new MeetingModel();
                    $data = $meeting->enterAction($content,$user);
                    $users = $meeting->onlineAction($content,$user['firm']);
                    $data['users'] = $users['lists'];
                    if(!empty($data['channel'])){
                        $redis = Yaf_Registry::get('redis');
                        $meeting = json_decode($redis->hget('Meeting',$data['channel']),true);
                        $data['name'] =$meeting['name'];
                    }
                    $code = 200;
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
     * 关闭培训
     */
    public function endAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'mid' => 'require|number|egt:1|exist:meeting,id',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'mid.require' => '培训不能为空',
                'mid.number' => '培训类型错误',
                'mid.egt' => '培训错误',
                'mid.exist' => '培训不存在',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $meeting = new MeetingModel();
                    $data = $meeting->endAction($content,$user['id']);
                    $redis = Yaf_Registry::get('redis');
                    $redis->hdel('Meeting',$data['channel']);
                    unset($data['channel']);
                    $code = 200;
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
     * 在线列表
     */
    public function onlineAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'keywords' => 'chsAlphaNum|max:16',
                'mid' => 'require|number|egt:1|exist:meeting,id',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'keywords.chsAlphaNum' => '搜索内容只能是汉字、字母和数字',
                'keywords.max' => '搜索内容不可超过16个字符',
                'mid.require' => '培训不能为空',
                'mid.number' => '培训类型错误',
                'mid.egt' => '培训错误',
                'mid.exist' => '培训不存在',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $meeting = new MeetingModel();
                    $data = $meeting->onlineAction($content,$user['firm']);
                    $code = 200;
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
     * 上麦下麦
     */
    public function mikeAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'mid' => 'require|number|egt:1|exist:meeting,id',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'mid.require' => '培训不能为空',
                'mid.number' => '培训类型错误',
                'mid.egt' => '培训错误',
                'mid.exist' => '培训不存在',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $meeting = new MeetingModel();
                    $data = $meeting->mikeAction($content['mid'],$user);
                    if(empty($data['code'])){
                        $code = 200;
                    }else{
                        unset($data['code']);
                        $code = 400;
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
     * 混流
     */
    public function streamAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'mid' => 'require|number|egt:1|exist:meeting,id',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'mid.require' => '培训不能为空',
                'mid.number' => '培训类型错误',
                'mid.egt' => '培训错误',
                'mid.exist' => '培训不存在',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $meeting = new MeetingModel();
                    $data = $meeting->streamAction($content['mid'],$user);
                    if(empty($data['code'])){
                        $code = 200;
                    }else{
                        $code = 400;
                        unset($data['code']);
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
     * 会议列表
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
                    $meeting = new MeetingModel();
                    $page = $content['page'];
                    $data = $meeting->listsAction($user['firm'],$page);
                    $code = 200;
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
     * 观看回放
     */
    public function videoAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'mid' => 'require|number|egt:1|exist:meeting,id',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'mid.require' => '培训不能为空',
                'mid.number' => '培训类型错误',
                'mid.egt' => '培训错误',
                'mid.exist' => '培训不存在',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $meeting = new MeetingModel();
                    $data = $meeting->videoAction($content['mid'],$user['firm']);
                    $code = 200;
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
     * 删除会议
     */
    public function delAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'mid' => 'require|number|egt:1|exist:meeting,id',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'mid.require' => '培训不能为空',
                'mid.number' => '培训类型错误',
                'mid.egt' => '培训错误',
                'mid.exist' => '培训不存在',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $meeting = new MeetingModel();
                    $mid = $content['mid'];
                    $data = $meeting->delAction($user,$mid);
                    if(empty($data['code'])){
                        $code = 200;
                    }else{
                        $code = 400;
                        unset($data['code']);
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
     * 选择推流
     */
    public function radioAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'mid' => 'require|number|egt:1|exist:meeting,id',
                'udid' => 'require|number|egt:1|exist:users_detail,id',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'mid.require' => '培训不能为空',
                'mid.number' => '培训类型错误',
                'mid.egt' => '培训错误',
                'mid.exist' => '培训不存在',
                'udid.require' => '员工不能为空',
                'udid.number' => '员工类型错误',
                'udid.egt' => '员工错误',
                'udid.exist' => '员工不存在',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $meeting = new MeetingModel();
                    $data = $meeting->radioAction($content);
                    if(empty($data['code'])){
                        $code = 200;
                    }else{
                        $code = 400;
                        unset($data['code']);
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
     * 进入麦序
     */
    public function requestAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'mid' => 'require|number|egt:1|exist:meeting,id',
                'udid' => 'require|number|egt:1|exist:users_detail,id',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'mid.require' => '培训不能为空',
                'mid.number' => '培训类型错误',
                'mid.egt' => '培训错误',
                'mid.exist' => '培训不存在',
                'udid.require' => '员工不能为空',
                'udid.number' => '员工类型错误',
                'udid.egt' => '员工错误',
                'udid.exist' => '员工不存在',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $meeting = new MeetingModel();
                    $data = $meeting->requestAction($content,$user);
                    $code = 200;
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