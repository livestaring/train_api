<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-22
 * Time: 11:38
 */

Yaf_Loader::import(MODULES_PATH.'V003/controllers/Controller.php');
Yaf_Loader::import(MODULES_PATH.'V003/models/SocietyM.php');
Yaf_Loader::import(MODULES_PATH.'V003/models/QuestionM.php');


class SocietyController extends Controller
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
                    $society = new SocietyModel();
                    $society = $society->societyListsAction($user['firm'],1,3);
                    $data['society'] = $society['lists'];
                    $question = new QuestionModel();
                    $question = $question->excellentAction($user['firm'],5);
                    $data['question'] = $question['top'];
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
     * 帖子列表
     */
    public function societyListsAction()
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
                    $society = new SocietyModel();
                    $data = $society->societyListsAction($user['firm'],$content['page']);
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
     * 帖子列表
     */
    public function detailedAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'sid' => 'require|number|egt:1|exist:society,id',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'sid.require' => '帖子ID不能为空',
                'sid.number' => '帖子ID类型错误',
                'sid.egt' => '帖子ID不在范围内',
                'sid.exist' => '帖子不存在',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $society = new SocietyModel();
                    $data = $society->detailedAction($user['firm'],$content['sid']);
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
     * 评论列表
     */
    public function commentListsAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'sid' => 'require|number|egt:1',
                'page' => 'require|number|egt:1',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'sid.require' => '帖子ID不能为空',
                'sid.number' => '帖子ID类型错误',
                'sid.egt' => '帖子ID不在范围内',
                'page.require' => '页码不能为空',
                'page.number' => '页码类型错误',
                'page.egt' => '起始页过小',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $society = new SocietyModel();
                    $data = $society->commentListsAction($user['firm'],$content);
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
     * 发布帖子
     */
    public function addPostAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $content['title'] = $this->filterEmoji($content['title']);
            $content['content'] = $this->filterEmoji($content['content']);
            $validate = new Validate([
                'token' => 'require',
                'title' => 'require|chsSymbol|min:2|max:32',
                'content' => 'require|chsSymbol|min:2|max:512',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'title.require' => '标题不能为空',
                'title.chsSymbol' => '标题只允许汉字、字母、数字和全角标点符号',
                'title.min' => '标题不能小于2个字符',
                'title.max' => '标题不能大于32个字符',
                'content.require' => '内容不能为空',
                'content.chsSymbol' => '内容只允许汉字、字母、数字和全角标点符号',
                'content.min' => '内容不能小于2个字符',
                'content.max' => '内容不能大于512个字符',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $society = new SocietyModel();
                    $data = $society->addPostAction($user,$content);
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
     * 评论帖子
     */
    public function commentPostAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $content['content'] = $this->filterEmoji($content['content']);
            $validate = new Validate([
                'token' => 'require',
                'sid' => 'require|number|egt:1',
                'content' => 'require|chsSymbol|min:2|max:512',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'sid.require' => '帖子ID不能为空',
                'sid.number' => '帖子ID只能是数字',
                'sid.egt' => '帖子ID不在范围内',
                'content.require' => '内容不能为空',
                'content.chsSymbol' => '内容只允许汉字、字母、数字和全角标点符号',
                'content.min' => '内容不能小于2个字符',
                'content.max' => '内容不能大于512个字符',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $society = new SocietyModel();
                    $data = $society->commentPostAction($user,$content);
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
     * 需求列表
     */
    public function demandListsAction()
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
                    $society = new SocietyModel();
                    $data = $society->demandListsAction($user['firm'],$content['page']);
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
     * 需求发布
     */
    public function demandAddAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $content['content'] = $this->filterEmoji($content['content']);
            $validate = new Validate([
                'token' => 'require',
                'content' => 'require|chsSymbol|min:2|max:512',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'content.require' => '内容不能为空',
                'content.chsSymbol' => '内容只允许汉字、字母、数字和全角标点符号',
                'content.min' => '内容不能小于2个字符',
                'content.max' => '内容不能大于512个字符',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $society = new SocietyModel();
                    $data = $society->demandAddAction($user,$content);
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