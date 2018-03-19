<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 18/3/19
 * Time: 17:07
 */

Yaf_Loader::import(MODULES_PATH.'V007/controllers/Controller.php');
Yaf_Loader::import(MODULES_PATH.'V007/models/GroupM.php');

class GroupController extends Controller
{
    /**
     * 分类列表
     */
    public function listsAction()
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
                    $group= new GroupModel();
                    $data = $group->listsAction($user);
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
     * 分类添加
     */
    public function addAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'name' => 'chsDash|min:1|max:8',
                'status' => 'require|number|between:0,1',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'name.chsAlphaNum' => '分组名称只能是汉字、字母和数字',
                'name.min' => '分组名称不能小于2个字符',
                'name.max' => '分组名称不能大于8个字符',
                'status.require' => '分组状态不能为空',
                'status.number' => '分组状态类型错误',
                'status.between' => '分组状态不在范围内',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $group= new GroupModel();
                    $data = $group->addAction($content,$user);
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
     * 分类修改
     */
    public function editAction()
    {
        if($this->getRequest()->isPost()){
            $content = $this->getRequest()->getPost();
            $validate = new Validate([
                'token' => 'require',
                'name' => 'chsDash|min:1|max:8',
                'gid' => 'require|number|egt:1|exist:group,id',
                'status' => 'require|number|between:1,2',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'name.chsAlphaNum' => '分组名称只能是汉字、字母和数字',
                'name.min' => '分组名称不能小于2个字符',
                'name.max' => '分组名称不能大于8个字符',
                'gid.require' => '分组ID不能为空',
                'gid.number' => '分组ID只能是数字',
                'gid.egt' => '分组ID错误',
                'gid.exist' => '分组ID不存在',
                'status.require' => '分组状态不能为空',
                'status.number' => '分组状态类型错误',
                'status.between' => '分组状态不在范围内',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $group= new GroupModel();
                    $data = $group->editAction($content);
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