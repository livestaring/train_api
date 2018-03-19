<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 17/11/6
 * Time: 10:42
 */

Yaf_Loader::import(MODULES_PATH.'V007/controllers/Controller.php');
Yaf_Loader::import(MODULES_PATH.'V007/models/PriorM.php');

class PriorController extends Controller
{
    /**
     * 我的预播
     */
    public function myAction()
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
                    $prior = new PriorModel();
                    $data = $prior->myAction($user,$content['page']);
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
     * 我的发布
     */
    public function issueAction()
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
                    $prior = new PriorModel();
                    $data = $prior->issueAction($user,$content['page']);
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
     * 待培训的
     */
    public function waitAction()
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
                    $prior = new PriorModel();
                    $data = $prior->waitAction($user,$content['page']);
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
     * 已培训的
     */
    public function endAction()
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
                    $prior = new PriorModel();
                    $data = $prior->endAction($user,$content['page']);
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
     * 添加课程
     */
    public function addAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'gid' => 'require|number|egt:1|exist:group,id',
                'name' => 'require|chsSymbol|min:2|max:16',
                'date' => 'require|date|after:-1day',
                'start_time' => 'require|dateFormat:H:i:s',
                'end_time' => 'require|dateFormat:H:i:s',
                'password' => 'number|length:6|between:100000,999999',
                'section' => 'chsAlpha|max:16',
                'number' => 'require|number|between:1,2048',
                'volume' => 'require|number|between:0,1',
                'introduction' => 'max:255',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'gid.require' => '分组ID不能为空',
                'gid.number' => '分组ID只能是数字',
                'gid.egt' => '分组ID错误',
                'gid.exist' => '分组ID不存在',
                'name.require' => '课程名称不能为空',
                'name.chsSymbol' => '课程名称只允许汉字、字母、数字和全角标点符号',
                'name.min' => '课程名称不能小于2个字符',
                'name.max' => '课程名称不能超过16个字符',
                'date.require' => '课程日期不能为空',
                'date.date' => '课程日期格式不正确',
                'date.after' => '课程日期不能晚于今日',
                'start_time.require' => '开始时间不能为空',
                'start_time.dateFormat' => '开始时间格式不正确',
                'end_time.require' => '结束时间不能为空',
                'end_time.dateFormat' => '结束时间格式不正确',
                'password.number' => '密码只能是数字',
                'password.length' => '密码长度只能为6位',
                'password.between' => '密码不在范围内',
                'section.chsAlpha' => '自填部门只允许汉字、字母',
                'section.max' => '自填部门不能超过16个字符',
                'number.require' => '培训人数不能为空',
                'number.number' => '培训人数类型错误',
                'number.between' => '培训人数不在范围内',
                'volume.require' => '考卷类型不能为空',
                'volume.number' => '考卷类型错误',
                'volume.between' => '考卷类型错误不在范围内',
                'introduction.max' => '培训内容不能超过255个字符',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $prior = new PriorModel();
                    $data = $prior->addAction($content,$user);
                    if(!empty($data['content'])){
                        $push['llid'] = $data['llid'];
                        $push['content'] = $data['content'];
                        $send = $prior->sendSmsAction($push);
                        $this->bindipSend($send['push']);
                        unset($data['content']);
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
     * 修改课程
     */
    public function editAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'llid' => 'require|number|egt:1|exist:live_list,id',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'llid.require' => '课程不能为空',
                'llid.number' => '课程类型错误',
                'llid.egt' => '课程错误',
                'llid.exist' => '课程不存在',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $prior = new PriorModel();
                    $data = $prior->editAction($content['llid'],$user);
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
     * 修改提交
     */
    public function editPostAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'llid' => 'require|number|egt:1|exist:live_list,id',
                'gid' => 'require|number|egt:1|exist:group,id',
                'name' => 'require|chsSymbol|min:2|max:16',
                'date' => 'require|date|after:-1day',
                'start_time' => 'require|dateFormat:H:i:s',
                'end_time' => 'require|dateFormat:H:i:s',
                'section' => 'chsAlpha|max:16',
                'number' => 'require|number|between:1,2048',
                'volume' => 'require|number|between:0,1',
                'introduction' => 'max:255',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'llid.require' => '课程不能为空',
                'llid.number' => '课程类型错误',
                'llid.egt' => '课程错误',
                'llid.exist' => '课程不存在',
                'gid.require' => '分组ID不能为空',
                'gid.number' => '分组ID只能是数字',
                'gid.egt' => '分组ID错误',
                'gid.exist' => '分组ID不存在',
                'name.require' => '课程名称不能为空',
                'name.chsSymbol' => '课程名称只允许汉字、字母、数字和全角标点符号',
                'name.min' => '课程名称不能小于2个字符',
                'name.max' => '课程名称不能超过16个字符',
                'date.require' => '课程日期不能为空',
                'date.date' => '课程日期格式不正确',
                'date.after' => '课程日期不能晚于今日',
                'start_time.require' => '开始时间不能为空',
                'start_time.dateFormat' => '开始时间格式不正确',
                'end_time.require' => '结束时间不能为空',
                'end_time.dateFormat' => '结束时间格式不正确',
                'section.chsAlpha' => '自填部门只允许汉字、字母',
                'section.max' => '自填部门不能超过16个字符',
                'number.require' => '培训人数不能为空',
                'number.number' => '培训人数类型错误',
                'number.between' => '培训人数不在范围内',
                'volume.require' => '考卷类型不能为空',
                'volume.number' => '考卷类型错误',
                'volume.between' => '考卷类型错误不在范围内',
                'introduction.max' => '培训内容不能超过255个字符',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $prior = new PriorModel();
                    $data = $prior->editPostAction($content,$user);
                    if(!empty($data['content'])){
                        $push['llid'] = $content['llid'];
                        $push['content'] = $data['content'];
                        $send = $prior->sendSmsAction($push);
                        $this->bindipSend($send['push']);
                        unset($data['content']);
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
     * 删除预播
     */
    public function delAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'llid' => 'require|number|egt:1|exist:live_list,id',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'llid.require' => '课程不能为空',
                'llid.number' => '课程类型错误',
                'llid.egt' => '课程错误',
                'llid.exist' => '课程不存在',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $prior = new PriorModel();
                    $llid = $content['llid'];
                    $data = $prior->delAction($user,$llid);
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
     * 报名预播
     */
    public function enrollAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'llid' => 'require|number|egt:1|exist:live_list,id',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'llid.require' => '课程不能为空',
                'llid.number' => '课程类型错误',
                'llid.egt' => '课程错误',
                'llid.exist' => '课程不存在',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $prior = new PriorModel();
                    $data = $prior->enrollAction($content,$user);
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
     * 添加手机号
     */
    public function addPhoneAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'phone' => 'require|number|length:11|between:13000000000,19999999999',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'phone.require' => '手机号不能为空',
                'phone.number' => '手机号只能是数字',
                'phone.length' => '手机号长度错误',
                'phone.between' => '手机号不在正常范围内',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $prior = new PriorModel();
                    $data = $prior->addPhoneAction($user,$content['phone']);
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
     * 我的列表
     */
    public function phoneListsAction()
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
                    $prior = new PriorModel();
                    $data = $prior->phoneListsAction($user);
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
     * 选择推送人
     */
    public function editPeopleAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'llid' => 'require|number|egt:1|exist:live_list,id',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'llid.require' => '课程不能为空',
                'llid.number' => '课程类型错误',
                'llid.egt' => '课程错误',
                'llid.exist' => '课程不存在',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $prior = new PriorModel();
                    $data = $prior->editPeopleAction($content);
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
     * 短信发送
     */
    public function sendSmsAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'llid' => 'require|number|egt:1|exist:live_list,id',
                'content' => 'require|chsSymbol|min:2|max:64',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'llid.require' => '课程不能为空',
                'llid.number' => '课程类型错误',
                'llid.egt' => '课程错误',
                'llid.exist' => '课程不存在',
                'content.require' => '短信内容不能为空',
                'content.chsSymbol' => '短信内容只允许汉字、字母、数字和全角标点符号',
                'content.min' => '短信内容不能小于2个字符',
                'content.max' => '短信内容不能超过64个字符',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $prior = new PriorModel();
                    $data = $prior->sendSmsAction($content);
                    $this->bindipSend($data['push']);
                    unset($data['push']);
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