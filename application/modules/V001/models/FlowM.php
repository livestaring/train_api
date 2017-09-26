<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-8-7
 * Time: 13:13
 */

Yaf_Loader::import(EXTEND_PATH.'/alipay/AopClient.php');
Yaf_Loader::import(EXTEND_PATH.'/wxpay/WxPayApi.php');

class FlowModel
{
    public function listsAction()
    {
        $where['parent'] = 15;
        $where['type'] = 1;
        $where['enabled'] = 1;
        $msg['lists'] = Db::name('config')->field('id as cid,name,value')->where($where)->order('sort asc')->select();
        return $msg;
    }

    public function buyAction($udId,$content)
    {
        $config = Db::name('config')
                ->where(['id'=>$content['cid'],'parent'=>15,'enabled'=>1])
                ->find();
        if($config){
            $money = $config['sort']*100;
            $user = Db::name('users_detail')->where('id',$udId)->find();
            $uid = $udId + 10000000;
            $number = date('ymd').$uid.date('His');
            $description = $user['nickname'].' 购买了 '.$config['name'];
            $order = Db::name('order');
            $where['number'] = $number;
            $where['udid'] = $udId;
            $where['cid'] = $content['cid'];
            $where['money'] = $money;
            $where['amount'] = $config['value'];
            $where['type'] = $content['type'];
            $where['status'] = 1;
            $where['description'] = $description;
            $oid = $order->insertGetId($where);
            $msg['number'] = $number;
            switch ($content['type'])
            {
                case 1:
                    $wxpay = new WxPayApi();
                    $content = array(
                        'body'=>$description,
                        'trade'=> $number,
                        'total'=>round($money,2),
                    );
                    $msg['wx'] = $wxpay->pay($content);
                    $order->where('id',$oid)->update(array('status'=>2,'content'=>$msg));
                    break;

                case 2:
                    $aop = new AopClient;
                    $content = array(
                        'body'=>$description,
                        'subject'=>'LiveTrain 直播流量购买',
                        'out_trade_no'=> $number,
                        'timeout_express'=>'30m',
                        'total_amount'=>round($money,2),
                        'product_code'=>'QUICK_MSECURITY_PAY',
                        'seller_id'=>$udId
                    );
                    $msg['al'] = $aop->pay($content);
                    $order->where('id',$oid)->update(array('status'=>2,'content'=>json_encode($content)));
                    break;
                default:
                    $msg['message'] =  '请选择支付类型';
                    $msg['code'] = 400;

            }
        }else{
            $msg['code'] = 400;
            $msg['msg'] = '您所选择的商品已下架';
        }
        return $msg;
    }

}