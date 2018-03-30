<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-22
 * Time: 17:54
 */

Yaf_Loader::import(MODULES_PATH.'V007/controllers/Controller.php');
Yaf_Loader::import(MODULES_PATH.'V007/models/AboutM.php');

class AboutController extends Controller
{
    /**
     * 图片上传
     */
    public function uploadAction()
    {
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

    /**
     * 版本
     */
    public function versionAction()
    {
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
        $this->returnApi($data,$code,$content);
    }

    /**
     * 省市区
     */
    public function areaAction()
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
                $About = new AboutModel();
                $data = $About->areaAction();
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
     * 异常上报
     */
    public function abnormalAction()
    {
        $content = $this->getRequest()->getPost();
        $validate = new Validate([
            'token' => 'require',
            'type' => 'require|number|between:1,2',
            'version' => 'require',
            'network' => 'require|number|between:1,9',
            'info' => 'require',
        ]);
        $validate->message([
            'token.require' => 'token不能为空',
            'type.require' => '设备类型不能为空',
            'type.number' => '设备类型错误',
            'type.between' => '设备类型不在范围内',
            'version.require' => '系统版本不能为空',
            'network.require' => '网络类型不能为空',
            'network.number' => '网络类型错误',
            'network.between' => '网络类型不在范围内',
            'info.require' => '上报信息不能为空',
        ]);
        if ($validate->check($content)) {
            $user = $this->authentication($content['token']);
            if($user){
                $About = new AboutModel();
                $data = $About->abnormalAction($user,$content);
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
}