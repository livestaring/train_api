<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-18
 * Time: 17:31
 */

Yaf_Loader::import(MODULES_PATH.'V001/controllers/Controller.php');
Yaf_Loader::import(MODULES_PATH.'V001/models/QuestionM.php');

class QuestionController extends Controller
{
    /**
     * 添加题目
     */
    public function addAction()
    {
        if($_POST){
            $content = $_POST;
            $validate = new Validate([
                'token' => 'require',
                'channel' => 'require|alphaDash|min:15|max:16',
                'topic' => 'require|min:4|max:64',
                'option_a' => 'require|min:2|max:32',
                'option_b' => 'require|min:2|max:32',
                'option_c' => 'require|min:2|max:32',
                'option' => 'require|number|between:1,3',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'channel.require' => '房间ID不能为空',
                'channel.alphaDash' => '房间ID只能是字母、数字和下划线_及破折号-',
                'channel.min' => '房间ID最小长度为15个字符',
                'channel.max' => '房间ID最大长度为16个字符',
                'topic.require' => '题目内容不可为空',
                'topic.min' => '题目内容最小长度为4个字符',
                'topic.max' => '题目内容最大长度为64个字符',
                'option_a.require' => 'A选项内容不可为空',
                'option_a.min' => 'A选项内容最小长度为2个字符',
                'option_a.max' => 'A选项内容最大长度为32个字符',
                'option_b.require' => 'B选项内容不可为空',
                'option_b.min' => 'B选项内容最小长度为2个字符',
                'option_b.max' => 'B选项内容最大长度为32个字符',
                'option_c.require' => 'C选项内容不可为空',
                'option_c.min' => 'C选项内容最小长度为2个字符',
                'option_c.max' => 'C选项内容最大长度为32个字符',
                'option.require' => '正确选项不可为空',
                'option.number' => '正确选项只能为数字',
                'option.between' => '正确选项不在范围内',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $question = new QuestionModel();
                    $data = $question->addAction($content,$user);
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
            $content = $_REQUEST;
        }
        $this->returnApi($data,$code,$content);
    }
    /**
     * 提交题目
     */
    public function addPostAction()
    {
        if($_POST){
            $content = $_POST;
            $validate = new Validate([
                'token' => 'require',
                'channel' => 'require|alphaDash|min:15|max:16',
                'topic' => 'require|min:4|max:64',
                'option_a' => 'require|min:2|max:32',
                'option_b' => 'require|min:2|max:32',
                'option_c' => 'require|min:2|max:32',
                'option' => 'require|number|between:1,3',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'channel.require' => '房间ID不能为空',
                'channel.alphaDash' => '房间ID只能是字母、数字和下划线_及破折号-',
                'channel.min' => '房间ID最小长度为15个字符',
                'channel.max' => '房间ID最大长度为16个字符',
                'topic.require' => '题目内容不可为空',
                'topic.min' => '题目内容最小长度为4个字符',
                'topic.max' => '题目内容最大长度为64个字符',
                'option_a.require' => 'A选项内容不可为空',
                'option_a.min' => 'A选项内容最小长度为2个字符',
                'option_a.max' => 'A选项内容最大长度为32个字符',
                'option_b.require' => 'B选项内容不可为空',
                'option_b.min' => 'B选项内容最小长度为2个字符',
                'option_b.max' => 'B选项内容最大长度为32个字符',
                'option_c.require' => 'C选项内容不可为空',
                'option_c.min' => 'C选项内容最小长度为2个字符',
                'option_c.max' => 'C选项内容最大长度为32个字符',
                'option.require' => '正确选项不可为空',
                'option.number' => '正确选项只能为数字',
                'option.between' => '正确选项不在范围内',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $question = new QuestionModel();
                    $data = $question->addPostAction($content,$user);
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
            $content = $_REQUEST;
        }
        $this->returnApi($data,$code,$content);
    }

    /**
     * 题目列表
     */
    public function listsAction()
    {
        if($_POST){
            $content = $_POST;
            $validate = new Validate([
                'token' => 'require',
                'channel' => 'require|alphaDash|min:15|max:16',
                'page' => 'require|number|egt:1',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'channel.require' => '房间ID不能为空',
                'channel.alphaDash' => '房间ID只能是字母、数字和下划线_及破折号-',
                'channel.min' => '房间ID最小长度为15个字符',
                'channel.max' => '房间ID最大长度为16个字符',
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
    /**
     * 提交回答
     */
    public function answerAction()
    {
        if($_POST){
            $content = $_POST;
            $validate = new Validate([
                'token' => 'require',
                'channel' => 'require|alphaDash|min:15|max:16',
                'result' => 'require',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'channel.require' => '房间ID不能为空',
                'channel.alphaDash' => '房间ID只能是字母、数字和下划线_及破折号-',
                'channel.min' => '房间ID最小长度为15个字符',
                'channel.max' => '房间ID最大长度为16个字符',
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
    /**
     * 答题成绩
     */
    public function resultsAction()
    {
        if($_POST){
            $content = $_POST;
            $validate = new Validate([
                'token' => 'require',
                'channel' => 'require|alphaDash|min:15|max:16',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'channel.require' => '房间ID不能为空',
                'channel.alphaDash' => '房间ID只能是字母、数字和下划线_及破折号-',
                'channel.min' => '房间ID最小长度为15个字符',
                'channel.max' => '房间ID最大长度为16个字符',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $question = new QuestionModel();
                    $data = $question->resultsAction($content,$user);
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
            $content = $_REQUEST;
        }
        $this->returnApi($data,$code,$content);
    }
    /**
     * 答题排名
     */
    public function rankingAction()
    {
        if($_POST){
            $content = $_POST;
            $validate = new Validate([
                'token' => 'require',
                'channel' => 'require|alphaDash|min:15|max:16',
                'page' => 'require|number|egt:1',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'channel.require' => '房间ID不能为空',
                'channel.alphaDash' => '房间ID只能是字母、数字和下划线_及破折号-',
                'channel.min' => '房间ID最小长度为15个字符',
                'channel.max' => '房间ID最大长度为16个字符',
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

    /**
     * 优秀学员
     */
    public function excellentAction()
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
                $user = $this->authentication($content['token']);
                if($user){
                    $question = new QuestionModel();
                    $data = $question->excellentAction($user['firm']);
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
            $content = $_REQUEST;
        }
        $this->returnApi($data,$code,$content);
    }
}