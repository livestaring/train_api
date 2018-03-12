<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 17/12/7
 * Time: 9:46
 */

Yaf_Loader::import(MODULES_PATH.'V007/controllers/Controller.php');
Yaf_Loader::import(MODULES_PATH.'V007/models/DemandM.php');

class DemandController extends Controller
{
    /**
     * 需求列表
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
                    $demand = new DemandModel();
                    $data = $demand->listsAction($user['firm'],$content['page']);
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
     * 需求发布
     */
    public function addAction()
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
                    $demand = new DemandModel();
                    $data = $demand->addAction($user,$content);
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