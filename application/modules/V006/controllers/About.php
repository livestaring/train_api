<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-22
 * Time: 17:54
 */

Yaf_Loader::import(MODULES_PATH.'V006/controllers/Controller.php');
Yaf_Loader::import(MODULES_PATH.'V006/models/AboutM.php');

class AboutController extends Controller
{
    /**
     * 图片上传
     */
    public function uploadAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
            ]);
            $file = $_FILES['img'];
            $type =pathinfo($file["name"]);
            if($file['size'] > 2097152){
                $code = 400;
                $data['message'] = '图片尺寸不可超过2M';

            }elseif($type['extension'] !=  'png' && $type['extension'] !=  'jpg' && $type['extension'] !=  'jpeg'){
                $code = 400;
                $data['message'] = '只能上传PNG和JPG格式的图片';

            }elseif($file['error']){
                $code = 400;
                $data['message'] = '图片上传失败、请联系管理员';

            }elseif($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $About = new AboutModel();
                    $data = $About->uploadAction($file);
                    if(!empty($data['code'])){
                        $code = 400;
                    }else{
                        $code = 200;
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
     * 版本
     */
    public function versionAction()
    {

        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'type' => 'require|number',
            ]);
            $validate->message([
                'type.require' => '类型不能为空',
                'type.number' => '类型错误',
            ]);
            if($validate->check($content)) {
                $About = new AboutModel();
                $data = $About->versionAction($content['type']);
                $code = 200;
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
     * 省市区
     */
    public function area()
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
                    $About = new AboutModel();
                    $data = $About->area();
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