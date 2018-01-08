<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 17/11/4
 * Time: 15:14
 */

Yaf_Loader::import(MODULES_PATH.'V005/controllers/Controller.php');
Yaf_Loader::import(MODULES_PATH.'V005/models/ScoreM.php');

class ScoreController extends Controller
{
    /**
     * 视频评分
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
                    $live = new ScoreModel();
                    $data = $live->listsAction($content,$user);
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
     * 评分提交
     */
    public function addAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'llid' => 'require|number|egt:1|exist:live_list,id',
                'score'=>'require|number|between:1,100',
                'comment'=>'require|chsSymbol|max:128',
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
                'comment.require' => '评价内容不可为空',
                'comment.chsSymbol' => '评价内容只允许汉字、字母、数字和全角标点符号',
                'comment.max' => '评价内容不能超过128个字符',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $live = new ScoreModel();
                    $data = $live->addAction($content,$user);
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
     * 删除评分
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
                    $live = new ScoreModel();
                    $data = $live->delAction($content,$user);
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