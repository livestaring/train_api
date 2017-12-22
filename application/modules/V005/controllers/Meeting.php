<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 17/12/18
 * Time: 10:11
 */

Yaf_Loader::import(MODULES_PATH.'V005/controllers/Controller.php');
Yaf_Loader::import(MODULES_PATH.'V005/models/MeetingM.php');

class MeetingController extends Controller
{
    /**
     * 开始会议
     */
    public function startAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'password' => 'number|length:6|between:100000,999999',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'password.number' => '密码只能是数字',
                'password.length' => '密码长度只能为6位',
                'password.between' => '密码不在范围内',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $meeting = new MeetingModel();
                    $data = $meeting->startAction($content,$user);
                    $send = $meeting->sendSmsAction(['mid'=>$data['mid'],'content'=>$data['content']]);
                    if($this->bindipSend($send['push'])){
                        $data['content'] = '短信已下发';
                    }
                    $redis = Yaf_Registry::get('redis');
                    $redis->set('Meeting-'.$data['channel'], json_encode($data),12*60*60);
                    $code = 200;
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
            $content = $this->getRequest()->getRequest();
        }
        $this->returnApi($data,$code,$content);
    }

    /**
     * 进入会议
     */
    public function enterAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'mid' => 'require|number|egt:1|exist:meeting,id',
                'password' => 'number|length:6|between:100000,999999',
                'status' => 'require|number|between:1,2',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'mid.require' => '会议不能为空',
                'mid.number' => '会议类型错误',
                'mid.egt' => '会议错误',
                'mid.exist' => '会议不存在',
                'password.number' => '密码只能是数字',
                'password.length' => '密码长度只能为6位',
                'password.between' => '密码不在范围内',
                'status.require' => '房间操作类型不能为空',
                'status.number' => '房间操作类型错误',
                'status.between' => '房间操作类型不在范围内',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $meeting = new MeetingModel();
                    $data = $meeting->enterAction($content,$user['firm']);
                    if(!empty($data['channel'])){
                        $redis = Yaf_Registry::get('redis');
                        $meeting = json_decode($redis->get('Meeting-'.$data['channel']),true);
                        $data['name'] =$meeting['name'];
                    }
                    $code = 200;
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
            $content = $this->getRequest()->getRequest();
        }
        $this->returnApi($data,$code,$content);
    }

    /**
     * 关闭会议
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
                'mid.require' => '会议不能为空',
                'mid.number' => '会议类型错误',
                'mid.egt' => '会议错误',
                'mid.exist' => '会议不存在',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $meeting = new MeetingModel();
                    $data = $meeting->endAction($content,$user);
                    $redis = Yaf_Registry::get('redis');
                    $redis->del('Meeting-'.$data['channel']);
                    unset($data['channel']);
                    $code = 200;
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
                'mid' => 'require|number|egt:1|exist:meeting,id',
                'page' => 'require|number|egt:1',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'mid.require' => '会议不能为空',
                'mid.number' => '会议类型错误',
                'mid.egt' => '会议错误',
                'mid.exist' => '会议不存在',
                'page.require' => '页码不能为空',
                'page.number' => '页码类型错误',
                'page.egt' => '起始页过小',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $meeting = new MeetingModel();
                    $data = $meeting->onlineAction($content,$user['firm']);
                    $code = 200;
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
                'mid.require' => '会议不能为空',
                'mid.number' => '会议类型错误',
                'mid.egt' => '会议错误',
                'mid.exist' => '会议不存在',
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
                    $data['message'] = '登录超时、请重新登录';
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
                'mid.require' => '会议不能为空',
                'mid.number' => '会议类型错误',
                'mid.egt' => '会议错误',
                'mid.exist' => '会议不存在',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $meeting = new MeetingModel();
                    $data = $meeting->streamAction($content['mid'],$user);
                    $code = 200;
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
            $content = $this->getRequest()->getRequest();
        }
        $this->returnApi($data,$code,$content);
    }
}