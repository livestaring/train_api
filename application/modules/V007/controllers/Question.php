<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-18
 * Time: 17:31
 */

Yaf_Loader::import(MODULES_PATH.'V007/controllers/Controller.php');
Yaf_Loader::import(MODULES_PATH.'V007/models/QuestionM.php');

class QuestionController extends Controller
{
    /**
     * 提交题目
     */
    public function addPostAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'llid' => 'require|number|egt:1|exist:live_list,id',
                'result' => 'require',
                'type' => 'require|number|between:1,2',
                'topic' => 'require|chsSymbol|min:4|max:64',
                'option_a' => 'require|chsSymbol|min:2|max:32',
                'option_b' => 'require|chsSymbol|min:2|max:32',
                'option_c' => 'require|chsSymbol|min:2|max:32',
                'option_d' => 'require|chsSymbol|min:2|max:32',
                'correct' => 'require',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'llid.require' => '课程不能为空',
                'llid.number' => '课程类型错误',
                'llid.egt' => '课程错误',
                'llid.exist' => '课程不存在',
                'result.require' => '题目不能为空',
                'type.require' => '题目类型不可为空',
                'type.number' => '题目类型只能为数字',
                'type.between' => '题目类型不在范围内',
                'topic.require' => '题目内容不可为空',
                'topic.chsAlphaNum' => '题目只允许汉字、字母、数字和全角标点符号',
                'topic.min' => '题目内容最小长度为4个字符',
                'topic.max' => '题目内容最大长度为64个字符',
                'option_a.require' => 'A选项内容不可为空',
                'option_a.chsSymbol' => 'A选项只允许汉字、字母、数字和全角标点符号',
                'option_a.min' => 'A选项内容最小长度为2个字符',
                'option_a.max' => 'A选项内容最大长度为32个字符',
                'option_b.require' => 'B选项内容不可为空',
                'option_b.chsSymbol' => 'B选项只允许汉字、字母、数字和全角标点符号',
                'option_b.min' => 'B选项内容最小长度为2个字符',
                'option_b.max' => 'B选项内容最大长度为32个字符',
                'option_c.require' => 'C选项内容不可为空',
                'option_c.chsSymbol' => 'C选项只允许汉字、字母、数字和全角标点符号',
                'option_c.min' => 'C选项内容最小长度为2个字符',
                'option_c.max' => 'C选项内容最大长度为32个字符',
                'option_d.require' => 'D选项内容不可为空',
                'option_d.chsSymbol' => 'D选项只允许汉字、字母、数字和全角标点符号',
                'option_d.min' => 'D选项内容最小长度为2个字符',
                'option_d.max' => 'D选项内容最大长度为32个字符',
                'correct.require' => '正确选项不可为空',
            ]);
            $validate->scene([
                'basic'  => ['token','llid','result'],
                'detailed'  => ['type','topic','option_a','option_b','option_c','option_d','correct'],
            ]);
            $arrResult = json_decode($content['result'],true);
            if (!is_array($arrResult)) {
                $code = 400;
                $data['message'] = '题目类型不正确';
            }elseif ($validate->scene('basic')->check($content)) {
                $verification = 1;
                $code = 401;
                $data['message'] = '只允许汉字、字母、数字和全角标点符号';
                foreach ($arrResult as $k=>$v){
                    if(!$validate->scene('detailed')->check($v)){
                        $verification = 0;
                        $data['number'] = $k+1;
                        $code = 401;
                        $data['message'] = $validate->getError();
                        break;
                    }
                }
                if($verification){
                    $user = $this->authentication($content['token']);
                    if($user){
                        $question = new QuestionModel();
                        $data = $question->addPostAction($content['llid'],$arrResult,$user);
                        $code = 200;
                    }else{
                        $code = 300;
                        $data['message'] = '您的账户已在其他设备上登录';
                    }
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
     * 题目列表
     */
    public function listsAction()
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
                    $question = new QuestionModel();
                    $data = $question->listsAction($content,$user);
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
     * 提交回答
     */
    public function answerAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'llid' => 'require|number|egt:1|exist:live_list,id',
                'result' => 'require',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'llid.require' => '课程不能为空',
                'llid.number' => '课程类型错误',
                'llid.egt' => '课程错误',
                'llid.exist' => '课程不存在',
                'result.require' => '答题结果不能为空',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $question = new QuestionModel();
                    $data = $question->answerAction($content,$user);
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
     * 答题成绩
     */
    public function resultsAction()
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
                    $question = new QuestionModel();
                    $data = $question->resultsAction($content,$user);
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
     * 答题排名
     */
    public function rankingAction()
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
                    $question = new QuestionModel();
                    $data = $question->rankingAction($content,$user['firm']);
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
     * 优秀学员
     */
    public function excellentAction()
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
                    $question = new QuestionModel();
                    $data = $question->excellentAction($user['firm']);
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
     * 预览题目
     */
    public function previewAction()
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
                    $question = new QuestionModel();
                    $data = $question->previewAction($content,$user);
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
     * 修改题目
     */
    public function editAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'llid' => 'require|number|egt:1|exist:live_list,id',
                'qid' => 'require|number|egt:1|exist:question,id',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'llid.require' => '课程不能为空',
                'llid.number' => '课程类型错误',
                'llid.egt' => '课程错误',
                'llid.exist' => '课程不存在',
                'qid.require' => '课程不能为空',
                'qid.number' => '课程类型错误',
                'qid.egt' => '课程错误',
                'qid.exist' => '课程不存在',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $question = new QuestionModel();
                    $data = $question->editAction($content,$user);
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
     * 修改题目
     */
    public function editPostAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'llid' => 'require|number|egt:1|exist:live_list,id',
                'qid' => 'require|number|egt:1|exist:question,id',
                'type' => 'require|number|between:1,2',
                'topic' => 'require|chsSymbol|min:4|max:64',
                'option_a' => 'require|chsSymbol|min:2|max:32',
                'option_b' => 'require|chsSymbol|min:2|max:32',
                'option_c' => 'require|chsSymbol|min:2|max:32',
                'option_d' => 'require|chsSymbol|min:2|max:32',
                'correct' => 'require',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'llid.require' => '课程不能为空',
                'llid.number' => '课程类型错误',
                'llid.egt' => '课程错误',
                'llid.exist' => '课程不存在',
                'qid.require' => '课程不能为空',
                'qid.number' => '课程类型错误',
                'qid.egt' => '课程错误',
                'qid.exist' => '课程不存在',
                'type.require' => '题目类型不可为空',
                'type.number' => '题目类型只能为数字',
                'type.between' => '题目类型不在范围内',
                'topic.require' => '题目内容不可为空',
                'topic.chsAlphaNum' => '题目只允许汉字、字母、数字和全角标点符号',
                'topic.min' => '题目内容最小长度为4个字符',
                'topic.max' => '题目内容最大长度为64个字符',
                'option_a.require' => 'A选项内容不可为空',
                'option_a.chsAlphaNum' => 'A选项只允许汉字、字母、数字和全角标点符号',
                'option_a.min' => 'A选项内容最小长度为2个字符',
                'option_a.max' => 'A选项内容最大长度为32个字符',
                'option_b.require' => 'B选项内容不可为空',
                'option_b.chsAlphaNum' => 'B选项只允许汉字、字母、数字和全角标点符号',
                'option_b.min' => 'B选项内容最小长度为2个字符',
                'option_b.max' => 'B选项内容最大长度为32个字符',
                'option_c.require' => 'C选项内容不可为空',
                'option_c.chsAlphaNum' => 'C选项只允许汉字、字母、数字和全角标点符号',
                'option_c.min' => 'C选项内容最小长度为2个字符',
                'option_c.max' => 'C选项内容最大长度为32个字符',
                'option_d.require' => 'D选项内容不可为空',
                'option_d.chsAlphaNum' => 'D选项只允许汉字、字母、数字和全角标点符号',
                'option_d.min' => 'D选项内容最小长度为2个字符',
                'option_d.max' => 'D选项内容最大长度为32个字符',
                'correct.require' => '正确选项不可为空',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $question = new QuestionModel();
                    $data = $question->editPostAction($content,$user);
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
     * 删除题目
     */
    public function delAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'llid' => 'require|number|egt:1|exist:live_list,id',
                'qid' => 'require|number|egt:1|exist:question,id',
                'type' => 'require|number|between:1,2',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'llid.require' => '课程不能为空',
                'llid.number' => '课程类型错误',
                'llid.egt' => '课程错误',
                'llid.exist' => '课程不存在',
                'qid.require' => '课程不能为空',
                'qid.number' => '课程类型错误',
                'qid.egt' => '课程错误',
                'qid.exist' => '课程不存在',
                'type.require' => '题目类型不可为空',
                'type.number' => '题目类型只能为数字',
                'type.between' => '题目类型不在范围内',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $question = new QuestionModel();
                    $data = $question->delAction($content,$user);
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