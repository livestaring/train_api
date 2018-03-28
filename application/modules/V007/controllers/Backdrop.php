<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 18/3/22
 * Time: 17:36
 */

Yaf_Loader::import(MODULES_PATH.'V007/controllers/Controller.php');
Yaf_Loader::import(MODULES_PATH.'V007/models/BackdropM.php');

class BackdropController extends Controller
{
    /**
     * 图片列表
     */
    public function listsAction()
    {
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
                $backdrop= new BackdropModel();
                $data = $backdrop->listsAction($user);
                $code = 200;
            }else{
                $code = 300;
                $data['message'] = '您的账户已在其他设备上登录';
            }
        }else{
            $code = 400;
            $data['message'] = $validate->getError();
        }
        $this->returnApi($data,$code,$content);
    }

    /**
     * 图片添加
     */
    public function addAction()
    {
        $content = $this->getRequest()->getPost();
        $validate = new Validate([
            'token' => 'require',
            'status' => 'require|number|between:1,2',
        ]);
        $validate->message([
            'token.require' => 'token不能为空',
            'status.require' => '图片状态不能为空',
            'status.number' => '图片状态类型错误',
            'status.between' => '图片状态不在范围内',
        ]);
        if ($validate->check($content)) {
            $user = $this->authentication($content['token']);
            if($user){
                $backdrop= new BackdropModel();
                $data = $backdrop->addAction($content,$user);
                $code = 200;
            }else{
                $code = 300;
                $data['message'] = '您的账户已在其他设备上登录';
            }
        }else{
            $code = 400;
            $data['message'] = $validate->getError();
        }
        $this->returnApi($data,$code,$content);
    }

    /**
     * 图片修改
     */
    public function editAction()
    {
        $content = $this->getRequest()->getPost();
        $validate = new Validate([
            'token' => 'require',
            'bid' => 'require|number|egt:1|exist:backdrop,id',
            'status' => 'require|number|between:1,2',
        ]);
        $validate->message([
            'token.require' => 'token不能为空',
            'bid.require' => '图片ID不能为空',
            'bid.number' => '图片ID只能是数字',
            'bid.egt' => '图片ID错误',
            'bid.exist' => '图片ID不存在',
            'status.require' => '图片状态不能为空',
            'status.number' => '图片状态类型错误',
            'status.between' => '图片状态不在范围内',
        ]);
        if ($validate->check($content)) {
            $user = $this->authentication($content['token']);
            if($user){
                $backdrop= new BackdropModel();
                $data = $backdrop->editAction($content);
                $code = 200;
                if(!empty($data['code'])){
                    $code = $data['code'];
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
        $this->returnApi($data,$code,$content);
    }

}