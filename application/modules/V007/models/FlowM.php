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
    public function checkAction($user)
    {
        $data = Db::name('flow')
            ->field('fl.mbyte,fl.consume')->alias('fl')
            ->join('firm fi','fi.id = fl.fid')
            ->where(['fi.id'=>$user['fid'],'fl.cid'=>0,'fl.parent'=>0])
            ->find();
        $msg['gbyte'] = round(($data['mbyte'] - $data['consume'])/1024,4);
        if(round($data['mbyte']*0.8) <= $data['consume']+10240){
            $msg['message'] = '企业可用流量小于'.$msg['gbyte'].'G';
        }else{
            $msg['message'] = '企业可用流量'.$msg['gbyte'].'G';
        }
        return $msg;
    }

    public function listsAction()
    {
        $where['parent'] = 15;
        $where['type'] = 1;
        $where['enabled'] = 1;
        $msg['lists'] = Db::name('config')->field('id as cid,name,FORMAT(value /100,2) as value,amount')->where($where)->order('sort asc')->select();
        return $msg;
    }

    public function buyAction($udId,$content)
    {
        $cid = $content['cid'];
        $config = Db::name('config')
                ->where(['id'=>$cid,'parent'=>15,'enabled'=>1])
                ->find();
        if($config){
            $money = round($config['value']/100,2);
            $user = Db::name('users_detail')->where('id',$udId)->find();
            $uid = $udId + 10000000;
            $number = date('ymd').$uid.date('His');
            $description = $user['nickname'].' 购买了 '.$config['name'];
            $order = Db::name('order');
            $where['number'] = $number;
            $where['udid'] = $udId;
            $where['cid'] = $cid;
            $where['money'] = $money*100;
            $where['amount'] = $config['amount'];
            $where['type'] = $content['type'];
            $where['status'] = 1;
            $where['description'] = $description;
            $oid = $order->insertGetId($where);
            $redis = Yaf_Registry::get('redis');
            switch ($content['type'])
            {
                case 1:
                    $send['oid'] = $oid;
                    $send['cid'] = $cid;
                    $send['udid'] = $udId;
                    $send['money'] = $money;
                    $send['amount'] = $config['amount'];
                    $wxpay = new WxPayApi();
                    $content = [
                        'body'=>$description,
                        'trade'=> $number,
                        'total'=>$money,
                    ];
                    $msg['number'] = $wxpay->pay($content);
                    $redis->hset('Order',$number, json_encode($send));
                    $order->where('id',$oid)->update(['status'=>2,'sendpost'=>json_encode($content)]);
                    break;

                case 2:
                    $send['oid'] = $oid;
                    $send['cid'] = $cid;
                    $send['udid'] = $udId;
                    $send['money'] = $money;
                    $send['amount'] = $config['amount'];
                    $aop = new AopClient;
                    $content ="{\"body\":\"$description\","
                        . "\"subject\": \"LiveTrain 流量购买\","
                        . "\"out_trade_no\": \"$number\","
                        . "\"timeout_express\": \"30m\","
                        . "\"total_amount\": \"$money\","
                        . "\"product_code\":\"QUICK_MSECURITY_PAY\"
                           }";
                    $msg['number'] = $aop->pay($content);
                    $redis->hset('Order',$number, json_encode($send));
                    $order->where('id',$oid)->update(['status'=>2,'sendpost'=>json_encode($content)]);
                    break;
                default:
                    $msg['number'] =  '请选择支付类型';
                    $msg['code'] = 400;

            }
        }else{
            $msg['code'] = 400;
            $msg['message'] = '您所选择的商品已下架';
        }
        return $msg;
    }

}