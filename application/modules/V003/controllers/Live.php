<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-15
 * Time: 15:09
 */

Yaf_Loader::import(MODULES_PATH.'V003/controllers/Controller.php');
Yaf_Loader::import(MODULES_PATH.'V003/models/LiveM.php');

class LiveController extends Controller
{
    /**
     * 首页列表
     */
    public function homeAction()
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
                    $live = new LiveModel();
                    $priors = $live->priorListsAction($user,1,3);
                    $data['prior'] = $priors['lists'];
                    $lives = $live->liveListsAction($user,1,3);
                    $data['live'] = $lives['lists'];
                    $backs = $live->backListsAction($user,1,3);
                    $data['back'] = $backs['lists'];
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
     * 我的预播
     */
    public function myPriorAction()
    {
        if($_POST){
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
                    $live = new LiveModel();
                    $page = $content['page'];
                    $data = $live->myPriorAction($user,$page);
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
     * 删除预播
     */
    public function delPriorAction()
    {
        if($_POST){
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
                    $live = new LiveModel();
                    $llid = $content['llid'];
                    $data = $live->delPriorAction($user,$llid);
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
     * 预播列表
     */
    public function priorListsAction()
    {
        if($_POST){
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
                    $live = new LiveModel();
                    $page = $content['page'];
                    $data = $live->priorListsAction($user,$page);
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
     * 直播列表
     */
    public function liveListsAction()
    {
        if($_POST){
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
                    $live = new LiveModel();
                    $page = $content['page'];
                    $data = $live->liveListsAction($user,$page);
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
     * 回放列表
     */
    public function backListsAction()
    {
        if($_POST){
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
                    $live = new LiveModel();
                    $page = $content['page'];
                    $data = $live->backListsAction($user,$page);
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
     * 课程信息
     */
    public function detailedAction()
    {
        if($_POST){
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
                    $live = new LiveModel();
                    $data = $live->detailedAction($content['llid'],$user['id']);
                    if($data['udid'] == $user['id']){
                        $data['author'] = 1;
                    }else{
                        $data['author'] = 0;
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
     * 添加课程
     */
    public function addAction()
    {
        if($_POST){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'name' => 'require|chsSymbol|min:2|max:16',
                'date' => 'require|date',
                'start_time' => 'require|dateFormat:H:i:s',
                'end_time' => 'require|dateFormat:H:i:s',
                'password' => 'number|length:6|between:100000,999999',
                'section' => 'require|chsAlphaNum',
                'number' => 'require|number|between:1,2048',
                'volume' => 'require|number|between:0,1',
                'introduction' => 'max:255',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'name.require' => '课程名称不能为空',
                'name.chsSymbol' => '课程名称只允许汉字、字母、数字和全角标点符号',
                'name.min' => '课程名称不能小于2个字符',
                'name.max' => '课程名称不能超过16个字符',
                'date.require' => '课程日期不能为空',
                'date.date' => '课程日期格式不正确',
                'start_time.require' => '开始时间不能为空',
                'start_time.dateFormat' => '开始时间格式不正确',
                'end_time.require' => '结束时间不能为空',
                'end_time.dateFormat' => '结束时间格式不正确',
                'password.number' => '密码只能是数字',
                'password.length' => '密码长度只能为6位',
                'password.between' => '密码不在范围内',
                'section.require' => '培训部门不能为空',
                'section.chsAlphaNum' => '培训部门只能是汉字、字母和数字',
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
                    $live = new LiveModel();
                    $data = $live->addAction($content,$user);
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
     * 修改课程
     */
    public function editAction()
    {
        if($_POST){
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
                    $live = new LiveModel();
                    $data = $live->editAction($content['llid'],$user);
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
     * 修改提交
     */
    public function editPostAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'llid' => 'require|number|egt:1|exist:live_list,id',
                'name' => 'require|chsSymbol|min:2|max:16',
                'date' => 'require|date',
                'start_time' => 'require|dateFormat:H:i:s',
                'end_time' => 'require|dateFormat:H:i:s',
                'section' => 'require|chsAlphaNum',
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
                'name.require' => '课程名称不能为空',
                'name.chsSymbol' => '课程名称只允许汉字、字母、数字和全角标点符号',
                'name.min' => '课程名称不能小于2个字符',
                'name.max' => '课程名称不能超过16个字符',
                'date.require' => '课程日期不能为空',
                'date.date' => '课程日期格式不正确',
                'start_time.require' => '开始时间不能为空',
                'start_time.dateFormat' => '开始时间格式不正确',
                'end_time.require' => '结束时间不能为空',
                'end_time.dateFormat' => '结束时间格式不正确',
                'section.require' => '培训部门不能为空',
                'section.chsAlphaNum' => '培训部门只能是汉字、字母和数字',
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
                    $live = new LiveModel();
                    $data = $live->editPostAction($content,$user['id']);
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
     * 开始直播
     */
    public function launchAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'llid' => 'require|number|egt:1|exist:live_list,id',
                'status' => 'require|number|between:1,2',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'llid.require' => '课程不能为空',
                'llid.number' => '课程类型错误',
                'llid.egt' => '课程错误',
                'llid.exist' => '课程不存在',
                'status.require' => '房间操作类型不能为空',
                'status.number' => '房间操作类型错误',
                'status.between' => '房间操作类型不在范围内',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $live = new LiveModel();
                    $data = $live->launchAction($content,$user);
                    $redis = Yaf_Registry::get('redis');
                    if($content['status'] == 1){
                        $redis->set('Live-'.$data['channel'], json_encode($data),12*60*60);
                    }else{
                        $redis->del('Live-'.$data['channel']);
                        unset($data['channel']);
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
     * 进入直播
     */
    public function enterAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'llid' => 'require|number|egt:1|exist:live_list,id',
                'status' => 'require|number|between:1,2',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'llid.require' => '课程不能为空',
                'llid.number' => '课程类型错误',
                'llid.egt' => '课程错误',
                'llid.exist' => '课程不存在',
                'status.require' => '房间操作类型不能为空',
                'status.number' => '房间操作类型错误',
                'status.between' => '房间操作类型不在范围内',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $live = new LiveModel();
                    $data = $live->enterAction($content,$user['firm']);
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
                'llid' => 'require|number|egt:1|exist:live_list,id',
                'page' => 'require|number|egt:1',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'llid.require' => '课程不能为空',
                'llid.number' => '课程类型错误',
                'llid.egt' => '课程错误',
                'llid.exist' => '课程不存在',
                'page.require' => '页码不能为空',
                'page.number' => '页码类型错误',
                'page.egt' => '起始页过小',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $live = new LiveModel();
                    $data = $live->onlineAction($content,$user['firm']);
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
                    $live = new LiveModel();
                    $data = $live->enrollAction($content,$user);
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
     * 直播结束
     */
    public function endAction()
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
                    $live = new LiveModel();
                    $data = $live->endAction($content['llid'],$user['firm']);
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
     * 观看回放
     */
    public function videoAction()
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
                    $live = new LiveModel();
                    $data = $live->videoAction($content['llid'],$user['firm']);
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
     * 视频评分
     */
    public function scoreAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'llid' => 'require|number|egt:1|exist:live_list,id',
                'score'=>'require|number|between:1,100',
                'assess'=>'chsSymbol|max:128',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'llid.require' => '课程不能为空',
                'llid.number' => '课程类型错误',
                'llid.egt' => '课程错误',
                'llid.exist' => '课程不存在',
                'score.require' => '分值不能为空',
                'score.number' => '分值类型错误',
                'score.between' => '分值只能在 1 - 100 之间',
                'assess.chsSymbol' => '评价内容只允许汉字、字母、数字和全角标点符号',
                'assess.max' => '评价内容不能超过128个字符',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $live = new LiveModel();
                    $data = $live->scoreAction($content,$user);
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