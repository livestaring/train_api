<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-8-7
 * Time: 13:11
 */

Yaf_Loader::import(MODULES_PATH.'V002/controllers/Controller.php');
Yaf_Loader::import(MODULES_PATH.'V002/models/FlowM.php');

class FlowController extends Controller
{
    /**
     * 流量包列表
     */
    public function listsAction()
    {
        if($this->getRequest()->isPost()){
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
                    $flow = new FlowModel();
                    $data = $flow->listsAction();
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
     * 购买流量
     */
    public function buyAction()
    {
        if($this->getRequest()->isPost()){
            $content = $_POST;
            $validate = new Validate([
                'token' => 'require',
                'cid' => 'require|number|egt:1|exist:config,id',
                'llid' => 'require|number|egt:1|exist:live_list,id',
            ]);
            $validate->message([
                'token.require' => 'token不能为空',
                'cid.require' => '商品ID不能为空',
                'cid.number' => '商品ID类型错误',
                'cid.egt' => '商品ID错误',
                'cid.exist' => '商品ID不存在',
                'llid.require' => '课程不能为空',
                'llid.number' => '课程类型错误',
                'llid.egt' => '课程错误',
                'llid.exist' => '课程不存在',
            ]);
            if ($validate->check($content)) {
                $user = $this->authentication($content['token']);
                if($user){
                    $flow = new FlowModel();
                    $data = $flow->buyAction($user['id'],$content);
                    $code = 200;
//                    if(!empty($data['code'])){
//                        $code = $data['code'];
//                    }else{
//                        $redis = Yaf_Registry::get('redis');
//                        $redis->set('Live-'.$channel, json_encode($user),12*60*60);
//                    }
                }else{
                    $code = 300;
                    $data['message'] = '登录超时、请重新登录';
                }
            }else{
                $code = 400;
                $data['message'] = $validate->getError();
            }
//            echo Db::name('config')->getLastSql();
        }else{
            $code = 500;
            $data['message'] = '请求错误';
            $content = $_REQUEST;
        }
        $this->returnApi($data,$code,$content);
    }

}